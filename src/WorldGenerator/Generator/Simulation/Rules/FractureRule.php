<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;

final class FractureRule implements RockTransformationProcess{
/* 	Назначение класса — моделирование хрупкого разрушения горных пород под воздействием напряжения.
	Если напряжение в слое превышает его прочность, правило уменьшает целостность слоя (fraction) 
	и одновременно снижает накопленное напряжение (stress)
	Для каждого подходящего слоя рассчитываются три значения.
	$strength — средневзвешенная прочность пород. Она определяется по массе каждого компонента слоя через getWeightedProperty().
	$brittleness — средневзвешенная хрупкость пород. Чем выше значение, тем легче материал разрушается.
	Проверка возможности разрушения
	Разрушение не происходит, если:
	- хрупкость равна нулю;
	- напряжение не превышает прочность.
	Таким образом, слой начинает разрушаться только при условии:
	stress>strength */
    private float $fractureRate=0.05;	// коэффициент 0.05 регулирует скорость;
    private float $maxFracture=0.25;	// ограничение не позволяет разрушить более 25% за один вызов.

    public function apply(MassCell $cell): bool{
        $changed=false;

        foreach($cell->getLayers() as $layer){
            if(!$layer instanceof RockLayer || !$layer->isSolid() || $layer->isEmpty())continue;

            $strength=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getStrength()
            );

            $brittleness=$layer->getWeightedProperty(
                static fn($rock):float=>$rock->getBrittleness()
            );

            $stress=$layer->getStress();

            if($brittleness<=0.0 || $stress<=$strength)continue;

            $excess=$stress-$strength;

            // Относительное превышение прочности.
            $fracture=min(
                $this->maxFracture,
                ($excess/max(0.01,$strength))*$brittleness*$this->fractureRate
            );

            if($fracture<=0.0)continue;

            $layer->setFraction(
                $layer->getFraction()*(1.0-$fracture)
            );

/*          Отключение снятия стресса, так как стресс должен накапливаться.
			$layer->setStress(
                $stress*(1.0-$fracture)
            ); */

            $changed=true;
        }

        return $changed;
    }
}