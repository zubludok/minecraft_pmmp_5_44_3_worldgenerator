<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class CavePlacementPass extends AbstractLandscapePass{

    public function getName(): string{
        return "cave_placement";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        // TODO: Размещение пещер и подземных сетей.
    }
}