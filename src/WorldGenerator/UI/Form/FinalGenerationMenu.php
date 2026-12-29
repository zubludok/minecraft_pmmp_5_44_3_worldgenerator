<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\SimpleForm;
use pocketmine\player\Player;
use WorldGenerator\WorldGenerator;
use WorldGenerator\UI\Navigator\FormNavigator;
use WorldGenerator\Language\Translator;

final class FinalGenerationMenu{

    public function __construct(
        private WorldGenerator $plugin
    ){}

    public function send(Player $player): void{
        $plugin=$this->plugin;
        $t=$plugin->getTranslator($player);

        $actions=[
            0=>function(Player $player) use($plugin): void{
                FormNavigator::open(
                    $player,
                    function(Player $player) use($plugin): void{
                        (new GenerationSaveListMenu($plugin))->send($player);
                    }
                );
            },

            1=>function(Player $player) use($plugin): void{
                FormNavigator::open(
                    $player,
                    function(Player $player) use($plugin): void{
                        (new AnalyzerSettingsForm($plugin))->send($player);
                    }
                );
            },

            2=>function(Player $player): void{
                $this->saveAnalyzerSettings($player);
                $this->send($player);
            },

            3=>function(Player $player) use($plugin): void{
                FormNavigator::open(
                    $player,
                    function(Player $player) use($plugin): void{
                        (new AnalyzerPresetListMenu($plugin))->send($player);
                    }
                );
            },

            // Полная генерация мира
            4=>function(Player $player) use($plugin): void{
                $manager=$plugin->getWorldGeneratorManager();
                $context=$manager->getGenerationContext();

                if($context===null){
                    $player->sendMessage(
                        "§cСначала необходимо подготовить генерацию мира."
                    );
                    return;
                }

                if(!$manager->createPlayableWorld($player)){
                    $error=$manager->getWorldCreationError($player);

                    $player->sendMessage(
                        "§cНе удалось создать мир: ".$error
                    );
                    return;
                }

                $world=$plugin->getServer()
                    ->getWorldManager()
                    ->getWorldByName($context->getWorldName());

                if($world===null){
                    $player->sendMessage(
                        "§cСозданный мир не удалось загрузить."
                    );
                    return;
                }

                $totalX=$context->getSectorCountX()*3;
                $totalZ=$context->getSectorCountZ()*3;

                if(!FullWorldGenerationTask::start(
                    $plugin,
                    $player,
                    $world,
                    $totalX,
                    $totalZ
                )){
                    $player->sendMessage(
                        "§cПолная генерация уже запущена ".
                        "или размеры мира некорректны."
                    );
                }
            },

            // Назад
            5=>function(Player $player) use($plugin): void{
                FormNavigator::clear($player);
                MainMenuForm::send($plugin,$player);
            }
        ];

        $form=new SimpleForm(
            function(Player $player,?int $data) use($actions): void{
                if($data===null){
                    return;
                }

                if(isset($actions[$data])){
                    $actions[$data]($player);
                }
            }
        );

        $form->setTitle("Final Generation Menu");
        $form->setContent($t->get("menu.finalgeneration.setcontent"));

        $form->addButton(
            $t->get("menu.finalgeneration.addbutton1")
        );

        $form->addButton(
            $t->get("menu.finalgeneration.addbutton2")
        );

        $form->addButton(
            $t->get("menu.finalgeneration.addbutton3")
        );

        $form->addButton(
            $t->get("menu.finalgeneration.addbutton4")
        );

        $form->addButton(
            "§aСгенерировать весь мир"
        );

        $form->addButton(
            $t->get("menu.buck")
        );

        $player->sendForm($form);
    }

    private function saveAnalyzerSettings(Player $player): void{
        $player->sendMessage(
            "§aНастройки анализатора сохранены (заглушка)."
        );
    }
}