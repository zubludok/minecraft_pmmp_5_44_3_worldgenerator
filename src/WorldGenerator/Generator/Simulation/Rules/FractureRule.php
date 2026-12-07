<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class FractureRule implements RockTransformationProcess{
/* 	Используется: нет.
	Задача: Разрушает материал при превышении прочности, 
	снижает размер фракции и снимает часть напряжения. */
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

            if($brittleness<=0.0 || $layer->getStress()<=$strength)continue;

            $excess=$layer->getStress()-$strength;
            $fracture=min(1.0,$excess*$brittleness);

            if($fracture<=0.0)continue;

            $layer->setFraction($layer->getFraction()*(1.0-$fracture));
            $layer->setStress($layer->getStress()*(1.0-$fracture));
            $changed=true;
        }

        return $changed;
    }
}