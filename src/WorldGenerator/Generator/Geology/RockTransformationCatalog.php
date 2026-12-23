<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

final class RockTransformationCatalog{

/*	Условия:
	compression — степень уплотнения;
	stress — напряжение;
	fraction — фракционный состав;
	waterImpact — воздействие воды;
	waterContent — содержание воды.
	@return array */
/* 	Пример прямого правила
	["type"=>"direct","from"=>"BASALT","to"=>"GABBRO","conditions"=>["stress"=>["min"=>1.0,"max"=>2.0],"compression"=>["min"=>1.0]]]
	Пример комплексного правила
	["type"=>"complex","from"=>"MINERALS","to"=>"QUARTZ","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["GRANITE"=>0.8,"DIORITE"=>0.5]]] */
	
    /* above — слой сверху.
     * below — слой снизу.
     * both — оба слоя одновременно. */
	 
/* 	Через Stress можно ограничить шаг до начала преобразований, и конечный шаг, после которого преобразования не будет происходить. */
	public static function getRules(): array{
		return [
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_a",	"conditions"=>["compression"=>["min"=>0.5,"max"=>1.0]]],
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_b",	"conditions"=>["compression"=>["min"=>1.1,"max"=>2.0]]],
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_c",	"conditions"=>["compression"=>["min"=>2.1,"max"=>3.0]]],
			// d - Известковый
			["type"=>"complex","from"=>"limestone_b",	"to"=>"tuff_d","conditions"=>["compression"=>["min"=>3.0]],"neighbours"=>["mode"=>"above","composition"=>["WATER"=>0.3]]],
			// e - Кремнистый
			["type"=>"complex","from"=>"calcite_b",		"to"=>"tuff_c","conditions"=>["compression"=>["min"=>10.0]],"neighbours"=>["mode"=>"below","composition"=>["WATER"=>0.5]]],
			
			
			["type"=>"direct","from"=>"tuff_a","to"=>"basalt_a",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>5.0,"max"=>9.0]]],
			["type"=>"direct","from"=>"tuff_a","to"=>"basalt_b",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_b","to"=>"basalt_b",	"conditions"=>["stress"=>["min"=>5.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_b","to"=>"basalt_c",	"conditions"=>["stress"=>["min"=>5.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_c","to"=>"basalt_c",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_c","to"=>"basalt_d",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_d","to"=>"basalt_d",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_d","to"=>"basalt_e",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_e","to"=>"basalt_e",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"tuff_e","to"=>"basalt_e",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]]

		];
	}
	
	/* Правила выбора конкретной разновидности материала.
	 * Ключ — категория материала.
	 * Внутри — ID разновидностей и их веса выбора.
	 * Все ID должны быть зарегистрированы в RockRegistry. */
	public static function getVariantRules(): array{
		return [
			"BASALT"=>["basalt_a"=>1,"basalt_b"=>1,"basalt_c"=>1]
		];
	}

	/* Возвращает доступные разновидности категории. */
	public static function getVariantsForCategory(string $category): array{return self::getVariantRules()[$category]??[];}

	/* Проверяет совпадение правила с породой.
	 * Совпадение возможно по точному ID или категории. */
	public static function matchesSource(RockType $rock,string $source): bool{return $rock->getId()===$source||$rock->getCategory()===$source;}
}