<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainSector{
/* 	Хранит состояние одного сектора. Принадлежность к острову берётся из fragmentId. 
	Соседи хранятся как ссылки на другие объекты секторов. 
	Характеристики рельефа сектора: высоту поверхности, тип рельефа, сглаживание дна и остроту горных пиков.*/
    private int $x;
    private int $z;

    private float $stress;
    private float $deformation;
    private int $fragmentId;
    private bool $land;

    private float $fragmentation=0.0;
    private float $height=0.0;

    private float $surfaceElevation=0.0;
    private string $terrainType="normal";
    private float $topSmoothing=0.0;
    private float $peakSharpness=0.0;

    /** @var TerrainLayer[] */
    private array $layers=[];

    /** @var array<string,TerrainSector> */
    private array $neighbours=[];

    public function __construct(
        int $x,
        int $z,
        float $stress=0.0,
        float $deformation=0.0,
        int $fragmentId=-1,
        bool $land=false
    ){
        $this->x=$x;
        $this->z=$z;
        $this->stress=max(0.0,$stress);
        $this->deformation=max(0.0,min(1.0,$deformation));
        $this->fragmentId=$fragmentId;
        $this->land=$land;
    }

    public function addLayer(TerrainLayer $layer): void{
        $this->layers[]=$layer;
        $this->height+=$layer->getHeight();
    }

    public function addNeighbour(self $sector): void{
        if($sector===$this){
            return;
        }

        $key=$sector->getX().":".$sector->getZ();
        $this->neighbours[$key]=$sector;
    }

    public function setTerrainProfile(float $surfaceElevation,int $waterLevel): void{
        $this->surfaceElevation=max(0.0,$surfaceElevation);

        if($surfaceElevation<=$waterLevel){
            $this->terrainType="underwater";
            $this->topSmoothing=1.0;
            $this->peakSharpness=0.0;
        }elseif($surfaceElevation>150.0){
            $this->terrainType="mountain";
            $this->topSmoothing=0.0;
            $this->peakSharpness=1.0;
        }else{
            $this->terrainType="normal";
            $this->topSmoothing=0.25;
            $this->peakSharpness=0.25;
        }
    }

    public function getX(): int{return $this->x;}
    public function getZ(): int{return $this->z;}

    public function getStress(): float{return $this->stress;}
    public function getDeformation(): float{return $this->deformation;}

    public function getFragmentId(): int{return $this->fragmentId;}
    public function getIslandId(): int{return $this->fragmentId;}

    public function isLand(): bool{return $this->land;}

    public function getFragmentation(): float{return $this->fragmentation;}

    public function setFragmentation(float $value): void{
        $this->fragmentation=max(0.0,min(1.0,$value));
    }

    public function getHeight(): float{return $this->height;}

    public function setHeight(float $height): void{
        $this->height=max(0.0,$height);
    }

    public function getSurfaceElevation(): float{return $this->surfaceElevation;}
    public function getTerrainType(): string{return $this->terrainType;}
    public function getTopSmoothing(): float{return $this->topSmoothing;}
    public function getPeakSharpness(): float{return $this->peakSharpness;}

    /** @return TerrainLayer[] */
    public function getLayers(): array{return $this->layers;}

    /** @return TerrainSector[] */
    public function getNeighbours(): array{
        return array_values($this->neighbours);
    }
}