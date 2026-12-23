<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainMap{
	// Общая карта секторов. Отвечает за хранение секторов, поиск по координатам и построение связей между соседями.
    /** @var array<string,TerrainSector> */
    private array $sectors=[];

    private int $sizeX;
    private int $sizeZ;

    public function __construct(int $sizeX,int $sizeZ){
        $this->sizeX=max(1,$sizeX);
        $this->sizeZ=max(1,$sizeZ);
    }

    public function addSector(TerrainSector $sector): void{
        $this->sectors[$this->key($sector->getX(),$sector->getZ())]=$sector;
    }

    public function getSector(int $x,int $z): ?TerrainSector{
        return $this->sectors[$this->key($x,$z)]??null;
    }

    public function hasSector(int $x,int $z): bool{
        return isset($this->sectors[$this->key($x,$z)]);
    }

    /** @return TerrainSector[] */
    public function getSectors(): array{
        return array_values($this->sectors);
    }

    public function getSizeX(): int{return $this->sizeX;}
    public function getSizeZ(): int{return $this->sizeZ;}

    public function connectNeighbours(): void{
        $directions=[
            [0,-1],
            [1,0],
            [0,1],
            [-1,0]
        ];

        foreach($this->sectors as $sector){
            foreach($directions as [$dx,$dz]){
                $neighbour=$this->getSector(
                    $sector->getX()+$dx,
                    $sector->getZ()+$dz
                );

                if($neighbour!==null){
                    $sector->addNeighbour($neighbour);
                }
            }
        }
    }

    private function key(int $x,int $z): string{
        return $x.":".$z;
    }
}