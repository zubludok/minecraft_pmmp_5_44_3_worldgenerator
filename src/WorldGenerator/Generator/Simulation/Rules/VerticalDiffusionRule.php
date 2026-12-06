<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockComponent;
use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class VerticalDiffusionRule implements RockTransformationProcess{
	// Класс работает с соседними слоями и не создаёт новые слои: меняется только масса компонентов в них.
    private float $minimumShare=0.05;

    // Базовая скорость переноса за один шаг.
    private float $baseRate=0.08;

    // Масштаб давления, при котором влияние давления приближается к максимуму.
    private float $pressureScale=100.0;

    // Масштаб напряжения для расчёта его влияния.
    private float $stressScale=100.0;

    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();

        if(count($layers)<2){
            return false;
        }

        $changed=false;

        // Слои расположены снизу вверх.
        for($i=0;$i<count($layers)-1;$i++){
            $lower=$layers[$i];
            $upper=$layers[$i+1];

            if(!$lower instanceof RockLayer || !$upper instanceof RockLayer){
                continue;
            }

            if($lower->isEmpty() || $upper->isEmpty()){
                continue;
            }

            $changed=$this->diffusePair($lower,$upper,$layers,$i) || $changed;
        }

        return $changed;
    }

    /**
     * @param RockLayer[] $layers
     */
    private function diffusePair(
        RockLayer $lower,
        RockLayer $upper,
        array $layers,
        int $lowerIndex
    ): bool{
        $changed=false;

        // Перенос выполняется в обоих направлениях по градиенту концентрации.
        $changed=$this->diffuseDirection(
            $lower,
            $upper,
            $layers,
            $lowerIndex
        ) || $changed;

        $changed=$this->diffuseDirection(
            $upper,
            $lower,
            $layers,
            $lowerIndex+1
        ) || $changed;

        return $changed;
    }

    /**
     * @param RockLayer[] $layers
     */
    private function diffuseDirection(
        RockLayer $source,
        RockLayer $target,
        array $layers,
        int $sourceIndex
    ): bool{
        $sourceMass=$source->getTotalMass();
        $targetMass=$target->getTotalMass();

        if($sourceMass<=0.0 || $targetMass<=0.0){
            return false;
        }

        $pressure=$this->getOverburdenPressure($layers,$sourceIndex);
        $depth=$this->getBurialDepth($layers,$sourceIndex);
        $totalHeight=$this->getTotalHeight($layers);

        $pressureFactor=0.15+0.85*($pressure/($pressure+$this->pressureScale));	// давление усиливает процесс, но не является обязательным условием его возникновения.
        $depthFactor=1.0+($totalHeight>0.0 ? $depth/$totalHeight : 0.0);

        $stress=$source->getStress();
        $stressFactor=1.0+($stress/($stress+$this->stressScale));

        $waterFactor=1.0+min(
            1.0,
            $source->getWaterContent()/max(1.0,$sourceMass)
        );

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

            // Компонент перемещается только в сторону меньшей концентрации.
            if($sourceShare<=$targetShare){
                continue;
            }

            $concentrationGradient=$sourceShare-$targetShare;

            // Связные породы хуже поддаются диффузии.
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
            $equilibriumMass=(
                $sourceShare-$targetShare
            )/(
                (1.0/$sourceMass)+(1.0/$targetMass)
            );

            $move=min(
                $componentMass,
                $equilibriumMass*$rate
            );

            if($move<=0.000001){
                continue;
            }

            $removed=$source->removeComponentMass($rockId,$move);

            if($removed<=0.0){
                continue;
            }

            $target->addComponent($rock,$removed);
            $changed=true;

            // Обновляем массу источника после каждого переноса.
            $sourceMass=$source->getTotalMass();

            if($sourceMass<=0.0){
                break;
            }
        }

        return $changed;
    }

    /**
     * Давление от всех слоёв, расположенных выше исходного.
     *
     * @param RockLayer[] $layers
     */
    private function getOverburdenPressure(array $layers,int $index): float{
        $pressure=0.0;

        for($i=$index+1;$i<count($layers);$i++){
            $pressure+=$layers[$i]->getWeight();
        }

        return $pressure;
    }

    /**
     * Глубина залегания — суммарная масса слоёв над исходным слоем.
     *
     * @param RockLayer[] $layers
     */
    private function getBurialDepth(array $layers,int $index): float{
        $depth=0.0;

        for($i=$index+1;$i<count($layers);$i++){
            $depth+=$layers[$i]->getTotalMass();
        }

        return $depth;
    }

    /**
     * @param RockLayer[] $layers
     */
    private function getTotalHeight(array $layers): float{
        $height=0.0;

        foreach($layers as $layer){
            $height+=$layer->getTotalMass();
        }

        return $height;
    }
}