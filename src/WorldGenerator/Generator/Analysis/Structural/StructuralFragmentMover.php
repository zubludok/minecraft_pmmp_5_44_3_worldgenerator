<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;

final class StructuralFragmentMover{
    public function __construct(
        private readonly StructuralCollisionDetector $collisionDetector
    ){}

    /**
     * Каждая группа перемещается как единое целое.
     * Матрицы поворота не меняются: LayerFragment::translate()
     * синхронно сдвигает координаты, originalCenter и все pivots.
     *
     * @param array<int,array<int,LayerFragment>> $groups
     * @param LayerFragment[] $allFragments
     */
    public function settle(array $groups,array $allFragments,array $stability): array{
        $movedGroups=0;
        $totalDistance=0.0;
        $groupResults=[];

        $failureFactor=max(0.0,min(1.0,(float)($stability["failureFactor"]??0.0)));
        $hardness=max(0.0,min(1.0,(float)($stability["hardness"]??1.0)));

        foreach($groups as $groupIndex=>$group){
            if($group===[] || $failureFactor<=0.0){
                $groupResults[]=["group"=>$groupIndex,"moved"=>false,"distance"=>0.0];
                continue;
            }

            $maxDrop=$this->collisionDetector->getMaxDownwardDisplacement(
                $group,
                $allFragments,
                1.0
            );

            // Strength определяет, начнётся ли обрушение; Hardness —
            // насколько материал сопротивляется последующему продавливанию.
            $distance=$maxDrop*$failureFactor*(1.0-$hardness);
            if($distance<0.001){
                $groupResults[]=["group"=>$groupIndex,"moved"=>false,"distance"=>0.0];
                continue;
            }

            foreach($group as $fragment){
                $fragment->translate(0.0,-$distance,0.0);
            }

            ++$movedGroups;
            $totalDistance+=$distance;
            $groupResults[]=[
                "group"=>$groupIndex,
                "moved"=>true,
                "distance"=>$distance,
                "fragmentCount"=>count($group)
            ];
        }

        return [
            "movedGroups"=>$movedGroups,
            "totalDistance"=>$totalDistance,
            "groups"=>$groupResults
        ];
    }
}
