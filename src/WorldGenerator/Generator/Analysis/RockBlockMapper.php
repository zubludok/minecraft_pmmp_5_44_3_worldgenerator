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

            $geology=strtoupper((string)$geology);
            ksort($variants,SORT_STRING);

            foreach($variants as $variantData){
                if(!is_array($variantData)){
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

                    if(is_array($masks) && method_exists($baseBlock,"setMask")){
                        foreach($masks as $mask){
                            $this->sequences[$geology][]=[
                                "block"=>$baseBlock,
                                "mask"=>(int)$mask
                            ];
                        }
                    }else{
                        $this->sequences[$geology][]=[
                            "block"=>$baseBlock,
                            "mask"=>null
                        ];
                    }
                }
            }
        }
    }

    public function getSequenceLength(string $rock): int{
        $rock=strtoupper(trim($rock));

        return max(1,count($this->sequences[$rock]??[]));
    }

    public function getBlock(string $rock,int $index=0): Block{
        $rock=strtoupper(trim($rock));

        if($rock==="WATER"){
            return VanillaBlocks::WATER();
        }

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
                "[WorldGenerator] Не найдены блоки PluginFD для геологии {$rock}. Используется minecraft:stone."
            );
        }

        return VanillaBlocks::STONE();
    }
}