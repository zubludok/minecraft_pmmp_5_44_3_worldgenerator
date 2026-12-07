<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

final class RockTransformationCatalog{

	/**
	 * Условия:
	 * compression — степень уплотнения;
	 * stress — напряжение;
	 * fraction — фракционный состав;
	 * waterImpact — воздействие воды;
	 * waterContent — содержание воды.
	 *
	 * @return array
	 */
	public static function getRules(): array{
		return [
			[
				"from"=>"SAND",
				"to"=>"SANDSTONE",
				"conditions"=>[
					"compression"=>["min"=>0.10],
					"fraction"=>["max"=>0.05]
				]
			],
			[
				"from"=>"CLAY",
				"to"=>"SHALES",
				"conditions"=>[
					"compression"=>["min"=>0.2],
					"fraction"=>["max"=>0.08]
				]
			],
			[
				"from"=>"LIMESTONE",
				"to"=>"MARBLE",
				"conditions"=>[
					"compression"=>["min"=>0.2]
				]
			],
			[
				"from"=>"GRANIT",
				"to"=>"GNEISS",
				"conditions"=>[
					"compression"=>["min"=>0.3]
				]
			],
			[
				"from"=>"SANDSTONE",
				"to"=>"QUARTZITES",
				"conditions"=>[
					"compression"=>["min"=>0.4]
				]
			]
		];
	}
}