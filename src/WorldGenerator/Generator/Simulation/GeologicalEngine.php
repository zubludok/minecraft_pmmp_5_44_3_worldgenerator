<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use WorldGenerator\Generator\Mass\MassMap;
use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Formation\FormationEvent;
use WorldGenerator\Generator\Formation\FormationSnapshot;
use WorldGenerator\Generator\Simulation\Rules\WaterExtractionRule;
use WorldGenerator\Generator\Simulation\Rules\CellFinalizationRule;
use WorldGenerator\Generator\Simulation\Rules\RockTransformationRule;
use WorldGenerator\Generator\Simulation\Rules\FractureRule;
use WorldGenerator\Generator\Simulation\Rules\MaterialSeparationRule;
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
			new VerticalDiffusionRule(),
			new RockConversionRule()
		]);

		$this->cellFinalizationRule=new CellFinalizationRule();
		$this->waterPlacementRule=new WaterPlacementRule();
	}

	/* Выполняет полный цикл геологического преобразования.
	 * 1. Сброс компрессии всей карты.
	 * 2. Геологические преобразования всей карты.
	 * 3. Первый полный расчёт компрессии.
	 * 4. Перенос массы.
	 * 5. Нормализация всей карты.
	 * 6. Второй полный расчёт компрессии.
	 * 7. Запись событий перемещения.
	 * @param array $transfers
	 * @param array $affected */
	public function process(
		MassMap $map,
		array $transfers,
		array $affected,
		MovementVector $movement,
		int $step,
		int $cycle=0
	): void{
		// Фаза 1: сбрасываем компрессию на всей карте.
		foreach($map->getAllCells() as $cell){
			foreach($cell->getLayers() as $layer){
				if($layer instanceof RockLayer){
					$layer->setCompression(0.0);
				}
			}
		}

		// Фаза 2: рассчитываем компрессию до преобразований.
		// Правила должны получать актуальные значения давления.
		$this->recalculateCompression($map);

		// Фаза 3: выполняем геологические преобразования
		// для каждой клетки карты.
		foreach($map->getAllCells() as $cell){
			$this->rockTransformationRule->apply($cell);
		}

		// Повторно рассчитываем компрессию после преобразований.
		$this->recalculateCompression($map);

		// Фаза 4: извлекаем массу из всех источников.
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

		foreach($transfers as &$transfer){
			$source=$transfer["source"];
			$waterTransfer=WaterTransfer::create($source->getLayers());

			$solidLayers=$source->extractSolidMass($transfer["amount"]);

			if($direction!==0){
				foreach($solidLayers as $layer){
					$layer->recordMovementDirection($step,$cycle,$direction);
				}
			}

			$waterLayers=$source->extractWater();

			if(!$waterTransfer->isEmpty()){
				$this->waterExtractionRule->apply($source,$waterTransfer);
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

		// Фаза 5: размещаем извлечённую массу в целевых клетках.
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

		// Фаза 6: нормализуем все клетки карты.
		foreach($map->getAllCells() as $cell){
			$this->cellFinalizationRule->apply($cell);
		}

		// Фаза 7: второй полный расчёт компрессии
		// с учётом уже перенесённой массы.
		$this->recalculateCompression($map);

		// Фаза 8: убираем повторяющиеся ссылки на клетки
		// и записываем события только для затронутых клеток.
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

	/* Полностью пересчитывает компрессию каждой клетки карты.
	 * Значения не накапливаются — каждый слой получает новое значение. */
	private function recalculateCompression(MassMap $map): void{
		foreach($map->getAllCells() as $cell){
			$this->calculateCompression($cell);
		}
	}

	private function calculateCompression(MassCell $cell): void{
		$layers=$cell->getLayers();
		$count=count($layers);

		foreach($layers as $index=>$layer){
			if(!$layer instanceof RockLayer)continue;

			$layer->setCompression(0.0);

			if(!$layer->isSolid() || $layer->isEmpty())continue;

			$strength=$layer->getWeightedProperty(
				static fn($rock):float=>$rock->getStrength()
			);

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