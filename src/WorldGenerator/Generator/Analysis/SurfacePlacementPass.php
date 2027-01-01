<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;

final class SurfacePlacementPass extends AbstractLandscapePass{

    private const SECTOR_SIZE=48;
    private const NOISE_SCALE=96.0;

    /**
     * Структуры островов.
     *
     * @var array<int|string,list<TerrainSector>>
     */
    private array $islandStructures=[];

    /**
     * Принадлежность каждого сектора острову.
     *
     * @var array<string,int|string>
     */
    private array $sectorIslands=[];

    public function getName(): string{
        return "surface_placement";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        $this->islandStructures=[];
        $this->sectorIslands=[];

        $map=$context->getTerrainMap();

        if($map===null){
            return;
        }

        foreach($map->getSectors() as $sector){
            if(!$sector->isLand()){
                continue;
            }

            $islandId=$sector->getIslandId();

            // Сектор без идентификатора острова
            // считается отдельной структурой.
            if($islandId<0){
                $islandId="isolated_".$sector->getX()."_".$sector->getZ();
            }

            $sectorKey=$sector->getX().":".$sector->getZ();

            $this->sectorIslands[$sectorKey]=$islandId;
            $this->islandStructures[$islandId][]=$sector;
        }

        // Рассчитываем контрольную высоту каждого сектора.
        foreach($this->islandStructures as $islandId=>$sectors){
            foreach($sectors as $sector){
                $x=$sector->getX()*self::SECTOR_SIZE+24;
                $z=$sector->getZ()*self::SECTOR_SIZE+24;

                $height=$this->calculateSurfaceHeight(
                    $context,
                    $x,
                    $z,
                    $islandId
                );

                $context->setSurfaceHeight(
                    $sector->getX(),
                    $sector->getZ(),
                    $height
                );
            }
        }
    }

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        if($this->sectorIslands===[]){
            return;
        }

        $startX=$chunkX*16;
        $startZ=$chunkZ*16;

        $worldMaxY=min(
            $context->getWorldHeight()-1,
            LandscapeAnalysisContext::MAX_BLOCK_Y
        );

        $mapMaxX=$context->getBlockSizeX()-1;
        $mapMaxZ=$context->getBlockSizeZ()-1;

        $airId=VanillaBlocks::AIR()->getTypeId();
        $stone=VanillaBlocks::STONE();

        for($localX=0;$localX<16;++$localX){
            $worldX=$startX+$localX;

            if($worldX<0 || $worldX>$mapMaxX){
                continue;
            }

            $sectorX=intdiv($worldX,self::SECTOR_SIZE);

            for($localZ=0;$localZ<16;++$localZ){
                $worldZ=$startZ+$localZ;

                if($worldZ<0 || $worldZ>$mapMaxZ){
                    continue;
                }

                $sectorZ=intdiv($worldZ,self::SECTOR_SIZE);

                $sectorKey=$sectorX.":".$sectorZ;

                if(!isset($this->sectorIslands[$sectorKey])){
                    continue;
                }

                $islandId=$this->sectorIslands[$sectorKey];

                $targetY=$this->calculateSurfaceHeight(
                    $context,
                    $worldX,
                    $worldZ,
                    $islandId
                );

                $targetY=max(1,min($worldMaxY,$targetY));

                // Ищем самую верхнюю существующую породу.
                // Существующие блоки не изменяем.
                $topY=0;

                for($y=$targetY;$y>=1;--$y){
                    if($world->getBlockAt(
                        $worldX,
                        $y,
                        $worldZ
                    )->getTypeId()!==$airId){
                        $topY=$y;
                        break;
                    }
                }

                // Если существующая поверхность уже выше цели,
                // ничего не делаем.
                if($topY>=$targetY){
                    continue;
                }

                // Достраиваем поверхность только в воздухе.
                for($y=$topY+1;$y<=$targetY;++$y){
                    if($world->getBlockAt(
                        $worldX,
                        $y,
                        $worldZ
                    )->getTypeId()===$airId){
                        $world->setBlockAt(
                            $worldX,
                            $y,
                            $worldZ,
                            $stone
                        );
                    }
                }
            }
        }
    }

    private function calculateSurfaceHeight(
        LandscapeAnalysisContext $context,
        int $x,
        int $z,
        int|string $islandId
    ): int{
        $baseHeight=$context->getSurfaceBaseHeight();

        $percent=$context->getSurfaceNoisePercent();

        if($percent<=0){
            return $baseHeight;
        }

        // Максимальное отклонение относительно базовой высоты.
        $amplitude=abs($baseHeight)*$percent/100.0;

        $islandSeed=crc32((string)$islandId);

        $noise=$this->perlinNoise(
            $x/self::NOISE_SCALE,
            $z/self::NOISE_SCALE,
            $context->getSeed()+$islandSeed
        );

        $height=$baseHeight+$noise*$amplitude;

        return max(1,(int)round($height));
    }

    private function perlinNoise(
        float $x,
        float $z,
        int $seed
    ): float{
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

        return max(-1.0,min(
            1.0,
            $this->lerp($nx0,$nx1,$v)*1.41421356237
        ));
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