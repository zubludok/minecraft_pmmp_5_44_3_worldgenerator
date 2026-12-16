<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainDeformationProfile{

    public static function get(float $stress): array{
        $stress=max(0.0,$stress);

        if($stress<25.0){
            return ["roughness"=>0.05,"tilt"=>2.0];
        }

        if($stress<50.0){
            return ["roughness"=>0.15,"tilt"=>8.0];
        }

        if($stress<75.0){
            return ["roughness"=>0.30,"tilt"=>18.0];
        }

        if($stress<100.0){
            return ["roughness"=>0.50,"tilt"=>35.0];
        }

        if($stress<125.0){
            return ["roughness"=>0.70,"tilt"=>55.0];
        }

        if($stress<150.0){
            return ["roughness"=>0.85,"tilt"=>75.0];
        }

        return ["roughness"=>1.0,"tilt"=>90.0];
    }
}