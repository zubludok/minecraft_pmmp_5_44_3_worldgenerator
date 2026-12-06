<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Objects;

final class ObjectPlacement{
	// Описание одного объекта
    private int $id;
    private int $gridX;
    private int $gridZ;
    private int $positionX;
    private int $positionZ;
    private int $directionX=0;
    private int $directionZ=0;
    private int $movementDelay=0;

/* 	Создаёт объект с ID и координатами сетки и карты. */
    public function __construct(
        int $id,
        int $gridX,
        int $gridZ,
        int $positionX,
        int $positionZ
    ){
        $this->id=$id;
        $this->gridX=$gridX;
        $this->gridZ=$gridZ;
        $this->positionX=$positionX;
        $this->positionZ=$positionZ;
    }

    public function getId(): int{return $this->id;}	// Возвращает ID объекта.
    public function getGridX(): int{return $this->gridX;}	// Возвращает координату объекта в сетке по X.
    public function getGridZ(): int{return $this->gridZ;}	// Возвращает координату объекта в сетке по Z.
    public function getPositionX(): int{return $this->positionX;}	// Возвращает координату объекта на карте по X.
    public function getPositionZ(): int{return $this->positionZ;}	// Возвращает координату объекта на карте по Z.
    public function setDirection(int $x,int $z): void{$this->directionX=$x;$this->directionZ=$z;}	// Устанавливает направление движения.
    public function getDirectionX(): int{return $this->directionX;}	// Возвращает направление движения по X.
    public function getDirectionZ(): int{return $this->directionZ;}	// Возвращает направление движения по Z.
    public function setMovementDelay(int $delay): void{$this->movementDelay=max(0,$delay);}	// Устанавливает задержку движения, не позволяя ей быть отрицательной.
    public function getMovementDelay(): int{return $this->movementDelay;}	// Возвращает задержку движения.
}