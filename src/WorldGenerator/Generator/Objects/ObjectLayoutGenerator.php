<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Objects;

final class ObjectLayoutGenerator{
	// Генератор расположения объектов
    private int $sizeX;
    private int $sizeZ;
    private int $objectCount;

	/* Сохраняет размеры карты, количество объектов и создаёт генератор случайных чисел на основе seed. */
    public function __construct(
        int $sizeX,
        int $sizeZ,
        int $objectCount
    ){
        $this->sizeX=max(1,$sizeX);
        $this->sizeZ=max(1,$sizeZ);
        $this->objectCount=max(1,$objectCount);
    }
	
/* 	Создаёт сетку, рассчитывает координаты объектов, направления 
	движения и задержки, после чего возвращает ObjectLayout. */
    public function generate(): ObjectLayout{
        [$columns,$rows]=$this->calculateGrid();
        $layout=new ObjectLayout($columns,$rows);
        for($id=0;$id<$this->objectCount;$id++){
            $gridX=$id%$columns;
            $gridZ=intdiv($id,$columns);
            $positionX=$this->calculatePosition($gridX,$columns,$this->sizeX);
            $positionZ=$this->calculatePosition($gridZ,$rows,$this->sizeZ);
            $object=new ObjectPlacement($id,$gridX,$gridZ,$positionX,$positionZ);
            $layout->addObject($object);
        }
        return $layout;
    }

/* 	Подбирает количество столбцов и строк так, чтобы соотношение сторон 
	сетки было максимально близко к соотношению сторон карты. */
    /** @return array{int,int} */
    private function calculateGrid(): array{
        $bestColumns=1;
        $bestRows=$this->objectCount;
        $bestScore=PHP_FLOAT_MAX;
        for($columns=1;$columns<=$this->objectCount;$columns++){
            $rows=(int)ceil($this->objectCount/$columns);
            $gridRatio=$columns/$rows;
            $worldRatio=$this->sizeX/$this->sizeZ;
            $ratioDifference=abs($gridRatio-$worldRatio);
            $emptyCells=($columns*$rows)-$this->objectCount;
            $score=($ratioDifference*10)+($emptyCells*0.5);
            if($score<$bestScore){
				$bestScore=$score;
                $bestColumns=$columns;
                $bestRows=$rows;
            }
        }
        return [$bestColumns,$bestRows];
    }

	/* Переводит координату ячейки сетки в координату карты. */
    private function calculatePosition(int $gridPosition,int $gridSize,int $mapSize): int{
        if($gridSize===1){
            return intdiv($mapSize-1,2);
        }
        $step=($mapSize-1)/$gridSize;
        return (int)round(($gridPosition+0.5)*$step);
    }
}