<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\SimpleForm;
use pocketmine\player\Player;
use WorldGenerator\WorldGenerator;
use WorldGenerator\UI\Navigator\FormNavigator;
use WorldGenerator\Generator\FullWorldGenerationTask;

final class FullWorldGenerationMenu{

    public function __construct(
        private WorldGenerator $plugin
    ){}

    public function send(Player $player): void{
        $t=$this->plugin->getTranslator($player);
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
            function(Player $player,?int $data) use($worldPaths,$t): void{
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
                $worldManager=$this->plugin->getServer()->getWorldManager();

                $player->sendMessage(
                    $t->get(
                        "menu.fullworldgeneration.loading",
                        ["name"=>$selected["name"]]
                    )
                );

                if(!$manager->loadGeneration($selected["path"],$player)){
                    $player->sendMessage(
                        $t->get(
                            "menu.fullworldgeneration.failed",
                            ["error"=>$manager->getWorldCreationError($player)]
                        )
                    );
                    return;
                }

                $context=$manager->getGenerationContext();

                if($context===null){
                    $player->sendMessage(
                        $t->get("menu.fullworldgeneration.context_error")
                    );
                    return;
                }

                $worldName=$context->getWorldName();

                // 1. Проверяем, не загружен ли мир уже.
                $world=$worldManager->getWorldByName($worldName);

                // 2. Если мир существует на диске, загружаем его.
                if($world===null && $worldManager->isWorldGenerated($worldName)){
                    try{
                        if(!$worldManager->loadWorld($worldName)){
                            $player->sendMessage(
                                $t->get("menu.fullworldgeneration.world_error")
                            );
                            return;
                        }
                    }catch(\Throwable $e){
                        $player->sendMessage(
                            $t->get(
                                "menu.fullworldgeneration.failed",
                                ["error"=>$e->getMessage()]
                            )
                        );
                        return;
                    }

                    $world=$worldManager->getWorldByName($worldName);
                }

                // 3. Создаём мир только в том случае, если его ещё нет.
                if($world===null){
                    if(!$manager->createPlayableWorld($player)){
                        $player->sendMessage(
                            $t->get(
                                "menu.fullworldgeneration.failed",
                                ["error"=>$manager->getWorldCreationError($player)]
                            )
                        );
                        return;
                    }

                    $world=$worldManager->getWorldByName($worldName);
                }

                if($world===null){
                    $player->sendMessage(
                        $t->get("menu.fullworldgeneration.world_error")
                    );
                    return;
                }

                // Запускаем проверку и догенерацию независимо от того,
                // был мир создан сейчас или существовал ранее.
                $totalX=$context->getSectorCountX()*3;
                $totalZ=$context->getSectorCountZ()*3;

                if(!FullWorldGenerationTask::start(
                    $this->plugin,
                    $player,
                    $world,
                    $totalX,
                    $totalZ
                )){
                    $player->sendMessage(
                        $t->get("menu.fullworldgeneration.busy")
                    );
                }
            }
        );

        $form->setTitle(
            $t->get("menu.fullworldgeneration.title")
        );

        if($worldPaths===[]){
            $form->setContent(
                $t->get("menu.fullworldgeneration.empty")
            );
        }else{
            $form->setContent(
                $t->get("menu.fullworldgeneration.content")
            );

            foreach($worldPaths as $entry){
                $form->addButton($entry["name"]);
            }
        }

        $form->addButton(
            $t->get("menu.buck")
        );

        $player->sendForm($form);
    }
}