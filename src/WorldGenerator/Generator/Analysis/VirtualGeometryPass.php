<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainDeformationProfile;
use WorldGenerator\Generator\Analysis\Geometry\TerrainLayer;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;
use WorldGenerator\Generator\Analysis\Geometry\GeometryStore;
use WorldGenerator\Generator\Geology\RockRegistry;
use WorldGenerator\Generator\Geology\RockTransformationCatalog;

final class VirtualGeometryPass extends AbstractLandscapePass{
/* 	Это точка входа всего этапа. 
	Он читает formation.json, создаёт сектора и пласты, формирует фрагменты, а затем связывает соседние сектора. */
    private const SECTOR_SIZE=48;
    private const SECTOR_AREA=2304;
    private const FRACTION_EXPONENT=1.1798210375848124;
	private const MAX_FRAGMENTS_PER_LAYER=32;

    private RockRegistry $registry;
    private int $nextFragmentId=1;
	private GeometryStore $geometryStore;
	
    public function __construct(GeometryStore $geometryStore){
		$this->registry=new RockRegistry();
		$this->geometryStore=$geometryStore;
	}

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
			$eruptionCount=max(0,(int)($state["eruptionCount"]??0));

			$sector=new TerrainSector(
				$x,
				$z,
				(float)($state["stress"]??0.0),
				(float)($state["deformation"]??0.0),
				(int)($state["fragmentId"]??-1),
				(bool)($state["land"]??false)
			);
			$sectorProfile=TerrainDeformationProfile::get($sector->getStress());
			$sectorRotationMatrix=$this->resolveSectorRotation($state,$sectorProfile["tilt"]);
			$this->buildLayers(
				$context,
				$sector,
				$state["layers"]??[],
				$eruptionCount,
				$sectorRotationMatrix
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
		int $eruptionCount,
		array $sectorRotationMatrix
	): void{
		$profile=TerrainDeformationProfile::get($sector->getStress());
		$sectorBaseY=(float)$context->getFoundationHeight($sector->getX(),$sector->getZ());
		$currentY=$sectorBaseY;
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
			$layerIndex=count($sector->getLayers());
			$layer->setGeometryStore(
				$this->geometryStore,
				$sector->getX(),
				$sector->getZ(),
				$layerIndex
			);
			if($layer->getHeight()<=0.0){
				continue;
			}
			// История принадлежит конкретному слою.
			$movementHistory=$source["movementHistory"]??[];
			if(!is_array($movementHistory))$movementHistory=[];
			$layerRotationMatrix=$this->resolveMovementRotation(
				$movementHistory,
				$layer->getStress()
			);
			$shape=$this->resolveMovementShape(
				$movementHistory,
				$layer->getHardness(),
				$layer->getBrittleness()
			);
			$this->createFragments(
				$context,
				$sector,
				$layer,
				$profile,
				$currentY,
				$sectorBaseY,
				$sectorRotationMatrix,
				$layerRotationMatrix,
				$eruptionCount,
				$shape
			);
			$sector->addLayer($layer);
			$layer->saveGeometry();
			$layer->unloadGeometry();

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
		array $sectorRotationMatrix,
		array $layerRotationMatrix,
		int $eruptionCount,
		array $shape
	): void{
        $components=$layer->getComponents();
        $totalAmount=0.0;
		$sectorOriginX=$sector->getX()*self::SECTOR_SIZE;
		$sectorOriginZ=$sector->getZ()*self::SECTOR_SIZE;

		$sectorPivot=[
			$sectorOriginX+24.0,
			$sectorBaseY,
			$sectorOriginZ+24.0
		];

		// Центр всего слоя, а не отдельного фрагмента.
		$originalLayerPivot=[
			$sectorOriginX+24.0,
			$baseY+$layer->getHeight()/2.0,
			$sectorOriginZ+24.0
		];

		// Индивидуальный центр слоя после общего вращения сектора.
		$layerPivot=$this->transformPoint(
			$originalLayerPivot,
			$sectorPivot,
			$sectorRotationMatrix
		);
        foreach($components as $component){
            $totalAmount+=$component["amount"];
        }
        if($totalAmount<=0.0){
            return;
        }
        $compression=max(0.0,min(100.0,$layer->getCompression()))/100.0;
		$fraction=$layer->getFraction();
		$smoothness=max(0.0,min(1.0,$layer->getWaterImpact()/100.0));
		// Желаемый объём фрагмента согласно fraction.
		$targetVolume=max(1.0,ceil(self::SECTOR_AREA*pow(1.0-$fraction,self::FRACTION_EXPONENT)));
		// Ограничиваем суммарное количество фрагментов слоя.
		// Каждому компоненту оставляем минимум один фрагмент.
		$layerVolume=$layer->getHeight()*self::SECTOR_AREA;
		$componentCount=count($components);
		$fragmentBudget=max(self::MAX_FRAGMENTS_PER_LAYER,$componentCount);
		$usableFragments=max(1,$fragmentBudget-$componentCount);
		// Увеличиваем размер фрагмента, если исходная дробность
		// привела бы к превышению установленного бюджета.
		$minimumVolume=$layerVolume/$usableFragments;
		$targetVolume=max($targetVolume,$minimumVolume);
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
				
				// Исходный центр фрагмента.
				$centerX=$x+$width/2.0;
				$centerY=$y+1.0+$height/2.0;
				$centerZ=$z+$depth/2.0;
				$originalCenter=[$centerX,$centerY,$centerZ];

				// 1. Общее вращение сектора.
				$center=$this->transformPoint(
					$originalCenter,
					$sectorPivot,
					$sectorRotationMatrix
				);

				// 2. Индивидуальное вращение всего слоя.
				$center=$this->transformPoint(
					$center,
					$layerPivot,
					$layerRotationMatrix
				);

				// Вулканическое вращение остаётся последним и локальным для чанка.
				$volcanoRotationMatrix=[
					[1.0,0.0,0.0],
					[0.0,1.0,0.0],
					[0.0,0.0,1.0]
				];

				$volcanoPivot=$center;

				$chunkX=max(0,min(2,(int)floor(($center[0]-$sectorOriginX)/16.0)));
				$chunkZ=max(0,min(2,(int)floor(($center[2]-$sectorOriginZ)/16.0)));

				if($eruptionCount>0 && ($chunkX!==1 || $chunkZ!==1)){
					$directionX=$chunkX-1;
					$directionZ=$chunkZ-1;

					$localAxis=[
						(float)$directionZ,
						0.0,
						(float)-$directionX
					];

					$worldAxis=$this->transformVector(
						$localAxis,
						$sectorRotationMatrix
					);
					$worldAxis=$this->transformVector(
						$worldAxis,
						$layerRotationMatrix
					);

					$volcanoRotationMatrix=$this->createAxisRotation(
						$worldAxis,
						-deg2rad((float)$eruptionCount)
					);

					$chunkPivot=[
						$sectorOriginX+$chunkX*16.0+8.0,
						$sectorBaseY,
						$sectorOriginZ+$chunkZ*16.0+8.0
					];

					$volcanoPivot=$this->transformPoint(
						$chunkPivot,
						$sectorPivot,
						$sectorRotationMatrix
					);
					$volcanoPivot=$this->transformPoint(
						$volcanoPivot,
						$layerPivot,
						$layerRotationMatrix
					);

					$center=$this->transformPoint(
						$center,
						$volcanoPivot,
						$volcanoRotationMatrix
					);
				}

				// Полная ориентация: сектор -> слой -> вулкан.
				$fragmentRotationMatrix=$this->multiplyMatrices(
					$volcanoRotationMatrix,
					$this->multiplyMatrices(
						$layerRotationMatrix,
						$sectorRotationMatrix
					)
				);

				// Возвращаем координаты нижнего угла фрагмента.
				$x=$center[0]-$width/2.0;
				$y=$center[1]-1.0-$height/2.0;
				$z=$center[2]-$depth/2.0;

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
					0.0,
					0.0,
					0.0,
					$fragmentAmount,
					$volume,
					$smoothness,
					$outputRock==="EMPTY",
					$fragmentRotationMatrix,
					$shape["directionX"],
					$shape["directionZ"],
					$shape["frontRoundness"],
					$shape["tailLength"],
					$sectorPivot,
					$originalCenter,
					$volcanoPivot,
					$volcanoRotationMatrix,
					$layer->getHeight(),
					$sectorRotationMatrix,
					$layerPivot,
					$layerRotationMatrix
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
	
	/* Последовательно накапливает вращения вокруг глобальных осей.
	 * Каждое событие применяется к уже накопленной ориентации
	 * слева: result = eventRotation * result.
	 * @return array<array<float>> */
	private function resolveMovementRotation(array $history,float $tilt): array{
		$result=[
			[1.0,0.0,0.0],
			[0.0,1.0,0.0],
			[0.0,0.0,1.0]
		];
		foreach($history as $entry){
			if(!is_array($entry) || count($entry)<3)continue;
			$directionId=(float)$entry[2];
			if($directionId<1.0 || $directionId>=9.0)continue;
			[$movementX,$movementZ]=$this->resolveDirectionVector($directionId);
			$length=sqrt($movementX*$movementX+$movementZ*$movementZ);
			if($length<=0.000001)continue;
			$movementX/=$length;
			$movementZ/=$length;
			$diagonal=($movementX!==0.0 && $movementZ!==0.0)?0.5:1.0;
			$rotationX=deg2rad($tilt*$movementZ*$diagonal);
			$rotationZ=deg2rad($tilt*$movementX*$diagonal);
			$rotation=$this->multiplyMatrices($this->createRotationZ($rotationZ),$this->createRotationX($rotationX));
			$result=$this->multiplyMatrices($rotation,$result);
		}
		return $result;
	}

	private function createRotationX(float $angle): array{
		$cos=cos($angle);
		$sin=sin($angle);
		return [
			[1.0,0.0,0.0],
			[0.0,$cos,-$sin],
			[0.0,$sin,$cos]
		];
	}

	private function createRotationZ(float $angle): array{
		$cos=cos($angle);
		$sin=sin($angle);
		return [
			[$cos,-$sin,0.0],
			[$sin,$cos,0.0],
			[0.0,0.0,1.0]
		];
	}

	/* Умножение матриц 3x3. */
	private function multiplyMatrices(array $a,array $b): array{
		$result=[
			[0.0,0.0,0.0],
			[0.0,0.0,0.0],
			[0.0,0.0,0.0]
		];
		for($row=0;$row<3;++$row){
			for($column=0;$column<3;++$column){
				for($i=0;$i<3;++$i){
					$result[$row][$column]+=$a[$row][$i]*$b[$i][$column];
				}
			}
		}
		return $result;
	}
	
	/* Преобразует точку относительно заданного центра. */
	private function transformPoint(
		array $point,
		array $pivot,
		array $matrix
	): array{
		$x=$point[0]-$pivot[0];
		$y=$point[1]-$pivot[1];
		$z=$point[2]-$pivot[2];
		return [
			$pivot[0]+$matrix[0][0]*$x+$matrix[0][1]*$y+$matrix[0][2]*$z,
			$pivot[1]+$matrix[1][0]*$x+$matrix[1][1]*$y+$matrix[1][2]*$z,
			$pivot[2]+$matrix[2][0]*$x+$matrix[2][1]*$y+$matrix[2][2]*$z
		];
	}

	/* Преобразует направление без переноса. */
	private function transformVector(array $vector,array $matrix): array{
		$x=$vector[0];
		$y=$vector[1];
		$z=$vector[2];
		return [
			$matrix[0][0]*$x+$matrix[0][1]*$y+$matrix[0][2]*$z,
			$matrix[1][0]*$x+$matrix[1][1]*$y+$matrix[1][2]*$z,
			$matrix[2][0]*$x+$matrix[2][1]*$y+$matrix[2][2]*$z
		];
	}

	/* Создаёт вращение вокруг произвольной оси.
	 * Используется формула Родрига. */
	private function createAxisRotation(array $axis,float $angle): array{
		$length=sqrt(
			$axis[0]*$axis[0]+
			$axis[1]*$axis[1]+
			$axis[2]*$axis[2]
		);
		if($length<=0.000001){
			return [
				[1.0,0.0,0.0],
				[0.0,1.0,0.0],
				[0.0,0.0,1.0]
			];
		}
		$x=$axis[0]/$length;
		$y=$axis[1]/$length;
		$z=$axis[2]/$length;
		$c=cos($angle);
		$s=sin($angle);
		$t=1.0-$c;
		return [
			[
				$t*$x*$x+$c,
				$t*$x*$y-$s*$z,
				$t*$x*$z+$s*$y
			],
			[
				$t*$x*$y+$s*$z,
				$t*$y*$y+$c,
				$t*$y*$z-$s*$x
			],
			[
				$t*$x*$z-$s*$y,
				$t*$y*$z+$s*$x,
				$t*$z*$z+$c
			]
		];
	}
	
	private function resolveMovementShape(
		array $history,
		float $hardness,
		float $brittleness
	): array{
		$sumX=0.0;
		$sumZ=0.0;
		$count=0;
		foreach($history as $entry){
			if(!is_array($entry) || count($entry)<3)continue;
			$directionId=(float)$entry[2];
			if($directionId<1.0 || $directionId>=9.0)continue;
			[$directionX,$directionZ]=$this->resolveDirectionVector($directionId);
			$length=sqrt($directionX*$directionX+$directionZ*$directionZ);
			if($length<=0.000001)continue;
			$sumX+=$directionX/$length;
			$sumZ+=$directionZ/$length;
			++$count;
		}
		$length=sqrt($sumX*$sumX+$sumZ*$sumZ);
		if($count===0 || $length<=0.000001){
			return [
				"directionX"=>0.0,
				"directionZ"=>0.0,
				"frontRoundness"=>0.0,
				"tailLength"=>0.0
			];
		}
		$intensity=min(1.0,$count/3.0);
		return [
			"directionX"=>$sumX/$length,
			"directionZ"=>$sumZ/$length,
			"frontRoundness"=>$intensity*(1.0-max(0.0,min(1.0,$hardness))),
			"tailLength"=>$intensity*max(0.0,min(1.0,$brittleness))
		];
	}
	
	private function resolveDirectionVector(float $directionId): array{
		$directions=[
			1=>[-1.0,-1.0],
			2=>[0.0,-1.0],
			3=>[1.0,-1.0],
			4=>[1.0,0.0],
			5=>[1.0,1.0],
			6=>[0.0,1.0],
			7=>[-1.0,1.0],
			8=>[-1.0,0.0]
		];
		$directionId=fmod($directionId-1.0,8.0)+1.0;
		$lower=(int)floor($directionId);
		$upper=$lower===8?1:$lower+1;
		$fraction=$directionId-$lower;
		$a=$directions[$lower];
		$b=$directions[$upper];
		return [$a[0]+($b[0]-$a[0])*$fraction,$a[1]+($b[1]-$a[1])*$fraction];
	}
	
	// Метод расчёта секторного вращения
	private function resolveSectorRotation(array $state,float $stress): array{
		$history=$state["movementHistory"]??[];
		if(is_array($history) && $history!==[]){
			return $this->resolveMovementRotation($history,$stress);
		}
		$movement=$state["movement"]["current"]??null;
		if(!is_array($movement)){
			return $this->identityMatrix();
		}
		$x=(float)($movement["x"]??0.0);
		$z=(float)($movement["z"]??0.0);
		$length=sqrt($x*$x+$z*$z);
		if($length<=0.000001 || $stress<=0.0){
			return $this->identityMatrix();
		}
		$x/=$length;
		$z/=$length;
		$axis=[-$z,0.0,$x];
		return $this->createAxisRotation($axis,deg2rad($stress));
	}

	private function identityMatrix(): array{
		return [
			[1.0,0.0,0.0],
			[0.0,1.0,0.0],
			[0.0,0.0,1.0]
		];
	}
}