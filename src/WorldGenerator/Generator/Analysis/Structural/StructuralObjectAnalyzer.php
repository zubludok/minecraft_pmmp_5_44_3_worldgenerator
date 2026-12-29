<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;
use WorldGenerator\Generator\Analysis\Geometry\TerrainLayer;
use WorldGenerator\Generator\Analysis\Geometry\TerrainSector;

final class StructuralObjectAnalyzer{
    /**
     * @param LayerFragment[] $supportFragments Фрагменты других пластов рядом с объектом.
     */
    public function analyze(
        TerrainSector $sector,
        TerrainLayer $layer,
        int $layerIndex,
        float $overburdenMass,
        StructuralMaterialProperties $properties,
        array $supportFragments=[]
    ): StructuralAnalysisResult{
        $fragments=$layer->getFragments();
        $minX=INF;$minY=INF;$minZ=INF;
        $maxX=-INF;$maxY=-INF;$maxZ=-INF;
        $volume=0.0;
        $weightedX=0.0;$weightedY=0.0;$weightedZ=0.0;
        $weightedTilt=0.0;
        $maxTilt=0.0;
        $totalFootprint=0.0;
        $supportedFootprint=0.0;

        foreach($fragments as $fragment){
            $bounds=$fragment->getAabb();
            $minX=min($minX,$bounds["minX"]);
            $minY=min($minY,$bounds["minY"]);
            $minZ=min($minZ,$bounds["minZ"]);
            $maxX=max($maxX,$bounds["maxX"]);
            $maxY=max($maxY,$bounds["maxY"]);
            $maxZ=max($maxZ,$bounds["maxZ"]);

            $fragmentVolume=$fragment->getVolume();
            if($fragmentVolume<=0.0){
                $fragmentVolume=$fragment->getWidth()*$fragment->getHeight()*$fragment->getDepth();
            }

            $centerX=($bounds["minX"]+$bounds["maxX"])/2.0;
            $centerY=($bounds["minY"]+$bounds["maxY"])/2.0;
            $centerZ=($bounds["minZ"]+$bounds["maxZ"])/2.0;

            $volume+=$fragmentVolume;
            $weightedX+=$centerX*$fragmentVolume;
            $weightedY+=$centerY*$fragmentVolume;
            $weightedZ+=$centerZ*$fragmentVolume;

            $matrix=$fragment->getCombinedRotationMatrix();

			// Локальная вертикаль фрагмента после всех вращений.
			$verticalX=(float)$matrix[0][1];
			$verticalY=(float)$matrix[1][1];
			$verticalZ=(float)$matrix[2][1];

			$verticalLength=sqrt(
				$verticalX*$verticalX+
				$verticalY*$verticalY+
				$verticalZ*$verticalZ
			);

			$tilt=$verticalLength>0.000001?rad2deg(acos(max(-1.0,min(1.0,abs($verticalY)/$verticalLength)))):0.0;
            $weightedTilt+=$tilt*$fragmentVolume;
            $maxTilt=max($maxTilt,$tilt);

            $footprint=max(0.0,($bounds["maxX"]-$bounds["minX"])*($bounds["maxZ"]-$bounds["minZ"]));
            if($footprint<=0.0){
                continue;
            }

            $totalFootprint+=$footprint;
            if($bounds["minY"]<=1.001){
                $supportedFootprint+=$footprint;
                continue;
            }

            $supportArea=0.0;
            foreach($supportFragments as $support){
                $supportBounds=$support->getAabb();
                $verticalGap=$bounds["minY"]-$supportBounds["maxY"];
                if($verticalGap< -0.001 || $verticalGap>1.001){
                    continue;
                }

                $overlapX=max(
                    0.0,
                    min($bounds["maxX"],$supportBounds["maxX"])-
                    max($bounds["minX"],$supportBounds["minX"])
                );
                $overlapZ=max(
                    0.0,
                    min($bounds["maxZ"],$supportBounds["maxZ"])-
                    max($bounds["minZ"],$supportBounds["minZ"])
                );
                $supportArea+=$overlapX*$overlapZ;
            }

            $supportedFootprint+=min($footprint,$supportArea);
        }

        if($fragments===[]){
            $minX=$maxX=$minY=$maxY=$minZ=$maxZ=0.0;
        }

        $contactArea=max(0.0,($maxX-$minX)*($maxZ-$minZ));
        $supportRatio=$totalFootprint>0.0
            ?max(0.0,min(1.0,$supportedFootprint/$totalFootprint))
            :0.0;

        return new StructuralAnalysisResult(
            $sector->getX(),
            $sector->getZ(),
            $layerIndex,
            count($fragments),
            $minX,$maxX,$minY,$maxY,$minZ,$maxZ,
            $volume,
            $contactArea,
            $supportRatio,
            1.0-$supportRatio,
            $volume>0.0?$weightedTilt/$volume:0.0,
            $maxTilt,
            $layer->getAmount(),
            max(0.0,$overburdenMass),
            $volume>0.0?$weightedX/$volume:0.0,
            $volume>0.0?$weightedY/$volume:0.0,
            $volume>0.0?$weightedZ/$volume:0.0,
            $properties->getStrength(),
            $properties->getHardness(),
            $properties->getBrittleness(),
            $properties->getCohesion(),
            $this->resolveCohesionMode($properties->getCohesion()),
            $properties->getSelectedRocks()
        );
    }

    private function resolveCohesionMode(float $cohesion): string{
        return match(true){
            $cohesion<0.2=>"independent",
            $cohesion<0.4=>"weak",
            $cohesion<0.6=>"partial",
            $cohesion<0.8=>"strong",
            default=>"unified"
        };
    }
}
