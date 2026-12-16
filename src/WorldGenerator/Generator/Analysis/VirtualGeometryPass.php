<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainDeformationProfile;
use WorldGenerator\Generator\Analysis\Geometry\TerrainLayer;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;
use WorldGenerator\Generator\Geology\RockRegistry;

final class VirtualGeometryPass extends AbstractLandscapePass{
/* 	Это точка входа всего этапа. 
	Он читает formation.json, создаёт сектора и пласты, формирует фрагменты, а затем связывает соседние сектора. */
    private RockRegistry $registry;
    private int $nextFragmentId=1;

    public function __construct(){
        $this->registry=new RockRegistry();
    }

    public function getName(): string{return "virtual_geometry";}

    public function analyze(LandscapeAnalysisContext $context): void{
        $map=new TerrainMap(
            $context->getSizeX(),
            $context->getSizeZ()
        );

        foreach($context->getFormation()["cells"]??[] as $cell){
            if(!is_array($cell)){
                continue;
            }

            $x=(int)($cell["x"]??-1);
            $z=(int)($cell["z"]??-1);

            if($x<0 || $x>=$context->getSizeX()
                || $z<0 || $z>=$context->getSizeZ()){
                continue;
            }

            $state=$cell["state"]??[];

            $sector=new TerrainSector(
                $x,
                $z,
                (float)($state["stress"]??0.0),
                (float)($state["deformation"]??0.0),
                (int)($state["fragmentId"]??-1),
                (bool)($state["land"]??false)
            );

            $this->buildLayers(
                $sector,
                $state["layers"]??[],
                $context->getWaterLevel()
            );

            $map->addSector($sector);
        }

        $map->connectNeighbours();
        $context->setTerrainMap($map);
    }

    private function buildLayers(
        TerrainSector $sector,
        array $sourceLayers,
        int $waterLevel
    ): void{
        $profile=TerrainDeformationProfile::get(
            $sector->getStress()
        );

        $currentY=0.0;

        foreach($sourceLayers as $source){
            if(!is_array($source) || ($source["type"]??"")==="technical"){
                continue;
            }

            $layer=new TerrainLayer(
                $source["components"]??[],
                (float)($source["amount"]??0.0),
                (float)($source["compression"]??0.0),
                (float)($source["stress"]??0.0),
                (float)($source["fraction"]??0.0),
                (float)($source["waterImpact"]??0.0),
                (float)($source["waterContent"]??0.0),
                $this->registry
            );

            if($layer->getHeight()<=0.0){
                continue;
            }

            $this->createFragments(
                $sector,
                $layer,
                $profile,
                $currentY
            );

            $sector->addLayer($layer);
            $currentY+=$layer->getHeight();
        }

        $sector->setHeight($currentY);
        $sector->setFragmentation(
            $profile["roughness"]
        );
    }

    private function createFragments(
        TerrainSector $sector,
        TerrainLayer $layer,
        array $profile,
        float $baseY
    ): void{
        $components=$layer->getComponents();
        $total=0.0;

        foreach($components as $component){
            $total+=$component["amount"];
        }

        if($total<=0.0){
            return;
        }

        $count=$profile["fragments"];
        $width=1.0/$count;

        foreach($components as $rock=>$component){
            $componentHeight=$layer->getHeight()
                *($component["amount"]/$total);

            if($componentHeight<=0.0){
                continue;
            }

            for($i=0;$i<$count;++$i){
                $fragmentWidth=$width;
                $fragmentAmount=$component["amount"]/$count;

                $rotationSeed=$this->noise(
                    $sector->getX(),
                    $sector->getZ(),
                    $i,
                    $rock
                );

                $rotationX=$rotationSeed*$profile["tilt"];
                $rotationZ=(1.0-$rotationSeed)*$profile["tilt"];

                // Низкий стресс даёт почти горизонтальные пласты.
                // Высокий стресс допускает почти вертикальную ориентацию.
                $fragment=new LayerFragment(
                    $this->nextFragmentId++,
                    $rock,
                    $sector->getX()+$i*$fragmentWidth,
                    $baseY,
                    $sector->getZ(),
                    $fragmentWidth,
                    $componentHeight,
                    1.0,
                    $rotationX,
                    0.0,
                    $rotationZ,
                    $fragmentAmount
                );

                $layer->addFragment($fragment);
            }
        }
    }

    private function noise(
        int $x,
        int $z,
        int $index,
        string $rock
    ): float{
        $value=sin(
            $x*12.9898+
            $z*78.233+
            $index*37.719+
            crc32($rock)*0.0001
        )*43758.5453;

        return $value-floor($value);
    }
}