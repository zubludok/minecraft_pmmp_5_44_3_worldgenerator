<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

use Random\Randomizer;
use WorldGenerator\Generator\Mass\MassMap;
use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Simulation\GeologicalEngine;
use WorldGenerator\Generator\Formation\FormationSettings;

final class Force{
/* 	Объект Force отвечает за перемещение геологической массы по карте. 
	Он хранит положение, форму, направление движения, случайный генератор 
	и диапазон переносимой массы. */
    private int $x;
    private int $z;
    private ForceShape $shape;
    private MovementVector $movement;
	private MovementVector $lastMovement;
    private float $minAmount;
    private float $maxAmount;
    private Randomizer $randomizer;
	private array $lastAffectedCells=[];
	
	/** @var array<string,bool> */
	private array $mapCellIndex=[];
	private ?string $mapCellIndexKey=null;
	private FormationSettings $settings;
	private int $gradientSeed=0;
	private GeologicalEngine $geologicalEngine;
	
	/** @var array<string,float> Процент переноса для каждой локальной клетки */
	private array $gradient=[];
	
	public function __construct(
		int $x,
		int $z,
		ForceShape $shape,
		MovementVector $movement,
		float $minAmount,
		float $maxAmount,
		Randomizer $randomizer,
		int $seed=0,
		?array $gradient=null,
		?FormationSettings $settings=null
	){
		$this->x=$x;
		$this->z=$z;
		$this->shape=$shape;
		$this->movement=$movement;
		$this->lastMovement=$movement;
		$this->minAmount=max(0.0,$minAmount);
		$this->maxAmount=max($this->minAmount,$maxAmount);
		$this->randomizer=$randomizer;
		$this->geologicalEngine=new GeologicalEngine();
		$this->settings=$settings??new FormationSettings();
		$this->gradientSeed=$seed;
		$this->gradient=$gradient??$this->generateGradient($seed);
	}

