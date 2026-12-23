<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CompactionRule implements RockTransformationProcess{/
	// Пока не испльзуется, расчёт давления происходит в конце каждого force фактически.
    private float $pressureScale=0.01;
    private float $baseRate=10.0;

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
			$amountAbove=0.0;
			for($i=$index+1;$i<count($layers);$i++){
				$amountAbove+=$layers[$i]->getTotalMass();
			}

			$before=$layer->getCompression();
			$layer->addCompression($amountAbove);

			if($layer->getCompression()!==$before)$changed=true;
        }

        return $changed;
    }
}