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
		$registry=$cell->getRockRegistry();

		// Сохраняем исходный состав слоёв для проверки контактов.
		$originalLayers=[];
		foreach($layers as $layer){
			$originalLayers[]=$layer->copy();
		}

		foreach($layers as $index=>$layer){
			if(!$layer instanceof RockLayer)continue;
			if(!$layer->isSolid()||$layer->isEmpty()||$layer->isWater())continue;

			$components=$layer->getComponents();

			foreach($components as $component){
				$sourceRock=$component->getRock();
				$sourceId=$sourceRock->getId();
				$mass=$component->getMass();

				if($mass<=0.000001)continue;

				foreach($rules as $rule){
					$source=(string)($rule["from"]??"");

					if(!$this->matchesSource($sourceRock,$source)){
						continue;
					}

					$type=$rule["type"]??"direct";
					if($type!=="direct"&&$type!=="complex")continue;

					if(!$this->checkConditions(
						$cell,
						$layer,
						$rule["conditions"]??[]
					)){
						continue;
					}

					if($type==="complex"&&!$this->checkNeighbourConditions(
						$originalLayers,
						$index,
						$rule["neighbours"]??[]
					)){
						continue;
					}

					$targetId=(string)($rule["to"]??"");

					if($targetId===""||!$registry->has($targetId)){
						continue;
					}

					$target=$registry->get($targetId);

					if(!$target instanceof RockType){
						continue;
					}

					$removed=$layer->removeComponentMass($sourceId,$mass);

					if($removed<=0.000001)break;

					$layer->addComponent($target,$removed);
					$changed=true;

					// Для одного исходного компонента
					// применяется только первое подходящее правило.
					break;
				}
			}
		}

		return $changed;
	}

	/**
	 * Совпадение по точному ID или категории.
	 */
	private function matchesSource(
		RockType $rock,
		string $source
	): bool{
		if($source==="")return false;

		return $rock->getId()===$source
			||$rock->getCategory()===$source;
	}

	/**
	 * Проверяет соседние слои по заданному режиму.
	 *
	 * above — проверяется слой сверху.
	 * below — проверяется слой снизу.
	 * both — обе стороны должны совпасть.
	 * bothor — достаточно совпадения любой стороны.
	 */
	private function checkNeighbourConditions(
		array $layers,
		int $index,
		array $neighbours
	): bool{
		$mode=$neighbours["mode"]??null;

		$aboveMaterials=$neighbours["above"]??[];
		$belowMaterials=$neighbours["below"]??[];

		// Поддержка старого формата для above и below.
		if(!isset($neighbours["above"],$neighbours["below"])
			&&isset($neighbours["composition"])
			&&is_array($neighbours["composition"])){
			if($mode==="above"){
				$aboveMaterials=$neighbours["composition"];
			}elseif($mode==="below"){
				$belowMaterials=$neighbours["composition"];
			}
		}

		$aboveMatches=$this->checkNeighbourSide(
			$layers,
			$index+1,
			$aboveMaterials,
			$neighbours["conditions"]??[]
		);

		$belowMatches=$this->checkNeighbourSide(
			$layers,
			$index-1,
			$belowMaterials,
			$neighbours["conditions"]??[]
		);

		return match($mode){
			"above"=>$aboveMatches,
			"below"=>$belowMatches,
			"both"=>$aboveMatches&&$belowMatches,
			"bothor"=>$aboveMatches||$belowMatches,
			default=>false
		};
	}

	/**
	 * Проверяет одну сторону от текущего слоя.
	 *
	 * Внутри списка материалов действует OR:
	 * достаточно одного совпавшего материала.
	 */
	private function checkNeighbourSide(
		array $layers,
		int $neighbourIndex,
		array $materials,
		array $conditions=[]
	): bool{
		if(!isset($layers[$neighbourIndex]))return false;

		$layer=$layers[$neighbourIndex];

		if(!$layer instanceof RockLayer)return false;
		if($layer->isEmpty())return false;

		// Чистая вода также считается допустимым соседним слоем.
		if(!$layer->isSolid()&&!$layer->isWater())return false;

		if($materials===[])return false;

		$matched=false;

		foreach($materials as $rockId=>$minimumShare){
			if(!is_numeric($minimumShare))continue;

			$minimumShare=(float)$minimumShare;
			if($minimumShare<0.0)continue;

			$share=$this->getMaterialShare($layer,(string)$rockId);

			if($share+0.000001>=$minimumShare){
				$matched=true;
				break;
			}
		}

		if(!$matched)return false;

		// Дополнительные физические условия соседнего слоя.
		if($conditions!==[]&&!$this->checkConditions(
			null,
			$layer,
			$conditions
		)){
			return false;
		}

		return true;
	}

	/**
	 * Возвращает долю материала в слое.
	 *
	 * Поддерживает как точные ID, так и категории.
	 * Если категория совпадает у нескольких компонентов,
	 * их массы суммируются.
	 */
	private function getMaterialShare(
		RockLayer $layer,
		string $material
	): float{
		if($material==="")return 0.0;

		$totalMass=$layer->getTotalMass();
		if($totalMass<=0.0)return 0.0;

		$matchedMass=0.0;

		foreach($layer->getComponents() as $component){
			$rock=$component->getRock();

			if($rock->getId()===$material
				||$rock->getCategory()===$material){
				$matchedMass+=$component->getMass();
			}
		}

		return $matchedMass/$totalMass;
	}

	/**
	 * Проверяет физические параметры слоя.
	 * Напряжение берётся из состояния клетки.
	 */
	private function checkConditions(
		?MassCell $cell,
		RockLayer $layer,
		array $conditions
	): bool{
		$values=[
			"compression"=>$layer->getCompression(),
			"stress"=>$cell?->getFormationState()->getStress()??0.0,
			"fraction"=>$layer->getFraction(),
			"waterImpact"=>$layer->getWaterImpact(),
			"waterContent"=>$layer->getWaterContent()
		];

		foreach($conditions as $property=>$limits){
			if(!isset($values[$property]))return false;
			if(!is_array($limits))return false;

			$value=$values[$property];

			if(isset($limits["min"])&&$value<(float)$limits["min"]){
				return false;
			}

			if(isset($limits["max"])&&$value>(float)$limits["max"]){
				return false;
			}
		}

		return true;
	}
}