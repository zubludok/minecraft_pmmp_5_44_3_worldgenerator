<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CompactionRule implements RockTransformationProcess{
	/* Задача: увеличивает уплотнение материала под нагрузкой с учётом сжимаемости породы. */
    public function apply(MassCell $cell): bool{
        $changed=false;
        $layers=$cell->getLayers();

        foreach($layers as $index=>$layer){
            if(!$layer instanceof RockLayer || $layer->isEmpty() || !$layer->isSolid())continue;

            $compressibility=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getCompressibility()
            );

            if($compressibility<=0.0)continue;

            // Давление от вышележащих слоёв.
            $pressure=0.0;
            for($i=$index+1;$i<count($layers);$i++){
                $pressure+=$layers[$i]->getWeight();
            }

            $pressureFactor=min(1.0,$pressure/100.0);
            $compression=$pressureFactor*$compressibility*0.05;

            $before=$layer->getCompression();
            $layer->addCompression($compression);

            if($layer->getCompression()!==$before)$changed=true;
        }

        return $changed;
    }
}