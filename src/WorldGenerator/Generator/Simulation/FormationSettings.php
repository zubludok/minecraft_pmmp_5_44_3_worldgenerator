<?php
declare(strict_types=1);
namespace WorldGenerator\Generator\Simulation;
final class FormationSettings{
	public const DEFAULTS=["shieldMaxMass"=>1,"stratoStressThreshold"=>50,"basaltMass"=>150,"mineralsAmount"=>3,"ferrousAmount"=>2,"preciousAmount"=>2,"forceEdgePercent"=>18,"forceMiddlePercent"=>23,"forceCenterPercent"=>65];
	public static function normalize(array $values): array{
		$result=self::DEFAULTS;
		$ranges=["shieldMaxMass"=>[0,1000],"stratoStressThreshold"=>[0,200],"basaltMass"=>[1,1000],"mineralsAmount"=>[0,30],"ferrousAmount"=>[0,30],"preciousAmount"=>[0,30],"forceEdgePercent"=>[0,100],"forceMiddlePercent"=>[0,100],"forceCenterPercent"=>[0,100]];
		foreach($ranges as $key=>[$min,$max])if(isset($values[$key])&&is_numeric($values[$key])&&is_finite((float)$values[$key]))$result[$key]=max($min,min($max,(int)round((float)$values[$key])));
		return $result;
	}
	public static function forcePercentages(array $settings): array{
		$s=self::normalize($settings);
		return ["edge"=>$s["forceEdgePercent"],"middle"=>$s["forceMiddlePercent"],"center"=>$s["forceCenterPercent"]];
	}
}