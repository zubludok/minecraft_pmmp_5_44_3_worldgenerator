<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class WaterErosionRule{
/* 	- Максимальное количество извлекаемого материала — 1.0.
	- Чем твёрже порода, тем меньше воздействие.
	- Водонасыщенные породы не разрушаются этим правилом.
	- Эрозия не переносит материал в соседний сектор.
	Фактически это локальное разрушение породы под действием воды с образованием отдельного слоя материала. */
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $changed=false;

        for($i=count($layers)-1;$i>0;$i--){
            $water=$layers[$i];
            $rock=$layers[$i-1];

            if(!$water instanceof RockLayer || $water->getWaterMass()<=0.0)continue;
            if(!$rock instanceof RockLayer || !$rock->isSolid())continue;
            if($rock->isWaterBearing())continue;

            $take=min(1.0,$rock->getSolidMass());
            $eroded=$rock->extractSolidMass($take);

            if($eroded===null)continue;

            $hardness=$eroded->getWeightedProperty(
                static fn($type):float=>$type->getHardness()
            );

            $impact=min(1.0,$water->getWaterMass()*(1.0-$hardness)*0.01);
            $eroded->addWaterImpact($impact);

            array_splice($layers,$i,0,[$eroded]);
            $changed=true;
        }

        if($changed)$cell->setLayers($layers);
        return $changed;
    }
}