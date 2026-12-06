<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

final class ForceShape{

    private int $centerX;
    private int $centerZ;

    /** @var array<int,array{0:int,1:int}> */
    private array $cells;

    /* Хранит готовую форму Force и её опорный центр.
     * @param array<int,array{0:int,1:int}> $cells */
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
        $this->cells=$cells;
    }

    public function getCenterX(): int{return $this->centerX;}	// Возвращает глобальную координату центра формы по X.
    public function getCenterZ(): int{return $this->centerZ;}	// Возвращает глобальную координату центра формы по Z.

    /** @return array<int,array{0:int,1:int}> */
    public function getCells(): array{return $this->cells;}	// Возвращает список локальных координат клеток формы.
    public function getCellCount(): int{return count($this->cells);}	// Возвращает количество клеток, входящих в форму.

    public function contains(int $localX,int $localZ): bool{	// Проверяет, входит ли указанная локальная координата в форму.
        foreach($this->cells as $cell){
            if($cell[0]===$localX && $cell[1]===$localZ){
                return true;
            }
        }
        return false;
    }

    public function getMinX(): int{	// Возвращает минимальную координату X среди клеток формы.
        $min=PHP_INT_MAX;
        foreach($this->cells as $cell){
            $min=min($min,$cell[0]);
        }
        return $min;
    }

    public function getMaxX(): int{	// Возвращает максимальную координату X среди клеток формы.
        $max=PHP_INT_MIN;
        foreach($this->cells as $cell){
            $max=max($max,$cell[0]);
        }
        return $max;
    }

    public function getMinZ(): int{	// Возвращает минимальную координату Z среди клеток формы.
        $min=PHP_INT_MAX;
        foreach($this->cells as $cell){
            $min=min($min,$cell[1]);
        }
        return $min;
    }

    public function getMaxZ(): int{	// Возвращает максимальную координату Z среди клеток формы.
        $max=PHP_INT_MIN;
        foreach($this->cells as $cell){
            $max=max($max,$cell[1]);
        }
        return $max;
    }
	
    public function getWidth(): int{return $this->getMaxX()-$this->getMinX()+1;}	// Возвращает ширину формы по её ограничивающему прямоугольнику.
    public function getHeight(): int{return $this->getMaxZ()-$this->getMinZ()+1;}	// Возвращает высоту формы по её ограничивающему прямоугольнику.
}