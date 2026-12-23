<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\SimpleForm;
use pocketmine\player\Player;

final class StageProgressForm{

    public static function send(Player $player,string $stageName): void{
        $form=new SimpleForm(
            static function(Player $player,?int $data): void{
                // Закрытие окна не прерывает вычисления.
            }
        );

        $form->setTitle("WorldGenerator");

        $form->setContent(
            "§l".$stageName."§r\n\n".
            "Выполняется обработка данных.\n".
            "Вычисления выполняются небольшими порциями.\n\n".
            "§eМожно закрыть это окно.§r\n".
            "После завершения этапа откроется просмотр карты."
        );

        $form->addButton("Понятно");

        $player->sendForm($form);
    }
}