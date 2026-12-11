<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Geology\RockType;
use WorldGenerator\Generator\Geology\RockTransformationCatalog;
use WorldGenerator\Generator\Mass\MassCell;

final class RockConversionRule implements RockTransformationProcess{

	public function apply(MassCell $cell): bool{
		$changed=false;
		$rules=RockTransformationCatalog::getRules();

		foreach($cell->getLayers() as $layer){
			if(!$layer instanceof RockLayer)continue;
			if(!$layer->isSolid() || $layer->isEmpty() || $layer->isWater())continue;
			// Условия преобразования общие для всего слоя.
			// Список компонентов фиксируем до начала преобразований,
			// чтобы новые породы не превращались повторно за этот проход.
			$components=$layer->getComponents();
			foreach($components as $component){
				$sourceId=$component->getRock()->getId();
				$mass=$component->getMass();
				if($mass<=0.000001)continue;
				foreach($rules as $rule){
					if($rule["from"]!==$sourceId)continue;
					if(!$this->checkConditions($layer,$rule["conditions"])){
						continue;
					}
					$target=$cell->getRock($rule["to"]);
					if(!$target instanceof RockType)break;
					$removed=$layer->removeComponentMass($sourceId,$mass);
					if($removed<=0.0)break;
					$layer->addComponent($target,$removed);
					$changed=true;
					// Для этого компонента достаточно одного правила.
					break;
				}
			}
		}
		return $changed;
	}

	private function checkConditions(RockLayer $layer,array $conditions): bool{
		$values=[
			"compression"=>$layer->getCompression(),
			"stress"=>$layer->getStress(),
			"fraction"=>$layer->getFraction(),
			"waterImpact"=>$layer->getWaterImpact(),
			"waterContent"=>$layer->getWaterContent()
		];
		foreach($conditions as $property=>$limits){
			if(!isset($values[$property]))return false;
			$value=$values[$property];
			if(isset($limits["min"]) && $value<(float)$limits["min"]){
				return false;
			}
			if(isset($limits["max"]) && $value>(float)$limits["max"]){
				return false;
			}
		}
		return true;
	}
}