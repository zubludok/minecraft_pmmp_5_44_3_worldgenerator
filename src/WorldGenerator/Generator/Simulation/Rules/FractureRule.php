<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class FractureRule implements RockTransformationProcess{
    private float $fractureRate=0.05;
    private float $maxFracture=0.25;

    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;

            $strength=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getStrength()
            );

            $brittleness=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getBrittleness()
            );

            $stress=$layer->getStress();

            if($brittleness<=0.0 || $stress<=$strength)continue;

            $excess=$stress-$strength;

            // Относительное превышение прочности.
            $fracture=min(
                $this->maxFracture,
                ($excess/max(0.01,$strength))*$brittleness*$this->fractureRate
            );

            if($fracture<=0.0)continue;

            $layer->setFraction(
                $layer->getFraction()*(1.0-$fracture)
            );

            $layer->setStress(
                $stress*(1.0-$fracture)
            );

            $changed=true;
        }

        return $changed;
    }
}