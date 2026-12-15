<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

final class LavaFoundationPass extends AbstractLandscapePass{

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

                $world->setBlockAt($worldX,0,$worldZ,$lava);
            }
        }
    }
}