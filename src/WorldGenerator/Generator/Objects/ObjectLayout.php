<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Objects;

final class ObjectLayout{
	// хранилище расположения объектов
    private int $columns;
    private int $rows;

    // @var ObjectPlacement[]
    private array $objects=[];

    // @var array<string,ObjectPlacement>
    private array $grid=[];

    public function __construct(	// Создаёт сетку заданного размера. Минимальный размер — 1×1.
        int $columns,
        int $rows
    ){
        $this->columns=max(1,$columns);
        $this->rows=max(1,$rows);
    }

	// Добавляет объект в список и привязывает его к координатам сетки.
    public function addObject(ObjectPlacement $object): void{
        $this->objects[$object->getId()]=$object;
        $key=$object->getGridX().":".$object->getGridZ();
        $this->grid[$key]=$object;
    }
	
	// Возвращает объект по ID или null.
    public function getObject(int $id): ?ObjectPlacement{return $this->objects[$id]??null;}
	
	// Возвращает объект по координатам сетки или null.
    public function getAt(int $gridX,int $gridZ): ?ObjectPlacement{
        $key=$gridX.":".$gridZ;
        return $this->grid[$key]??null;
    }
	
    // @return ObjectPlacement[]
    public function getObjects(): array{return $this->objects;}	// Возвращает все размещённые объекты.
    public function getColumns(): int{return $this->columns;}	// Возвращает количество столбцов сетки.
    public function getRows(): int{return $this->rows;}	// Возвращает количество строк сетки.
    public function getCount(): int{return count($this->objects);}	// Возвращает количество объектов.
    public function hasObject(int $gridX,int $gridZ): bool{return $this->getAt($gridX,$gridZ)!==null;}	// Проверяет, занят ли указанный участок сетки.
}