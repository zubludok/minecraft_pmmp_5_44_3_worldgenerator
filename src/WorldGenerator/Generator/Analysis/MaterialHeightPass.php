<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use WorldGenerator\Generator\Geology\RockRegistry;

final class MaterialHeightPass extends AbstractLandscapePass{
	// Определение высоты слоя
    private RockRegistry $rockRegistry;

    public function __construct(){
        $this->rockRegistry=new RockRegistry();
    }

    public function getName(): string{return "material_height";}

    public function analyze(LandscapeAnalysisContext $context): void{
        foreach($context->getFormation()["cells"]??[] as $cell){
            if(!is_array($cell)){
                continue;
            }

            $x=(int)($cell["x"]??-1);
            $z=(int)($cell["z"]??-1);

            if($x<0 || $x>=$context->getSizeX()
                || $z<0 || $z>=$context->getSizeZ()){
                continue;
            }

            $layers=$cell["state"]["layers"]??[];
            $column=[];
            $totalColumnHeight=0.0;

            foreach($layers as $layer){
                if(!is_array($layer) || ($layer["type"]??"")==="technical"){
                    continue;
                }

                $components=[];

                foreach($layer["components"]??[] as $component){
                    if(!is_array($component)){
                        continue;
                    }

                    $amount=(float)($component["amount"]??0);
                    $rock=strtoupper(trim((string)($component["rock"]??"")));

                    if(!is_finite($amount) || $amount<=0
                        || $rock==="" || !$this->rockRegistry->has($rock)){
                        continue;
                    }

                    $density=$this->rockRegistry->get($rock)->getDensity();

                    if($density<=0){
                        continue;
                    }

                    if(!isset($components[$rock])){
                        $components[$rock]=[
                            "amount"=>0.0,
                            "density"=>$density
                        ];
                    }

                    $components[$rock]["amount"]+=$amount;
                }

                if($components===[]){
                    continue;
                }

                $componentTotal=0.0;

                foreach($components as $component){
                    $componentTotal+=$component["amount"];
                }

                if($componentTotal<=0){
                    continue;
                }

                $layerAmount=(float)($layer["amount"]??$componentTotal);

                if(!is_finite($layerAmount) || $layerAmount<=0){
                    $layerAmount=$componentTotal;
                }

                $density=$this->calculateLayerDensity(
                    $components,
                    $componentTotal
                );

                if($density<=0){
                    continue;
                }

                $layerHeight=$layerAmount/$density;

                // Высота каждого материала пропорциональна его массе.
                foreach($components as $rock=>$component){
                    $componentHeight=$layerHeight
                        *($component["amount"]/$componentTotal);

                    if($componentHeight<=0){
                        continue;
                    }

                    $column[]=[
                        "rock"=>$rock,
                        "height"=>$componentHeight
                    ];
                }

                $totalColumnHeight+=$layerHeight;
            }

            $surfaceHeight=min(
                $context->getWorldHeight()-1,
                (int)ceil(1.0+$totalColumnHeight)
            );

            $context->setColumn(
                $x,
                $z,
                $column,
                $surfaceHeight
            );
        }
    }

    private function calculateLayerDensity(
        array $components,
        float $componentTotal
    ): float{
        // Сначала проверяем, есть ли материал с долей больше 50%.
        foreach($components as $component){
            if($component["amount"]/$componentTotal>0.5){
                return $component["density"];
            }
        }

        // Если доминирующего материала нет, набираем больше 50%
        // массы, начиная с самого распространённого материала.
        uasort(
            $components,
            static fn(array $a,array $b): int=>
                $b["amount"]<=>$a["amount"]
        );

        $selectedAmount=0.0;
        $weightedDensity=0.0;

        foreach($components as $component){
            $amount=$component["amount"];

            $selectedAmount+=$amount;
            $weightedDensity+=$amount*$component["density"];

            if($selectedAmount/$componentTotal>0.5){
                break;
            }
        }

        if($selectedAmount<=0){
            return 0.0;
        }

        return $weightedDensity/$selectedAmount;
    }
}