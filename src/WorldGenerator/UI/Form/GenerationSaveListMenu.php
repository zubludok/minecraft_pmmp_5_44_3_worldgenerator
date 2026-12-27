<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\SimpleForm;
use pocketmine\player\Player;
use WorldGenerator\UI\Navigator\FormNavigator;
use WorldGenerator\WorldGenerator;

final class GenerationSaveListMenu{

    public function __construct(
        private WorldGenerator $plugin
    ){}

    public function send(Player $player): void{
        $translator=$this->plugin->getTranslator();
        $basePath=rtrim($this->plugin->getDataFolder(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR."generations";
        $worldPaths=[];

        foreach(glob($basePath.DIRECTORY_SEPARATOR."*",GLOB_ONLYDIR)?:[] as $directory){
            $debugPath=$directory.DIRECTORY_SEPARATOR."debug";
            $saveFile=$debugPath.DIRECTORY_SEPARATOR."generation_save.json";
            $formationFile=$debugPath.DIRECTORY_SEPARATOR."formation.json";
            if(!is_file($saveFile)||!is_file($formationFile)){
                continue;
            }
            $worldPaths[]=[
                "name"=>basename($directory),
                "path"=>$directory
            ];
        }

        usort(
            $worldPaths,
            static fn(array $a,array $b): int=>strnatcasecmp($a["name"],$b["name"])
        );

        $form=new SimpleForm(
            function(Player $player,?int $data) use($worldPaths,$translator): void{
                if($data===null){
                    return;
                }
                if($data===count($worldPaths)){
                    FormNavigator::back($player);
                    return;
                }
                if(!isset($worldPaths[$data])){
                    return;
                }
                $selected=$worldPaths[$data];
                $manager=$this->plugin->getWorldGeneratorManager();
                $player->sendMessage($translator->get("menu.generationsavelistmenu.send1",["name"=>$selected["name"]]));
                if(!$manager->loadGeneration($selected["path"])){
                    $error=$manager->getWorldCreationError();
                    $player->sendMessage($translator->get("menu.generationsavelistmenu.send2",["error"=>$error]));
                    return;
                }
                if(!$manager->createPlayableWorld()){
                    $error=$manager->getWorldCreationError();
                    $player->sendMessage($translator->get("menu.generationsavelistmenu.send3",["error"=>$error]));
                    return;
                }
                $player->sendMessage($translator->get("menu.generationsavelistmenu.send4",["name"=>$selected["name"]]));
            }
        );
        $form->setTitle($translator->get("menu.generationsavelistmenu.title"));
        if($worldPaths===[]){
            $form->setContent($translator->get("menu.generationsavelistmenu.content1"));
        }else{
            $form->setContent($translator->get("menu.generationsavelistmenu.content2"));
            foreach($worldPaths as $entry){
                $form->addButton($entry["name"]);
            }
        }
        $form->addButton($translator->get("menu.generationsavelistmenu.back"));
        $player->sendForm($form);
    }
}