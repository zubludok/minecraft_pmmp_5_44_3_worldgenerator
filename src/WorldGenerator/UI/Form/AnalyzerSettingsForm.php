<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\CustomForm;
use pocketmine\player\Player;
use WorldGenerator\WorldGenerator;
use WorldGenerator\UI\Navigator\FormNavigator;

final class AnalyzerSettingsForm{

    public function __construct(private WorldGenerator $plugin){}

    public function send(Player $player): void{
        $createWater=(bool)$this->plugin->getConfig()->get("analyzer-create-water",true);

        $form=new CustomForm(function(Player $player,?array $data): void{
            if($data===null){
                FormNavigator::back($player);
                return;
            }

            $createWater=(bool)($data[0]??true);

            $this->plugin->getConfig()->set("analyzer-create-water",$createWater);
            $this->plugin->saveConfig();

            $player->sendMessage(
                "§aНастройки анализатора сохранены."
            );

            FormNavigator::back($player);
        });

        $form->setTitle("Настройки анализатора");
        $form->addToggle("Создавать воду",$createWater);

        $player->sendForm($form);
    }
}