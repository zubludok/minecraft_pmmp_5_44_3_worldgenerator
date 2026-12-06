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
}