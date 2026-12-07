<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class MaterialSeparationRule implements RockTransformationProcess{
	/* Задача: Изменяет фракционный состав рыхлого материала в зависимости от связности. */
    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;

            $cohesion=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            );

            if($cohesion>=0.5)continue;

            $fraction=$layer->getFraction();
            if($fraction<=0.05 || $fraction>=0.95)continue;

            $separation=(0.5-$cohesion)*0.1;
            $layer->setFraction(max(0.0,$fraction-$separation));
            $changed=true;
        }

        return $changed;
    }
}