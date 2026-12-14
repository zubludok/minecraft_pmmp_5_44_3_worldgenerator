<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CementationRule implements RockTransformationProcess{
/*	Задача: постепенно уменьшает фракцию материала
    под воздействием давления и способности к уплотнению. 
    Скорость цементации: Delta fraction = 0.01 * floor(compression * compressibility)
    Используется средневзвешенная compressibility компонентов слоя.
    Нижний предел fraction остаётся 0.1.
    При недостаточном давлении цементация не происходит. */
    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;
            $compressibility=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getCompressibility()
            );
            $fraction=$layer->getFraction();
            if($compressibility<=0.0 || $fraction<=0.1)continue;
            $compression=$layer->getCompression();
            $steps=(int)floor($compression*$compressibility);
            if($steps<=0)continue;
            $decrease=$steps*0.01;
            $layer->setFraction(max(0.1,$fraction-$decrease));
            $changed=true;
        }
        return $changed;
    }
}