<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Geology\RockType;
use WorldGenerator\Generator\Geology\RockTransformationCatalog;
use WorldGenerator\Generator\Mass\MassCell;

final class RockConversionRule implements RockTransformationProcess{

    public function apply(MassCell $cell): bool{
        $changed=false;
        $rules=RockTransformationCatalog::getRules();
        $layers=$cell->getLayers();

        // Сохраняем исходный состав слоёв для проверки контактов.
        $originalLayers=[];
        foreach($layers as $layer){
            $originalLayers[]=$layer->copy();
        }

        foreach($layers as $index=>$layer){
            if(!$layer instanceof RockLayer)continue;
            if(!$layer->isSolid() || $layer->isEmpty() || $layer->isWater())continue;

            $sourceLayerMass=0.0;
            foreach($layer->getComponents() as $component){
                $sourceLayerMass+=$component->getMass();
            }

            if($sourceLayerMass<=0.000001)continue;

            // Новые компоненты не преобразуются повторно за этот проход.
            $components=$layer->getComponents();

            foreach($components as $component){
                $sourceRock=$component->getRock();
                $sourceId=$sourceRock->getId();
                $mass=$component->getMass();

                if($mass<=0.000001)continue;

                foreach($rules as $rule){
                    $source=(string)($rule["from"]??"");

                    if(!$this->matchesSource($sourceRock,$source)){
                        continue;
                    }

                    $type=$rule["type"]??"direct";
                    if($type!=="direct" && $type!=="complex")continue;

                    if(!$this->checkConditions($layer,$rule["conditions"]??[])){
                        continue;
                    }

                    if($type==="complex"){
                        if(!$this->checkNeighbourConditions(
                            $originalLayers,
                            $index,
                            $sourceLayerMass,
                            $rule["neighbours"]??[]
                        )){
                            continue;
                        }
                    }

                    // Целевой материал должен быть конкретным ID.
                    $targetId=(string)($rule["to"]??"");
                    if($targetId==="")continue;

                    $target=$cell->getRock($targetId);
                    if(!$target instanceof RockType)continue;

                    $removed=$layer->removeComponentMass($sourceId,$mass);
                    if($removed<=0.0)break;

                    $layer->addComponent($target,$removed);
                    $changed=true;

                    // Для одного компонента применяется первое подходящее правило.
                    break;
                }
            }
        }

        return $changed;
    }

    /**
     * Совпадение по точному ID или категории.
     */
    private function matchesSource(
        RockType $rock,
        string $source
    ): bool{
        if($source===""){
            return false;
        }

        return $rock->getId()===$source
            || $rock->getCategory()===$source;
    }

    /**
     * Проверяет соседние слои.
     *
     * above — слой сверху.
     * below — слой снизу.
     * both — оба слоя одновременно.
     */
    private function checkNeighbourConditions(
        array $layers,
        int $index,
        float $sourceLayerMass,
        array $neighbours
    ): bool{
        $mode=$neighbours["mode"]??null;

        $indices=match($mode){
            "above"=>[$index+1],
            "below"=>[$index-1],
            "both"=>[$index-1,$index+1],
            default=>[]
        };

        if($indices===[])return false;

        foreach($indices as $neighbourIndex){
            if(!isset($layers[$neighbourIndex]))return false;

            $neighbour=$layers[$neighbourIndex];

            if(!$neighbour->isSolid() || $neighbour->isEmpty() || $neighbour->isWater()){
                return false;
            }

            foreach($neighbours["composition"]??[] as $rockId=>$minimumShare){
                if(!is_numeric($minimumShare))continue;

                $minimumShare=(float)$minimumShare;
                $rockMass=$neighbour->getComponentMass((string)$rockId);

                $share=$sourceLayerMass>0.0
                    ?$rockMass/$sourceLayerMass
                    :0.0;

                if($share<$minimumShare){
                    return false;
                }
            }

            if(!$this->checkConditions($neighbour,$neighbours["conditions"]??[])){
                return false;
            }
        }

        return true;
    }

    /**
     * Проверяет физические параметры слоя.
     */
    private function checkConditions(
        RockLayer $layer,
        array $conditions
    ): bool{
        $values=[
            "compression"=>$layer->getCompression(),
            "stress"=>$layer->getStress(),
            "fraction"=>$layer->getFraction(),
            "waterImpact"=>$layer->getWaterImpact(),
            "waterContent"=>$layer->getWaterContent()
        ];

        foreach($conditions as $property=>$limits){
            if(!isset($values[$property]))return false;

            $value=$values[$property];

            if(isset($limits["min"]) && $value<(float)$limits["min"]){
                return false;
            }

            if(isset($limits["max"]) && $value>(float)$limits["max"]){
                return false;
            }
        }

        return true;
    }
}