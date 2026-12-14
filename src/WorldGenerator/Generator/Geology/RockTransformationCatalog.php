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
	
	public static function getRules(): array{
		return [
			["type"=>"direct","from"=>"TUFF","to"=>"BASALT",	"conditions"=>["stress"=>["min"=>1.0,"max"=>2.0],"compression"=>["min"=>10.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"DIORITE",	"conditions"=>["stress"=>["min"=>1.0,"max"=>2.0],"compression"=>["min"=>30.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"ANDESITE","conditions"=>["stress"=>["min"=>1.0,"max"=>3.0],"compression"=>["min"=>50.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"GRANIT",	"conditions"=>["stress"=>["min"=>3.0,"max"=>4.0],"compression"=>["min"=>100.0]]],
			["type"=>"direct","from"=>"BASALT","to"=>"GABBRO",	"conditions"=>["stress"=>["min"=>2.0],"compression"=>["min"=>10.0]]]
		];
	}
}