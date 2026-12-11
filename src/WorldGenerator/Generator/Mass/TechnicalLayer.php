<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Mass;

final class TechnicalLayer{

    /** @var array<int,array<string,mixed>> */
    private array $phenomena=[];
    /** @param array<int,array<string,mixed>> $phenomena */
	public function __construct(array $phenomena=[]){$this->phenomena=array_values($phenomena);}
	/** @return array<int,array<string,mixed>> */
	public function getPhenomena(): array{return $this->phenomena;}
	/** @param array<int,array<string,mixed>> $phenomena */
	public function setPhenomena(array $phenomena): void{$this->phenomena=array_values($phenomena);}
	/** @param array<string,mixed> $phenomenon */
	public function addPhenomenon(array $phenomenon): void{$this->phenomena[]=$phenomenon;}
	public function addLayer(self $layer): void{
		foreach($layer->getPhenomena() as $phenomenon){$this->phenomena[]=$phenomenon;}
	}
	public function isEmpty(): bool{return $this->phenomena===[];}
	public function clear(): void{$this->phenomena=[];}
	public function count(): int{return count($this->phenomena);}
}