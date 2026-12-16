<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainSector{
/* 	Хранит состояние одного сектора. Принадлежность к острову берётся из fragmentId. 
	Соседи хранятся как ссылки на другие объекты секторов. */
    private int $x;
    private int $z;

    private float $stress;
    private float $deformation;
    private int $fragmentId;
    private bool $land;

    private float $fragmentation=0.0;
    private float $height=0.0;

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

    /** @return TerrainLayer[] */
    public function getLayers(): array{return $this->layers;}

    /** @return TerrainSector[] */
    public function getNeighbours(): array{
        return array_values($this->neighbours);
    }
}