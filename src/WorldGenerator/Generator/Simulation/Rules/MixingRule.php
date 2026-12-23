<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class MixingRule implements RockTransformationProcess{
	/* Задача: объединяет разнесённые слои одинаковой рыхлой породы внутри клетки. */
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $changed=false;

        for($i=0;$i<count($layers)-1;$i++){
            $a=$layers[$i];
            $b=$layers[$i+1];

            if(!$a instanceof RockLayer || !$b instanceof RockLayer)continue;
            if(!$a->isSolid() || !$b->isSolid())continue;
            if($a->isEmpty() || $b->isEmpty() || $a->isWater() || $b->isWater())continue;

            $cohesionA=$a->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            );
            $cohesionB=$b->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            );

            if($cohesionA>=0.5 || $cohesionB>=0.5)continue;

            $a->mergeFrom($b);
            $b=new RockLayer([]);
            $layers[$i+1]=$b;
            $changed=true;
        }

        if($changed)$cell->setLayers($layers);
        return $changed;
    }
}