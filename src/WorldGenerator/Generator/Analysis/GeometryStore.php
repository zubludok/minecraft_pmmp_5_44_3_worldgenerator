<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

use RuntimeException;

final class GeometryStore{

    private const FILE_VERSION=1;

    public function __construct(private readonly string $directory){
        if(!is_dir($directory) && !@mkdir($directory,0777,true) && !is_dir($directory)){
            throw new RuntimeException("Cannot create geometry directory: ".$directory);
        }
    }

    public function clear(): void{
        if(!is_dir($this->directory)){
            return;
        }
        foreach(glob($this->directory.DIRECTORY_SEPARATOR."*.geom")?:[] as $file){
            if(is_file($file) && !@unlink($file)){
                throw new RuntimeException("Cannot remove geometry file: ".$file);
            }
        }
    }

    /* @param LayerFragment[] $fragments */
    public function saveLayer(int $sectorX,int $sectorZ,int $layerIndex,array $fragments): void{
        $payload=[
            "version"=>self::FILE_VERSION,
            "sectorX"=>$sectorX,
            "sectorZ"=>$sectorZ,
            "layerIndex"=>$layerIndex,
            "fragments"=>$fragments
        ];
        $serialized=serialize($payload);
        $compressed=gzcompress($serialized,6);
        if($compressed===false){
            throw new RuntimeException("Cannot compress geometry data");
        }
        $file=$this->getFilePath($sectorX,$sectorZ,$layerIndex);
        $temporary=$file.".tmp";
        if(file_put_contents($temporary,$compressed,LOCK_EX)===false){
            throw new RuntimeException("Cannot write geometry file: ".$temporary);
        }
        if(!@rename($temporary,$file)){
            @unlink($temporary);
            throw new RuntimeException("Cannot replace geometry file: ".$file);
        }
    }

    /* @return LayerFragment[] */
    public function loadLayer(int $sectorX,int $sectorZ,int $layerIndex): array{
        $file=$this->getFilePath($sectorX,$sectorZ,$layerIndex);
        if(!is_file($file)){
            return [];
        }
        $compressed=file_get_contents($file);
        if($compressed===false){
            throw new RuntimeException("Cannot read geometry file: ".$file);
        }
        $serialized=gzuncompress($compressed);
        if($serialized===false){
            throw new RuntimeException("Invalid compressed geometry file: ".$file);
        }
        $payload=@unserialize($serialized,["allowed_classes"=>[LayerFragment::class]]);
        if(
            !is_array($payload) ||
            ($payload["version"]??null)!==self::FILE_VERSION ||
            !isset($payload["fragments"]) ||
            !is_array($payload["fragments"])
        ){
            throw new RuntimeException("Invalid geometry data: ".$file);
        }
        foreach($payload["fragments"] as $fragment){
            if(!$fragment instanceof LayerFragment){
                throw new RuntimeException("Invalid fragment in geometry file: ".$file);
            }
        }
        return $payload["fragments"];
    }

    public function getFilePath(int $sectorX,int $sectorZ,int $layerIndex): string{return $this->directory.DIRECTORY_SEPARATOR."sector_".$sectorX."_".$sectorZ."_layer_".$layerIndex.".geom";}
    public function getDirectory(): string{return $this->directory;}
}