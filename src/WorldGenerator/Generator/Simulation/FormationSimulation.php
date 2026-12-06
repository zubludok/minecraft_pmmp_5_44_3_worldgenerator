<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use WorldGenerator\Generator\Mass\MassMap;
use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Formation\Force;
use WorldGenerator\Generator\Formation\ForceShapeGenerator;

final class FormationSimulation{
    private MassMap $map;
    private Force $force;

    public function __construct(MassMap $map,int $seed){
        $this->map=$map;

        $forceRandomizer=new \Random\Randomizer(
            new \Random\Engine\Mt19937($seed)
        );

        $shapeGenerator=new ForceShapeGenerator();
        $shape=$shapeGenerator->generate($map);

        $this->force=new Force(
            $shape->getCenterX(),
            $shape->getCenterZ(),
            $shape,
            new MovementVector(1,0),
            15.0,
            30.0,
            $forceRandomizer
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
        return $this->force->step($this->map,$step);
    }

    public function getLastMovement(): MovementVector{
        return $this->force->getLastMovement();
    }

    public function setForce(Force $force): void{
        $this->force=$force;
    }
}