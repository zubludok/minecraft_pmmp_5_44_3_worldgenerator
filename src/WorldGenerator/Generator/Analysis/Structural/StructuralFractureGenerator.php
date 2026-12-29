<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;

final class StructuralFractureGenerator{
    /**
     * Фрагменты не дробятся на мелкие части: они объединяются в группы,
     * которые могут перемещаться независимо. Это сохраняет их объём.
     * Cohesion задаёт базовый размер группы, Brittleness уменьшает его.
     *
     * @param LayerFragment[] $fragments
     * @return array<int,array<int,LayerFragment>>
     */
    public function createGroups(array $fragments,float $brittleness,float $cohesion): array{
        if($fragments===[]){
            return [];
        }

        $brittleness=max(0.0,min(1.0,$brittleness));
        $cohesion=max(0.0,min(1.0,$cohesion));
        $count=count($fragments);

        $baseSize=match(true){
            $cohesion<0.2=>1,
            $cohesion<0.4=>2,
            $cohesion<0.6=>4,
            $cohesion<0.8=>8,
            default=>$count
        };

        if($cohesion>=0.8){
            $targetSize=$count;
        }elseif($baseSize===1){
            $targetSize=1;
        }else{
            $targetSize=max(2,(int)round($baseSize*(1.0-0.65*$brittleness)));
        }

        usort($fragments,static fn(LayerFragment $a,LayerFragment $b): int=>$a->getId()<=>$b->getId());

        $remaining=array_values($fragments);
        $groups=[];

        while($remaining!==[]){
            $group=[array_shift($remaining)];

            while(count($group)<$targetSize && $remaining!==[]){
                $bestIndex=null;
                $bestDistance=INF;

                foreach($remaining as $index=>$candidate){
                    $distance=$this->distanceToGroup($candidate,$group);
                    if($distance<$bestDistance){
                        $bestDistance=$distance;
                        $bestIndex=$index;
                    }
                }

                // Не соединяем геометрически удалённые массивы фрагментов.
                if($bestIndex===null){
                    break;
                }

                $reference=$group[count($group)-1];
                $joinDistance=(
                    $reference->getWidth()+$reference->getHeight()+$reference->getDepth()+
                    $remaining[$bestIndex]->getWidth()+$remaining[$bestIndex]->getHeight()+$remaining[$bestIndex]->getDepth()
                )/2.0+1.0;

                if($bestDistance>$joinDistance){
                    break;
                }

                $group[]=$remaining[$bestIndex];
                array_splice($remaining,$bestIndex,1);
            }

            $groups[]=$group;
        }

        return $groups;
    }

    private function distanceToGroup(LayerFragment $candidate,array $group): float{
        $bounds=$candidate->getAabb();
        $best=INF;

        foreach($group as $fragment){
            $other=$fragment->getAabb();
            $dx=max(0.0,$other["minX"]-$bounds["maxX"],$bounds["minX"]-$other["maxX"]);
            $dy=max(0.0,$other["minY"]-$bounds["maxY"],$bounds["minY"]-$other["maxY"]);
            $dz=max(0.0,$other["minZ"]-$bounds["maxZ"],$bounds["minZ"]-$other["maxZ"]);
            $distance=sqrt($dx*$dx+$dy*$dy+$dz*$dz);
            $best=min($best,$distance);
        }

        return $best;
    }
}
