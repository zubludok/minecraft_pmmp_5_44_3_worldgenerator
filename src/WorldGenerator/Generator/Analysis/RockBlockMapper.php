<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use customiesdevs\customies\block\CustomiesBlockFactory;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\Server;

final class RockBlockMapper{

    /** @var array<string,array<string,array<string,Block>>> */
    private array $blocks=[];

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

            foreach($variants as $variantName=>$variantData){
                if(!is_array($variantData)){
                    continue;
                }

                $blockData=$variantData["blocks"]??null;

                if(!is_array($blockData) || $blockData===[]){
                    continue;
                }

                $variantBlocks=[];

                foreach($blockData as $blockType=>$block){
                    if(!is_array($block)){
                        continue;
                    }

                    $identifier=(string)($block["identifier"]??"");

                    if($identifier===""){
                        continue;
                    }

                    try{
                        $variantBlocks[(string)$blockType]=$factory->get($identifier);
                    }catch(\Throwable){
                        continue;
                    }
                }

                if($variantBlocks!==[]){
                    $this->blocks[$geology][(string)$variantName]=$variantBlocks;
                }
            }
        }
    }

    public function getBlock(string $rock): Block{
        $rock=strtoupper(trim($rock));

        if($rock==="WATER"){
            return VanillaBlocks::WATER();
        }

        if(isset($this->blocks[$rock])){
            $variants=$this->blocks[$rock];

            $variantNames=array_keys($variants);
            $variantName=$variantNames[array_rand($variantNames)];

            $variantBlocks=$variants[$variantName];

            if(isset($variantBlocks["simple"])){
                return clone $variantBlocks["simple"];
            }

            $blockTypes=array_keys($variantBlocks);
            $blockType=$blockTypes[array_rand($blockTypes)];

            return clone $variantBlocks[$blockType];
        }

        if(!isset($this->missing[$rock])){
            $this->missing[$rock]=true;

            Server::getInstance()->getLogger()->warning(
                "[WorldGenerator] Не найден блок PluginFD для геологии {$rock}. Используется minecraft:stone."
            );
        }

        return VanillaBlocks::STONE();
    }
}