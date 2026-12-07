<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class LayeringRule implements RockTransformationProcess{
	/* Задача: Объединяет соседние слои одинаковой породы, сохраняя усреднённые физические параметры. */
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $changed=false;

        for($i=0;$i<count($layers)-1;$i++){
            $a=$layers[$i];
            $b=$layers[$i+1];

            if(!$a instanceof RockLayer || !$b instanceof RockLayer)continue;
            if($a->isEmpty() || $b->isEmpty() || $a->isWater() || $b->isWater())continue;

            if(!$a->hasSameComposition($b))continue;

            $a->mergeFrom($b);
            $layers[$i+1]=new RockLayer([]);
            $changed=true;
        }

        if($changed)$cell->setLayers($layers);
        return $changed;
    }
}