<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use RuntimeException;
use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Geology\RockType;
use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Simulation\WaterTransfer;

final class WaterExtractionRule{
/* 	Этот класс самостоятельно не удаляет свободную воду из исходного сектора. 
	Он сбрасывает водонасыщенность пород и при определённых условиях создаёт EMPTY. 
	Непосредственное удаление воды должно обеспечиваться другим участком механизма перемещения. */
	private float $strongRockThreshold;

	public function __construct(float $strongRockThreshold=0.75){
		$this->strongRockThreshold=$strongRockThreshold;
	}

	public function apply(MassCell $source,WaterTransfer $transfer): bool{
		if($transfer->isEmpty()){
			return false;
		}

		$layers=$source->getLayers();

		foreach($layers as $layer){
			if(!$layer instanceof RockLayer){
				continue;
			}

			// При удалении свободной воды насыщенная порода
			// возвращается в обычное состояние.
			if($layer->isWaterBearing()){
				$layer->setWaterContent(0.0);
			}
		}

		$waterBottom=$transfer->getBottom();
		$waterTop=$transfer->getTop();

		// Ищем материал непосредственно над водой
		// в снимке до удаления воды.
		$upperLayer=null;
		$height=0.0;

		foreach($transfer->getSourceLayers() as $layer){
			if(!$layer instanceof RockLayer){
				continue;
			}

			$nextHeight=$height+$layer->getTotalMass();

			if($waterTop>=$height && $waterTop<$nextHeight){
				$upperLayer=$layer;
				break;
			}

			$height=$nextHeight;
		}

		// Если вода находилась под прочной породой,
		// занимаемый ею объём превращается в EMPTY.
		if(
			$upperLayer instanceof RockLayer &&
			$upperLayer->isSolid() &&
			!$upperLayer->isWater() &&
			!$upperLayer->isEmpty() &&
			$upperLayer->getWeightedProperty(
				static fn(RockType $rock):float=>$rock->getStrength()
			)>$this->strongRockThreshold
		){
			$emptyRock=$source->getEmptyRock();

			if($emptyRock!==null){
				$empty=RockLayer::single($emptyRock,$transfer->getAmount());
				$layers=$this->insertLayerAtHeight($layers,$empty,$waterBottom);
			}
		}

		$source->setLayers($layers);
		$source->getFormationState()->addRedistribution();

		return true;
	}

	/**
	 * @param RockLayer[] $layers
	 * @return RockLayer[]
	 */
	private function insertLayerAtHeight(array $layers,RockLayer $insert,float $height): array{
		$result=[];
		$current=0.0;
		$inserted=false;

		foreach($layers as $layer){
			if(!$layer instanceof RockLayer){
				continue;
			}

			$layerMass=$layer->getTotalMass();
			$next=$current+$layerMass;

			if(!$inserted && $height<=$next){
				$offset=$height-$current;

				if($offset<=0.0){
					$result[]=$insert;
					$result[]=$layer;
				}elseif($offset>=$layerMass){
					$result[]=$layer;
					$result[]=$insert;
				}else{
					$lower=$this->copyLayer($layer,$offset);
					$upper=$this->copyLayer($layer,$layerMass-$offset);

					$result[]=$lower;
					$result[]=$insert;
					$result[]=$upper;
				}

				$inserted=true;
			}else{
				$result[]=$layer;
			}

			$current=$next;
		}

		if(!$inserted){
			$result[]=$insert;
		}

		return $result;
	}

	private function copyLayer(RockLayer $source,float $amount): RockLayer{
		$copy=$source->copy();

		if($amount<=0.0 || $amount>$copy->getTotalMass()){
			throw new RuntimeException("Invalid layer portion mass.");
		}

		$portion=$copy->extractPortion($amount);

		if($portion===null){
			throw new RuntimeException("Unable to extract layer portion.");
		}

		return $portion;
	}
}