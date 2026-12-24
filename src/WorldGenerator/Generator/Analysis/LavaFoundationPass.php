<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

final class LavaFoundationPass extends AbstractLandscapePass{

    private const NOISE_SCALE=24.0;

    private RockBlockMapper $blockMapper;

    public function __construct(){
        $this->blockMapper=new RockBlockMapper();
    }

    public function getName(): string{
        return "lava_foundation";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        $seed=$context->getSeed();

        $basaltCount=$this->blockMapper->getSequenceLength("BASALT");
        $tuffCount=$this->blockMapper->getSequenceLength("TUFF");

        for($z=0;$z<$context->getSizeZ();++$z){
            for($x=0;$x<$context->getSizeX();++$x){

                $noise=$this->perlinNoise(
                    $x/self::NOISE_SCALE,
                    $z/self::NOISE_SCALE,
                    $seed
                );

                $lava=1+(int)round(
                    $this->normalizeNoise($noise)*4.0
                );

                // Ограничиваем перепад лавы между соседними секторами.
                if($x>0){
                    $left=$context->getFoundation($x-1,$z)["lava"];
                    $lava=max($left-1,min($left+1,$lava));
                }

                if($z>0){
                    $up=$context->getFoundation($x,$z-1)["lava"];
                    $lava=max($up-1,min($up+1,$lava));
                }

                $void=1+(int)round(
                    $this->normalizeNoise(
                        $this->perlinNoise(
                            $x/8.0,
                            $z/8.0,
                            $seed+173
                        )
                    )*2.0
                );

                $basalt=1+(int)round(
                    $this->normalizeNoise(
                        $this->perlinNoise(
                            $x/8.0,
                            $z/8.0,
                            $seed+347
                        )
                    )*2.0
                );

                $tuff=1+(int)round(
                    $this->normalizeNoise(
                        $this->perlinNoise(
                            $x/8.0,
                            $z/8.0,
                            $seed+521
                        )
                    )*4.0
                );

                $basaltIndex=$this->hashIndex(
                    $seed.":".$x.":".$z.":basalt",
                    $basaltCount
                );

                $tuffIndex=$this->hashIndex(
                    $seed.":".$x.":".$z.":tuff",
                    $tuffCount
                );

                $context->setFoundation($x,$z,[
                    "lava"=>$lava,
                    "void"=>$void,
                    "basalt"=>$basalt,
                    "tuff"=>$tuff,
                    "height"=>$lava+$void+$basalt+$tuff,
                    "basaltIndex"=>$basaltIndex,
                    "tuffIndex"=>$tuffIndex
                ]);
            }
        }
    }

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        $startX=$chunkX*16;
        $startZ=$chunkZ*16;

        $lavaBlock=VanillaBlocks::LAVA();
        $airBlock=VanillaBlocks::AIR();

        $maxY=$context->getWorldHeight()-1;

        for($x=0;$x<16;++$x){
            $worldX=$startX+$x;

            if($worldX<0 || $worldX>=$context->getBlockSizeX()){
                continue;
            }

            $sectorX=intdiv($worldX,48);

            for($z=0;$z<16;++$z){
                $worldZ=$startZ+$z;

                if($worldZ<0 || $worldZ>=$context->getBlockSizeZ()){
                    continue;
                }

                $sectorZ=intdiv($worldZ,48);
                $profile=$context->getFoundation($sectorX,$sectorZ);

                $y=0;

                // 1. Лава.
                for($i=0;$i<$profile["lava"] && $y<=$maxY;++$i,++$y){
                    $world->setBlockAt($worldX,$y,$worldZ,$lavaBlock);
                }

                // 2. Пустота.
                for($i=0;$i<$profile["void"] && $y<=$maxY;++$i,++$y){
                    $world->setBlockAt($worldX,$y,$worldZ,$airBlock);
                }

                // 3. Базальт.
                $basalt=$this->blockMapper->getBlock(
                    "BASALT",
                    $profile["basaltIndex"]
                );

                for($i=0;$i<$profile["basalt"] && $y<=$maxY;++$i,++$y){
                    $world->setBlockAt($worldX,$y,$worldZ,$basalt);
                }

                // 4. Туфф.
                $tuff=$this->blockMapper->getBlock(
                    "TUFF",
                    $profile["tuffIndex"]
                );

                for($i=0;$i<$profile["tuff"] && $y<=$maxY;++$i,++$y){
                    $world->setBlockAt($worldX,$y,$worldZ,$tuff);
                }
            }
        }
    }

    private function normalizeNoise(float $noise): float{
        return max(0.0,min(1.0,($noise*0.70710678118+1.0)*0.5));
    }

    private function hashIndex(string $value,int $count): int{
        if($count<=1){
            return 0;
        }

        $hash=unpack("N",hash("crc32b",$value,true))[1];

        return $hash%$count;
    }

    private function perlinNoise(float $x,float $z,int $seed): float{
        $x0=(int)floor($x);
        $z0=(int)floor($z);

        $fx=$x-$x0;
        $fz=$z-$z0;

        $u=$this->fade($fx);
        $v=$this->fade($fz);

        $n00=$this->gradient($x0,$z0,$fx,$fz,$seed);
        $n10=$this->gradient($x0+1,$z0,$fx-1.0,$fz,$seed);
        $n01=$this->gradient($x0,$z0+1,$fx,$fz-1.0,$seed);
        $n11=$this->gradient($x0+1,$z0+1,$fx-1.0,$fz-1.0,$seed);

        $nx0=$this->lerp($n00,$n10,$u);
        $nx1=$this->lerp($n01,$n11,$u);

        return $this->lerp($nx0,$nx1,$v);
    }

    private function gradient(
        int $x,
        int $z,
        float $dx,
        float $dz,
        int $seed
    ): float{
        $hash=unpack(
            "N",
            hash("crc32b",$seed.":".$x.":".$z,true)
        )[1];

        return match($hash&7){
            0=>$dx+$dz,
            1=>$dx-$dz,
            2=>-$dx+$dz,
            3=>-$dx-$dz,
            4=>$dx,
            5=>-$dx,
            6=>$dz,
            default=>-$dz
        };
    }

    private function fade(float $t): float{
        return $t*$t*$t*($t*($t*6.0-15.0)+10.0);
    }

    private function lerp(float $a,float $b,float $t): float{
        return $a+($b-$a)*$t;
    }
}