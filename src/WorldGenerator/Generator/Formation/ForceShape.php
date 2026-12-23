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

    private int $minX=PHP_INT_MAX;
    private int $maxX=PHP_INT_MIN;
    private int $minZ=PHP_INT_MAX;
    private int $maxZ=PHP_INT_MIN;

    public function __construct(
        int $centerX,
        int $centerZ,
        array $cells
    ){
        if($cells===[]){
            throw new \InvalidArgumentException("Force shape must contain at least one cell");
        }

        $this->centerX=$centerX;
        $this->centerZ=$centerZ;

        foreach($cells as $cell){
            $x=$cell[0];
            $z=$cell[1];

            $this->cells[]=[$x,$z];
            $this->cellIndex[$x][$z]=true;

            if($x<$this->minX)$this->minX=$x;
            if($x>$this->maxX)$this->maxX=$x;
            if($z<$this->minZ)$this->minZ=$z;
            if($z>$this->maxZ)$this->maxZ=$z;
        }
    }

    public function getCenterX(): int{return $this->centerX;}	// Возвращает глобальную координату центра формы по X.
    public function getCenterZ(): int{return $this->centerZ;}	// Возвращает глобальную координату центра формы по Z.

    /** @return array<int,array{0:int,1:int}> */
    public function getCells(): array{return $this->cells;}	// Возвращает количество клеток, входящих в форму.

    public function getCellCount(): int{return count($this->cells);}	// Возвращает список локальных координат клеток формы.

    public function contains(int $localX,int $localZ): bool{	// Проверяет, входит ли указанная локальная координата в форму.
        return isset($this->cellIndex[$localX][$localZ]);
    }

    public function getMinX(): int{return $this->minX;}	// Возвращает минимальную координату X среди клеток формы.
    public function getMaxX(): int{return $this->maxX;}	// Возвращает максимальную координату X среди клеток формы.
    public function getMinZ(): int{return $this->minZ;}	// Возвращает минимальную координату Z среди клеток формы.
    public function getMaxZ(): int{return $this->maxZ;}	// Возвращает максимальную координату Z среди клеток формы.

    public function getWidth(): int{return $this->maxX-$this->minX+1;}	// Возвращает ширину формы по её ограничивающему прямоугольнику.
    public function getHeight(): int{return $this->maxZ-$this->minZ+1;}	// Возвращает высоту формы по её ограничивающему прямоугольнику.
}