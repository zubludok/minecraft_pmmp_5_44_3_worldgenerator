<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class WaterRule implements RockTransformationProcess{
	/* Задача: вода воздействует на нижележащий материал, увеличивает водное воздействие и содержание воды. */
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $changed=false;

        foreach($layers as $index=>$water){
            if(!$water instanceof RockLayer || $water->getWaterMass()<=0.0)continue;

            $target=$layers[$index-1]??null;
            if(!$target instanceof RockLayer || !$target->isSolid())continue;

            $hardness=$target->getWeightedProperty(
                static fn($rock):float=>$rock->getHardness()
            );
            $cohesion=$target->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            );

            $impact=min(1.0,$water->getWaterMass()*(1.0-$hardness)*0.01);
            if($impact<=0.0)continue;

            $target->addWaterImpact($impact);

            if($cohesion<0.5){
                $target->addWaterContent($water->getWaterMass()*0.01);
            }

            $changed=true;
        }

        return $changed;
    }
}