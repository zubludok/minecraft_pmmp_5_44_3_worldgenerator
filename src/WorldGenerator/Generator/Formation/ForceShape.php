<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

final class ForceShape{

    private int $centerX;
    private int $centerZ;

    /** @var array<int,array{0:int,1:int}> */
    private array $cells=[];

    /** @var array<int,array<int,bool>> */
    private array $cellIndex=[];

    private int $minX=0;
    private int $maxX=0;
    private int $minZ=0;
    private int $maxZ=0;

    public function __construct(
        int $centerX,
        int $centerZ,
        array $cells
    ){
        $this->centerX=$centerX;
        $this->centerZ=$centerZ;

        foreach($cells as $cell){
            $this->cells[]=[(int)$cell[0],(int)$cell[1]];
        }

        $this->rebuildIndex();
    }

    public function getCenterX(): int{return $this->centerX;}
    public function getCenterZ(): int{return $this->centerZ;}

    /** @return array<int,array{0:int,1:int}> */
    public function getCells(): array{return $this->cells;}

    public function getCellCount(): int{return count($this->cells);}

    public function contains(int $localX,int $localZ): bool{
        return isset($this->cellIndex[$localX][$localZ]);
    }

    /* Исключает клетки из активной формы, не затрагивая сами клетки карты.
     * @param array<int,array{0:int,1:int}> $cells */
    public function removeCells(array $cells): void{
        if($cells===[] || $this->cells===[]){
            return;
        }
        $remove=[];
        foreach($cells as $cell){
            $remove[$cell[0].":".$cell[1]]=true;
        }
        $this->cells=array_values(array_filter($this->cells,static fn(array $cell): bool => !isset($remove[$cell[0].":".$cell[1]])));
        $this->rebuildIndex();
    }
	
	public function addCell(int $localX,int $localZ): bool{
		if($this->contains($localX,$localZ)){
			return false;
		}
		$this->cells[]=[$localX,$localZ];
		$this->rebuildIndex();
		return true;
	}

    private function rebuildIndex(): void{
        $this->cellIndex=[];
        if($this->cells===[]){
            $this->minX=0;
            $this->maxX=0;
            $this->minZ=0;
            $this->maxZ=0;
            return;
        }
        $this->minX=PHP_INT_MAX;
        $this->maxX=PHP_INT_MIN;
        $this->minZ=PHP_INT_MAX;
        $this->maxZ=PHP_INT_MIN;
        foreach($this->cells as $cell){
            $x=$cell[0];
            $z=$cell[1];
            $this->cellIndex[$x][$z]=true;
            $this->minX=min($this->minX,$x);
            $this->maxX=max($this->maxX,$x);
            $this->minZ=min($this->minZ,$z);
            $this->maxZ=max($this->maxZ,$z);
        }
    }

    public function getMinX(): int{return $this->minX;}
    public function getMaxX(): int{return $this->maxX;}
    public function getMinZ(): int{return $this->minZ;}
    public function getMaxZ(): int{return $this->maxZ;}

    public function getWidth(): int{return $this->cells===[]?0:$this->maxX-$this->minX+1;}
    public function getHeight(): int{return $this->cells===[]?0:$this->maxZ-$this->minZ+1;}
}