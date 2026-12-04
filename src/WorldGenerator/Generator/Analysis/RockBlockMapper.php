<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use customiesdevs\customies\block\CustomiesBlockFactory;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\Server;

final class RockBlockMapper{

    /** @var array<string,Block> */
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

            foreach($variants as $variant){
                if(!is_array($variant)){
                    continue;
                }

                $identifier=(string)($variant["identifier"]??"");
                if($identifier===""){
                    continue;
                }

                try{
                    $this->blocks[strtoupper((string)$geology)]=$factory->get($identifier);
                    break;
                }catch(\Throwable){
                    continue;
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
            return clone $this->blocks[$rock];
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