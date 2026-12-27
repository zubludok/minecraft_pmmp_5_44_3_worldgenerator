<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

use WorldGenerator\Generator\Geology\RockRegistry;

final class TerrainLayer{

/* 	Геологический пласт. Сохраняет компоненты, массу и физические показатели. 
	Высота определяется через плотность материалов.
	Правило плотности:
	- материал с долей больше 50% определяет плотность;
	- если такого материала нет, компоненты сортируются по массе;
	- плотности усредняются с весом по массе, пока выбранные компоненты не превысят 50%. 
	Тип определяется по преобладающему компоненту.
	*/
    /** @var array<string,array{amount:float,density:float}> */
    private array $components=[];

    private float $amount;
    private float $compression;
    private float $stress;
    private float $fraction;
    private float $waterImpact;
    private float $waterContent;

    private float $height=0.0;
    private string $type="solid";

    /** @var LayerFragment[] */
    private array $fragments=[];
	
	private float $hardness=0.0;
	private float $brittleness=0.0;
	
    public function __construct(
        array $components,
        float $amount,
        float $compression,
        float $stress,
        float $fraction,
        float $waterImpact,
        float $waterContent,
        RockRegistry $registry
    ){
        $this->amount=max(0.0,$amount);
        $this->compression=max(0.0,$compression);
        $this->stress=max(0.0,$stress);
        $this->fraction=max(0.0,min(1.0,$fraction));
        $this->waterImpact=max(0.0,$waterImpact);
        $this->waterContent=max(0.0,$waterContent);

        foreach($components as $component){
            if(!is_array($component)){
                continue;
            }

            $rock=trim((string)($component["rock"]??""));
            $mass=(float)($component["amount"]??0.0);

            if($rock==="" || !is_finite($mass) || $mass<=0.0){
                continue;
            }

            if(!$registry->has($rock)){
                continue;
            }

            $density=$registry->get($rock)->getDensity();
			$rockType=$registry->get($rock);
			$this->hardness+=$mass*$rockType->getHardness();
			$this->brittleness+=$mass*$rockType->getBrittleness();
            if(!isset($this->components[$rock])){
                $this->components[$rock]=[
                    "amount"=>0.0,
                    "density"=>$density
                ];
            }
			$totalMass=0.0;
			foreach($this->components as $component){
				$totalMass+=$component["amount"];
			}
			if($totalMass>0.0){
				$this->hardness/=$totalMass;
				$this->brittleness/=$totalMass;
			}
            $this->components[$rock]["amount"]+=$mass;
        }

        $this->determineType();
        $this->height=$this->calculateHeight();
    }

    private function determineType(): void{
        $total=0.0;

        foreach($this->components as $component){
            $total+=$component["amount"];
        }

        if($total<=0.0){
            return;
        }

        $empty=$this->components["EMPTY"]["amount"]??0.0;
        $water=$this->components["WATER"]["amount"]??0.0;

        if($empty/$total>0.5){
            $this->type="void";
        }elseif($water/$total>0.5){
            $this->type="water";
        }
    }

    private function calculateHeight(): float{
        if($this->amount<=0.0 || $this->components===[]){
            return 0.0;
        }

        if($this->type==="void"){
            return $this->amount;
        }

        $solidComponents=[];

        foreach($this->components as $rock=>$component){
            if($rock==="EMPTY" || $rock==="WATER"){
                continue;
            }

            $solidComponents[$rock]=$component;
        }

        if($solidComponents===[]){
            if($this->type==="water"){
                return $this->amount;
            }

            return 0.0;
        }

        $total=0.0;

        foreach($solidComponents as $component){
            $total+=$component["amount"];
        }

        if($total<=0.0){
            return 0.0;
        }

        foreach($solidComponents as $component){
            if($component["amount"]/$total>0.5){
                return $this->amount/max(0.000001,$component["density"]);
            }
        }

        uasort(
            $solidComponents,
            static fn(array $a,array $b): int=>
                $b["amount"]<=>$a["amount"]
        );

        $selectedAmount=0.0;
        $weightedDensity=0.0;

        foreach($solidComponents as $component){
            $selectedAmount+=$component["amount"];
            $weightedDensity+=$component["amount"]*$component["density"];

            if($selectedAmount/$total>0.5){
                break;
            }
        }

        if($selectedAmount<=0.0){
            return 0.0;
        }

        $density=$weightedDensity/$selectedAmount;

        return $this->amount/max(0.000001,$density);
    }

    public function addFragment(LayerFragment $fragment): void{
        $this->fragments[]=$fragment;
    }

    public function getAmount(): float{return $this->amount;}
    public function getHeight(): float{return $this->height;}

    public function getCompression(): float{return $this->compression;}
    public function getStress(): float{return $this->stress;}
    public function getFraction(): float{return $this->fraction;}
    public function getWaterImpact(): float{return $this->waterImpact;}
    public function getWaterContent(): float{return $this->waterContent;}

    public function getType(): string{return $this->type;}
    public function isVoid(): bool{return $this->type==="void";}
    public function isWater(): bool{return $this->type==="water";}

    public function getComponents(): array{return $this->components;}

    /** @return LayerFragment[] */
    public function getFragments(): array{return $this->fragments;}
	
	public function getHardness(): float{return $this->hardness;}
	public function getBrittleness(): float{return $this->brittleness;}
}