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

				"shieldEnabled"=>(bool)($data[3]??false),
				"shieldMassThreshold"=>(float)($data[4]??1),
				"shieldBasaltMass"=>(int)($data[5]??150),
				"shieldMineralsAmount"=>(int)($data[6]??3),
				"shieldFerrousAmount"=>(int)($data[7]??2),
				"shieldPreciousAmount"=>(int)($data[8]??1),

				"stratovolcanoEnabled"=>(bool)($data[9]??false),
				"stratovolcanoStressThreshold"=>(float)($data[10]??100),
				"stratoBasaltMass"=>(int)($data[11]??150),
				"stratoMineralsAmount"=>(int)($data[12]??3),
				"stratoFerrousAmount"=>(int)($data[13]??2),
				"stratoPreciousAmount"=>(int)($data[14]??1),

				"forceEdgePercent"=>(int)($data[15]??18),
				"forceMiddlePercent"=>(int)($data[16]??22),
				"forceCenterPercent"=>(int)($data[17]??65)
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
		$form->addToggle("Включить начальный спавн органики",$settings->isOrganicSpawnEnabled());
		$form->addToggle("Включить респавн органики каждый ход",$settings->isOrganicRespawnEnabled());
		$form->addLabel("§lЩитовой вулкан (shield)");
		$form->addToggle("Включить щитовой вулкан",$settings->isShieldEnabled());
		$form->addSlider("Порог срабатывания shield",0,10,1,$settings->getShieldMassThreshold());
		$form->addSlider("Масса базальта shield",0,200,20,$settings->getShieldBasaltMass());
		$form->addSlider("MINERALS shield",0,10,1,$settings->getShieldMineralsAmount());
		$form->addSlider("OREFERROUS shield",0,10,1,$settings->getShieldFerrousAmount());
		$form->addSlider("OREPRECIOUS shield",0,10,1,$settings->getShieldPreciousAmount());
		$form->addLabel("§lСтратовулкан (stratovolcano)");
		$form->addToggle("Включить стратовулкан",$settings->isStratovolcanoEnabled());
		$form->addSlider("Порог стресса stratovolcano",100,500,50,$settings->getStratovolcanoStressThreshold());
		$form->addSlider("Масса базальта stratovolcano",0,200,20,$settings->getStratoBasaltMass());
		$form->addSlider("MINERALS stratovolcano",0,10,1,$settings->getStratoMineralsAmount());
		$form->addSlider("OREFERROUS stratovolcano",0,10,1,$settings->getStratoFerrousAmount());
		$form->addSlider("OREPRECIOUS stratovolcano",0,10,1,$settings->getStratoPreciousAmount());
		$form->addLabel("§lПеренос массы Force");
		$form->addSlider("Процент переноса по краям",0,100,1,$settings->getForceEdgePercent());
		$form->addSlider("Процент переноса в средней части",0,100,1,$settings->getForceMiddlePercent());
		$form->addSlider("Процент переноса в центре",0,100,1,$settings->getForceCenterPercent());
		$player->sendForm($form);
	}
}