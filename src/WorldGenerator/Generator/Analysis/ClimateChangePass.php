<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class ClimateChangePass extends AbstractLandscapePass{

    public function getName(): string{return "climate_change";}
}