	// Выполняет один шаг силы с переносом массы всех клеток формы.
	public function step(MassMap $map,int $step,int $totalSteps=0,int $stage=1,?MovementVector $manualMovement=null): bool{
		$this->lastAffectedCells=[];
		$requestedMovement=$manualMovement??$this->movement->next(
			$map->getSizeX(),
			$map->getSizeZ(),
			$this->randomizer
		);
		$movement=$this->getMovementForNextStep($map,$requestedMovement);
		if($this->shape->getCellCount()===0){
			return false;
		}
		$boundaryChanged=$movement->getX()!==$requestedMovement->getX() || $movement->getZ()!==$requestedMovement->getZ();
		$this->lastMovement=$movement;
		$nextX=$this->wrapX($this->x+$movement->getX(),$map->getSizeX());
		$nextZ=$this->z+$movement->getZ();
		echo "[Formation][STEP ".$step."][TOTAL ".$totalSteps."] ".
			"START center=".$this->x.":".$this->z.
			" direction=".$movement->getX().",".$movement->getZ().
			PHP_EOL;
		if($boundaryChanged){
			echo "[Formation][STEP ".$step."][TOTAL ".$totalSteps."] ".
				"BOUNDARY: направление изменено ".
				$requestedMovement->getX().",".$requestedMovement->getZ().
				" -> ".$movement->getX().",".$movement->getZ().
				PHP_EOL;
		}
		$transfers=[];
		$affected=[];
		foreach($this->shape->getCells() as $cell){
			$localX=$cell[0]-$this->getShapeCenterX();
			$localZ=$cell[1]-$this->getShapeCenterZ();
			$sourceX=$this->wrapX($this->x+$localX,$map->getSizeX());
			$sourceZ=$this->z+$localZ;
			$targetX=$this->wrapX($nextX+$localX,$map->getSizeX());
			$targetZ=$nextZ+$localZ;
			$source=$map->get($sourceX,$sourceZ);
			$target=$map->get($targetX,$targetZ);
/* 			if($source===null || $target===null){
				echo "[Formation][STEP ".$step."][TOTAL ".$totalSteps."] ".
					"MOVEMENT_STOPPED: BOUNDARY ".
					"source=".$sourceX.":".$sourceZ.
					" target=".$targetX.":".$targetZ.
					PHP_EOL;
				return false;
			} */
			$sourceKey=$sourceX.":".$sourceZ;
			$targetKey=$targetX.":".$targetZ;
			if(!isset($affected[$sourceKey])){
				$affected[$sourceKey]=[
					"cell"=>$source,
					"before"=>FormationSnapshot::fromCell($source),
					"amount"=>0.0
				];
			}
			if(!isset($affected[$targetKey])){
				$affected[$targetKey]=[
					"cell"=>$target,
					"before"=>FormationSnapshot::fromCell($target),
					"amount"=>0.0
				];
			}
			$percentage=$this->getTransferPercentage($localX,$localZ);
			$amount=$source->getSolidMass()*$percentage/100.0;
			$transfers[]=[
				"source"=>$source,
				"target"=>$target,
				"amount"=>$amount,
				"percentage"=>$percentage,
				"sourceKey"=>$sourceKey,
				"targetKey"=>$targetKey,
				"sourceX"=>$sourceX,
				"sourceZ"=>$sourceZ,
				"targetX"=>$targetX,
				"targetZ"=>$targetZ
			];
/* 			echo "[Formation][STEP ".$step."][TOTAL ".$totalSteps."] ".
				"MOVE ".
				$sourceX.":".$sourceZ.
				" -> ".$targetX.":".$targetZ.
				" percentage=".$percentage."%".
				" requested=".$amount.
				PHP_EOL; */
		}
		// Сначала выполняем геологическое перемещение.
		$this->geologicalEngine->process(
			$map,
			$transfers,
			$affected,
			$movement,
			$step
		);
		// Отдельно извлекаем технические слои.
		// Сначала извлекаем все, чтобы исключить каскадный перенос.
		$technicalTransfers=[];
		foreach($transfers as $transfer){
			$technicalTransfers[]=[
				"target"=>$transfer["target"],
				"layer"=>$transfer["source"]->extractTechnicalLayer()
			];
		}
		// Затем размещаем их в целевых клетках.
		foreach($technicalTransfers as $transfer){
			$transfer["target"]->addTechnicalLayer(
				$transfer["layer"]
			);
		}
		$this->movement=$movement;
		$oldX=$this->x;
		$oldZ=$this->z;
		$this->x=$nextX;
		$this->z=$nextZ;
		foreach($affected as $data){
			$this->lastAffectedCells[]=$data["cell"];
		}
		echo "[Formation][STEP ".$step."][TOTAL ".$totalSteps."] ".
			"FINISHED center=".$oldX.":".$oldZ.
			" -> ".$this->x.":".$this->z.
			" affected=".count($affected).
			PHP_EOL;
		return true;
	}

