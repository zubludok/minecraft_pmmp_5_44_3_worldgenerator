<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Geology\RockLayer;

final class CellFinalizationRule{
    public function apply(MassCell $cell): bool{
        $layers=$cell->getLayers();
        $result=[];
        $changed=false;

        foreach($layers as $layer){
            if(!$layer instanceof RockLayer || $layer->getTotalMass()<=0.000001){
                $changed=true;
                continue;
            }

            $previous=$result[count($result)-1]??null;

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

        if($changed)$cell->setLayers(array_values($result));
        return $changed;
    }
}