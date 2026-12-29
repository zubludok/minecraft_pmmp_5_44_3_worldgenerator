<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Structural;

use WorldGenerator\Generator\Analysis\Geometry\LayerFragment;

final class StructuralCollisionDetector{
    private const EPSILON=0.0001;

    public function intersects(LayerFragment $a,LayerFragment $b): bool{
        $aa=$a->getAabb();
        $bb=$b->getAabb();

        return $aa["minX"]<$bb["maxX"] && $aa["maxX"]>$bb["minX"] &&
            $aa["minY"]<$bb["maxY"] && $aa["maxY"]>$bb["minY"] &&
            $aa["minZ"]<$bb["maxZ"] && $aa["maxZ"]>$bb["minZ"];
    }

    /**
     * Возвращает максимальное вертикальное смещение вниз до пола
     * или ближайшего фрагмента, перекрывающегося по X/Z.
     *
     * @param LayerFragment[] $moving
     * @param LayerFragment[] $obstacles
     */
    public function getMaxDownwardDisplacement(
        array $moving,
        array $obstacles,
        float $floorY=1.0
    ): float{
        $maxDrop=INF;
        $movingIds=[];

        foreach($moving as $fragment){
            $movingIds[spl_object_id($fragment)]=true;
        }

        foreach($moving as $fragment){
            $a=$fragment->getAabb();
            $maxDrop=min($maxDrop,max(0.0,$a["minY"]-$floorY));

            foreach($obstacles as $obstacle){
                if(isset($movingIds[spl_object_id($obstacle)])){
                    continue;
                }

                $b=$obstacle->getAabb();
                $overlapX=$a["minX"]<$b["maxX"] && $a["maxX"]>$b["minX"];
                $overlapZ=$a["minZ"]<$b["maxZ"] && $a["maxZ"]>$b["minZ"];

                if(!$overlapX || !$overlapZ){
                    continue;
                }

                // Препятствие ниже или касается нижней грани.
                if($b["maxY"]<=$a["minY"]+self::EPSILON){
                    $gap=max(0.0,$a["minY"]-$b["maxY"]);
                    $maxDrop=min($maxDrop,$gap);
                    continue;
                }

                // Уже пересекающийся объём не должен дополнительно проваливаться.
                if($b["minY"]<$a["maxY"] && $b["maxY"]>$a["minY"]){
                    return 0.0;
                }
            }
        }

        return is_finite($maxDrop)?$maxDrop:0.0;
    }
}
