<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

final class StructuralAnalysisResult{
    public function __construct(
        public readonly int $sectorX,
        public readonly int $sectorZ,
        public readonly int $layerIndex,
        public readonly int $fragmentCount,
        public readonly float $minX,
        public readonly float $maxX,
        public readonly float $minY,
        public readonly float $maxY,
        public readonly float $minZ,
        public readonly float $maxZ,
        public readonly float $volume,
        public readonly float $contactArea,
        public readonly float $supportRatio,
        public readonly float $unsupportedRatio,
        public readonly float $averageTilt,
        public readonly float $maxTilt,
        public readonly float $layerAmount,
        public readonly float $overburdenMass,
        public readonly float $centerX,
        public readonly float $centerY,
        public readonly float $centerZ,
        public readonly float $strength,
        public readonly float $hardness,
        public readonly float $brittleness,
        public readonly float $cohesion,
        public readonly string $cohesionMode,
        public readonly array $selectedRocks
    ){}
}
