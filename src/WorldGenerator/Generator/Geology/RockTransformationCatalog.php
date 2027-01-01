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
	
    above — проверка списка материалов в верхнем слое.
    below — проверка списка материалов в нижнем слое.
    both — совпадение хотя бы одного материала сверху
           И хотя бы одного материала снизу.
    bothor — совпадение хотя бы одного материала сверху
             ИЛИ хотя бы одного материала снизу.

    Внутри каждого списка материалы являются альтернативами.
    Число у материала — минимальная доля его массы в слое. */
	 
/* 	Через Stress можно ограничить шаг до начала преобразований, и конечный шаг, после которого преобразования не будет происходить. */
	public static function getRules(): array{
		return [
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_a",	"conditions"=>["compression"=>["min"=>0.5,"max"=>1.0]]],
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_b",	"conditions"=>["compression"=>["min"=>1.1,"max"=>2.0]]],
			["type"=>"direct","from"=>"TUFF","to"=>"tuff_c",	"conditions"=>["compression"=>["min"=>2.1,"max"=>3.0]]],
			// d - Известковый
			["type"=>"complex","from"=>"limestone_b",	"to"=>"tuff_d","conditions"=>["compression"=>["min"=>3.0]],"neighbours"=>["mode"=>"above","above"=>["WATER"=>0.3]]],
			// e - Кремнистый
			["type"=>"complex","from"=>"calcite_b",		"to"=>"tuff_c","conditions"=>["compression"=>["min"=>10.0]],"neighbours"=>["mode"=>"below","below"=>["WATER"=>0.2]]],
			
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
			
			// Андезит
			["type"=>"direct","from"=>"basalt_b","to"=>"andesite_a",	"conditions"=>["compression"=>["min"=>40.0,"max"=>44.9]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"andesite_b",	"conditions"=>["compression"=>["min"=>45.0,"max"=>49.9]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"andesite_c",	"conditions"=>["compression"=>["min"=>50.0,"max"=>54.9]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"andesite_d",	"conditions"=>["compression"=>["min"=>55.0,"max"=>59.9]]],
			
			// Диорит
			["type"=>"direct","from"=>"basalt_c","to"=>"diorite_a",	"conditions"=>["compression"=>["min"=>60.01,"max"=>70.0],"fraction"=>["min"=>0.05,"max"=>0.15]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"diorite_b",	"conditions"=>["compression"=>["min"=>70.01,"max"=>79.0],"fraction"=>["min"=>0.05,"max"=>0.15]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"diorite_c",	"conditions"=>["compression"=>["min"=>79.01,"max"=>85.0],"fraction"=>["min"=>0.05,"max"=>0.15]]],
			["type"=>"direct","from"=>"basalt_e","to"=>"diorite_d",	"conditions"=>["compression"=>["min"=>85.01,"max"=>89.0],"fraction"=>["min"=>0.05,"max"=>0.15]]],
			
			// Гранит
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_a",	"conditions"=>["compression"=>["min"=>40.0,"max"=>49.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_b",	"conditions"=>["compression"=>["min"=>50.0,"max"=>59.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"granit_c",	"conditions"=>["compression"=>["min"=>60.0,"max"=>69.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_d",	"conditions"=>["compression"=>["min"=>70.0,"max"=>79.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_e",	"conditions"=>["compression"=>["min"=>80.0,"max"=>89.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_f",	"conditions"=>["compression"=>["min"=>90.0,"max"=>99.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_g",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["min"=>100.0,"max"=>109.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_c","to"=>"granit_h",	"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["min"=>110.0,"max"=>149.9],"fraction"=>["max"=>0.1]]],
			["type"=>"direct","from"=>"basalt_b","to"=>"granit_i",	"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["min"=>150.0,"max"=>175.0],"fraction"=>["max"=>0.1]]],
			
			// Габро
			["type"=>"direct","from"=>"basalt_c","to"=>"gabbro_a",	"conditions"=>["compression"=>["min"=>20.0,"max"=>29.9]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"gabbro_b",	"conditions"=>["compression"=>["min"=>19.0,"max"=>25.0]]],
			["type"=>"direct","from"=>"basalt_e","to"=>"gabbro_c",	"conditions"=>["compression"=>["min"=>15.0,"max"=>29.9]]],
			
			// Мрамор
			["type"=>"complex","from"=>"limestone_a","to"=>"marble_a",	"conditions"=>["compression"=>["min"=>60.0,"max"=>80]]]],
			["type"=>"complex","from"=>"limestone_a","to"=>"marble_b",	"conditions"=>["compression"=>["min"=>80.01]]]],
			["type"=>"complex","from"=>"limestone_b","to"=>"marble_c",	"conditions"=>["compression"=>["min"=>60.0,"max"=>80]]]],
			["type"=>"complex","from"=>"limestone_b","to"=>"marble_d",	"conditions"=>["compression"=>["min"=>80.01]]]],
			["type"=>"complex","from"=>"limestone_c","to"=>"marble_e",	"conditions"=>["compression"=>["min"=>80.0]]]],
			["type"=>"complex","from"=>"limestone_d","to"=>"marble_f",	"conditions"=>["compression"=>["min"=>80.0]]]],
			
			// Гнейс
			["type"=>"complex","from"=>"granit_d","to"=>"gneissb",	"conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"bothor","above"=>["granit_d"=>0.3,"granit_e"=>0.3,"granit_f"=>0.3,"granit_g"=>0.3],"below"=>["granit_d"=>0.3,"granit_e"=>0.3,"granit_f"=>0.3,"granit_g"=>0.3]]],
			["type"=>"complex","from"=>"granit_d","to"=>"gneisse",	"conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"bothor","above"=>["granit_f"=>0.35,"granit_g"=>0.35,"andesite_c"=>0.35,"diorite_a"=>0.35,"diorite_b"=>0.35],"below"=>["granit_f"=>0.35,"granit_g"=>0.35,"andesite_c"=>0.35,"diorite_a"=>0.35,"diorite_b"=>0.35]]],
			["type"=>"complex","from"=>"granit_d","to"=>"gneisse",	"conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"bothor","above"=>["granit_a"=>0.4,"granit_b"=>0.4,"granit_c"=>0.4,"granit_d"=>0.4,"granit_e"=>0.4,"andesite_c"=>0.4],"below"=>["granit_a"=>0.4,"granit_b"=>0.4,"granit_c"=>0.4,"granit_d"=>0.4,"granit_e"=>0.4,"andesite_c"=>0.4]]],
			
			// Песок
			["type"=>"direct","from"=>"diorite_a","to"=>"sand_w",	"conditions"=>["compression"=>["min"=>30.0,"max"=>100.0],"fraction"=>["min"=>0.34]]],
			["type"=>"direct","from"=>"diorite_b","to"=>"sand_w",	"conditions"=>["compression"=>["min"=>30.0,"max"=>100.0],"fraction"=>["min"=>0.34]]],
			["type"=>"direct","from"=>"diorite_c","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>30.0,"max"=>100.0],"fraction"=>["min"=>0.35]]],
			["type"=>"direct","from"=>"diorite_d","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>30.0,"max"=>100.0],"fraction"=>["min"=>0.35]]],
			["type"=>"direct","from"=>"andesite_a","to"=>"sand_w",	"conditions"=>["compression"=>["min"=>40.0,"max"=>110.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"andesite_b","to"=>"sand_w",	"conditions"=>["compression"=>["min"=>40.0,"max"=>110.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"andesite_c","to"=>"sand_w",	"conditions"=>["compression"=>["min"=>40.0,"max"=>110.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"andesite_b","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>40.0,"max"=>120.0],"fraction"=>["min"=>0.4]]],
			["type"=>"direct","from"=>"granit_a","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>40.0,"max"=>49.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"granit_b","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>50.0,"max"=>59.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"granit_c","to"=>"sand_o",	"conditions"=>["compression"=>["min"=>60.0,"max"=>69.0],"fraction"=>["min"=>0.3]]],
			["type"=>"direct","from"=>"granit_d","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>50.0,"max"=>70.0],"fraction"=>["min"=>0.2]]],
			["type"=>"direct","from"=>"granit_e","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>52.0,"max"=>80.0],"fraction"=>["min"=>0.2]]],
			["type"=>"direct","from"=>"granit_f","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>55.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			["type"=>"direct","from"=>"granit_g","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>45.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			["type"=>"direct","from"=>"granit_h","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>40.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			["type"=>"direct","from"=>"granit_i","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>35.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			["type"=>"direct","from"=>"granit_j","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>30.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			["type"=>"direct","from"=>"granit_k","to"=>"sand_b",	"conditions"=>["compression"=>["min"=>25.0,"max"=>90.0],"fraction"=>["min"=>0.1]]],
			
			// Земля
			["type"=>"complex","from"=>"sand_w","to"=>"DIRT","conditions"=>[],"neighbours"=>["mode"=>"above","above"=>["SOLORGANIC"=>0.05]]],
			["type"=>"complex","from"=>"sand_o","to"=>"DIRT","conditions"=>[],"neighbours"=>["mode"=>"above","above"=>["SOLORGANIC"=>0.05]]],
			["type"=>"complex","from"=>"sand_b","to"=>"DIRT","conditions"=>[],"neighbours"=>["mode"=>"above","above"=>["SOLORGANIC"=>0.05]]],

			// Глина
			["type"=>"complex","from"=>"sand_w","to"=>"clay_a","conditions"=>["compression"=>["min"=>0.01,"max"=>0.1]],"neighbours"=>["mode"=>"both","above"=>["LIQORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_w","to"=>"clay_g","conditions"=>["compression"=>["min"=>0.11,"max"=>0.2]],"neighbours"=>["mode"=>"both","above"=>["LIQORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_w","to"=>"clay_h","conditions"=>["compression"=>["min"=>0.21,"max"=>0.3]],"neighbours"=>["mode"=>"both","above"=>["LIQORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],

			["type"=>"complex","from"=>"sand_b","to"=>"clay_d","conditions"=>["compression"=>["min"=>0.01,"max"=>0.1]],"neighbours"=>["mode"=>"both","above"=>["DEADSOLORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_b","to"=>"clay_e","conditions"=>["compression"=>["min"=>0.11,"max"=>0.2]],"neighbours"=>["mode"=>"both","above"=>["DEADSOLORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_b","to"=>"clay_i","conditions"=>["compression"=>["min"=>0.21,"max"=>0.3]],"neighbours"=>["mode"=>"both","above"=>["SOLORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],

			["type"=>"complex","from"=>"sand_o","to"=>"clay_b","conditions"=>["compression"=>["min"=>0.01,"max"=>0.1]],"neighbours"=>["mode"=>"both","above"=>["SOLORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_o","to"=>"clay_c","conditions"=>["compression"=>["min"=>0.11,"max"=>0.2]],"neighbours"=>["mode"=>"both","above"=>["DEADLIQORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"sand_o","to"=>"clay_f","conditions"=>["compression"=>["min"=>0.21,"max"=>0.3]],"neighbours"=>["mode"=>"both","above"=>["DEADLIQORGANIC"=>0.2],"below"=>["WATER"=>0.2]]],
			
			// Сланец
			["type"=>"direct","from"=>"clay_a","to"=>"shales_a",	"conditions"=>["compression"=>["min"=>60.0,"max"=>90.0]]],
			["type"=>"direct","from"=>"clay_c","to"=>"shales_b",	"conditions"=>["compression"=>["min"=>60.0,"max"=>90.0]]],
			["type"=>"direct","from"=>"clay_e","to"=>"shales_c",	"conditions"=>["compression"=>["min"=>60.0,"max"=>90.0]]],
			["type"=>"direct","from"=>"clay_g","to"=>"shales_d",	"conditions"=>["compression"=>["min"=>60.0,"max"=>90.0]]],
			["type"=>"direct","from"=>"clay_i","to"=>"shales_e",	"conditions"=>["compression"=>["min"=>60.0,"max"=>90.0]]],
			
			// Известняк
			["type"=>"complex","from"=>"DEADSOLORGANIC","to"=>"limestone_a","conditions"=>["compression"=>["min"=>15.0,"max"=>20.0]],"neighbours"=>["mode"=>"above","above"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"DEADSOLORGANIC","to"=>"limestone_b","conditions"=>["compression"=>["min"=>20.01,"max"=>25.0]],"neighbours"=>["mode"=>"above","above"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"DEADLIQORGANIC","to"=>"limestone_c","conditions"=>["compression"=>["min"=>25.01,"max"=>30.0]],"neighbours"=>["mode"=>"above","above"=>["WATER"=>0.2]]],
			["type"=>"complex","from"=>"DEADLIQORGANIC","to"=>"limestone_d","conditions"=>["compression"=>["min"=>30.01,"max"=>40.0]],"neighbours"=>["mode"=>"above","above"=>["WATER"=>0.2]]],
			
			// Гравий (щебёнка) 
			["type"=>"direct","from"=>"andesite_a","to"=>"pebble_b",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>5],"fraction"=>["min"=>4]]],
			["type"=>"direct","from"=>"andesite_b","to"=>"pebble_c",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>5],"fraction"=>["min"=>4]]],
			["type"=>"direct","from"=>"andesite_c","to"=>"pebble_a",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>5],"fraction"=>["min"=>4]]],
			["type"=>"direct","from"=>"andesite_d","to"=>"pebble_a",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>5],"fraction"=>["min"=>4]]],
			["type"=>"direct","from"=>"diorite_a","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.5]]],
			["type"=>"direct","from"=>"diorite_b","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.5]]],
			["type"=>"direct","from"=>"diorite_c","to"=>"pebble_b",		"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.5]]],
			["type"=>"direct","from"=>"diorite_d","to"=>"pebble_b",		"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.5]]],
			["type"=>"direct","from"=>"granit_a","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_b","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_c","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_d","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_e","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_f","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_g","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_h","to"=>"pebble_b",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_i","to"=>"pebble_b",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_j","to"=>"pebble_b",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"granit_k","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>4.5],"fraction"=>["min"=>3.3]]],
			["type"=>"direct","from"=>"gneissb","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>50.0,"max"=>100.0],"compression"=>["max"=>3],"fraction"=>["min"=>3.8]]],
			["type"=>"direct","from"=>"gneisse","to"=>"pebble_a",		"conditions"=>["stress"=>["min"=>50.0,"max"=>100.0],"compression"=>["max"=>3],"fraction"=>["min"=>3.8]]],
			["type"=>"direct","from"=>"gneissh","to"=>"pebble_c",		"conditions"=>["stress"=>["min"=>50.0,"max"=>100.0],"compression"=>["max"=>3],"fraction"=>["min"=>3.8]]],
			
			// Габро
			["type"=>"direct","from"=>"basalt_c","to"=>"gabbro_a",	"conditions"=>["compression"=>["min"=>20.0,"max"=>29.9]]],
			["type"=>"direct","from"=>"basalt_a","to"=>"gabbro_b",	"conditions"=>["compression"=>["min"=>19.0,"max"=>25.0]]],
			["type"=>"direct","from"=>"basalt_e","to"=>"gabbro_c",	"conditions"=>["compression"=>["min"=>15.0,"max"=>29.9]]],
			
			// Торф
			["type"=>"direct","from"=>"DEADLIQORGANIC","to"=>"peat_a",	"conditions"=>["compression"=>["max"=>10.0]]],
			["type"=>"direct","from"=>"DEADSOLORGANIC","to"=>"peat_b",	"conditions"=>["compression"=>["max"=>10.0]]],
			
			// Уголь
			["type"=>"direct","from"=>"DEADLIQORGANIC","to"=>"coal_g",	"conditions"=>["compression"=>["min"=>90.0,"max"=>140.0]]],
			["type"=>"direct","from"=>"DEADSOLORGANIC","to"=>"coal_l",	"conditions"=>["compression"=>["min"=>120.0,"max"=>150.0]]],
			
			// Нефть
			["type"=>"direct","from"=>"DEADLIQORGANIC","to"=>"petroleum",	"conditions"=>["compression"=>["min"=>140.01,"max"=>180.0]]],
			["type"=>"direct","from"=>"DEADSOLORGANIC","to"=>"petroleum",	"conditions"=>["compression"=>["min"=>150.01,"max"=>190.0]]]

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
			"MINERALS"=>["mineral_a"=>90,"mineral_b"=>110,"mineral_c"=>9,"mineral_d"=>25,"mineral_e"=>8,"mineral_f"=>1,"mineral_g"=>320,"mineral_h"=>10],
			"DEADLIQORGANIC"=>["petroleum"=>1],
			"DEADSOLORGANIC"=>["coal_g"=>1],
			"LIQORGANIC"=>["grass"=>1],
			"SOLORGANIC"=>["grass"=>1]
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