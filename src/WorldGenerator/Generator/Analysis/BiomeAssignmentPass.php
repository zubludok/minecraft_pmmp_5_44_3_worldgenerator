<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class BiomeAssignmentPass extends AbstractLandscapePass{

    public function getName(): string{return "biome_assignment";}
}