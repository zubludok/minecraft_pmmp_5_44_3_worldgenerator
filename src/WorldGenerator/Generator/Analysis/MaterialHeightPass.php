<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

final class MaterialHeightPass extends AbstractLandscapePass{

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
            $totalHeight=0.0;
            $placedHeight=0;

            foreach($layers as $layer){
                if(!is_array($layer) || ($layer["type"]??"")==="technical"){
                    continue;
                }

                foreach($layer["components"]??[] as $component){
                    if(!is_array($component)){
                        continue;
                    }

                    $amount=(float)($component["amount"]??0);
                    $rock=strtoupper(trim((string)($component["rock"]??"")));

                    if(!is_finite($amount) || $amount<=0 || $rock===""){
                        continue;
                    }

                    $totalHeight+=$amount;

                    $nextHeight=(int)floor($totalHeight+0.000001);
                    $height=$nextHeight-$placedHeight;
                    $placedHeight=$nextHeight;

                    if($height<=0){
                        continue;
                    }

                    $column[]=[
                        "rock"=>$rock,
                        "height"=>$height
                    ];
                }
            }

            $surfaceHeight=min(
                $context->getWorldHeight()-1,
                1+$placedHeight
            );

            $context->setColumn(
                $x,
                $z,
                $column,
                $surfaceHeight
            );
        }
    }
}