	// Определяет направление следующего шага и обрабатывает столкновение с границами карты.
	private function getMovementForNextStep(MassMap $map,MovementVector $movement): MovementVector{
		if($movement->getZ()===0){
			return $movement;
		}

		$nextZ=$this->z+$movement->getZ();
		$contacts=[];

		foreach($this->shape->getCells() as $cell){
			$localX=$cell[0];
			$localZ=$cell[1];
			$targetZ=$nextZ+$localZ;

			if($targetZ<0 || $targetZ>=$map->getSizeZ()){
				$sourceX=$this->wrapX($this->x+$localX,$map->getSizeX());
				$sourceZ=$this->z+$localZ;
				$source=$map->get($sourceX,$sourceZ);

				if($source!==null){
					$contacts[$sourceX.":".$sourceZ]=[
						"cell"=>$source,
						"local"=>[$localX,$localZ]
					];
				}
			}
		}

		if($contacts===[]){
			return $movement;
		}

		$threshold=$this->settings->getForceBoundaryDeformationThreshold();
		$increment=$this->settings->getForceBoundaryDeformationIncrement();
		$allDeformed=true;

		foreach($contacts as $contact){
			$state=$contact["cell"]->getFormationState();
			$deformation=min(1.5,$state->getDeformation()+$increment);
			$state->setDeformation($deformation);

			if($deformation+0.000001<$threshold){
				$allDeformed=false;
			}
		}

		echo "[Formation] BOUNDARY: contact=".count($contacts).
			" deformation=".($allDeformed?"READY":"ACCUMULATING").
			" threshold=".$threshold.
			" increment=".$increment.
			PHP_EOL;

		if($allDeformed){
			$remove=[];

			foreach($contacts as $contact){
				$remove[]=$contact["local"];
			}

			$this->shape->removeCells($remove);

			$this->mapCellIndexKey=null;

			echo "[Formation] BOUNDARY: смято клеток=".count($remove).
				" осталось=".$this->shape->getCellCount().
				PHP_EOL;
		}

		return $movement->invertZ();
	}

    // Замыкает координату X по цилиндрической карте.
    private function wrapX(int $x,int $sizeX): int{
        if($sizeX<=0)return 0;
        $x%=$sizeX;
        if($x<0){
            $x+=$sizeX;
        }
        return $x;
    }

	public function isInside(int $localX,int $localZ): bool{return $this->shape->contains($localX,$localZ);}
	public function getCells(): array{return $this->shape->getCells();}
    // Устанавливает новое направление движения Force.
    public function setMovement(MovementVector $movement): void{$this->movement=$movement;}
    public function getMovement(): MovementVector{return $this->movement;}
    public function getX(): int{return $this->x;}	// Возвращает текущую координату X центра силы.
    public function getZ(): int{return $this->z;}	// Возвращает текущую координату Z центра силы.
    public function getDirectionX(): int{return $this->movement->getX();}	// Возвращает горизонтальную составляющую направления движения.
    public function getDirectionZ(): int{return $this->movement->getZ();}	// Возвращает вертикальную составляющую направления движения на карте.
    public function getMinAmount(): float{return $this->minAmount;}	// Возвращает минимальное количество массы, переносимое за шаг.
    public function getMaxAmount(): float{return $this->maxAmount;}	// Возвращает максимальное количество массы, переносимое за шаг.
    public function getWidth(): int{return $this->shape->getWidth();}	// Возвращает ширину ограничивающего прямоугольника формы.
    public function getHeight(): int{return $this->shape->getHeight();}	// Возвращает высоту ограничивающего прямоугольника формы.
    public function getShape(): ForceShape{return $this->shape;}		// Возвращает геометрическую форму силы.
    private function getShapeCenterX(): int{return 0;}	// Вычисляет локальную координату центра формы по X.
    private function getShapeCenterZ(): int{return 0;}	// Вычисляет локальную координату центра формы по Z.
	
	// Перенос отрисовки для карты
	public function containsMapCell(int $x,int $z,MassMap $map): bool{
		$indexKey=$this->x.":".$this->z.":".$map->getSizeX().":".$map->getSizeZ();
		if($this->mapCellIndexKey!==$indexKey){
			$this->rebuildMapCellIndex($map);
		}
		return isset($this->mapCellIndex[$x.":".$z]);
	}
	
	// Добавляет клетку карты в активную форму Force.
	public function addMapCell(int $x,int $z,MassMap $map): bool{
		if($map->get($x,$z)===null || $this->containsMapCell($x,$z,$map)){
			return false;
		}
		$localX=$x-$this->x;
		$halfSize=$map->getSizeX()/2;
		if($localX>$halfSize){
			$localX-=$map->getSizeX();
		}elseif($localX<-$halfSize){
			$localX+=$map->getSizeX();
		}
		$localZ=$z-$this->z;
		if(!$this->shape->addCell($localX,$localZ)){
			return false;
		}
		$this->mapCellIndexKey=null;
		return true;
	}

