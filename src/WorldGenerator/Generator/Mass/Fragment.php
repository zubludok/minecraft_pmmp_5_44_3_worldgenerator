<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Mass;

final class Fragment{
	// Fragment — геологический фрагмент. Это группа ячеек MassCell, объединённых в один объект.
    private int $id;
    private int $directionX=0;
    private int $directionZ=0;

    /** @var MassCell[] */
    private array $cells=[];

    public function __construct(int $id){$this->id=$id;}
    public function getId(): int{return $this->id;}
    /** @return MassCell[] */
    public function getCells(): array{return $this->cells;}
    public function getSize(): int{return count($this->cells);}
    public function setDirection(int $x,int $z): void{$this->directionX=$x;$this->directionZ=$z;}
    public function getDirectionX(): int{return $this->directionX;}
    public function getDirectionZ(): int{return $this->directionZ;}
	public function addCell(MassCell $cell): void{
		foreach($this->cells as $existing){
			if($existing===$cell)return;
		}
		$this->cells[]=$cell;
		$cell->addFragmentId($this->id);
	}
	/** @return MassCell[] */
	public function getCells(): array{return $this->cells;}
	public function setCells(array $cells): void{
		foreach($this->cells as $cell){
			$cell->removeFragmentId($this->id);
		}
		$this->cells=[];
		foreach($cells as $cell){
			if(!$cell instanceof MassCell)continue;
			$this->addCell($cell);
		}
	}
	public function removeCell(MassCell $cell): void{
		foreach($this->cells as $index=>$fragmentCell){
			if($fragmentCell!==$cell)continue;
			unset($this->cells[$index]);
			$this->cells=array_values($this->cells);
			$cell->removeFragmentId($this->id);
			break;
		}
	}
}