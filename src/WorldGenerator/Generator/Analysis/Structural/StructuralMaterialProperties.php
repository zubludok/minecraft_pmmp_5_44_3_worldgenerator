<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

use WorldGenerator\Generator\Analysis\Geometry\TerrainLayer;
use WorldGenerator\Generator\Geology\RockRegistry;

final class StructuralMaterialProperties{
    public function __construct(
        private readonly float $strength,
        private readonly float $hardness,
        private readonly float $brittleness,
        private readonly float $cohesion,
        private readonly array $selectedRocks
    ){}

    public static function fromLayer(TerrainLayer $layer,RockRegistry $registry): self{
        $components=[];
        $total=0.0;

        foreach($layer->getComponents() as $rock=>$component){
            $amount=(float)($component["amount"]??0.0);
            if($amount<=0.0 || !$registry->has((string)$rock)){
                continue;
            }

            $type=$registry->get((string)$rock);
            if(!$type->isSolid()){
                continue;
            }

            $components[]=[
                "rock"=>(string)$rock,
                "amount"=>$amount,
                "strength"=>$type->getStrength(),
                "hardness"=>$type->getHardness(),
                "brittleness"=>$type->getBrittleness(),
                "cohesion"=>$type->getCohesion()
            ];
            $total+=$amount;
        }

        if($total<=0.0){
            return new self(0.0,0.0,0.0,0.0,[]);
        }

        usort($components,static fn(array $a,array $b): int=>$b["amount"]<=>$a["amount"]);

        // Один твёрдый компонент с долей строго больше 50% задаёт свойства слоя.
        foreach($components as $component){
            if($component["amount"]/$total>0.5){
                return new self(
                    $component["strength"],
                    $component["hardness"],
                    $component["brittleness"],
                    $component["cohesion"],
                    [$component["rock"]]
                );
            }
        }

        // Иначе выбираем крупнейшие компоненты до достижения 50% твёрдой массы.
        $selected=[];
        $selectedAmount=0.0;
        foreach($components as $component){
            $selected[]=$component;
            $selectedAmount+=$component["amount"];
            if($selectedAmount/$total>=0.5){
                break;
            }
        }

        $weighted=[];
        foreach(["strength","hardness","brittleness","cohesion"] as $property){
            $sum=0.0;
            foreach($selected as $component){
                $sum+=$component["amount"]*$component[$property];
            }
            $weighted[$property]=$selectedAmount>0.0?$sum/$selectedAmount:0.0;
        }

        return new self(
            $weighted["strength"],
            $weighted["hardness"],
            $weighted["brittleness"],
            $weighted["cohesion"],
            array_column($selected,"rock")
        );
    }

    public function getStrength(): float{return $this->strength;}
    public function getHardness(): float{return $this->hardness;}
    public function getBrittleness(): float{return $this->brittleness;}
    public function getCohesion(): float{return $this->cohesion;}
    public function getSelectedRocks(): array{return $this->selectedRocks;}
}
