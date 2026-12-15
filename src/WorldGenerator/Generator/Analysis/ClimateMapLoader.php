<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use RuntimeException;

final class ClimateMapLoader{

    public function load(string $directory,int $sizeX,int $sizeZ): array{
        if(!is_dir($directory)){
            throw new RuntimeException("Climate directory not found: ".$directory);
        }

        $files=glob(rtrim($directory,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."*.json");

        if($files===false || $files===[]){
            throw new RuntimeException("Climate maps not found in: ".$directory);
        }

        $maps=[];

        foreach($files as $file){
            $contents=file_get_contents($file);
            if($contents===false){
                throw new RuntimeException("Cannot read climate map: ".$file);
            }

            try{
                $data=json_decode($contents,true,512,JSON_THROW_ON_ERROR);
            }catch(\JsonException $e){
                throw new RuntimeException("Invalid climate JSON ".$file.": ".$e->getMessage(),0,$e);
			}

            if(!is_array($data)){
                throw new RuntimeException("Invalid climate map structure: ".$file);
            }

            $name=pathinfo($file,PATHINFO_FILENAME);

            if($name==="phenomena_regions"){
                $this->validatePhenomena($data,$sizeX,$sizeZ,$file);
            }else{
                $this->validateDimensions($data,$sizeX,$sizeZ,$file);
            }

            $maps[$name]=$data;
        }

        if(!isset($maps["landscape"])){
            throw new RuntimeException("Required climate map landscape.json is missing");
        }

        return $maps;
    }

    private function validateDimensions(
        array $data,
        int $sizeX,
        int $sizeZ,
        string $file
    ): void{
        $mapX=(int)($data["sizeX"]??0);
        $mapZ=(int)($data["sizeZ"]??0);
        if($mapX!==$sizeX || $mapZ!==$sizeZ){
            throw new RuntimeException("Climate map dimensions mismatch in ".$file.". Expected {$sizeX}x{$sizeZ}, got {$mapX}x{$mapZ}");
        }
    }

    private function validatePhenomena(
        array $data,
        int $sizeX,
        int $sizeZ,
        string $file
    ): void{
        $regions=$data["regions"]??[];
        if(!is_array($regions)){
            throw new RuntimeException("Invalid phenomenon regions in ".$file);
        }
        foreach($regions as $region){
            if(!is_array($region)){
                continue;
            }
            foreach($region["cells"]??[] as $cell){
                if(!is_array($cell)){
                    continue;
                }
                $x=(int)($cell["x"]??-1);
                $z=(int)($cell["z"]??-1);
                if($x<0 || $x>=$sizeX || $z<0 || $z>=$sizeZ){
                    throw new RuntimeException("Phenomenon coordinate outside formation map in ".$file);
                }
            }
        }
    }
}