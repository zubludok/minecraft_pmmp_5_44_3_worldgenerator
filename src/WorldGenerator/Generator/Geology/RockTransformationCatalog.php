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
	@return array
	Пример прямого правила
	["type"=>"direct","from"=>"BASALT","to"=>"GABBRO","conditions"=>["stress"=>["min"=>1.0,"max"=>2.0],"compression"=>["min"=>1.0]]]
	Пример комплексного правила
	["type"=>"complex","from"=>"MINERALS","to"=>"QUARTZ","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["GRANITE"=>0.8,"DIORITE"=>0.5]]]
	
    above — слой сверху.
    below — слой снизу.
    both — оба слоя одновременно. */
	 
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
			
			// Базальт
			["type"=>"direct","from"=>"BASALT","to"=>"basalt_a",	"conditions"=>["compression"=>["min"=>2.0,"max"=>2.9]]],
			["type"=>"direct","from"=>"BASALT","to"=>"basalt_b",	"conditions"=>["compression"=>["min"=>3.0,"max"=>3.9]]],
			["type"=>"direct","from"=>"BASALT","to"=>"basalt_c",	"conditions"=>["compression"=>["min"=>4.0,"max"=>4.9]]],
			["type"=>"direct","from"=>"BASALT","to"=>"basalt_d",	"conditions"=>["compression"=>["min"=>5.0,"max"=>5.9]]],
			["type"=>"direct","from"=>"BASALT","to"=>"basalt_e",	"conditions"=>["compression"=>["min"=>6.0,"max"=>6.9]]],
			
			["type"=>"direct","from"=>"tuff_a","to"=>"basalt_a",	"conditions"=>["compression"=>["min"=>5.0,"max"=>9.0]]],
			["type"=>"direct","from"=>"tuff_a","to"=>"basalt_b",	"conditions"=>["compression"=>["min"=>10.0,"max"=>12.0]]],
			["type"=>"direct","from"=>"tuff_b","to"=>"basalt_b",	"conditions"=>["compression"=>["min"=>13.0,"max"=>18.0]]],
			["type"=>"direct","from"=>"tuff_b","to"=>"basalt_c",	"conditions"=>["compression"=>["min"=>19.0,"max"=>20.0]]],
			["type"=>"direct","from"=>"tuff_c","to"=>"basalt_c",	"conditions"=>["compression"=>["min"=>23.0,"max"=>24.0]]],
			["type"=>"direct","from"=>"tuff_c","to"=>"basalt_d",	"conditions"=>["compression"=>["min"=>25.0,"max"=>27.0]]],
			["type"=>"direct","from"=>"tuff_d","to"=>"basalt_d",	"conditions"=>["compression"=>["min"=>28.0,"max"=>29.0]]],
			["type"=>"direct","from"=>"tuff_d","to"=>"basalt_e",	"conditions"=>["compression"=>["min"=>30.0,"max"=>31.0]]],
			["type"=>"direct","from"=>"tuff_e","to"=>"basalt_e",	"conditions"=>["compression"=>["min"=>32.0,"max"=>34.0]]],
			["type"=>"direct","from"=>"tuff_e","to"=>"basalt_e",	"conditions"=>["compression"=>["min"=>35.0,"max"=>38.0]]],
			
			
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_a",	"conditions"=>["compression"=>["min"=>40.0,"max"=>49.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_b",	"conditions"=>["compression"=>["min"=>50.0,"max"=>59.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_c",	"conditions"=>["compression"=>["min"=>60.0,"max"=>69.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_d",	"conditions"=>["compression"=>["min"=>70.0,"max"=>79.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_e",	"conditions"=>["compression"=>["min"=>80.0,"max"=>89.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_f",	"conditions"=>["compression"=>["min"=>90.0,"max"=>99.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_g",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["min"=>100.0,"max"=>109.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_h",	"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["min"=>110.0,"max"=>149.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_i",	"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["min"=>150.0,"max"=>175.0],"fraction"=>["max"=>0.1]]],
			
			["type"=>"direct","from"=>"granit_a","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>40.0,"max"=>49.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"granit_b","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>50.0,"max"=>59.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"granit_c","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>60.0,"max"=>69.0],"fraction"=>["min"=>0.3]]]

		];
	}
	
	/* Правила выбора конкретной разновидности материала.
	 * Ключ — категория материала.
	 * Внутри — ID разновидностей и их веса выбора.
	 * Все ID должны быть зарегистрированы в RockRegistry. */
	public static function getVariantRules(): array{
		return [
			"TUFF"=>["tuff_a"=>4,"tuff_b"=>3,"tuff_c"=>2,"tuff_d"=>1,"tuff_e"=>1],
			"BASALT"=>["basalt_a"=>4,"basalt_b"=>3,"basalt_c"=>2,"basalt_d"=>1,"basalt_e"=>1],
			"OREFERROUS"=>["ferrou_a"=>2,"ferrou_d"=>1,"ferrou_e"=>2,"ferrou_f"=>500,"ferrou_g"=>3,"ferrou_i"=>4,"ferrou_j"=>20,"ferrou_k"=>1,"ferrou_l"=>800,"ferrou_m"=>1],
			"OREPRECIOUS"=>["ferrou_n"=>85,"ferrou_h"=>250,"ferrou_c"=>75,"ferrou_b"=>4],
			"MINERALS"=>["mineral_a"=>90,"mineral_b"=>110,"mineral_c"=>9,"mineral_d"=>25,"mineral_e"=>8,"mineral_f"=>1,"mineral_g"=>320,"mineral_h"=>10]
		];
	}

	/* Возвращает доступные разновидности категории. */
	public static function getVariantsForCategory(string $category): array{
		$rules=self::getVariantRules();
		foreach($rules as $key=>$variants){
			if(strcasecmp($key,$category)===0){
				return $variants;
			}
		}
		return [];
	}

	/* Проверяет совпадение правила с породой.
	 * Совпадение возможно по точному ID или категории. */
	public static function matchesSource(RockType $rock,string $source): bool{return $rock->getId()===$source||$rock->getCategory()===$source;}
}