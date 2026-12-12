<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Geology\RockLayer;

final class CellFinalizationRule{
    private const MIN_LAYER_MASS=0.01;
    private const MIN_COMPONENT_MASS=0.01;
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $result=[];
        $changed=false;

        foreach($layers as $layer){
            if(!$layer instanceof RockLayer){
                $changed=true;
                continue;
            }

            // Удаляем компоненты с массой <= 0.01.
            foreach($layer->getComponents() as $component){
                $mass=$component->getMass();
                if($mass<=self::MIN_COMPONENT_MASS){
                    $layer->removeComponentMass(
                        $component->getRock()->getId(),
                        $mass
                    );
                    $changed=true;
                }
            }

            // Удаляем слой, если после очистки его масса <= 0.01.
            if($layer->getTotalMass()<=self::MIN_LAYER_MASS){
                $changed=true;
                continue;
            }

            $previous=$result[count($result)-1]??null;

            // Объединяем соседние пустые и водные слои.
            if(
                $previous instanceof RockLayer &&
                (
                    ($previous->isEmpty() && $layer->isEmpty()) ||
                    ($previous->isWater() && $layer->isWater())
                )
            ){
                $previous->mergeFrom($layer);
                $changed=true;
                continue;
            }

            $result[]=$layer;
        }
        // Ограничиваем массу пустых слоёв.
        foreach($result as $index=>$layer){
            if(!$layer->isEmpty())continue;

            if($layer->getTotalMass()>1.0){
                $part=$layer->extractEmptyMass(1.0);
                $changed=$part!==null || $changed;
            }else{
                unset($result[$index]);
                $changed=true;
            }
        }
        // Повторная проверка после извлечения пустой массы.
        foreach($result as $index=>$layer){
            if($layer->getTotalMass()<=self::MIN_LAYER_MASS){
                unset($result[$index]);
                $changed=true;
            }
        }
        if($changed){
            $cell->setLayers(array_values($result));
        }
        return $changed;
    }
}