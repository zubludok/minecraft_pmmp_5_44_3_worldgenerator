<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use Random\Engine\Mt19937;
use Random\Randomizer;

use WorldGenerator\Generator\Mass\MassMap;
use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Mass\Fragment;

use WorldGenerator\Generator\Objects\ObjectLayout;

use WorldGenerator\Generator\Movement\MovementVector;

use WorldGenerator\Generator\Simulation\WaterTransfer;
use WorldGenerator\Generator\Simulation\Rules\WaterExtractionRule;
use WorldGenerator\Generator\Simulation\Rules\WaterPlacementRule;
use WorldGenerator\Generator\Simulation\Rules\WaterSaturationRule;
use WorldGenerator\Generator\Simulation\Rules\WaterErosionRule;
use WorldGenerator\Generator\Simulation\Rules\CellFinalizationRule;

use WorldGenerator\Generator\Formation\VolcanoProcess;
use WorldGenerator\Generator\Formation\FormationSettings;

final class IslandSimulation{
    private MassMap $map;
    private int $seed;
	private bool $cycleCompleted=false;
    /** @var Fragment[] */
    private array $fragments=[];
    private int $fragmentIndex=0;
	/** @var array<int,bool> Острова, уже перемещённые вручную в текущем цикле */
	private array $manualMovedFragments=[];
    private float $minTransfer=15.0;
    private float $maxTransfer=30.0;
	
	private int $waterLevel;
	private FormationSettings $formationSettings;
	
	private WaterExtractionRule $waterExtractionRule;
	private WaterPlacementRule $waterPlacementRule;
	private WaterSaturationRule $waterSaturationRule;
	private WaterErosionRule $waterErosionRule;
	private CellFinalizationRule $cellFinalizationRule;

	public function __construct(
		MassMap $map,
		int $seed,
		int $waterLevel=0,
		?FormationSettings $formationSettings=null
	){
		$this->map=$map;
		$this->seed=$seed;
		$this->waterLevel=$waterLevel;
		$this->formationSettings=$formationSettings??new FormationSettings();

		$this->waterExtractionRule=new WaterExtractionRule();
		$this->waterPlacementRule=new WaterPlacementRule();
		$this->waterSaturationRule=new WaterSaturationRule();
		$this->waterErosionRule=new WaterErosionRule();
		$this->cellFinalizationRule=new CellFinalizationRule();
	}

	public function setFormationSettings(FormationSettings $settings): void{
		$this->formationSettings=$settings;
	}

    public function setMap(MassMap $map): void{$this->map=$map;}
    public function getMap(): MassMap{return $this->map;}

    /** @param Fragment[] $fragments */
	public function setFragments(array $fragments): void{
		$this->fragments=$fragments;
		$this->fragmentIndex=0;
		$this->manualMovedFragments=[];
		$total=0;
		echo "[Islands][INITIAL] ";
		foreach($this->fragments as $fragment){
			$size=$fragment->getSize();
			$total+=$size;
			echo "#".$fragment->getId()."=".$size." ";
		}
		echo "| total=".$total.PHP_EOL;
	}

    /** @return Fragment[] */
    public function getFragments(): array{return $this->fragments;}

	public function step(int $totalSteps): bool{
		$this->cycleCompleted=false;
		if($this->fragments===[]){
			return false;
		}
		$volcanoProcess=new VolcanoProcess($this->formationSettings);
		$volcanoProcess->apply(
			$this->map,
			$this->seed+$totalSteps+1000000,
			$this->waterLevel,
			true
		);
		$fragment=$this->fragments[$this->fragmentIndex];
		// Попытка хода засчитывается даже при отсутствии движения.
		$this->stepFragment($fragment, $totalSteps);
		++$this->fragmentIndex;
		if($this->fragmentIndex >= count($this->fragments)){
			$this->fragmentIndex=0;
			$this->cycleCompleted=true;
			$this->manualMovedFragments=[];
		}
		return true;
	}
		// Перемещает выбранный остров вручную, не меняя автоматическую очередь.
		public function stepManual(int $fragmentIndex,int $totalSteps,MovementVector $movement): bool{
			$this->cycleCompleted=false;
			if(!isset($this->fragments[$fragmentIndex])){
				return false;
			}
			$volcanoProcess=new VolcanoProcess($this->formationSettings);
			$volcanoProcess->apply(
				$this->map,
				$this->seed+$totalSteps+1000000,
				$this->waterLevel,
				true
			);
			$fragment=$this->fragments[$fragmentIndex];
			if(!$this->stepFragment($fragment,$totalSteps,$movement)){
				return false;
			}
			$this->manualMovedFragments[$fragmentIndex]=true;
			// Ручной цикл завершается, когда каждый остров получил хотя бы один ход.
			if(count($this->manualMovedFragments)>=count($this->fragments)){
				$this->cycleCompleted=true;
				$this->manualMovedFragments=[];
			}
			return true;
		}

