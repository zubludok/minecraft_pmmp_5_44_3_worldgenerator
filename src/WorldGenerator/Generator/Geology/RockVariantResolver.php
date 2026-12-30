<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

use WorldGenerator\Generator\Mass\MassMap;

final class RockVariantResolver{

	private RockRegistry $rockRegistry;

	public function __construct(RockRegistry $rockRegistry){
		$this->rockRegistry=$rockRegistry;
	}

	/**
	 * Заменяет категории материалов конкретными ID.
	 *
	 * @return array{
	 *     converted:int,
	 *     unresolved:array<string,int>
	 * }
	 */
	public function resolve(MassMap $map,int $seed): array{
		$converted=0;
		$unresolved=[];

		foreach($map->getAllCells() as $cell){
			foreach($cell->getLayers() as $layerIndex=>$layer){
				foreach($layer->getComponents() as $component){
					$sourceId=$component->getRock()->getId();
					$variants=RockTransformationCatalog::getVariantsForCategory($sourceId);

					// Нет правила — материал оставляем без изменений.
					if($variants===[]){
						continue;
					}

					$validVariants=[];
					$totalWeight=0;

					foreach($variants as $targetId=>$weight){
						$weight=(int)$weight;

						if($weight<=0 || !$this->rockRegistry->has($targetId)){
							continue;
						}

						$validVariants[$targetId]=$weight;
						$totalWeight+=$weight;
					}

					if($validVariants===[] || $totalWeight<=0){
						$unresolved[$sourceId]=($unresolved[$sourceId]??0)+1;
						continue;
					}

					$targetId=$this->selectVariant(
						$validVariants,
						$totalWeight,
						$seed,
						$cell->getX(),
						$cell->getZ(),
						(int)$layerIndex,
						$sourceId
					);

					if($targetId===$sourceId){
						continue;
					}

					$mass=$component->getMass();
					if($mass<=0.0){
						continue;
					}

					$targetRock=$this->rockRegistry->get($targetId);

					$layer->removeComponentMass($sourceId,$mass);
					$layer->addComponent($targetRock,$mass);

					++$converted;
				}
			}
		}

		return [
			"converted"=>$converted,
			"unresolved"=>$unresolved
		];
	}

	/**
	 * Детерминированный выбор варианта с учётом весов.
	 */
	private function selectVariant(
		array $variants,
		int $totalWeight,
		int $seed,
		int $x,
		int $z,
		int $layerIndex,
		string $sourceId
	): string{
		$hash=unpack(
			"N",
			hash(
				"crc32b",
				$seed.":".$x.":".$z.":".$layerIndex.":".$sourceId,
				true
			)
		)[1];

		$roll=$hash%$totalWeight;

		foreach($variants as $targetId=>$weight){
			$roll-=$weight;

			if($roll<0){
				return $targetId;
			}
		}

		return (string)array_key_last($variants);
	}
}