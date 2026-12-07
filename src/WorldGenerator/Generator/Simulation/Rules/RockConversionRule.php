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

			foreach($rules as $rule){
				$sourceId=$rule["from"];
				$targetId=$rule["to"];

				$mass=$layer->getComponentMass($sourceId);
				if($mass<=0.000001)continue;

				$target=$cell->getRock($targetId);
				if(!$target instanceof RockType)continue;

				if(!$this->checkConditions($layer,$rule["conditions"]))continue;

				$removed=$layer->removeComponentMass($sourceId,$mass);
				if($removed<=0.0)continue;

				$layer->addComponent($target,$removed);
				$changed=true;

				// За один проход — не более одного превращения слоя.
				break;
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