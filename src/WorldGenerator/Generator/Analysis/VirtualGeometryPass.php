<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainDeformationProfile;
use WorldGenerator\Generator\Analysis\Geometry\TerrainLayer;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;
use WorldGenerator\Generator\Geology\RockRegistry;
use WorldGenerator\Generator\Geology\RockTransformationCatalog;

final class VirtualGeometryPass extends AbstractLandscapePass{
/* 	Это точка входа всего этапа. 
	Он читает formation.json, создаёт сектора и пласты, формирует фрагменты, а затем связывает соседние сектора. */
    private const SECTOR_SIZE=48;
    private const SECTOR_AREA=2304;
    private const FRACTION_EXPONENT=1.1798210375848124;

    private RockRegistry $registry;
    private int $nextFragmentId=1;

    public function __construct(){$this->registry=new RockRegistry();}

    public function getName(): string{return "virtual_geometry";}

    public function analyze(LandscapeAnalysisContext $context): void{
        $map=new TerrainMap($context->getSizeX(),$context->getSizeZ());
        foreach($context->getFormation()["cells"]??[] as $cell){
            if(!is_array($cell)){
                continue;
            }
            $x=(int)($cell["x"]??-1);
            $z=(int)($cell["z"]??-1);
            if($x<0 || $x>=$context->getSizeX() || $z<0 || $z>=$context->getSizeZ()){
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
            $sector->setTerrainProfile($context->getSurfaceHeight($x,$z),$context->getWaterLevel());
			[$movementX,$movementZ]=$this->resolveMovementDirection($state["movementHistory"]??[]);
			$this->buildLayers(
				$context,
				$sector,
				$state["layers"]??[],
				$movementX,
				$movementZ
			);
            $map->addSector($sector);
        }

        $map->connectNeighbours();
        $context->setTerrainMap($map);
    }

    private function buildLayers(
		LandscapeAnalysisContext $context,
		TerrainSector $sector,
		array $sourceLayers,
		float $movementX,
		float $movementZ
	): void{
		$sectorBaseY=(float)$context->getFoundationHeight($sector->getX(),$sector->getZ());
		$currentY=$sectorBaseY;
        $profile=TerrainDeformationProfile::get($sector->getStress());
        $currentY=(float)$context->getFoundationHeight($sector->getX(),$sector->getZ());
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
				$context,
				$sector,
				$layer,
				$profile,
				$currentY,
				$sectorBaseY,
				$movementX,
				$movementZ
			);
            $sector->addLayer($layer);
            $currentY+=$layer->getHeight();
        }
        $sector->setHeight($currentY);
        $sector->setFragmentation($profile["roughness"]);
    }

    private function createFragments(
		LandscapeAnalysisContext $context,
		TerrainSector $sector,
		TerrainLayer $layer,
		array $profile,
		float $baseY,
		float $sectorBaseY,
		float $movementX,
		float $movementZ
	): void{
        $components=$layer->getComponents();
        $totalAmount=0.0;
        foreach($components as $component){
            $totalAmount+=$component["amount"];
        }
        if($totalAmount<=0.0){
            return;
        }
        $compression=max(0.0,min(100.0,$layer->getCompression()))/100.0;
        $fraction=$layer->getFraction();
        $targetVolume=max(1.0,ceil(self::SECTOR_AREA*pow(1.0-$fraction,self::FRACTION_EXPONENT)));
        $smoothness=max(0.0,min(1.0,$layer->getWaterImpact()/100.0));
        foreach($components as $rock=>$component){
            $share=$component["amount"]/$totalAmount;
            if($share<=0.0){
                continue;
            }
            $componentVolume=$layer->getHeight()*self::SECTOR_AREA*$share;
            if($componentVolume<=0.0){
                continue;
            }
            // Выбираем разновидность только для базовой категории.
            // Уже конкретные ID остаются без изменений.
            $outputRock=$this->resolveVariantId($rock,$sector->getX(),$sector->getZ());
            $remainingVolume=$componentVolume;
            $fragmentIndex=0;
            while($remainingVolume>0.000001){
                $volume=min($targetVolume,$remainingVolume);
                $dimensions=$this->calculateDimensions($volume,$compression);
                $tilt=$profile["tilt"];
				$diagonal=($movementX!==0.0 && $movementZ!==0.0)?0.5:1.0;
				$rotationX=$tilt*$movementZ*$diagonal;
				$rotationZ=$tilt*$movementX*$diagonal;
                $width=$dimensions["width"];
                $height=$dimensions["height"];
                $depth=$dimensions["depth"];
                $slotsX=max(1,(int)floor(self::SECTOR_SIZE/$width));
                $slotsZ=max(1,(int)floor(self::SECTOR_SIZE/$depth));
                $slotX=$fragmentIndex%$slotsX;
                $slotZ=intdiv($fragmentIndex,$slotsX)%$slotsZ;
                $slotY=intdiv($fragmentIndex,$slotsX*$slotsZ);
                $x=$sector->getX()*self::SECTOR_SIZE+$slotX*$width;
                $z=$sector->getZ()*self::SECTOR_SIZE+$slotZ*$depth;
                $y=$baseY+$slotY*$height;
				$localFoundationY=$context->getFoundationHeightAtBlock(
					(int)floor($x+$width/2.0),
					(int)floor($z+$depth/2.0)
				);
				$y+=$localFoundationY-$sectorBaseY;
                $fragmentAmount=$component["amount"]*($volume/$componentVolume);
                $fragment=new LayerFragment(
                    $this->nextFragmentId++,
                    $outputRock,
                    $x,
                    $y,
                    $z,
                    $width,
                    $height,
                    $depth,
                    $rotationX,
                    0.0,
                    $rotationZ,
                    $fragmentAmount,
                    $volume,
                    $smoothness,
                    $outputRock==="EMPTY"
                );
                $layer->addFragment($fragment);
                $remainingVolume-=$volume;
                ++$fragmentIndex;
            }
        }
    }

    /* Выбирает разновидность по весам из каталога.
     * Выбор детерминированный для конкретного сектора. */
    private function resolveVariantId(
        string $rock,
        int $x,
        int $z
    ): string{
        $variants=RockTransformationCatalog::getVariantRules()[$rock]??[];
        if($variants===[]){
            return $rock;
        }
        $validVariants=[];
        $totalWeight=0.0;
        foreach($variants as $variantId=>$weight){
            $variantId=(string)$variantId;
            $weight=(float)$weight;
            if($weight<=0.0 || !$this->registry->has($variantId)){
                continue;
            }
            $validVariants[$variantId]=$weight;
            $totalWeight+=$weight;
        }
        if($totalWeight<=0.0){
            return $rock;
        }
        $roll=$this->noise($x,$z,0,$rock)*$totalWeight;
        foreach($validVariants as $variantId=>$weight){
            $roll-=$weight;
            if($roll<0.0){
                return $variantId;
            }
        }
        return (string)array_key_last($validVariants);
    }

    private function calculateDimensions(
        float $volume,
        float $compression
    ): array{
        $volume=max(0.000001,$volume);
        $cubeSide=pow($volume,1.0/3.0);
        $height=max(1.0,$cubeSide*(1.0-$compression)+$compression);
        $horizontalSide=sqrt($volume/$height);
        return [
            "width"=>$horizontalSide,
            "height"=>$height,
            "depth"=>$horizontalSide
        ];
    }

    private function noise(
        int $x,
        int $z,
        int $index,
        string $rock
    ): float{
        $value=sin($x*12.9898+$z*78.233+$index*37.719+crc32($rock)*0.0001)*43758.5453;
        return $value-floor($value);
    }
	
	private function resolveMovementDirection(array $history): array{
		$directions=[
			1=>[-1,-1],
			2=>[0,-1],
			3=>[1,-1],
			4=>[1,0],
			5=>[1,1],
			6=>[0,1],
			7=>[-1,1],
			8=>[-1,0]
		];

		$sumX=0.0;
		$sumZ=0.0;
		$last=null;

		foreach($history as $entry){
			if(!is_array($entry) || !isset($entry[2])){
				continue;
			}
			$direction=$directions[(int)$entry[2]]??null;
			if($direction===null){
				continue;
			}
			$sumX+=$direction[0];
			$sumZ+=$direction[1];
			$last=$direction;
		}

		$length=sqrt($sumX*$sumX+$sumZ*$sumZ);
		// Если противоположные движения взаимно компенсировались,
		// используем последнее зарегистрированное направление.
		if($length<0.000001){
			if($last===null){
				return [0.0,0.0];
			}
			$sumX=$last[0];
			$sumZ=$last[1];
			$length=sqrt($sumX*$sumX+$sumZ*$sumZ);
		}
		return [
			$sumX/$length,
			$sumZ/$length
		];
	}
}