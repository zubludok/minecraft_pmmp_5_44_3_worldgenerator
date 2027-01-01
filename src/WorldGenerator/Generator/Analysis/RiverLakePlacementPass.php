<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class RiverLakePlacementPass extends AbstractLandscapePass{

    public function getName(): string{
        return "river_lake_placement";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        // TODO: Размещение рек и озёр.
    }
}