<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use RuntimeException;
use WorldGenerator\Generator\Analysis\Geometry\TerrainMap;

final class LandscapeAnalysisContext{
	
	private ?TerrainMap $terrainMap=null;
    /** @var array<string,mixed> */
    private array $formation;

    /** @var array<string,array<string,mixed>> */
    private array $climateMaps=[];

    /** @var array<string,list<array{rock:string,height:int}>> */
    private array $columns=[];

    /** @var array<string,int> */
    private array $surfaceHeights=[];
	
	/** @var array<string,array{lava:int,void:int,basalt:int,tuff:int,height:int,basaltIndex:int,tuffIndex:int}> */
	private array $foundation=[];
	
	public const FOUNDATION_CELL_SIZE=4;

	// TEMPORARY STUB: временное ограничение максимальной высоты генерации.
	public const MAX_BLOCK_Y=256;
	
    public function __construct(array $formation,int $worldHeight){
        $this->formation=$formation;

        $this->sizeX=(int)($formation["sizeX"]??0);
        $this->sizeZ=(int)($formation["sizeZ"]??0);
        $this->worldHeight=max(1,$worldHeight);
        $this->waterLevel=max(0,min(
            (int)($formation["waterLevel"]??61),
            $this->worldHeight-1
        ));

        if($this->sizeX<1 || $this->sizeZ<1){
            throw new RuntimeException("Invalid formation dimensions");
        }
    }

    private int $sizeX;
    private int $sizeZ;
    private int $worldHeight;
    private int $waterLevel;

    public function getFormation(): array{return $this->formation;}
    public function getSizeX(): int{return $this->sizeX;}
    public function getSizeZ(): int{return $this->sizeZ;}
    public function getBlockSizeX(): int{return $this->sizeX*48;}
    public function getBlockSizeZ(): int{return $this->sizeZ*48;}
    public function getWorldHeight(): int{return $this->worldHeight;}
    public function getWaterLevel(): int{return $this->waterLevel;}
	public function getSeed(): int{return (int)($this->formation["seed"]??0);}
	
    public function setClimateMaps(array $maps): void{$this->climateMaps=$maps;}

    public function getClimateMaps(): array{return $this->climateMaps;}

    public function getClimateMap(string $name): ?array{return $this->climateMaps[$name]??null;}

    public function setColumn(int $x,int $z,array $layers,int $surfaceHeight): void{
        $key=$x.":".$z;
        $this->columns[$key]=$layers;
        $this->surfaceHeights[$key]=$surfaceHeight;
    }

    public function getColumn(int $x,int $z): array{return $this->columns[$x.":".$z]??[];}
    public function getSurfaceHeight(int $x,int $z): int{return $this->surfaceHeights[$x.":".$z]??0;}
	public function setTerrainMap(TerrainMap $map): void{$this->terrainMap=$map;}
	public function getTerrainMap(): ?TerrainMap{return $this->terrainMap;}
	
	public function setFoundation(int $x,int $z,array $profile): void{$this->foundation[$x.":".$z]=$profile;}
	public function getFoundation(int $x,int $z): array{
		return $this->foundation[$x.":".$z]??[
			"lava"=>1,
			"void"=>1,
			"basalt"=>1,
			"tuff"=>1,
			"height"=>4,
			"basaltIndex"=>0,
			"tuffIndex"=>0
		];
	}
	
	public function getFoundationAtBlock(int $x,int $z): array{
		$size=self::FOUNDATION_CELL_SIZE;
		return $this->getFoundation(
			intdiv(max(0,$x),$size),
			intdiv(max(0,$z),$size)
		);
	}
	
	public function getFoundationHeightAtBlock(int $x,int $z): int{
		return $this->getFoundationAtBlock($x,$z)["height"];
	}
	
	public function getFoundationHeight(int $sectorX,int $sectorZ): int{
		return $this->getFoundationHeightAtBlock($sectorX*48+24,$sectorZ*48+24);
	}
}