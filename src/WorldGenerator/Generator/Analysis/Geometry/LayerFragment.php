<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class LayerFragment{
/* 	Фрагмент пласта после геометрического преобразования. 
	В нём хранятся объём, сглаженность, признак пустоты, положение, размеры и углы поворота. 
	Несколько фрагментов могут принадлежать одному TerrainLayer. */

    private int $id;
    private string $rock;

    private float $x;
    private float $y;
    private float $z;

    private float $width;
    private float $height;
    private float $depth;

    private float $rotationX;
    private float $rotationY;
    private float $rotationZ;

    private float $amount;
    private float $volume;
    private float $smoothness;
    private bool $void;

    public function __construct(
        int $id,
        string $rock,
        float $x,
        float $y,
        float $z,
        float $width,
        float $height,
        float $depth,
        float $rotationX,
        float $rotationY,
        float $rotationZ,
        float $amount,
        float $volume=0.0,
        float $smoothness=0.0,
        bool $void=false
    ){
        $this->id=$id;
        $this->rock=$rock;

        $this->x=$x;
        $this->y=$y;
        $this->z=$z;

        $this->width=max(0.0,$width);
        $this->height=max(0.0,$height);
        $this->depth=max(0.0,$depth);

        $this->rotationX=$rotationX;
        $this->rotationY=$rotationY;
        $this->rotationZ=$rotationZ;

        $this->amount=max(0.0,$amount);
        $this->volume=max(0.0,$volume);
        $this->smoothness=max(0.0,min(1.0,$smoothness));
        $this->void=$void;
    }

    public function getId(): int{return $this->id;}
    public function getRock(): string{return $this->rock;}

    public function getX(): float{return $this->x;}
    public function getY(): float{return $this->y;}
    public function getZ(): float{return $this->z;}

    public function getWidth(): float{return $this->width;}
    public function getHeight(): float{return $this->height;}
    public function getDepth(): float{return $this->depth;}

    public function getRotationX(): float{return $this->rotationX;}
    public function getRotationY(): float{return $this->rotationY;}
    public function getRotationZ(): float{return $this->rotationZ;}

    public function getAmount(): float{return $this->amount;}
    public function getVolume(): float{return $this->volume;}
    public function getSmoothness(): float{return $this->smoothness;}
    public function isVoid(): bool{return $this->void;}

    public function setPosition(float $x,float $y,float $z): void{
        $this->x=$x;
        $this->y=$y;
        $this->z=$z;
    }

    public function setRotation(float $x,float $y,float $z): void{
        $this->rotationX=$x;
        $this->rotationY=$y;
        $this->rotationZ=$z;
    }
}