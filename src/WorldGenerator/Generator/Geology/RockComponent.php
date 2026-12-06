<?php

declare(strict_types=1);

namespace WorldGenerator\\Generator\\Geology;

final class RockComponent{
    private RockType $rock;
    private float $mass;

    public function __construct(RockType $rock,float $mass){
        $this->rock=$rock;
        $this->mass=max(0.0,$mass);
    }

    public function getRock(): RockType{return $this->rock;}
    public function getMass(): float{return $this->mass;}
    public function setMass(float $mass): void{$this->mass=max(0.0,$mass);}
    public function addMass(float $mass): void{$this->mass=max(0.0,$this->mass+$mass);}
    public function getWeight(): float{return $this->mass*$this->rock->getDensity();}
    public function copy(?float $mass=null): self{return new self($this->rock,$mass??$this->mass);}
}