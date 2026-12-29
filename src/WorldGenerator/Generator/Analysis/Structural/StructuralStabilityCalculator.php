<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

final class StructuralStabilityCalculator{
    /**
     * Strength сравнивается с тремя нормализованными нагрузками:
     * - верхняя масса;
     * - собственный вес неподдерживаемой части пролёта;
     * - влияние наклона.
     */
    public function calculate(StructuralAnalysisResult $result): array{
        $totalMass=$result->layerAmount+$result->overburdenMass;
        $overburdenRatio=$totalMass>0.0
            ?$result->overburdenMass/$totalMass
            :0.0;

        $spanRatio=min(1.0,sqrt(max(0.0,$result->contactArea))/48.0);
        $selfWeightDemand=$spanRatio*$result->unsupportedRatio;
        $tiltDemand=min(1.0,$result->averageTilt/90.0)*$result->unsupportedRatio;
        $demand=max($overburdenRatio,$selfWeightDemand,$tiltDemand);

        $strength=$result->strength;
        $failureFactor=$demand>$strength
            ?min(1.0,($demand-$strength)/max(0.000001,1.0-$strength))
            :0.0;

        return [
            "strength"=>$strength,
            "hardness"=>$result->hardness,
            "brittleness"=>$result->brittleness,
            "cohesion"=>$result->cohesion,
            "cohesionMode"=>$result->cohesionMode,
            "overburdenMass"=>$result->overburdenMass,
            "overburdenRatio"=>$overburdenRatio,
            "supportRatio"=>$result->supportRatio,
            "unsupportedRatio"=>$result->unsupportedRatio,
            "spanRatio"=>$spanRatio,
            "averageTilt"=>$result->averageTilt,
            "maxTilt"=>$result->maxTilt,
            "stabilityDemand"=>$demand,
            "failureFactor"=>$failureFactor
        ];
    }
}
