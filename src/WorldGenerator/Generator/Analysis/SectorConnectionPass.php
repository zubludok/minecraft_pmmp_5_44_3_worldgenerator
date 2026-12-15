<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class SectorConnectionPass extends AbstractLandscapePass{

    public function getName(): string{return "sector_connection";}
}