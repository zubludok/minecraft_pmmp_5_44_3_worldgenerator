<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

final class WaterFillingPass extends AbstractLandscapePass{

    public function getName(): string{return "water_filling";}

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        $startX=$chunkX*16;
        $startZ=$chunkZ*16;

        $airId=VanillaBlocks::AIR()->getTypeId();
        $water=VanillaBlocks::WATER();
        $waterLevel=$context->getWaterLevel();

        for($localX=0;$localX<16;++$localX){
            $worldX=$startX+$localX;

            if($worldX<0 || $worldX>=$context->getBlockSizeX()){
                continue;
            }

            $sectorX=intdiv($worldX,48);

            for($localZ=0;$localZ<16;++$localZ){
                $worldZ=$startZ+$localZ;

                if($worldZ<0 || $worldZ>=$context->getBlockSizeZ()){
                    continue;
                }

                $sectorZ=intdiv($worldZ,48);
                $surfaceY=$context->getSurfaceHeight($sectorX,$sectorZ);

                if($surfaceY>=$waterLevel){
                    continue;
                }

                $startY=max(1,$surfaceY+1);

                for($y=$startY;$y<=$waterLevel;++$y){
                    if($world->getBlockAt($worldX,$y,$worldZ)->getTypeId()===$airId){
                        $world->setBlockAt($worldX,$y,$worldZ,$water);
                    }
                }
            }
        }
    }
}