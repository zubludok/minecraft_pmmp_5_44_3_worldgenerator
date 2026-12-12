<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use WorldGenerator\Generator\Mass\MassMap;
use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Formation\Force;
use WorldGenerator\Generator\Formation\ForceShapeGenerator;
use WorldGenerator\Generator\Formation\VolcanoProcess;
use WorldGenerator\Generator\Formation\MeteoriteProcess;

final class FormationSimulation{
	private MassMap $map;
	private Force $force;
	private int $seed;
	private int $waterLevel;

	public function __construct(MassMap $map,int $seed,int $waterLevel=0){
		$this->map=$map;
		$this->seed=$seed;
		$this->waterLevel=$waterLevel;
		(new MeteoriteProcess())->apply($map,$seed);
		$forceRandomizer=new \Random\Randomizer(new \Random\Engine\Mt19937($seed));
		$shapeGenerator=new ForceShapeGenerator();
		$shape=$shapeGenerator->generate($map);
		$this->force=new Force(
			$shape->getCenterX(),
			$shape->getCenterZ(),
			$shape,
			new MovementVector(1,0),
			15.0,
			30.0,
			$forceRandomizer,
			$seed
		);
	}

	public function setMap(MassMap $map): void{$this->map=$map;}
	public function getMap(): MassMap{return $this->map;}
	public function getForce(): Force{return $this->force;}
	public function getFormationEventCount(int $x,int $z): int{
		$cell=$this->map->get($x,$z);
		return $cell?->getFormationEventCount()??0;
	}
	public function stepForce(int $step,int $totalSteps): bool{
		// Проверяем вулканическую активность перед каждым шагом Force.
		$volcanoProcess=new VolcanoProcess();
		$volcanoProcess->apply($this->map,$this->seed+$step,$this->waterLevel);
		// Только после проверки вулканов запускаем Force.
		return $this->force->step($this->map,$step,$totalSteps);
	}

	public function getLastMovement(): MovementVector{return $this->force->getLastMovement();}
	public function setForce(Force $force): void{$this->force=$force;}
}