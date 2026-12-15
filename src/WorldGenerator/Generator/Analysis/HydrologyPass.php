<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class HydrologyPass extends AbstractLandscapePass{

    public const NORMAL_CYCLES=6;

    public function getName(): string{return "hydrology";}

    public function getCurvatureFactor(int $cycles): float{
        return max(0.0,$cycles)/self::NORMAL_CYCLES;
    }
}