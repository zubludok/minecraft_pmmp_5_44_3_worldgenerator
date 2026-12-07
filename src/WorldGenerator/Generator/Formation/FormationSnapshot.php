<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

use WorldGenerator\Generator\Mass\MassCell;

final class FormationSnapshot{
	// Используется при регистрации событий.
	// TODO: Расширить до полного состояния слоя.
    private int $density;

    /** @var array<int,array{rock:string,amount:float,compression:float}> */
    private array $layers;

    public function __construct(int $density,array $layers){
        $this->density=$density;
        $this->layers=$layers;
    }

    // Создаёт независимый снимок текущего материала клетки
	public static function fromCell(MassCell $cell): self{
		$layers=[];

		foreach($cell->getLayers() as $layer){
			$components=[];

			foreach($layer->getComponents() as $component){
				$components[]=[
					"rock"=>$component->getRock()->getId(),
					"mass"=>$component->getMass()
				];
			}

			$layers[]=[
				"components"=>$components,
				"mass"=>$layer->getTotalMass(),
				"compression"=>$layer->getCompression()
			];
		}

		return new self($cell->getDensity(),$layers);
	}

    public function getDensity(): int{return $this->density;}	// Возвращает плотность клетки на момент снимка.
    /** @return array<int,array{rock:string,amount:float,compression:float}> */
    public function getLayers(): array{return $this->layers;}	// Возвращает сохранённый состав слоёв клетки.
}