	// Убирает клетку карты из активной формы Force.
	public function removeMapCell(int $x,int $z,MassMap $map): bool{
		if(!$this->containsMapCell($x,$z,$map)){
			return false;
		}
		foreach($this->shape->getCells() as $cell){
			$mapX=$this->wrapX($this->x+$cell[0],$map->getSizeX());
			$mapZ=$this->z+$cell[1];
			if($mapX===$x && $mapZ===$z){
				$this->shape->removeCells([$cell]);
				$this->mapCellIndexKey=null;
				return true;
			}
		}
		return false;
	}

	public function getLastMovement(): MovementVector{return $this->lastMovement;}	// Возвращает вектор движения, использованный на последнем шаге.
	
	// @return MassCell[]
	public function getLastAffectedCells(): array{return $this->lastAffectedCells;}	// Возвращает клетки, затронутые последним перемещением.
	
	public function getRandomizer(): Randomizer{return $this->randomizer;}	// Возвращает генератор случайных чисел, используемый силой.
	public function setRandomizer(Randomizer $randomizer): void{$this->randomizer=$randomizer;}	// Заменяет генератор случайных чисел силы
	
	// Метод построения индекса
	private function rebuildMapCellIndex(MassMap $map): void{
		$this->mapCellIndex=[];
		$sizeX=$map->getSizeX();
		foreach($this->shape->getCells() as $cell){
			$localX=$cell[0];
			$localZ=$cell[1];
			$forceX=$this->wrapX($this->x+$localX,$sizeX);
			$forceZ=$this->z+$localZ;
			$this->mapCellIndex[$forceX.":".$forceZ]=true;
		}
		$this->mapCellIndexKey=$this->x.":".$this->z.":".$sizeX.":".$map->getSizeZ();
	}
	
/* 	Генерирует неизменяемую карту процентов переноса.
	Центральные клетки: 30–100%.
	Средние клетки: 5–40%.
	Крайние клетки: 10–25%.
	Случайные значения генерируются отдельным Randomizer,
	поэтому движение Force не влияет на градиент.
	@return array<string,float> */
	private function generateGradient(int $seed): array{
		$gradient=[];
		$randomizer=new Randomizer(new \Random\Engine\Mt19937($seed^0x5F3759DF));
		$maxDistance=0.0;
		foreach($this->shape->getCells() as $cell){
			$x=$cell[0];
			$z=$cell[1];
			$maxDistance=max($maxDistance,sqrt($x*$x+$z*$z));
		}
		if($maxDistance<=0.0)$maxDistance=1.0;
		foreach($this->shape->getCells() as $cell){
			$x=$cell[0];
			$z=$cell[1];
			$ratio=sqrt($x*$x+$z*$z)/$maxDistance;
			if($ratio<=0.33){
				$base=$this->settings->getForceCenterPercent();
				$spread=35;
			}elseif($ratio<=0.66){
				$base=$this->settings->getForceMiddlePercent();
				$spread=18;
			}else{
				$base=$this->settings->getForceEdgePercent();
				$spread=8;
			}
			$min=max(0,$base-$spread);
			$max=min(100,$base+$spread);
			$gradient[$x.":".$z]=(float)$randomizer->getInt($min,$max);
		}
		return $gradient;
	}

	public function setSettings(FormationSettings $settings): void{
		$this->settings=$settings;
		$this->gradient=$this->generateGradient($this->gradientSeed);
	}

	/* Возвращает процент переноса для локальной клетки Force. */
	public function getTransferPercentage(int $localX,int $localZ): float{return $this->gradient[$localX.":".$localZ]??10.0;}

	/*	Возвращает всю карту градиента для сериализации.
	@return array<string,float> */
	public function getGradient(): array{return $this->gradient;}
}