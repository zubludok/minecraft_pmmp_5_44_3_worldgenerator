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
	
/* 	Через Stress можно ограничить шаг до начала преобразований, и конечный шаг, после которого преобразования не будет происходить. */
	public static function getRules(): array{
		return [
			["type"=>"direct","from"=>"TUFF","to"=>"BASALT",	"conditions"=>["stress"=>["min"=>1.0,"max"=>100.0],"compression"=>["min"=>5.0,"max"=>9.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"ANDESITE","conditions"=>["stress"=>["min"=>1.0,"max"=>100.0],"compression"=>["min"=>10.0,"max"=>19.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"GABBRO",	"conditions"=>["stress"=>["min"=>4.0,"max"=>100.0],"compression"=>["min"=>20.0,"max"=>29.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"DIORITE",	"conditions"=>["stress"=>["min"=>6.0,"max"=>100.0],"compression"=>["min"=>30.0,"max"=>39.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"GRANIT",	"conditions"=>["stress"=>["min"=>8.0,"max"=>100.0],"compression"=>["min"=>40.0]]],
			
			["type"=>"direct","from"=>"ANDESITE","to"=>"SAND",	"conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.4,"max"=>0.49]]],
			["type"=>"direct","from"=>"GABBRO","to"=>"SAND",	"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.4,"max"=>0.49]]],
			["type"=>"direct","from"=>"DIORITE","to"=>"SAND",	"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.4,"max"=>0.49]]],
			["type"=>"direct","from"=>"GRANIT","to"=>"SAND",	"conditions"=>["stress"=>["min"=>25.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.4,"max"=>0.49]]],
			
			["type"=>"direct","from"=>"ANDESITE","to"=>"GRAVEL","conditions"=>["stress"=>["min"=>10.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.1,"max"=>0.39]]],
			["type"=>"direct","from"=>"GABBRO","to"=>"GRAVEL",	"conditions"=>["stress"=>["min"=>15.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.1,"max"=>0.39]]],
			["type"=>"direct","from"=>"DIORITE","to"=>"GRAVEL",	"conditions"=>["stress"=>["min"=>20.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.1,"max"=>0.39]]],
			["type"=>"direct","from"=>"GRANIT","to"=>"GRAVEL",	"conditions"=>["stress"=>["min"=>25.0,"max"=>100.0],"compression"=>["max"=>1.0],"fraction"=>["min"=>0.1,"max"=>0.39]]],
			
			["type"=>"direct","from"=>"ANDESITE","to"=>"GRANIT",	"conditions"=>["stress"=>["min"=>25.0,"max"=>100.0],"compression"=>["min"=>150.0,"max"=>200.0]]],
			["type"=>"direct","from"=>"GABBRO","to"=>"ANDESITE",	"conditions"=>["stress"=>["min"=>30.0],"compression"=>["max"=>20.0],"fraction"=>["min"=>0.3,"max"=>0.39]]],
			["type"=>"direct","from"=>"DIORITE","to"=>"GABBRO",		"conditions"=>["stress"=>["min"=>30.0],"compression"=>["max"=>15.0],"fraction"=>["min"=>0.2,"max"=>0.29]]],
			["type"=>"direct","from"=>"GRANIT","to"=>"DIORITE",		"conditions"=>["stress"=>["min"=>30.0],"compression"=>["max"=>10.0],"fraction"=>["min"=>0.1,"max"=>0.19]]],
			
			["type"=>"direct","from"=>"LIMESTONE","to"=>"MARBLE",		"conditions"=>["stress"=>["min"=>10.0],"compression"=>["min"=>250.0]]],
			
			["type"=>"direct","from"=>"DEADSOLORGANIC","to"=>"LIMESTONE",		"conditions"=>["stress"=>["min"=>10.0],"compression"=>["max"=>5.0]]],
			["type"=>"direct","from"=>"DEADLIQORGANIC","to"=>"LIMESTONE",		"conditions"=>["stress"=>["min"=>10.0],"compression"=>["max"=>5.0]]],
			
			["type"=>"complex","from"=>"SAND","to"=>"DIRT","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["SOLORGANIC"=>0.2]]],
			["type"=>"complex","from"=>"SAND","to"=>"CLAY","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["LIQORGANIC"=>0.2]]],
			
			["type"=>"complex","from"=>"CLAY","to"=>"SHALE","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["WATER"=>0.8]]],
			
			["type"=>"complex","from"=>"SAND","to"=>"SANDSTONE","conditions"=>[],"neighbours"=>["mode"=>"above","composition"=>["WATER"=>0.4,]]],
			["type"=>"complex","from"=>"SAND","to"=>"SANDSTONE","conditions"=>[],"neighbours"=>["mode"=>"below","composition"=>["WATER"=>0.4,]]],
			
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"above","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"above","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"above","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"below","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"below","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"ANDESITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>80.0]],"neighbours"=>["mode"=>"below","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["ANDESITE"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"GRANITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["ANDESITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"above","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"above","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"above","composition"=>["ANDESITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"below","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"below","composition"=>["DIORITE"=>0.5]]],
			["type"=>"complex","from"=>"GABBRO","to"=>"GNEISS","conditions"=>["compression"=>["min"=>150.0]],"neighbours"=>["mode"=>"below","composition"=>["ANDESITE"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"above","composition"=>["ANDESITE"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["GRANITE"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["GABBRO"=>0.5]]],
			["type"=>"complex","from"=>"DIORITE","to"=>"GNEISS","conditions"=>["compression"=>["min"=>100.0]],"neighbours"=>["mode"=>"below","composition"=>["ANDESITE"=>0.5]]],
			
			["type"=>"complex","from"=>"CLAY","to"=>"SHALE","conditions"=>[],"neighbours"=>["mode"=>"below","composition"=>["WATER"=>0.3]]],
			
			["type"=>"direct","from"=>"TEST","to"=>"TEST",	"conditions"=>["stress"=>["min"=>2.0],"compression"=>["min"=>10.0]]]
		];
	}
}