    public function setFragmentDirections(): void{
        $centerX=intdiv($this->map->getSizeX(),2);
        $centerZ=intdiv($this->map->getSizeZ(),2);
        foreach($this->fragments as $fragment){
            $cells=$fragment->getCells();
            if($cells===[]){
                continue;
            }
            $sumX=0;
            $sumZ=0;
            foreach($cells as $cell){
				$sumX+=$cell->getX();
				$sumZ+=$cell->getZ();
			}
            $averageX=$sumX/count($cells);
            $averageZ=$sumZ/count($cells);
            $directionX=$averageX<=>$centerX;
            $directionZ=$averageZ<=>$centerZ;
            if($directionX===0 && $directionZ===0){
                $directionX=1;
            }
            $fragment->setDirection($directionX,$directionZ);
        }
    }

    private function stepFragment(Fragment $fragment,int $totalSteps,?MovementVector $manualMovement=null): bool{
        if($manualMovement!==null){
			$fragment->setDirection($manualMovement->getX(),$manualMovement->getZ());
		}
		$directionX=$fragment->getDirectionX();
        $directionZ=$fragment->getDirectionZ();
        if($directionX===0 && $directionZ===0){
            return false;
        }
        $cells=$fragment->getCells();
        if($cells===[]){
            return false;
        }
		echo "[Islands][STEP ".$totalSteps."] Fragment #".$fragment->getId()." direction=".$directionX.",".$directionZ." cells=".count($cells).PHP_EOL;
        $sizeX=$this->map->getSizeX();
        $sizeZ=$this->map->getSizeZ();
        $moves=[];
		
		// Фаза 1. Рассчитываем все перемещения.
		foreach($cells as $cell){
			$sourceX=$cell->getX();
			$sourceZ=$cell->getZ();
			$targetX=($sourceX+$directionX)%$sizeX;
			$targetX=($targetX+$sizeX)%$sizeX;
			$targetZ=$sourceZ+$directionZ;
			if($targetZ<0 || $targetZ>=$sizeZ){
				echo "[Islands][STEP ".$totalSteps."] ".
					"MEET_BOUNDARY Fragment #".$fragment->getId().
					" cell=".$sourceX.":".$sourceZ.
					" direction=".$directionX.",".$directionZ.
					" target=".$targetX.":".$targetZ.PHP_EOL;
				$fragment->setDirection($directionX,-$directionZ);
				echo "[Islands][STEP ".$totalSteps."] ".
					"MOVEMENT_STOPPED Fragment #".$fragment->getId().
					" newDirection=".$directionX.",".(-$directionZ).
					PHP_EOL;
				return true;
			}
			$moves[]=[
				"cell"=>$cell,
				"sourceX"=>$sourceX,
				"sourceZ"=>$sourceZ,
				"targetX"=>$targetX,
				"targetZ"=>$targetZ
			];
			echo "[Islands][STEP ".$totalSteps."] MOVE Fragment #".
				$fragment->getId().
				" ".$sourceX.":".$sourceZ.
				" -> ".$targetX.":".$targetZ.PHP_EOL;
		}

		// Фаза 2. Проверяем столкновения и накапливаем деформацию.
		$blocked=false;
		$overlapped=false;
		foreach($moves as $move){
			$targetCell=$this->map->get($move["targetX"],$move["targetZ"]);
			if($targetCell===null){
				$blocked=true;
				continue;
			}
			$foreignIds=array_filter(
				$targetCell->getFragmentIds(),
				static fn(int $id):bool=>$id!==$fragment->getId()
			);
			if($foreignIds===[])continue;
			$state=$targetCell->getFormationState();
			$deformation=min(1.0,$state->getDeformation()+0.1);
			$state->setDeformation($deformation);
			echo "[Islands] Fragment #".$fragment->getId().
				" COLLISION: ".$move["sourceX"].":".$move["sourceZ"].
				" -> ".$move["targetX"].":".$move["targetZ"].
				" deformation=".$deformation.PHP_EOL;
			if($deformation<0.5){
				$blocked=true;
			}else{
				$overlapped=true;
			}
		}

		if($blocked){
			$fragment->setDirection(-$directionX,-$directionZ);
			return true;
		}

        // Фаза 3. Готовим случайный объём переноса.
        $randomizer=new Randomizer( new Mt19937($this->seed+$totalSteps+($fragment->getId()*100000)));
        $transfers=[];

		// Фаза 4. Снимаем массу со всех источников.
		foreach($moves as $move){
			// @var MassCell $source
			$source=$move["cell"];
			$target=$this->map->get($move["targetX"],$move["targetZ"]);
			if($target===null){
				continue;
			}
			$amount=$randomizer->getInt((int)round($this->minTransfer*100),(int)round($this->maxTransfer*100))/100;
			// Сохраняем исходную высоту воды до изменения слоёв.
			$waterTransfer=WaterTransfer::create($source->getLayers());
			$solidLayers=$source->extractSolidMass($amount);
			$waterLayers=$source->extractWater();
			$organicLayers=$source->extractOrganicLayers();
			if(!$waterTransfer->isEmpty()){
				$this->waterExtractionRule->apply($source,$waterTransfer);
			}
			$actualAmount=0.0;
			foreach($solidLayers as $layer){
				$actualAmount+=$layer->getSolidMass();
			}
			if($solidLayers===[] && $waterLayers===[] && $organicLayers===[]){
				continue;
			}
			$transfers[]=[
				"source"=>$source,
				"target"=>$target,
				"solidLayers"=>$solidLayers,
				"waterLayers"=>$waterLayers,
				"waterTransfer"=>$waterTransfer,
				"amount"=>$actualAmount,
				"organicLayers"=>$organicLayers
			];
		}
		if($transfers===[]){
			return false;
		}

        // Фаза 5. Кладём всю снятую массу в цели.
		foreach($transfers as $transfer){
			// @var MassCell $target
			$target=$transfer["target"];
			if($transfer["solidLayers"]!==[]){
				$target->addSolidMass($transfer["solidLayers"]);
			}
			if($transfer["waterTransfer"] instanceof WaterTransfer){
				$waterTransfer=$transfer["waterTransfer"];
				if(!$waterTransfer->isEmpty()){
					$this->waterPlacementRule->apply($target,$waterTransfer);
					$this->waterSaturationRule->apply($target);
					$this->waterErosionRule->apply($target);
				}
			}
			// Переносим органику каждой исходной клетки.
			if($transfer["organicLayers"]!==[]){
				$target->addOrganicLayers($transfer["organicLayers"]);
			}
			$this->cellFinalizationRule->apply($transfer["source"]);
			$this->cellFinalizationRule->apply($target);
			$amount=$transfer["amount"];
			if($amount>0.0){
				$target->getFormationState()->addRedistribution();
				$target->getFormationState()->addStress($amount);
				$movement=new MovementVector($directionX,$directionZ);
				$target->recordMovement($movement);
				$target->recordForceMovement(2,$totalSteps,$movement);
			}
		}
        // Переносим структуры после размещения всей массы.
        $finalized=[];
        foreach($transfers as $transfer){
            $source=$transfer["source"];
            $target=$transfer["target"];
            $source->transferStructuresTo($target);
            $finalized[$source->getX().":".$source->getZ()]=$source;
            $finalized[$target->getX().":".$target->getZ()]=$target;
        }
        foreach($finalized as $cell){
            $this->cellFinalizationRule->apply($cell);
        }
		
		// Фаза 6. Обновляем принадлежность клеток.
		$newCells=[];
		foreach($moves as $move){
			$source=$move["cell"];
			$target=$this->map->get($move["targetX"],$move["targetZ"]);
			if($target===null)continue;
			// Убираем только принадлежность текущему острову.
			$source->removeFragmentId($fragment->getId());
			// Добавляем принадлежность, сохраняя остальные ID.
			$target->addFragmentId($fragment->getId());
			$newCells[]=$target;
		}

		// Фаза 7. Обновляем Fragment.
		$fragment->setCells($newCells);
		// Если остров прошёл через деформированные сектора,
		// следующее движение будет в противоположную сторону.
		if($overlapped){
			$fragment->setDirection(-$directionX,-$directionZ);
		}
		echo "[Islands] Fragment #".$fragment->getId().
			" MOVED: cells=".count($newCells).
			" direction=".$directionX.",".$directionZ.PHP_EOL;
		return true;
    }

	public function isCycleCompleted(): bool{return $this->cycleCompleted;}
	
	public function getFragmentIndex(): int{return $this->fragmentIndex;}
	public function setFragmentIndex(int $index): void{$this->fragmentIndex=$index;}
	public function setCycleCompleted(bool $completed): void{$this->cycleCompleted=$completed;}
	
	/** @return list<int> */
	public function getManualMovedFragments(): array{
		return array_map("intval",array_keys($this->manualMovedFragments));
	}

	public function setManualMovedFragments(array $indices): void{
		$this->manualMovedFragments=[];
		foreach($indices as $index){
			$index=(int)$index;
			if(isset($this->fragments[$index])){
				$this->manualMovedFragments[$index]=true;
			}
		}
	}
}