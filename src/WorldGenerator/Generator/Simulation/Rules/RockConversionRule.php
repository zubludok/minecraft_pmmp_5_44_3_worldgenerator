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
		$layers=$cell->getLayers();

		// Сохраняем исходный состав слоёв для проверки контактов.
		$originalLayers=[];
		foreach($layers as $layer){
			$originalLayers[]=$layer->copy();
		}

		foreach($layers as $index=>$layer){
			if(!$layer instanceof RockLayer)continue;
			if(!$layer->isSolid() || $layer->isEmpty() || $layer->isWater())continue;

			// Масса всего преобразуемого слоя.
			$sourceLayerMass=0.0;
			foreach($layer->getComponents() as $component){
				$sourceLayerMass+=$component->getMass();
			}

			if($sourceLayerMass<=0.000001)continue;

			// Новые компоненты не преобразуются повторно за этот проход.
			$components=$layer->getComponents();

			foreach($components as $component){
				$sourceId=$component->getRock()->getId();
				$mass=$component->getMass();

				if($mass<=0.000001)continue;

				foreach($rules as $rule){
					if(($rule["from"]??null)!==$sourceId)continue;

					$type=$rule["type"]??"direct";
					if($type!=="direct" && $type!=="complex")continue;

					// Проверяем условия самого слоя.
					if(!$this->checkConditions($layer,$rule["conditions"]??[])){
						continue;
					}

					// Проверяем соседние слои для комплексного правила.
					if($type==="complex"){
						if(!$this->checkNeighbourConditions(
							$originalLayers,
							$index,
							$sourceLayerMass,
							$rule["neighbours"]??[]
						)){
							continue;
						}
					}

					$target=$cell->getRock($rule["to"]??"");
					if(!$target instanceof RockType)break;

					$removed=$layer->removeComponentMass($sourceId,$mass);
					if($removed<=0.0)break;

					$layer->addComponent($target,$removed);
					$changed=true;

					// Для одного компонента применяется первое подходящее правило.
					break;
				}
			}
		}

		return $changed;
	}

	/**
	 * Проверяет соседние слои.
	 *
	 * above — слой сверху.
	 * below — слой снизу.
	 * both — оба слоя одновременно.
	 */
	private function checkNeighbourConditions(
		array $layers,
		int $index,
		float $sourceLayerMass,
		array $neighbours
	): bool{
		$mode=$neighbours["mode"]??null;

		$indices=match($mode){
			"above"=>[$index+1],
			"below"=>[$index-1],
			"both"=>[$index-1,$index+1],
			default=>[]
		};

		if($indices===[])return false;

		foreach($indices as $neighbourIndex){
			if(!isset($layers[$neighbourIndex]))return false;

			$neighbour=$layers[$neighbourIndex];

			if(!$neighbour->isSolid() || $neighbour->isEmpty() || $neighbour->isWater()){
				return false;
			}

			// Проверяем содержание пород относительно массы преобразуемого слоя.
			foreach($neighbours["composition"]??[] as $rockId=>$minimumShare){
				// Если процент не задан или некорректен, условие считается выполненным.
				if(!is_numeric($minimumShare))continue;

				$minimumShare=(float)$minimumShare;

				// Получаем массу искомой породы в соседнем слое.
				$rockMass=$neighbour->getComponentMass((string)$rockId);

				// Сравниваем с массой преобразуемого слоя.
				$share=$sourceLayerMass>0.0?$rockMass/$sourceLayerMass:0.0;

				if($share<$minimumShare){
					return false;
				}
			}

			// Проверяем физические параметры соседнего слоя.
			if(!$this->checkConditions($neighbour,$neighbours["conditions"]??[])){
				return false;
			}
		}

		return true;
	}

	/**
	 * Проверяет физические параметры слоя.
	 */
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