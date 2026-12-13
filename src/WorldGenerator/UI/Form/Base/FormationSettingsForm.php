<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form\Base;

use FormAPI\CustomForm;
use pocketmine\player\Player;
use WorldGenerator\WorldGenerator;
use WorldGenerator\UI\Form\DebugViewerForm;
use WorldGenerator\Generator\Simulation\SimulationState;

final class FormationSettingsForm{

	public static function send(WorldGenerator $plugin,Player $player): void{
		$manager=$plugin->getWorldGeneratorManager();
		$simulation=$manager->getSimulationState();

		if($simulation===null || !in_array($simulation->getStage(),[
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS
		],true)){
			$player->sendMessage("§cНастройки формирования сейчас недоступны.");
			return;
		}

		$settings=$simulation->getFormationSettings();

		$form=new CustomForm(function(Player $player,?array $data) use($plugin): void{
			if($data===null){
				DebugViewerForm::send($plugin,$player);
				return;
			}

			$values=[
				"shieldMassThreshold"=>(float)($data[0]??1)/10,
				"stratovolcanoStressThreshold"=>(float)($data[1]??50),
				"basaltMass"=>(int)($data[2]??150),
				"mineralsAmount"=>(int)($data[3]??3),
				"ferrousAmount"=>(int)($data[4]??2),
				"preciousAmount"=>(int)($data[5]??1),
				"forceEdgePercent"=>(int)($data[6]??18),
				"forceMiddlePercent"=>(int)($data[7]??22),
				"forceCenterPercent"=>(int)($data[8]??65)
			];

			if(!$plugin->getWorldGeneratorManager()->updateFormationSettings($values)){
				$player->sendMessage("§cНе удалось сохранить настройки формирования.");
			}else{
				$player->sendMessage("§aНастройки формирования сохранены.");
			}

			DebugViewerForm::send($plugin,$player);
		});

		$form->setTitle("Настройки формирования");

		$form->addLabel("§lВулканы и полезные ископаемые");

		$form->addSlider(
			"Порог твёрдой массы для щитового вулкана",
			0,1000,10,
			(int)round($settings->getShieldMassThreshold()*10)
		);

		$form->addSlider(
			"Порог стресса для стратовулкана",
			0,200,1,
			(int)$settings->getStratovolcanoStressThreshold()
		);

		$form->addSlider(
			"Создаваемая масса базальта",
			0,500,1,
			$settings->getBasaltMass()
		);

		$form->addSlider(
			"Объём спавна MINERALS",
			0,20,1,
			$settings->getMineralsAmount()
		);

		$form->addSlider(
			"Объём спавна OREFERROUS",
			0,20,1,
			$settings->getFerrousAmount()
		);

		$form->addSlider(
			"Объём спавна OREPRECIOUS",
			0,20,1,
			$settings->getPreciousAmount()
		);

		$form->addLabel("§lПеренос массы Force");

		$form->addSlider(
			"Процент переноса по краям",
			0,100,1,
			$settings->getForceEdgePercent()
		);

		$form->addSlider(
			"Процент переноса в средней части",
			0,100,1,
			$settings->getForceMiddlePercent()
		);

		$form->addSlider(
			"Процент переноса в центре",
			0,100,1,
			$settings->getForceCenterPercent()
		);

		$player->sendForm($form);
	}
}