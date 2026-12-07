<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CementationRule implements RockTransformationProcess{
	/* Задача: постепенно уменьшает фракцию рыхлого материала при цементации. */
    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;

            $cohesion=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            );

            if($cohesion<=0.0 || $layer->getCompression()<0.7)continue;

            $fraction=$layer->getFraction();
            if($fraction<=0.1)continue;

            $layer->setFraction(max(0.0,$fraction-0.01));
            $changed=true;
        }

        return $changed;
    }
}