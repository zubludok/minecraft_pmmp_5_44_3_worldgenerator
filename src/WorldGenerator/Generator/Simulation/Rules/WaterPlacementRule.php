<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use InvalidArgumentException;
use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Geology\RockType;
use WorldGenerator\Generator\Simulation\WaterTransfer;

final class WaterPlacementRule{

    public function apply(MassCell $target,WaterTransfer $transfer): bool{
        if($transfer->isEmpty()){
            return false;
        }

        $waterAmount=$transfer->getAmount();
        if($waterAmount<=0.0){
            return false;
        }

        // Источник породы всегда берётся из WaterTransfer,
        // а не из целевой клетки.
        $waterRock=$this->getWaterRock($transfer);
        if($waterRock===null){
            return false;
        }

        $layers=$target->getLayers();

        $layers=$this->fillEmpty(
            $layers,
            $waterAmount,
            $transfer->getTop(),
            $waterRock
        );

        $layers=$this->saturateLooseRock(
            $layers,
            $waterAmount,
            $transfer->getTop()
        );

        if($waterAmount>0.0){
            $water=RockLayer::single($waterRock,$waterAmount);
            $layers=$this->insertAtHeight(
                $layers,
                $water,
                $transfer->getBottom()
            );
        }

        $layers=$this->swapWaterDownward($layers);

        $target->setLayers($layers);
        $target->getFormationState()->addRedistribution();

        return true;
    }

    /**
     * @param RockLayer[] $layers
     * @return RockLayer[]
     */
    private function fillEmpty(
        array $layers,
        float &$waterAmount,
        float $waterTop,
        RockType $waterRock
    ): array{
        $positions=$this->getPositions($layers);

        for($i=count($layers)-1;$i>=0;$i--){
            if($waterAmount<=0.0){
                break;
            }

            $layer=$layers[$i];

            if(!$layer instanceof RockLayer || !$layer->isEmpty()){
                continue;
            }

            if($positions[$i]["bottom"]>$waterTop){
                continue;
            }

            $available=$layer->getTotalMass();
            if($available<=0.0){
                continue;
            }

            $take=min($available,$waterAmount);
            $new=[];

            for($j=0;$j<count($layers);$j++){
                if($j!==$i){
                    $new[]=$layers[$j];
                    continue;
                }

                $remaining=$available-$take;

                if($remaining>0.0){
                    $new[]=$this->copyLayer($layer,$remaining);
                }

                $new[]=RockLayer::single($waterRock,$take);
            }

            $layers=$new;
            $waterAmount-=$take;
            $positions=$this->getPositions($layers);
        }

        return $layers;
    }

    /**
     * @param RockLayer[] $layers
     * @return RockLayer[]
     */
    private function saturateLooseRock(
        array $layers,
        float &$waterAmount,
        float $waterTop
    ): array{
        $positions=$this->getPositions($layers);

        for($i=count($layers)-1;$i>=0;$i--){
            if($waterAmount<=0.0){
                break;
            }

            $layer=$layers[$i];

            if(!$layer instanceof RockLayer){
                continue;
            }

            if(!$this->isLooseRock($layer)){
                continue;
            }

            if($layer->isWaterBearing()){
                continue;
            }

            if($positions[$i]["bottom"]>$waterTop){
                continue;
            }

            $take=min(1.0,$layer->getTotalMass(),$waterAmount);

            if($take<=0.0){
                continue;
            }

            $saturated=$this->copyLayer($layer,$take);
            $saturated->setWaterContent($take);

            $remaining=$layer->getTotalMass()-$take;
            $new=[];

            for($j=0;$j<count($layers);$j++){
                if($j!==$i){
                    $new[]=$layers[$j];
                    continue;
                }

                if($remaining>0.0){
                    $new[]=$this->copyLayer($layer,$remaining);
                }

                $new[]=$saturated;
            }

            $layers=$new;
            $waterAmount-=$take;
            $positions=$this->getPositions($layers);
        }

        return $layers;
    }

    private function isLooseRock(RockLayer $layer): bool{
        return
            $layer->isSolid() &&
            !$layer->isWater() &&
            !$layer->isEmpty() &&
            $layer->getWeightedProperty(
                static fn($rock):float=>$rock->getCohesion()
            )<0.5;
    }

    /**
     * @param RockLayer[] $layers
     * @return RockLayer[]
     */
    private function insertAtHeight(
        array $layers,
        RockLayer $insert,
        float $height
    ): array{
        $result=[];
        $current=0.0;
        $inserted=false;

        foreach($layers as $layer){
            if(!$layer instanceof RockLayer){
                continue;
            }

            $layerMass=$layer->getTotalMass();
            $next=$current+$layerMass;

            if(!$inserted && $height<=$next){
                $offset=$height-$current;

                if($offset<=0.0){
                    $result[]=$insert;
                    $result[]=$layer;
                }elseif($offset>=$layerMass){
                    $result[]=$layer;
                    $result[]=$insert;
                }else{
                    $result[]=$this->copyLayer($layer,$offset);
                    $result[]=$insert;
                    $result[]=$this->copyLayer(
                        $layer,
                        $layerMass-$offset
                    );
                }

                $inserted=true;
            }else{
                $result[]=$layer;
            }

            $current=$next;
        }

        if(!$inserted){
            $result[]=$insert;
        }

        return $result;
    }

    /**
     * @param RockLayer[] $layers
     * @return RockLayer[]
     */
    private function swapWaterDownward(array $layers): array{
        do{
            $changed=false;

            for($i=0;$i<count($layers)-1;$i++){
                $lower=$layers[$i];
                $upper=$layers[$i+1];

                if(
                    $lower instanceof RockLayer &&
                    $upper instanceof RockLayer &&
                    $lower->isEmpty() &&
                    $upper->isWater()
                ){
                    $layers[$i]=$upper;
                    $layers[$i+1]=$lower;
                    $changed=true;
                }
            }
        }while($changed);

        return $layers;
    }

    private function getWaterRock(WaterTransfer $transfer): ?RockType{
        foreach($transfer->getLayers() as $layer){
            if(!$layer instanceof RockLayer){
                continue;
            }

            $water=$layer->getComponent("WATER");

            if($water!==null){
                return $water->getRock();
            }
        }

        return null;
    }

    /**
     * @param RockLayer[] $layers
     * @return array<int,array{bottom:float,top:float}>
     */
    private function getPositions(array $layers): array{
        $result=[];
        $height=0.0;

        foreach($layers as $index=>$layer){
            $amount=$layer instanceof RockLayer
                ?$layer->getTotalMass()
                :0.0;

            $result[$index]=[
                "bottom"=>$height,
                "top"=>$height+$amount
            ];

            $height+=$amount;
        }

        return $result;
    }

    private function copyLayer(RockLayer $source,float $amount): RockLayer{
        $copy=$source->copy();

        if($amount<=0.0 || $amount>$copy->getTotalMass()){
            throw new InvalidArgumentException(
                "Invalid layer portion mass."
            );
        }

        $portion=$copy->extractPortion($amount);

        if($portion===null){
            throw new InvalidArgumentException(
                "Unable to extract layer portion."
            );
        }

        return $portion;
    }
}