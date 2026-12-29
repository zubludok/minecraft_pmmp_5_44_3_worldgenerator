<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;
use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;
use WorldGenerator\Generator\Analysis\Geometry\GeometryStore;

final class BlockPlacementPass extends AbstractLandscapePass{

    private const SECTOR_SIZE=48;
    private const CHUNK_SIZE=16;

    private RockBlockMapper $blockMapper;

    /**
     * Индекс содержит только ссылки на секторы.
     * Фрагменты не дублируются в индексах чанков.
     *
     * @var array<string,list<TerrainSector>>
     */
    private array $chunkSectors=[];
	private GeometryStore $geometryStore;
	
	public function __construct(
		RockBlockMapper $blockMapper,
		GeometryStore $geometryStore
	){
		$this->blockMapper=$blockMapper;
		$this->geometryStore=$geometryStore;
	}

    public function getName(): string{
        return "block_placement";
    }

    public function analyze(LandscapeAnalysisContext $context): void{
        $this->chunkSectors=[];
        $map=$context->getTerrainMap();
        if($map===null){
            return;
        }
        $mapMaxX=$context->getBlockSizeX()-1;
        $mapMaxZ=$context->getBlockSizeZ()-1;
        foreach($map->getSectors() as $sector){
            $sectorBounds=$this->getSectorBounds($sector);
			foreach($sector->getLayers() as $layer){
				if($layer->isGeometryLoaded()){
					$layer->unloadGeometry();
				}
			}
            if($sectorBounds===null){
                continue;
            }
            // Ограничиваем границы размерами карты.
            $minX=max(0,$sectorBounds["minX"]);
            $maxX=min($mapMaxX,$sectorBounds["maxX"]);
            $minZ=max(0,$sectorBounds["minZ"]);
            $maxZ=min($mapMaxZ,$sectorBounds["maxZ"]);
            if($minX>$maxX || $minZ>$maxZ){
                continue;
            }
            $minChunkX=intdiv($minX,self::CHUNK_SIZE);
            $maxChunkX=intdiv($maxX,self::CHUNK_SIZE);
            $minChunkZ=intdiv($minZ,self::CHUNK_SIZE);
            $maxChunkZ=intdiv($maxZ,self::CHUNK_SIZE);
            for($chunkX=$minChunkX;$chunkX<=$maxChunkX;++$chunkX){
                for($chunkZ=$minChunkZ;$chunkZ<=$maxChunkZ;++$chunkZ){
                    $key=$this->chunkKey($chunkX,$chunkZ);
                    $this->chunkSectors[$key][]=$sector;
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
        $sectors=$this->chunkSectors[$key]??[];

        if($sectors===[]){
            return;
        }

        $startX=$chunkX*self::CHUNK_SIZE;
        $startZ=$chunkZ*self::CHUNK_SIZE;
        $endX=$startX+self::CHUNK_SIZE-1;
        $endZ=$startZ+self::CHUNK_SIZE-1;

        $worldMaxY=min(
            $context->getWorldHeight()-1,
            LandscapeAnalysisContext::MAX_BLOCK_Y
        );

        $mapMaxX=$context->getBlockSizeX()-1;
        $mapMaxZ=$context->getBlockSizeZ()-1;

        foreach($sectors as $sector){
            foreach($sector->getLayers() as $layer){
                foreach($layer->getFragments() as $fragment){

                    // Границы вычисляются только для текущего чанка.
                    $bounds=$this->getFragmentBounds($fragment);

                    $minX=max($startX,0,$bounds["minX"]);
                    $maxX=min($endX,$mapMaxX,$bounds["maxX"]);

                    $minY=max(1,$bounds["minY"]);
                    $maxY=min($worldMaxY,$bounds["maxY"]);

                    $minZ=max($startZ,0,$bounds["minZ"]);
                    $maxZ=min($endZ,$mapMaxZ,$bounds["maxZ"]);

                    if(
                        $minX>$maxX ||
                        $minY>$maxY ||
                        $minZ>$maxZ
                    ){
                        continue;
                    }

                    $rock=$fragment->getRock();

                    $block=$rock==="EMPTY"
                        ?VanillaBlocks::AIR()
                        :$this->blockMapper->getBlock($rock);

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
			foreach($sector->getLayers() as $layer){
				if($layer->isGeometryLoaded()){
					$layer->unloadGeometry();
				}
			}
        }
    }

    /**
     * Объединённые границы всех фрагментов одного сектора.
     *
     * @return array{minX:int,maxX:int,minZ:int,maxZ:int}|null
     */
    private function getSectorBounds(TerrainSector $sector): ?array{
        $minX=INF;
        $maxX=-INF;
        $minZ=INF;
        $maxZ=-INF;

        foreach($sector->getLayers() as $layer){
            foreach($layer->getFragments() as $fragment){
                $bounds=$fragment->getAabb();

                $minX=min($minX,$bounds["minX"]);
                $maxX=max($maxX,$bounds["maxX"]);
                $minZ=min($minZ,$bounds["minZ"]);
                $maxZ=max($maxZ,$bounds["maxZ"]);
            }
        }

        if(!is_finite($minX)){
            return null;
        }

        return [
            "minX"=>(int)floor($minX),
            "maxX"=>(int)ceil($maxX)-1,
            "minZ"=>(int)floor($minZ),
            "maxZ"=>(int)ceil($maxZ)-1
        ];
    }

    /**
     * AABB конкретного фрагмента.
     */
    private function getFragmentBounds(LayerFragment $fragment): array{
        $bounds=$fragment->getAabb();

        return [
            "minX"=>(int)floor($bounds["minX"]),
            "maxX"=>(int)ceil($bounds["maxX"])-1,
            "minY"=>(int)floor($bounds["minY"]),
            "maxY"=>(int)ceil($bounds["maxY"])-1,
            "minZ"=>(int)floor($bounds["minZ"]),
            "maxZ"=>(int)ceil($bounds["maxZ"])-1
        ];
    }

    /**
     * Проверяет положение центра блока внутри деформированного фрагмента.
     */
    private function containsBlock(
        LayerFragment $fragment,
        float $worldX,
        float $worldY,
        float $worldZ
    ): bool{

        // Отменяем вулканический наклон.
        $point=$this->transformPoint(
            [$worldX,$worldY,$worldZ],
            $fragment->getVolcanoPivot(),
            $this->transposeMatrix(
                $fragment->getVolcanoRotationMatrix()
            )
        );

        // Отменяем вращение слоя.
        $point=$this->transformPoint(
            $point,
            $fragment->getLayerPivot(),
            $this->transposeMatrix(
                $fragment->getLayerRotationMatrix()
            )
        );

        // Отменяем вращение сектора.
        $sectorPivot=$fragment->getSectorPivot();

        $point=$this->transformPoint(
            $point,
            $sectorPivot,
            $this->transposeMatrix(
                $fragment->getSectorRotationMatrix()
            )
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

        if(
            ($front<=0.000001 && $tail<=0.000001) ||
            ($directionX===0.0 && $directionZ===0.0)
        ){
            return
                abs($localX)<=$halfX &&
                abs($localY)<=$halfY &&
                abs($localZ)<=$halfZ;
        }

        // Деформация относительно всего сектора 48×48.
        $sectorX=$point[0]-$sectorPivot[0];
        $sectorZ=$point[2]-$sectorPivot[2];

        $longitudinal=
            $sectorX*$directionX+
            $sectorZ*$directionZ;

        $transverse=
            -$sectorX*$directionZ+
            $sectorZ*$directionX;

        $halfLongitudinal=24.0*(
            abs($directionX)+abs($directionZ)
        );

        $halfTransverse=24.0*(
            abs($directionX)+abs($directionZ)
        );

        if(
            $halfLongitudinal<=0.000001 ||
            $halfTransverse<=0.000001
        ){
            return false;
        }

        $transverseRatio=min(
            1.0,
            abs($transverse)/$halfTransverse
        );

        $tailShift=
            $tail*
            $halfLongitudinal*
            $transverseRatio*
            $transverseRatio;

        $originalLongitudinal=$longitudinal+$tailShift;

        $rearFactor=max(
            0.0,
            min(
                1.0,
                0.5-$originalLongitudinal/(2.0*$halfLongitudinal)
            )
        );

        $compressionFactor=max(
            0.35,
            1.0-0.65*$tail*$rearFactor
        );

        $originalTransverse=$transverse/$compressionFactor;

        $u=max(
            0.0,
            min(1.0,$originalLongitudinal/$halfLongitudinal)
        );

        $v=min(
            1.0,
            abs($originalTransverse)/$halfTransverse
        );

        $lift=
            $front*
            $fragment->getShapeHeight()*
            $u*$u*
            (1.0-$v*$v);

        $originalY=$localY-$lift;
        $originalY*=$compressionFactor;

        $originalSectorX=
            $originalLongitudinal*$directionX-
            $originalTransverse*$directionZ;

        $originalSectorZ=
            $originalLongitudinal*$directionZ+
            $originalTransverse*$directionX;

        $originalX=
            $sectorPivot[0]+
            $originalSectorX-
            $originalCenter[0];

        $originalZ=
            $sectorPivot[2]+
            $originalSectorZ-
            $originalCenter[2];

        return
            abs($originalX)<=$halfX &&
            abs($originalY)<=$halfY &&
            abs($originalZ)<=$halfZ;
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
            $pivot[0]+
                $matrix[0][0]*$x+
                $matrix[0][1]*$y+
                $matrix[0][2]*$z,

            $pivot[1]+
                $matrix[1][0]*$x+
                $matrix[1][1]*$y+
                $matrix[1][2]*$z,

            $pivot[2]+
                $matrix[2][0]*$x+
                $matrix[2][1]*$y+
                $matrix[2][2]*$z
        ];
    }

    private function transposeMatrix(array $matrix): array{
        return [
            [
                $matrix[0][0],
                $matrix[1][0],
                $matrix[2][0]
            ],
            [
                $matrix[0][1],
                $matrix[1][1],
                $matrix[2][1]
            ],
            [
                $matrix[0][2],
                $matrix[1][2],
                $matrix[2][2]
            ]
        ];
    }

    private function chunkKey(int $x,int $z): string{
        return $x.":".$z;
    }
}