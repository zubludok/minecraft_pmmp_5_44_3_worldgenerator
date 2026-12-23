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
				"organicSpawnEnabled"=>(bool)($data[1]??false),
				"organicRespawnEnabled"=>(bool)($data[2]??false),

				"shieldEnabled"=>(bool)($data[4]??false),
				"shieldMassThreshold"=>(float)($data[5]??1),
				"shieldBasaltMass"=>(int)($data[6]??150),
				"shieldMineralsAmount"=>(int)($data[7]??3),
				"shieldFerrousAmount"=>(int)($data[8]??2),
				"shieldPreciousAmount"=>(int)($data[9]??1),

				"stratovolcanoEnabled"=>(bool)($data[11]??false),
				"stratovolcanoStressThreshold"=>(float)($data[12]??100),
				"stratoBasaltMass"=>(int)($data[13]??150),
				"stratoMineralsAmount"=>(int)($data[14]??3),
				"stratoFerrousAmount"=>(int)($data[15]??2),
				"stratoPreciousAmount"=>(int)($data[16]??1),

				"forceEdgePercent"=>(int)($data[18]??18),
				"forceMiddlePercent"=>(int)($data[19]??22),
				"forceCenterPercent"=>(int)($data[20]??65)
			];

			if(!$plugin->getWorldGeneratorManager()->updateFormationSettings($values)){
				$player->sendMessage("§cНе удалось сохранить настройки формирования.");
			}else{
				$player->sendMessage("§aНастройки формирования сохранены.");
			}

			DebugViewerForm::send($plugin,$player);
		});

		$form->setTitle("Настройки формирования");

		$form->addLabel("§lОрганика");
		$form->addToggle("§lВключить начальный спавн органики",$settings->isOrganicSpawnEnabled());
		$form->addToggle("§lВключить респавн органики каждый ход",$settings->isOrganicRespawnEnabled());

		$form->addLabel("§lЩитовой вулкан");
		$form->addToggle("§lВключить щитовой вулкан",$settings->isShieldEnabled());
		$form->addSlider("§lПорог срабатывания по высоте сектора",0,10,1,(int)$settings->getShieldMassThreshold());
		$form->addSlider("§lМасса выбрасываемого базальта",0,200,20,(int)$settings->getShieldBasaltMass());
		$form->addSlider("§lМинералы",0,10,1,(int)$settings->getShieldMineralsAmount());
		$form->addSlider("§lЧерные металлы",0,10,1,(int)$settings->getShieldFerrousAmount());
		$form->addSlider("§lБлагородные металлы",0,10,1,(int)$settings->getShieldPreciousAmount());

		$form->addLabel("§lСтратовулкан");
		$form->addToggle("§lВключить стратовулкан",$settings->isStratovolcanoEnabled());
		$form->addSlider("§lПорог срабатывания по стрессу",100,500,50,(int)$settings->getStratovolcanoStressThreshold());
		$form->addSlider("§lМасса выбрасываемого базальта",0,200,20,(int)$settings->getStratoBasaltMass());
		$form->addSlider("§lМинералы",0,10,1,(int)$settings->getStratoMineralsAmount());
		$form->addSlider("§lЧерные металлы",0,10,1,(int)$settings->getStratoFerrousAmount());
		$form->addSlider("§lБлагородные металлы",0,10,1,(int)$settings->getStratoPreciousAmount());

		$form->addLabel("§lПеренос массы Force");
		$form->addSlider("§lПроцент переноса по краям",0,100,1,(int)$settings->getForceEdgePercent());
		$form->addSlider("§lПроцент переноса в средней части",0,100,1,(int)$settings->getForceMiddlePercent());
		$form->addSlider("§lПроцент переноса в центре",0,100,1,(int)$settings->getForceCenterPercent());

		$player->sendForm($form);
	}
}