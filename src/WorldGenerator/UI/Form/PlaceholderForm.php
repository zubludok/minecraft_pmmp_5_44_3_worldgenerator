<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\SimpleForm;
use pocketmine\player\Player;
use WorldGenerator\UI\Navigator\FormNavigator;

final class PlaceholderForm{

    public static function send(Player $player,string $title): void{
        $form=new SimpleForm(function(Player $player,?int $data): void{
            if($data===null){
                return;
            }

            if($data===0){
                FormNavigator::back($player);
            }
        });

        $form->setTitle($title);
        $form->setContent("Раздел находится в разработке.");
        $form->addButton("Назад");

        $player->sendForm($form);
    }
}