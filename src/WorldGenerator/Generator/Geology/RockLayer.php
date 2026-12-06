<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

use InvalidArgumentException;

final class RockLayer{
	// Слой содержит набор компонентов. Все физические характеристики находятся здесь и общие для них.
    /** @var array<string,RockComponent> */
    private array $components=[];

    private float $compression=0.0;
    private float $stress=0.0;
    private float $fraction=0.5;
    private float $waterImpact=0.0;
    private float $waterContent=0.0;

    /**
     * @param RockComponent[] $components
     */
    public function __construct(array $components){
        foreach($components as $component){
            if(!$component instanceof RockComponent){
                throw new InvalidArgumentException("RockLayer принимает только RockComponent.");
            }
            $this->addComponent($component->getRock(),$component->getMass());
        }
    }

    public function addComponent(RockType $rock,float $mass): void{
        if($mass<=0.0){
            return;
        }

        $id=$rock->getId();

        if(isset($this->components[$id])){
            $this->components[$id]->addMass($mass);
            return;
        }

        $this->components[$id]=new RockComponent($rock,$mass);
    }

    public function removeComponentMass(string $rockId,float $mass): float{
        if($mass<=0.0 || !isset($this->components[$rockId])){
            return 0.0;
        }

        $component=$this->components[$rockId];
        $removed=min($mass,$component->getMass());

        $component->setMass($component->getMass()-$removed);

        if($component->isEmpty()){
            unset($this->components[$rockId]);
        }

        return $removed;
    }

    public function getComponent(string $rockId): ?RockComponent{
        return $this->components[$rockId] ?? null;
    }

    /** @return RockComponent[] */
    public function getComponents(): array{
        return array_values($this->components);
    }

    public function getComponentMass(string $rockId): float{
        return $this->components[$rockId]->getMass() ?? 0.0;
    }

    public function getComponentShare(string $rockId): float{
        $total=$this->getTotalMass();

        if($total<=0.0){
            return 0.0;
        }

        return $this->getComponentMass($rockId)/$total;
    }

    public function getTotalMass(): float{
        $total=0.0;

        foreach($this->components as $component){
            $total+=$component->getMass();
        }

        return $total;
    }

    public function getWeight(): float{
        $weight=0.0;

        foreach($this->components as $component){
            $weight+=$component->getMass()*$component->getRock()->getDensity();
        }

        return $weight;
    }

    public function isEmpty(): bool{
        return $this->getTotalMass()<=0.0;
    }

    public function isWater(): bool{
        $components=$this->getComponents();

        if($components===[]){
            return false;
        }

        foreach($components as $component){
            if(!$component->getRock()->isWater()){
                return false;
            }
        }

        return true;
    }

    public function isSolid(): bool{
        foreach($this->components as $component){
            if($component->getRock()->isSolid()){
                return true;
            }
        }

        return false;
    }

    public function isWaterBearing(): bool{
        return $this->waterContent>0.0;
    }

    public function getCompression(): float{return $this->compression;}
    public function setCompression(float $value): void{
        $this->compression=max(0.0,min(1.0,$value));
    }
    public function addCompression(float $value): void{
        $this->setCompression($this->compression+$value);
    }

    public function getStress(): float{return $this->stress;}
    public function setStress(float $value): void{
        $this->stress=max(0.0,$value);
    }
    public function addStress(float $value): void{
        $this->stress=max(0.0,$this->stress+$value);
    }

    public function getFraction(): float{return $this->fraction;}
    public function setFraction(float $value): void{
        $this->fraction=max(0.0,min(1.0,$value));
    }

    public function getWaterImpact(): float{return $this->waterImpact;}
    public function setWaterImpact(float $value): void{
        $this->waterImpact=max(0.0,$value);
    }
    public function addWaterImpact(float $value): void{
        $this->setWaterImpact($this->waterImpact+$value);
    }

    public function getWaterContent(): float{return $this->waterContent;}
    public function setWaterContent(float $value): void{
        $this->waterContent=max(0.0,min($this->getTotalMass(),$value));
    }
    public function addWaterContent(float $value): void{
        $this->setWaterContent($this->waterContent+$value);
    }
}