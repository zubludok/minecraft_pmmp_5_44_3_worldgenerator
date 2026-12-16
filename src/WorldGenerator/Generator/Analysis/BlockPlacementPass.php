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

    /**
     * @var array<string,list<array{
     *     fragment:LayerFragment,
     *     minX:int,
     *     maxX:int,
     *     minY:int,
     *     maxY:int,
     *     minZ:int,
     *     maxZ:int
     * }>>
     */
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

            $block=$rock==="EMPTY"
                ?VanillaBlocks::AIR()
                :$this->blockMapper->getBlock($rock);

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

    /**
     * Проверяет, находится ли центр блока внутри повёрнутого фрагмента.
     */
    private function containsBlock(
        LayerFragment $fragment,
        float $x,
        float $y,
        float $z
    ): bool{
        $rx=deg2rad($fragment->getRotationX());
        $ry=deg2rad($fragment->getRotationY());
        $rz=deg2rad($fragment->getRotationZ());

        // Обратный поворот Z.
        $cos=cos($rz);
        $sin=sin($rz);

        $x1=$x*$cos+$y*$sin;
        $y1=-$x*$sin+$y*$cos;
        $z1=$z;

        // Обратный поворот Y.
        $cos=cos($ry);
        $sin=sin($ry);

        $x2=$x1*$cos-$z1*$sin;
        $y2=$y1;
        $z2=$x1*$sin+$z1*$cos;

        // Обратный поворот X.
        $cos=cos($rx);
        $sin=sin($rx);

        $localX=$x2;
        $localY=$y2*$cos+$z2*$sin;
        $localZ=-$y2*$sin+$z2*$cos;

        return abs($localX)<=$fragment->getWidth()/2.0
            && abs($localY)<=$fragment->getHeight()/2.0
            && abs($localZ)<=$fragment->getDepth()/2.0;
    }

    /**
     * Рассчитывает ограничивающий AABB повёрнутого фрагмента.
     */
    private function getFragmentBounds(LayerFragment $fragment): array{
        $centerX=$fragment->getX()+$fragment->getWidth()/2.0;
        $centerY=$fragment->getY()+1.0+$fragment->getHeight()/2.0;
        $centerZ=$fragment->getZ()+$fragment->getDepth()/2.0;

        $halfX=$fragment->getWidth()/2.0;
        $halfY=$fragment->getHeight()/2.0;
        $halfZ=$fragment->getDepth()/2.0;

        $minX=INF;
        $minY=INF;
        $minZ=INF;

        $maxX=-INF;
        $maxY=-INF;
        $maxZ=-INF;

        for($ix=-1;$ix<=1;$ix+=2){
            for($iy=-1;$iy<=1;$iy+=2){
                for($iz=-1;$iz<=1;$iz+=2){
                    [$x,$y,$z]=$this->rotate(
                        $ix*$halfX,
                        $iy*$halfY,
                        $iz*$halfZ,
                        $fragment->getRotationX(),
                        $fragment->getRotationY(),
                        $fragment->getRotationZ()
                    );

                    $x+=$centerX;
                    $y+=$centerY;
                    $z+=$centerZ;

                    $minX=min($minX,$x);
                    $minY=min($minY,$y);
                    $minZ=min($minZ,$z);

                    $maxX=max($maxX,$x);
                    $maxY=max($maxY,$y);
                    $maxZ=max($maxZ,$z);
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

    /**
     * Поворот точки вокруг центра фрагмента.
     */
    private function rotate(
        float $x,
        float $y,
        float $z,
        float $rotationX,
        float $rotationY,
        float $rotationZ
    ): array{
        $rx=deg2rad($rotationX);
        $ry=deg2rad($rotationY);
        $rz=deg2rad($rotationZ);

        $cos=cos($rx);
        $sin=sin($rx);

        $y1=$y*$cos-$z*$sin;
        $z1=$y*$sin+$z*$cos;

        $cos=cos($ry);
        $sin=sin($ry);

        $x2=$x*$cos+$z1*$sin;
        $z2=-$x*$sin+$z1*$cos;

        $cos=cos($rz);
        $sin=sin($rz);

        $x3=$x2*$cos-$y1*$sin;
        $y3=$x2*$sin+$y1*$cos;

        return [$x3,$y3,$z2];
    }

    private function chunkKey(int $x,int $z): string{
        return $x.":".$z;
    }
}