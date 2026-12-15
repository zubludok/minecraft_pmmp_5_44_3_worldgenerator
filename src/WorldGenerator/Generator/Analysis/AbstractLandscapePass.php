<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\world\ChunkManager;

abstract class AbstractLandscapePass implements LandscapePass{

    public function analyze(LandscapeAnalysisContext $context): void{}

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{}
}