<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

final class LavaFoundationPass extends AbstractLandscapePass{
/* 	Создаёт лавовое основание по всей карте.
	- Минимальная толщина основания — 3 блока.
	- Максимальная — 6 блоков.
	- Координаты блока определяют точку в непрерывном поле Perlin Noise.
	- Seed берётся непосредственно из formation.json.
	- Масштаб шума — 128 блоков. Это означает, что рельеф основания будет изменяться постепенно, а не создавать мелкую случайную рябь.
	- Шум одинаков на границах чанков: соседние чанки не будут иметь разрывов или независимых значений. */
    private const MIN_HEIGHT=3;
    private const MAX_HEIGHT=6;
    private const NOISE_SCALE=128.0;

    public function getName(): string{return "lava_foundation";}

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        $startX=$chunkX*16;
        $startZ=$chunkZ*16;

        $lava=VanillaBlocks::LAVA();
        $seed=$context->getSeed();
        $maxY=min(
            self::MAX_HEIGHT,
            $context->getWorldHeight()
        );

        for($x=0;$x<16;++$x){
            $worldX=$startX+$x;

            if($worldX<0 || $worldX>=$context->getBlockSizeX()){
                continue;
            }

            for($z=0;$z<16;++$z){
                $worldZ=$startZ+$z;

                if($worldZ<0 || $worldZ>=$context->getBlockSizeZ()){
                    continue;
                }

                $height=$this->getLavaHeight(
                    $worldX,
                    $worldZ,
                    $seed
                );

                $height=min($height,$maxY);

                for($y=0;$y<$height;++$y){
                    $world->setBlockAt($worldX,$y,$worldZ,$lava);
                }
            }
        }
    }

    private function getLavaHeight(int $x,int $z,int $seed): int{
        $noise=$this->perlinNoise(
            $x/self::NOISE_SCALE,
            $z/self::NOISE_SCALE,
            $seed
        );

        // Приведение шума к диапазону 0..1.
        $normalized=max(
            0.0,
            min(1.0,($noise*1.41421356237+1.0)*0.5)
        );

        return self::MIN_HEIGHT+(int)round(
            $normalized*(self::MAX_HEIGHT-self::MIN_HEIGHT)
        );
    }

    private function perlinNoise(float $x,float $z,int $seed): float{
        $x0=(int)floor($x);
        $z0=(int)floor($z);

        $x1=$x0+1;
        $z1=$z0+1;

        $fx=$x-$x0;
        $fz=$z-$z0;

        $u=$this->fade($fx);
        $v=$this->fade($fz);

        $n00=$this->gradient($x0,$z0,$fx,$fz,$seed);
        $n10=$this->gradient($x1,$z0,$fx-1.0,$fz,$seed);
        $n01=$this->gradient($x0,$z1,$fx,$fz-1.0,$seed);
        $n11=$this->gradient($x1,$z1,$fx-1.0,$fz-1.0,$seed);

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
        $mask=0xFFFFFFFF;

        $hash=(($x&$mask)*374761393)&$mask;
        $hash^=(($z&$mask)*668265263)&$mask;
        $hash^=(($seed&$mask)*1442695041)&$mask;

        $hash=(($hash^($hash>>13))*1274126177)&$mask;
        $hash=$hash^($hash>>16);

        $index=$hash&7;

        return match($index){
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

    private function fade(float $t): float{return $t*$t*$t*($t*($t*6.0-15.0)+10.0);}

    private function lerp(float $a,float $b,float $t): float{return $a+($b-$a)*$t;}
}