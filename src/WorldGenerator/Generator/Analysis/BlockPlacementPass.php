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
        $worldMaxY=$context->getWorldHeight()-1;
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
                            $x+0.5-$centerX,
                            $y+0.5-$centerY,
                            $z+0.5-$centerZ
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
		float $x,
		float $y,
		float $z
	): bool{
		$matrix=$fragment->getRotationMatrix();

		// Переход из мировых координат в локальные координаты после наклона.
		$localX=$matrix[0][0]*$x+$matrix[1][0]*$y+$matrix[2][0]*$z;
		$localY=$matrix[0][1]*$x+$matrix[1][1]*$y+$matrix[2][1]*$z;
		$localZ=$matrix[0][2]*$x+$matrix[1][2]*$y+$matrix[2][2]*$z;

		$halfX=$fragment->getWidth()/2.0;
		$halfY=$fragment->getHeight()/2.0;
		$halfZ=$fragment->getDepth()/2.0;

		$directionX=$fragment->getShapeDirectionX();
		$directionZ=$fragment->getShapeDirectionZ();
		$front=$fragment->getFrontRoundness();
		$tail=$fragment->getTailLength();

		if(($front<=0.000001 && $tail<=0.000001) || ($directionX===0.0 && $directionZ===0.0)){
			return abs($localX)<=$halfX && abs($localY)<=$halfY && abs($localZ)<=$halfZ;
		}

		// Продольная и поперечная оси движения.
		$longitudinal=$localX*$directionX+$localZ*$directionZ;
		$transverse=-$localX*$directionZ+$localZ*$directionX;

		$halfLongitudinal=abs($directionX)*$halfX+abs($directionZ)*$halfZ;
		$halfTransverse=abs($directionZ)*$halfX+abs($directionX)*$halfZ;

		if($halfLongitudinal<=0.000001 || $halfTransverse<=0.000001){
			return false;
		}

		// Сначала восстанавливаем исходную продольную координату.
		// Боковые части после деформации смещены назад.
		$transverseRatio=min(1.0,abs($transverse)/$halfTransverse);
		$tailShift=$tail*$halfLongitudinal*$transverseRatio*$transverseRatio;
		$originalLongitudinal=$longitudinal+$tailShift;

		// Коэффициент сжатия поперечного сечения.
		// Сзади он сильнее, спереди постепенно стремится к единице.
		$rearFactor=max(0.0,min(1.0,0.5-$originalLongitudinal/(2.0*$halfLongitudinal)));
		$compressionFactor=max(0.35,1.0-0.65*$tail*$rearFactor);

		// Восстанавливаем исходную ширину.
		$originalTransverse=$transverse/$compressionFactor;

		// Скругление передней части.
		$u=max(0.0,min(1.0,$originalLongitudinal/$halfLongitudinal));
		$v=min(1.0,abs($originalTransverse)/$halfTransverse);
		$lift=$front*$fragment->getHeight()*$u*$u*(1.0-$v*$v);

		// Высота компенсирует сжатие ширины.
		$originalY=($localY-$lift)*$compressionFactor;

		// Возвращаем координаты в исходную систему фрагмента.
		$originalX=$originalLongitudinal*$directionX-$originalTransverse*$directionZ;
		$originalZ=$originalLongitudinal*$directionZ+$originalTransverse*$directionX;

		return abs($originalX)<=$halfX && abs($originalZ)<=$halfZ && abs($originalY)<=$halfY;
	}

	/* Рассчитывает ограничивающий AABB повёрнутого фрагмента. */
	private function getFragmentBounds(LayerFragment $fragment): array{
		$centerX=$fragment->getX()+$fragment->getWidth()/2.0;
		$centerY=$fragment->getY()+1.0+$fragment->getHeight()/2.0;
		$centerZ=$fragment->getZ()+$fragment->getDepth()/2.0;
		$halfX=$fragment->getWidth()/2.0;
		$halfY=$fragment->getHeight()/2.0;
		$halfZ=$fragment->getDepth()/2.0;
		$directionX=$fragment->getShapeDirectionX();
		$directionZ=$fragment->getShapeDirectionZ();
		$tail=$fragment->getTailLength();
		$front=$fragment->getFrontRoundness();
		$halfLongitudinal=abs($directionX)*$halfX+abs($directionZ)*$halfZ;
		$halfTransverse=abs($directionZ)*$halfX+abs($directionX)*$halfZ;

		// Максимальное продольное вытягивание назад.
		$extendedLongitudinal=$halfLongitudinal*(1.0+$tail);

		// Максимальное сжатие ширины компенсируется увеличением высоты.
		$minimumCompression=max(0.35,1.0-0.65*$tail);
		$extendedHalfY=$halfY/$minimumCompression+$front*$fragment->getHeight();

		// Переводим расширенную область из осей движения в X/Z.
		$extendedHalfX=$extendedLongitudinal*abs($directionX)+$halfTransverse*abs($directionZ);
		$extendedHalfZ=$extendedLongitudinal*abs($directionZ)+$halfTransverse*abs($directionX);

		// При отсутствии деформации используем обычные размеры.
		if($directionX===0.0 && $directionZ===0.0){
			$extendedHalfX=$halfX;
			$extendedHalfZ=$halfZ;
			$extendedHalfY=$halfY;
		}

		$matrix=$fragment->getRotationMatrix();

		$minX=INF;
		$minY=INF;
		$minZ=INF;
		$maxX=-INF;
		$maxY=-INF;
		$maxZ=-INF;

		for($ix=-1;$ix<=1;$ix+=2){
			for($iy=-1;$iy<=1;$iy+=2){
				for($iz=-1;$iz<=1;$iz+=2){
					[$worldX,$worldY,$worldZ]=$this->rotate(
						$ix*$extendedHalfX,
						$iy*$extendedHalfY,
						$iz*$extendedHalfZ,
						$matrix
					);

					$worldX+=$centerX;
					$worldY+=$centerY;
					$worldZ+=$centerZ;

					$minX=min($minX,$worldX);
					$minY=min($minY,$worldY);
					$minZ=min($minZ,$worldZ);

					$maxX=max($maxX,$worldX);
					$maxY=max($maxY,$worldY);
					$maxZ=max($maxZ,$worldZ);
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
}