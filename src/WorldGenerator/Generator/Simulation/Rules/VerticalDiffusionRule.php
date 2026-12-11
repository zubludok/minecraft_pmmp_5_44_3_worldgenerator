<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class VerticalDiffusionRule implements RockTransformationProcess{
    private float $minimumShare=0.05;
    private float $baseRate=0.08;
    private float $pressureScale=100.0;
    private float $stressScale=100.0;
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $count=count($layers);
        if($count<2){
            return false;
        }
        $totalHeight=0.0;
        foreach($layers as $layer){
            if($layer instanceof RockLayer){
                $totalHeight+=$layer->getTotalMass();
            }
        }
        // Предварительно рассчитываем давление и глубину всех слоёв.
        $pressureByIndex=[];
        $depthByIndex=[];
        $pressure=0.0;
        $depth=0.0;
        // Слои расположены снизу вверх.
        for($i=$count-1;$i>=0;$i--){
            $pressureByIndex[$i]=$pressure;
            $depthByIndex[$i]=$depth;
            $layer=$layers[$i];
            if(!$layer instanceof RockLayer){
                continue;
            }
            $pressure+=$layer->getWeight();
            $depth+=$layer->getTotalMass();
        }
        $changed=false;
        for($i=0;$i<$count-1;$i++){
            $lower=$layers[$i];
            $upper=$layers[$i+1];
            if(!$lower instanceof RockLayer || !$upper instanceof RockLayer){
                continue;
            }
            if($lower->isEmpty() || $upper->isEmpty()){
                continue;
            }
            $changed=$this->diffuseDirection(
                $lower,
                $upper,
                $pressureByIndex[$i],
                $depthByIndex[$i],
                $totalHeight
            ) || $changed;
            $changed=$this->diffuseDirection(
                $upper,
                $lower,
                $pressureByIndex[$i+1],
                $depthByIndex[$i+1],
                $totalHeight
            ) || $changed;
        }
        return $changed;
    }

    private function diffuseDirection(
        RockLayer $source,
        RockLayer $target,
        float $pressure,
        float $depth,
        float $totalHeight
    ): bool{
        $sourceMass=$source->getTotalMass();
        $targetMass=$target->getTotalMass();
        if($sourceMass<=0.0 || $targetMass<=0.0){
            return false;
        }
        $pressureFactor=0.15+0.85*($pressure/($pressure+$this->pressureScale));
        $depthFactor=1.0+($totalHeight>0.0 ? $depth/$totalHeight : 0.0);
        $stress=$source->getStress();
        $stressFactor=1.0+($stress/($stress+$this->stressScale));
        $waterFactor=1.0+min(1.0,$source->getWaterContent()/max(1.0,$sourceMass));
        $fractionFactor=1.0+(1.0-$source->getFraction());
        $changed=false;
        foreach($source->getComponents() as $component){
            $rock=$component->getRock();
            $rockId=$rock->getId();
            $componentMass=$component->getMass();
            if($componentMass<=0.0 || !$rock->isSolid()){
                continue;
            }
            // Порог 5% считается от массы исходного слоя.
            $sourceShare=$componentMass/$sourceMass;
            if($sourceShare<$this->minimumShare){
                continue;
            }
            $targetShare=$target->getComponentShare($rockId);
            if($sourceShare<=$targetShare){
                continue;
            }
            $concentrationGradient=$sourceShare-$targetShare;
            $mobility=1.0-$rock->getCohesion();
            if($mobility<=0.0){
                continue;
            }
            $rate=$this->baseRate
                *$pressureFactor
                *$depthFactor
                *$stressFactor
                *$waterFactor
                *$fractionFactor
                *$mobility
                *$concentrationGradient;
            $rate=max(0.0,min(0.5,$rate));
            // Масса не может перейти больше, чем требуется для выравнивания концентраций.
            $equilibriumMass=($sourceShare-$targetShare)/((1.0/$sourceMass)+(1.0/$targetMass));
            $move=min($componentMass,$equilibriumMass*$rate);
            if($move<=0.000001){
                continue;
            }
            $removed=$source->removeComponentMass($rockId,$move);
            if($removed<=0.0){
                continue;
            }
            $target->addComponent($rock,$removed);
            $changed=true;
            // Учитываем изменение массы источника при следующих компонентах.
            $sourceMass=$source->getTotalMass();
            if($sourceMass<=0.0){
                break;
            }
        }
        return $changed;
    }
}