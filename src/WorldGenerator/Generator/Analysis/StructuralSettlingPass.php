<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Structural\StructuralCollisionDetector;
use WorldGenerator\Generator\Analysis\Structural\StructuralFragmentMover;
use WorldGenerator\Generator\Analysis\Structural\StructuralFractureGenerator;
use WorldGenerator\Generator\Analysis\Structural\StructuralMaterialProperties;
use WorldGenerator\Generator\Analysis\Structural\StructuralObjectAnalyzer;
use WorldGenerator\Generator\Analysis\Structural\StructuralStabilityCalculator;
use WorldGenerator\Generator\Geology\RockRegistry;

final class StructuralSettlingPass extends AbstractLandscapePass{
    private RockRegistry $registry;
    private StructuralObjectAnalyzer $objectAnalyzer;
    private StructuralStabilityCalculator $stabilityCalculator;
    private StructuralFractureGenerator $fractureGenerator;
    private StructuralFragmentMover $fragmentMover;

    /** @var list<array<string,mixed>> */
    private array $results=[];

	public function __construct(
		private readonly BlockPlacementPass $placementPass
	){
		$this->registry=new RockRegistry();
		$this->objectAnalyzer=new StructuralObjectAnalyzer();
		$this->stabilityCalculator=new StructuralStabilityCalculator();
		$this->fractureGenerator=new StructuralFractureGenerator();
		$collisionDetector=new StructuralCollisionDetector();
		$this->fragmentMover=new StructuralFragmentMover($collisionDetector);
	}

    public function getName(): string{return "structural_settling";}

    public function analyze(LandscapeAnalysisContext $context): void{
        $this->results=[];
        $map=$context->getTerrainMap();
        if($map===null){
            return;
        }

        foreach($map->getSectors() as $sector){
            $layers=$sector->getLayers();
            $overburdenByIndex=[];
            $overburdenMass=0.0;

            // Слои расположены снизу вверх. Нагрузка для каждого слоя —
            // сумма amount всех слоёв над ним.
            for($i=count($layers)-1;$i>=0;--$i){
                $overburdenByIndex[$i]=$overburdenMass;
                $overburdenMass+=$layers[$i]->getAmount();
            }

            $nearbyFragments=$this->collectNearbyFragments($sector);
            $allSectorFragments=$nearbyFragments;

            // Обрабатываем сверху вниз: верхние структуры успевают осесть
            // до повторной проверки нижележащих структур.
            for($index=count($layers)-1;$index>=0;--$index){
                $layer=$layers[$index];
                if($layer->isVoid() || $layer->isWater() || $layer->getFragments()===[]){
                    continue;
                }

                $properties=StructuralMaterialProperties::fromLayer($layer,$this->registry);
                $supportFragments=$this->collectSupportFragments(
                    $layer,
                    $allSectorFragments
                );
                $analysis=$this->objectAnalyzer->analyze(
                    $sector,
                    $layer,
                    $index,
                    $overburdenByIndex[$index]??0.0,
                    $properties,
                    $supportFragments
                );
                $stability=$this->stabilityCalculator->calculate($analysis);
                $groups=$this->fractureGenerator->createGroups(
                    $layer->getFragments(),
                    $properties->getBrittleness(),
                    $properties->getCohesion()
                );

                $movement=$this->fragmentMover->settle(
                    $groups,
                    $allSectorFragments,
                    $stability
                );

                $this->results[]=[
                    "sectorX"=>$sector->getX(),
                    "sectorZ"=>$sector->getZ(),
                    "layerIndex"=>$index,
                    "analysis"=>$analysis,
                    "stability"=>$stability,
                    "groupCount"=>count($groups),
                    "movement"=>$movement
                ];
            }
			$this->flushSectorGeometry($sector);
        }

        // BlockPlacementPass уже построил индекс до структурных изменений.
        // Перестраиваем его после всех перемещений, чтобы generateChunk()
        // использовал актуальные AABB фрагментов.
        $this->placementPass->analyze($context);
    }

    /** @return LayerFragment[] */
    private function collectNearbyFragments($sector): array{
        $sectors=[$sector];
        foreach($sector->getNeighbours() as $neighbour){
            $sectors[]=$neighbour;
        }

        $fragments=[];
        $seen=[];
        foreach($sectors as $nearbySector){
            foreach($nearbySector->getLayers() as $layer){
                foreach($layer->getFragments() as $fragment){
                    $id=spl_object_id($fragment);
                    if(isset($seen[$id])){
                        continue;
                    }
                    $seen[$id]=true;
                    $fragments[]=$fragment;
                }
            }
        }
        return $fragments;
    }


    /** @return LayerFragment[] */
    private function collectSupportFragments($layer,array $allFragments): array{
        $own=[];
        foreach($layer->getFragments() as $fragment){
            $own[spl_object_id($fragment)]=true;
        }

        $support=[];
        foreach($allFragments as $fragment){
            if(!isset($own[spl_object_id($fragment)])){
                $support[]=$fragment;
            }
        }
        return $support;
    }

    public function getResults(): array{return $this->results;}
	
	private function flushSectorGeometry($sector): void{
		$sectors=[$sector];
		foreach($sector->getNeighbours() as $neighbour){
			$sectors[]=$neighbour;
		}
		$seen=[];
		foreach($sectors as $nearbySector){
			$key=$nearbySector->getX().":".$nearbySector->getZ();
			if(isset($seen[$key])){
				continue;
			}
			$seen[$key]=true;
			foreach($nearbySector->getLayers() as $layer){
				if(!$layer->isGeometryLoaded()){
					continue;
				}
				$layer->saveGeometry();
				$layer->unloadGeometry();
			}
		}
	}
}
