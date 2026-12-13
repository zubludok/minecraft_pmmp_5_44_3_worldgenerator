<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CementationRule implements RockTransformationProcess{
/*	Задача: постепенно уменьшает фракцию материала под воздействием давления и твёрдости. */
/*	скорость цементации рассчитывается по формуле:
	Delta fraction=0.01\cdot\lfloor compression\cdot hardness\rfloor
	Используется средневзвешенная hardness компонентов слоя. Нижний предел fraction остаётся 0.1 
	При недостаточном давлении цементация не происходит. 
	ИСПРАВИТЬ НА compressibility*/
    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;

            $hardness=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getHardness()
            );

            $fraction=$layer->getFraction();
            if($hardness<=0.0 || $fraction<=0.1)continue;

            $compression=$layer->getCompression();
            $steps=(int)floor($compression*$hardness);

            if($steps<=0)continue;

            $decrease=$steps*0.01;
            $layer->setFraction(max(0.1,$fraction-$decrease));
            $changed=true;
        }

        return $changed;
    }
}