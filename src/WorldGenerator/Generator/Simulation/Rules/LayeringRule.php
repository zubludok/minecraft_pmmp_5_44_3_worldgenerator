<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class LayeringRule implements RockTransformationProcess{
/* 	Обьединение слоёв:
	- Одинаковый состав определяется по набору пород, без сравнения их долей.
	- Фракционность проверяется отдельно: у обоих соседних слоёв она должна быть строго больше 0.5.
	- Разный состав не мешает объединению по фракционности.
	- Удаление выполняется через array_splice(), без пустых слоёв.
	- После слияния проверки повторяются, чтобы объединить всю подходящую последовательность. */
    public function apply(MassCell $cell): bool{
        $changed=false;
        do{
            $stepChanged=$this->mergeSameComposition($cell);
            $stepChanged=$this->mergeByFraction($cell)||$stepChanged;
            $changed=$changed||$stepChanged;
        }while($stepChanged);
        return $changed;
    }

    public function mergeSameComposition(MassCell $cell): bool{
        return $this->mergeAdjacent($cell,fn(RockLayer $a,RockLayer $b):bool=>$this->hasSameRockTypes($a,$b));
    }

    public function mergeByFraction(MassCell $cell): bool{
        return $this->mergeAdjacent($cell,fn(RockLayer $a,RockLayer $b):bool=>$a->getFraction()>0.5&&$b->getFraction()>0.5);
    }

    private function mergeAdjacent(MassCell $cell,callable $condition): bool{
        $layers=$cell->getLayers();
        $changed=false;
        for($i=0;$i<count($layers)-1;){
            $a=$layers[$i];
            $b=$layers[$i+1];
            if(!$a instanceof RockLayer||!$b instanceof RockLayer||!$condition($a,$b)){
                $i++;
                continue;
            }
            $a->mergeFrom($b);
            array_splice($layers,$i+1,1);
            $changed=true;
        }
        if($changed)$cell->setLayers($layers);
        return $changed;
    }

    private function hasSameRockTypes(RockLayer $a,RockLayer $b): bool{
        $typesA=[];
        foreach($a->getComponents() as $component)$typesA[]=$component->getRock()->getId();
        $typesB=[];
        foreach($b->getComponents() as $component)$typesB[]=$component->getRock()->getId();
        sort($typesA);
        sort($typesB);
        return $typesA===$typesB;
    }
}