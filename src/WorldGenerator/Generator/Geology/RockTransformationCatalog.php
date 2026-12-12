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
	
	public static function getRules(): array{
		return [
			["from"=>"TUFF",			"to"=>"BASALT",				"conditions"=>["stress"=>["min"=>10.0]]],
			["from"=>"BASALT",			"to"=>"GABBRO",				"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>1.0]]],
			["from"=>"BASALT",			"to"=>"ANDESITE",			"conditions"=>["stress"=>["min"=>20.0,"max"=>30.0],	"compression"=>["min"=>5.0]]],
			["from"=>"BASALT",			"to"=>"DIORITE",			"conditions"=>["stress"=>["min"=>30.0,"max"=>50.0],	"compression"=>["min"=>10.0]]],
			["from"=>"BASALT",			"to"=>"GRANITE",			"conditions"=>["stress"=>["min"=>50.0,"max"=>60.0],	"compression"=>["min"=>20.0]]],
			["from"=>"DIORITE",			"to"=>"SAND",				"conditions"=>["stress"=>["min"=>1.0],				"compression"=>["max"=>1.0]]],
			["from"=>"DIORITE",			"to"=>"ANDESITE",			"conditions"=>["stress"=>["min"=>40.0,"max"=>60.0],	"compression"=>["min"=>5.0]]],
			["from"=>"DIORITE",			"to"=>"GRANITE",			"conditions"=>["stress"=>["min"=>60.0,"max"=>80.0],	"compression"=>["min"=>10.0]]],
			["from"=>"DIORITE",			"to"=>"GNEISS",				"conditions"=>["stress"=>["min"=>80.0,"max"=>90.0],	"compression"=>["min"=>10.0]]],
			["from"=>"DIORITE",			"to"=>"GRAVEL",				"conditions"=>["stress"=>["min"=>90.0],				"compression"=>["max"=>5.0]]],
			["from"=>"ANDESITE",		"to"=>"GABBRO",				"conditions"=>["stress"=>["min"=>50.0,"max"=>60.0],	"compression"=>["min"=>10.0]]],
			["from"=>"ANDESITE",		"to"=>"GNEISS",				"conditions"=>["stress"=>["min"=>60.0,"max"=>80.0],	"compression"=>["min"=>10.0]]],
			["from"=>"ANDESITE",		"to"=>"GRAVEL",				"conditions"=>["stress"=>["min"=>80.0,"max"=>90.0],	"compression"=>["max"=>5.0]]],
			["from"=>"GRANITE",			"to"=>"GNEISS",				"conditions"=>["stress"=>["min"=>80.0,"max"=>90.0],	"compression"=>["min"=>20.0]]],
			["from"=>"GRANITE",			"to"=>"GRAVEL",				"conditions"=>["stress"=>["min"=>20.0,"max"=>40.0],	"compression"=>["max"=>5.0]]],
			["from"=>"GRANITE",			"to"=>"SAND",				"conditions"=>["stress"=>["min"=>60.0,"max"=>80.0],	"compression"=>["min"=>10.0]]],
			["from"=>"GABBRO",			"to"=>"DIORITE",			"conditions"=>["stress"=>["min"=>60.0,"max"=>70.0],	"compression"=>["min"=>10.0]]],
			["from"=>"GABBRO",			"to"=>"SAND",				"conditions"=>["stress"=>["min"=>70.0],				"compression"=>["min"=>10.0]]],
			["from"=>"SAND",			"to"=>"DIRT",				"conditions"=>["stress"=>["max"=>5.0]]],
			["from"=>"SAND",			"to"=>"SANDSTONE",			"conditions"=>["stress"=>["min"=>5.0],				"compression"=>["min"=>2.0]]],
			["from"=>"DEADSOLORGANIC",	"to"=>"CLAY",				"conditions"=>["stress"=>["min"=>1.0,"max"=>10.0],	"compression"=>["min"=>2.0]]],
			["from"=>"DEADLIQORGANIC",	"to"=>"CLAY",				"conditions"=>["stress"=>["min"=>1.0,"max"=>10.0],	"compression"=>["min"=>2.0]]],
			["from"=>"DEADSOLORGANIC",	"to"=>"LIMESTONE",			"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>2.0]]],
			["from"=>"DEADLIQORGANIC",	"to"=>"LIMESTONE",			"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>2.0]]],
			["from"=>"DEADSOLORGANIC",	"to"=>"CALCITE",			"conditions"=>["stress"=>["min"=>20.0],				"compression"=>["min"=>2.0]]],
			["from"=>"DEADLIQORGANIC",	"to"=>"CALCITE",			"conditions"=>["stress"=>["min"=>20.0],				"compression"=>["min"=>2.0]]],
			["from"=>"CLAY",			"to"=>"DIRT",				"conditions"=>["stress"=>["max"=>5.0]]],
			["from"=>"CLAY",			"to"=>"SHALE",				"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>2.0]]],
			["from"=>"LIMESTONE",		"to"=>"MARBLE",				"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>90.0]]],
			["from"=>"SANDSTONE",		"to"=>"QUARTZITES",			"conditions"=>["stress"=>["min"=>10.0,"max"=>20.0],	"compression"=>["min"=>50.0]]]
		];
	}
}