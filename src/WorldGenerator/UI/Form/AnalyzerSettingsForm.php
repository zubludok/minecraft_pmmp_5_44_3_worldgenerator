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
        $noisePercent=(int)$this->plugin->getConfig()->get("analyzer-surface-noise-percent",5);

        $form=new CustomForm(function(Player $player,?array $data): void{
            if($data===null){
                FormNavigator::back($player);
                return;
            }

            $createWater=(bool)($data[0]??true);
            $noisePercent=(int)($data[1]??5);

            $this->plugin->getConfig()->set("analyzer-create-water",$createWater);
            $this->plugin->getConfig()->set("analyzer-surface-noise-percent",$noisePercent);
            $this->plugin->saveConfig();

            $player->sendMessage("§aНастройки анализатора сохранены.");
            FormNavigator::back($player);
        });

        $form->setTitle("Настройки анализатора");
        $form->addToggle("Создавать воду",$createWater);
        $form->addSlider("Перепад шума поверхности (%)",0,20,1,$noisePercent);

        $player->sendForm($form);
    }
}