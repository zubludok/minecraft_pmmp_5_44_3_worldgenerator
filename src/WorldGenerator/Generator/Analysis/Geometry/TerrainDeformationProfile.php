<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class TerrainDeformationProfile{

	public static function get(float $stress): array{
		$stress=max(0.0,$stress);
		if($stress<25.0){
			$roughness=0.05;
		}elseif($stress<50.0){
			$roughness=0.15;
		}elseif($stress<75.0){
			$roughness=0.30;
		}elseif($stress<100.0){
			$roughness=0.50;
		}elseif($stress<125.0){
			$roughness=0.70;
		}elseif($stress<150.0){
			$roughness=0.85;
		}else{
			$roughness=1.0;
		}
		return [
			"roughness"=>$roughness,
			"tilt"=>$stress
		];
	}
}