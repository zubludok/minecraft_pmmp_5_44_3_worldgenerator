<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class SurfaceCorrectionPass extends AbstractLandscapePass{

    public function getName(): string{
        return "surface_correction";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        // TODO: Финальная корректировка поверхности.
    }
}