<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;
use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;

final class BlockPlacementPass extends AbstractLandscapePass{

    private const SECTOR_SIZE=48;
    private const CHUNK_SIZE=16;

    private RockBlockMapper $blockMapper;

/*	@var array<string,list<array{
	fragment:LayerFragment,
	minX:int,
	maxX:int,
	minY:int,
	maxY:int,
	minZ:int,
	maxZ:int }>> */
    private array $chunkFragments=[];

    public function __construct(RockBlockMapper $blockMapper){
        $this->blockMapper=$blockMapper;
    }

    public function getName(): string{
        return "block_placement";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        $this->chunkFragments=[];
        $map=$context->getTerrainMap();
        if($map===null){
            return;
        }
        foreach($map->getSectors() as $sector){
            foreach($sector->getLayers() as $layer){
                foreach($layer->getFragments() as $fragment){
                    $bounds=$this->getFragmentBounds($fragment);
                    $minChunkX=intdiv($bounds["minX"],self::CHUNK_SIZE);
                    $maxChunkX=intdiv($bounds["maxX"],self::CHUNK_SIZE);
                    $minChunkZ=intdiv($bounds["minZ"],self::CHUNK_SIZE);
                    $maxChunkZ=intdiv($bounds["maxZ"],self::CHUNK_SIZE);
                    for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                        for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){
                            $key=$this->chunkKey($chunkX,$chunkZ);
                            $this->chunkFragments[$key][]=[
                                "fragment"=>$fragment,
                                "minX"=>$bounds["minX"],
                                "maxX"=>$bounds["maxX"],
                                "minY"=>$bounds["minY"],
                                "maxY"=>$bounds["maxY"],
                                "minZ"=>$bounds["minZ"],
                                "maxZ"=>$bounds["maxZ"]
                            ];
                        }
                    }
                }
            }
        }
    }

    public function generateChunk(
        LandscapeAnalysisContext $context,
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        $key=$this->chunkKey($chunkX,$chunkZ);
        $fragments=$this->chunkFragments[$key]??[];
        if($fragments===[]){
            return;
        }
        $startX=$chunkX*self::CHUNK_SIZE;
        $startZ=$chunkZ*self::CHUNK_SIZE;
        $endX=$startX+self::CHUNK_SIZE-1;
        $endZ=$startZ+self::CHUNK_SIZE-1;
        // TEMPORARY STUB: запрещаем размещение блоков выше Y=200.
		$worldMaxY=min($context->getWorldHeight()-1,LandscapeAnalysisContext::MAX_BLOCK_Y);
        foreach($fragments as $entry){
            $fragment=$entry["fragment"];
            $minX=max($startX,$entry["minX"],0);
            $maxX=min($endX,$entry["maxX"],$context->getBlockSizeX()-1);
            $minY=max(1,$entry["minY"]);
            $maxY=min($worldMaxY,$entry["maxY"]);
            $minZ=max($startZ,$entry["minZ"],0);
            $maxZ=min($endZ,$entry["maxZ"],$context->getBlockSizeZ()-1);
            if($minX>$maxX || $minY>$maxY || $minZ>$maxZ){
                continue;
            }
            $rock=$fragment->getRock();
            $block=$rock==="EMPTY"?VanillaBlocks::AIR():$this->blockMapper->getBlock($rock);
            $centerX=$fragment->getX()+$fragment->getWidth()/2.0;
            $centerY=$fragment->getY()+1.0+$fragment->getHeight()/2.0;
            $centerZ=$fragment->getZ()+$fragment->getDepth()/2.0;
            for($x=$minX;$x<=$maxX;++$x){
                for($y=$minY;$y<=$maxY;++$y){
                    for($z=$minZ;$z<=$maxZ;++$z){
                        if(!$this->containsBlock(
							$fragment,
							$x+0.5,
							$y+0.5,
							$z+0.5
						)){
                            continue;
                        }
                        $world->setBlockAt($x,$y,$z,$block);
                    }
                }
            }
        }
    }

	/* Проверяет, находится ли центр блока внутри повёрнутого фрагмента. */
	private function containsBlock(
		LayerFragment $fragment,
		float $worldX,
		float $worldY,
		float $worldZ
	): bool{
		// 1. Отменяем вулканический наклон.
		$volcanoMatrix=$fragment->getVolcanoRotationMatrix();
		$volcanoPivot=$fragment->getVolcanoPivot();

		$point=$this->transformPoint(
			[$worldX,$worldY,$worldZ],
			$volcanoPivot,
			$this->transposeMatrix($volcanoMatrix)
		);

		// 2. Отменяем индивидуальное вращение слоя.
		$layerMatrix=$fragment->getLayerRotationMatrix();
		$layerPivot=$fragment->getLayerPivot();

		$point=$this->transformPoint(
			$point,
			$layerPivot,
			$this->transposeMatrix($layerMatrix)
		);

		// 3. Отменяем общее вращение сектора.
		$sectorPivot=$fragment->getSectorPivot();
		$sectorMatrix=$fragment->getSectorRotationMatrix();

		$point=$this->transformPoint(
			$point,
			$sectorPivot,
			$this->transposeMatrix($sectorMatrix)
		);

		$originalCenter=$fragment->getOriginalCenter();

		$halfX=$fragment->getWidth()/2.0;
		$halfY=$fragment->getHeight()/2.0;
		$halfZ=$fragment->getDepth()/2.0;

		$directionX=$fragment->getShapeDirectionX();
		$directionZ=$fragment->getShapeDirectionZ();
		$front=$fragment->getFrontRoundness();
		$tail=$fragment->getTailLength();

		$localX=$point[0]-$originalCenter[0];
		$localY=$point[1]-$originalCenter[1];
		$localZ=$point[2]-$originalCenter[2];

		if(($front<=0.000001 && $tail<=0.000001) || ($directionX===0.0 && $directionZ===0.0)){
			return abs($localX)<=$halfX && abs($localY)<=$halfY && abs($localZ)<=$halfZ;
		}

		// Деформация рассчитывается относительно всего сектора 48×48.
		$sectorX=$point[0]-$sectorPivot[0];
		$sectorZ=$point[2]-$sectorPivot[2];

		$longitudinal=$sectorX*$directionX+$sectorZ*$directionZ;
		$transverse=-$sectorX*$directionZ+$sectorZ*$directionX;

		$halfLongitudinal=24.0*(abs($directionX)+abs($directionZ));
		$halfTransverse=24.0*(abs($directionX)+abs($directionZ));

		if($halfLongitudinal<=0.000001 || $halfTransverse<=0.000001){
			return false;
		}

		// Восстанавливаем исходную продольную координату.
		$transverseRatio=min(1.0,abs($transverse)/$halfTransverse);
		$tailShift=$tail*$halfLongitudinal*$transverseRatio*$transverseRatio;
		$originalLongitudinal=$longitudinal+$tailShift;

		$rearFactor=max(
			0.0,
			min(1.0,0.5-$originalLongitudinal/(2.0*$halfLongitudinal))
		);

		$compressionFactor=max(0.35,1.0-0.65*$tail*$rearFactor);

		$originalTransverse=$transverse/$compressionFactor;

		// Общее скругление передней части пласта.
		$u=max(0.0,min(1.0,$originalLongitudinal/$halfLongitudinal));
		$v=min(1.0,abs($originalTransverse)/$halfTransverse);

		$lift=$front*$fragment->getShapeHeight()*$u*$u*(1.0-$v*$v);

		$originalY=$localY-$lift;
		$originalY*=$compressionFactor;

		// Возвращаем координаты в исходную систему сектора.
		$originalSectorX=$originalLongitudinal*$directionX-$originalTransverse*$directionZ;
		$originalSectorZ=$originalLongitudinal*$directionZ+$originalTransverse*$directionX;

		$originalX=$sectorPivot[0]+$originalSectorX-$originalCenter[0];
		$originalZ=$sectorPivot[2]+$originalSectorZ-$originalCenter[2];

		return abs($originalX)<=$halfX &&
			abs($originalY)<=$halfY &&
			abs($originalZ)<=$halfZ;
	}

	/* Рассчитывает ограничивающий AABB повёрнутого фрагмента. */
	private function getFragmentBounds(LayerFragment $fragment): array{
		$center=$fragment->getOriginalCenter();
		$pivot=$fragment->getSectorPivot();

		$halfX=$fragment->getWidth()/2.0;
		$halfY=$fragment->getHeight()/2.0;
		$halfZ=$fragment->getDepth()/2.0;

		$directionX=$fragment->getShapeDirectionX();
		$directionZ=$fragment->getShapeDirectionZ();

		$tail=$fragment->getTailLength();
		$front=$fragment->getFrontRoundness();

		$shift=$tail*24.0*(abs($directionX)+abs($directionZ));

		$expandX=abs($directionX)*$shift;
		$expandZ=abs($directionZ)*$shift;

		$minimumCompression=max(0.35,1.0-0.65*$tail);

		$halfY=$halfY/$minimumCompression+$front*$fragment->getShapeHeight();
		$halfX+=$expandX;
		$halfZ+=$expandZ;

		$sectorMatrix=$fragment->getSectorRotationMatrix();
		$volcanoMatrix=$fragment->getVolcanoRotationMatrix();
		$volcanoPivot=$fragment->getVolcanoPivot();

		$minX=INF;
		$minY=INF;
		$minZ=INF;
		$maxX=-INF;
		$maxY=-INF;
		$maxZ=-INF;

		for($ix=-1;$ix<=1;$ix+=2){
			for($iy=-1;$iy<=1;$iy+=2){
				for($iz=-1;$iz<=1;$iz+=2){
					$point=[
						$center[0]+$ix*$halfX,
						$center[1]+$iy*$halfY,
						$center[2]+$iz*$halfZ
					];

					$point=$this->transformPoint(
						$point,
						$pivot,
						$sectorMatrix
					);

					$point=$this->transformPoint(
						$point,
						$fragment->getLayerPivot(),
						$fragment->getLayerRotationMatrix()
					);

					$point=$this->transformPoint(
						$point,
						$volcanoPivot,
						$volcanoMatrix
					);

					$minX=min($minX,$point[0]);
					$minY=min($minY,$point[1]);
					$minZ=min($minZ,$point[2]);

					$maxX=max($maxX,$point[0]);
					$maxY=max($maxY,$point[1]);
					$maxZ=max($maxZ,$point[2]);
				}
			}
		}

		return [
			"minX"=>(int)floor($minX),
			"maxX"=>(int)ceil($maxX)-1,
			"minY"=>(int)floor($minY),
			"maxY"=>(int)ceil($maxY)-1,
			"minZ"=>(int)floor($minZ),
			"maxZ"=>(int)ceil($maxZ)-1
		];
	}
	
	/* Прямое преобразование локальной точки в мировую ориентацию фрагмента. */
	private function rotate(
		float $x,
		float $y,
		float $z,
		array $matrix
	): array{
		return [
			$matrix[0][0]*$x+$matrix[0][1]*$y+$matrix[0][2]*$z,
			$matrix[1][0]*$x+$matrix[1][1]*$y+$matrix[1][2]*$z,
			$matrix[2][0]*$x+$matrix[2][1]*$y+$matrix[2][2]*$z
		];
	}

    private function chunkKey(int $x,int $z): string{
        return $x.":".$z;
    }
	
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

	private function transposeMatrix(array $matrix): array{
		return [
			[$matrix[0][0],$matrix[1][0],$matrix[2][0]],
			[$matrix[0][1],$matrix[1][1],$matrix[2][1]],
			[$matrix[0][2],$matrix[1][2],$matrix[2][2]]
		];
	}
}