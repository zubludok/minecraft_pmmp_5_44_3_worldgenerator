<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use customiesdevs\customies\block\CustomiesBlockFactory;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\Server;

final class RockBlockMapper{

    /** @var array<string,list<array{block:Block,mask:?int}>> */
    private array $sequences=[];

    /** @var array<string,bool> */
    private array $missing=[];

    public function __construct(){
        $plugin=Server::getInstance()->getPluginManager()->getPlugin("pluginfd");

        if($plugin===null || !$plugin->isEnabled() || !method_exists($plugin,"getGeologyCatalog")){
            return;
        }

        $catalog=$plugin->getGeologyCatalog();

        if(!is_array($catalog)){
            return;
        }

        $factory=CustomiesBlockFactory::getInstance();

        foreach($catalog as $geology=>$variants){
            if(!is_array($variants) || $variants===[]){
                continue;
            }

            // Все ключи каталога приводим к нижнему регистру.
            $geology=strtolower(trim((string)$geology));
            ksort($variants,SORT_STRING);

            foreach($variants as $variantData){
                if(!is_array($variantData)){
                    continue;
                }

                $material=strtolower(trim((string)($variantData["material"]??"")));

                if($material===""){
                    continue;
                }

                $blockData=$variantData["blocks"]??null;

                if(!is_array($blockData) || $blockData===[]){
                    continue;
                }

                // Простые блоки проверяются перед воксельными.
                uksort($blockData,static function(string $a,string $b):int{
                    if($a==="simple"){
                        return -1;
                    }
                    if($b==="simple"){
                        return 1;
                    }
                    return strcmp($a,$b);
                });

                foreach($blockData as $block){
                    if(!is_array($block)){
                        continue;
                    }

                    $identifier=(string)($block["identifier"]??"");

                    if($identifier===""){
                        continue;
                    }

                    try{
                        $baseBlock=$factory->get($identifier);
                    }catch(\Throwable){
                        continue;
                    }

                    $masks=$block["masks"]??null;
                    $entries=[];

                    if(is_array($masks) && $masks!==[] && method_exists($baseBlock,"setMask")){
                        foreach($masks as $mask){
                            $entries[]=[
                                "block"=>$baseBlock,
                                "mask"=>(int)$mask
                            ];
                        }
                    }else{
                        $entries[]=[
                            "block"=>$baseBlock,
                            "mask"=>null
                        ];
                    }

                    // Точный ID материала: mineral_a, basalt_a и т.д.
                    foreach($entries as $entry){
                        $this->sequences[$material][]=$entry;
                    }

                    // Общая категория как fallback.
                    foreach($entries as $entry){
                        $this->sequences[$geology][]=$entry;
                    }
                }
            }
        }
    }

    public function getSequenceLength(string $rock): int{
        $rock=strtolower(trim($rock));

        return max(1,count($this->sequences[$rock]??[]));
    }

    public function getBlock(string $rock,int $index=0): Block{
        $originalRock=trim($rock);
        $rock=strtolower($originalRock);

        if($rock==="water"){
            return VanillaBlocks::WATER();
        }

        // Сначала точный ID материала.
        // Например, mineral_a или basalt_a.
        $sequence=$this->sequences[$rock]??[];

        if($sequence!==[]){
            $entry=$sequence[$index%count($sequence)];
            $block=clone $entry["block"];

            if($entry["mask"]!==null){
                $block->setMask($entry["mask"]);
            }

            return $block;
        }

        if(!isset($this->missing[$rock])){
            $this->missing[$rock]=true;

            Server::getInstance()->getLogger()->warning(
                "[WorldGenerator] Не найдены блоки PluginFD для геологии {$originalRock}. Используется minecraft:stone."
            );
        }

        return VanillaBlocks::STONE();
    }
}