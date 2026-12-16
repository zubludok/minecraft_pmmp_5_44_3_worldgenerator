<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainDeformationProfile{
/* 	Таблица влияния стресса. Параметры вынесены в массив. Здесь определяются:
	- степень неровности;
	- наклон пластов;
	- вероятность разделения пласта на фрагменты */
    private const PROFILES=[
        ["min"=>0,"max"=>25,"roughness"=>0.02,"tilt"=>2.0,"fragments"=>1],
        ["min"=>25,"max"=>50,"roughness"=>0.08,"tilt"=>5.0,"fragments"=>1],
        ["min"=>50,"max"=>75,"roughness"=>0.18,"tilt"=>12.0,"fragments"=>1],
        ["min"=>75,"max"=>100,"roughness"=>0.30,"tilt"=>25.0,"fragments"=>2],
        ["min"=>100,"max"=>125,"roughness"=>0.45,"tilt"=>45.0,"fragments"=>2],
        ["min"=>125,"max"=>150,"roughness"=>0.65,"tilt"=>70.0,"fragments"=>3],
        ["min"=>150,"max"=>PHP_FLOAT_MAX,"roughness"=>0.85,"tilt"=>88.0,"fragments"=>4]
    ];

    public static function get(float $stress): array{
        foreach(self::PROFILES as $profile){
            if($stress>=$profile["min"] && $stress<$profile["max"]){
                return $profile;
            }
        }

        return self::PROFILES[count(self::PROFILES)-1];
    }
}