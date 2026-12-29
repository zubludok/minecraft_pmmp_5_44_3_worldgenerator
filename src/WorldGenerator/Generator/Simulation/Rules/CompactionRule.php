<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class CompactionRule implements RockTransformationProcess{

	private const EMPTY_ATTENUATION=0.9;

	/* Пересчитывает компрессию сверху вниз.
	 * Индекс верхнего слоя больше индекса нижнего.
	 * Каждый непустой слой добавляет свою массу к нагрузке.
	 * Пустой слой ослабляет передаваемую нагрузку на 10%. */
	public function apply(MassCell $cell): bool{
		$layers=$cell->getLayers();
		$loadAbove=0.0;
		$changed=false;
		for($index=count($layers)-1;$index>=0;$index--){
			$layer=$layers[$index];
			if(!$layer instanceof RockLayer)continue;
			$before=$layer->getCompression();
			// Пустота не создаёт нагрузку и ослабляет её передачу.
			if($layer->isEmpty()){
				$layer->setCompression(0.0);
				$loadAbove*=self::EMPTY_ATTENUATION;
				if($before!==0.0)$changed=true;
				continue;
			}
			// Компрессию получает любой непустой слой,
			// включая воду и водонасыщенные слои.
			$strength=$layer->getWeightedProperty(static fn($rock):float=>$rock->getStrength());
			$compression=$loadAbove*$strength;
			$compression=$compression>0.0?max(0.01,round($compression,2)):0.0;
			$layer->setCompression($compression);
			if($before!==$compression)$changed=true;
			// Масса слоя передаёт нагрузку всем слоям ниже.
			$loadAbove+=$layer->getTotalMass();
		}
		return $changed;
	}
}