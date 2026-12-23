<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class FormationHistoryPass extends AbstractLandscapePass{

    public function getName(): string{return "formation_history";}
}