<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\world\ChunkManager;

final class BlockPlacementPass extends AbstractLandscapePass{

    private RockBlockMapper $blockMapper;

    public function __construct(RockBlockMapper $blockMapper){
        $this->blockMapper=$blockMapper;
    }

    public function getName(): string{return "block_placement";}

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        $startX=$chunkX*16;
        $startZ=$chunkZ*16;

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
                $column=$context->getColumn($sectorX,$sectorZ);
                $y=1;

                foreach($column as $layer){
                    $rock=$layer["rock"];
                    $height=$layer["height"];
                    $endY=min($y+$height,$context->getWorldHeight());

                    if($rock!=="EMPTY"){
                        $sequenceLength=$this->blockMapper->getSequenceLength($rock);

                        for($blockY=$y;$blockY<$endY;++$blockY){
                            $sequenceIndex=(
                                $worldX+
                                $worldZ*$context->getBlockSizeX()+
                                $blockY*$context->getBlockSizeX()*$context->getBlockSizeZ()
                            )%$sequenceLength;

                            $world->setBlockAt(
                                $worldX,
                                $blockY,
                                $worldZ,
                                $this->blockMapper->getBlock($rock,$sequenceIndex)
                            );
                        }
                    }

                    $y+=$height;

                    if($y>=$context->getWorldHeight()){
                        break;
                    }
                }
            }
        }
    }
}