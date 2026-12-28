<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Formation\FormationEvent;
use WorldGenerator\Generator\Formation\FormationSnapshot;
use WorldGenerator\Generator\Simulation\Rules\WaterExtractionRule;
use WorldGenerator\Generator\Simulation\Rules\CellFinalizationRule;
use WorldGenerator\Generator\Simulation\Rules\RockTransformationRule;
use WorldGenerator\Generator\Simulation\Rules\CompactionRule;
use WorldGenerator\Generator\Simulation\Rules\FractureRule;
use WorldGenerator\Generator\Simulation\Rules\MaterialSeparationRule;
use WorldGenerator\Generator\Simulation\Rules\MixingRule;
use WorldGenerator\Generator\Simulation\Rules\CementationRule;
use WorldGenerator\Generator\Simulation\Rules\WaterRule;
use WorldGenerator\Generator\Simulation\Rules\LayeringRule;
use WorldGenerator\Generator\Simulation\Rules\RockConversionRule;
use WorldGenerator\Generator\Simulation\Rules\VerticalDiffusionRule;
use WorldGenerator\Generator\Simulation\Rules\WaterPlacementRule;

final class GeologicalEngine{
	private WaterExtractionRule $waterExtractionRule;
	private RockTransformationRule $rockTransformationRule;
	private CellFinalizationRule $cellFinalizationRule;
	private WaterPlacementRule $waterPlacementRule;
	
	public function __construct(){
		$this->waterExtractionRule=new WaterExtractionRule();

		$this->rockTransformationRule=new RockTransformationRule([
			new WaterRule(),
			new FractureRule(),
			new MaterialSeparationRule(),
			new CementationRule(),
			new LayeringRule(),
			// new MixingRule(), пока не используется.
			new VerticalDiffusionRule(),
			new RockConversionRule()
		]);

		$this->cellFinalizationRule=new CellFinalizationRule();
		$this->waterPlacementRule=new WaterPlacementRule();
	}

	/**
	 * Выполняет полный цикл геологического преобразования.
	 *
	 * Фазы:
	 * 1. Извлечение массы из всех источников.
	 * 2. Размещение массы во всех целях.
	 * 3. Применение геологических процессов.
	 * 4. Нормализация затронутых клеток.
	 * 5. Запись результатов формирования.
	 *
	 * @param array $transfers
	 * @param array $affected
	 */
	public function process(
		array $transfers,
		array $affected,
		MovementVector $movement,
		int $step,
		int $cycle=0
	): void{
		// Фаза 1: сначала фиксируем исходное положение воды,
		// затем извлекаем точное количество твёрдой массы и саму воду.
		foreach($transfers as &$transfer){
			$waterTransfer=WaterTransfer::create($transfer["source"]->getLayers());

			// Извлекаем заданное количество, не округляя до целого слоя.
			$solidLayers=$transfer["source"]->extractSolidMass($transfer["amount"]);
			$direction=match($movement->getX().":".$movement->getZ()){
				"-1:-1"=>1,
				"0:-1"=>2,
				"1:-1"=>3,
				"1:0"=>4,
				"1:1"=>5,
				"0:1"=>6,
				"-1:1"=>7,
				"-1:0"=>8,
				default=>0
			};
			if($direction!==0){
				foreach($solidLayers as $layer){
					$layer->recordMovementDirection($step,$cycle,$direction);
				}
			}
			$waterLayers=$transfer["source"]->extractWater();

			if(!$waterTransfer->isEmpty()){
				$this->waterExtractionRule->apply($transfer["source"],$waterTransfer);
			}

			$actualAmount=0.0;
			foreach($solidLayers as $layer){
				$actualAmount+=$layer->getSolidMass();
			}

			$transfer["solidLayers"]=$solidLayers;
			$transfer["waterTransfer"]=$waterTransfer;
			$transfer["waterLayers"]=$waterLayers;
			$transfer["actualAmount"]=$actualAmount;

			$affected[$transfer["sourceKey"]]["amount"]+=$actualAmount;
			$affected[$transfer["targetKey"]]["amount"]+=$actualAmount;
		}
		unset($transfer);

		// Фаза 2: размещаем всю извлечённую массу.
		foreach($transfers as $transfer){
			$source=$transfer["source"];
			$target=$transfer["target"];

			if($transfer["solidLayers"]!==[]){
				foreach($transfer["solidLayers"] as $layer){
					$layer->addStress(1.0);
				}
				$target->addSolidMass($transfer["solidLayers"]);
			}

			if(!$transfer["waterTransfer"]->isEmpty()){
				$this->waterPlacementRule->apply(
					$target,
					$transfer["waterTransfer"]
				);
			}
			$source->transferStructuresTo($target);
		}

		// Фаза 3: удаляем повторяющиеся ссылки на одни и те же клетки.
		$uniqueAffected=[];
		$processedCells=[];
		foreach($affected as $data){
			$cell=$data["cell"];
			$cellId=spl_object_id($cell);
			if(isset($processedCells[$cellId])){
				$uniqueAffected[$processedCells[$cellId]]["amount"]+=$data["amount"];
				continue;
			}
			$processedCells[$cellId]=count($uniqueAffected);
			$uniqueAffected[]=$data;
		}

		// Фаза 4: геологические процессы — строго один раз на клетку.
		foreach($uniqueAffected as $data){
			$this->calculateCompression($data["cell"]);
		}

		foreach($uniqueAffected as $data){
			$this->rockTransformationRule->apply($data["cell"]);
		}

		// Фаза 5: нормализуем каждую клетку один раз.
		foreach($uniqueAffected as $data){
			$this->cellFinalizationRule->apply($data["cell"]);
		}

		// Фаза 6: записываем результаты формирования.
		foreach($uniqueAffected as $data){
			$cell=$data["cell"];
			$amount=$data["amount"];
			$cell->getFormationState()->addStress(1.0);
			if($amount<=0.0){
				continue;
			}
			$after=FormationSnapshot::fromCell($cell);
			$cell->recordMovement($movement);
			$cell->recordForceMovement(1,$step,$movement);
			$cell->getFormationState()->addRedistribution();
			$event=new FormationEvent(
				$step,
				FormationEvent::REDISTRIBUTION,
				[],
				$cell->getX(),
				$cell->getZ(),
				0,
				$movement->getX(),
				$movement->getZ(),
				(int)round($amount),
				$data["before"],
				$after,
				0
			);
			$cell->addFormationEvent($event);
		}
	}
	
	private function calculateCompression(\WorldGenerator\Generator\Mass\MassCell $cell): void{
		$layers=$cell->getLayers();
		$count=count($layers);
		foreach($layers as $index=>$layer){
			if(!$layer instanceof \WorldGenerator\Generator\Geology\RockLayer)continue;
			$layer->setCompression(0.0);
			if(!$layer->isSolid() || $layer->isEmpty())continue;
			$strength=$layer->getWeightedProperty(static fn($rock):float=>$rock->getStrength());
			if($strength<=0.0)continue;
			$amountAbove=0.0;
			$hasEmptyAbove=false;
			for($i=$index+1;$i<$count;$i++){
				$above=$layers[$i];
				if($above->isEmpty()){
					$hasEmptyAbove=true;
					continue;
				}
				$amountAbove+=$above->getTotalMass();
			}
			if($amountAbove<=0.0)continue;
			// Пустота над слоем ослабляет передачу давления вдвое.
			$attenuation=$hasEmptyAbove?0.5:1.0;
			$compression=$amountAbove*$strength*$attenuation;
			$layer->setCompression(max(0.01,round($compression,2)));
		}
	}
}