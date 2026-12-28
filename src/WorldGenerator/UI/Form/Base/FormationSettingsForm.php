<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form\Base;

use FormAPI\CustomForm;
use pocketmine\player\Player;
use WorldGenerator\WorldGenerator;
use WorldGenerator\UI\Form\DebugViewerForm;
use WorldGenerator\Generator\Simulation\SimulationState;
use WorldGenerator\Language\Translator;

final class FormationSettingsForm{

	public static function send(WorldGenerator $plugin,Player $player): void{
		$t=$plugin->getTranslator($player);
		$manager=$plugin->getWorldGeneratorManager();
		$simulation=$manager->getSimulationState();

		if($simulation===null || !in_array($simulation->getStage(),[
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS
		],true)){
			$player->sendMessage($t->get("menu.formationsettingsform.send1"));
			return;
		}

		$settings=$simulation->getFormationSettings();

		$form=new CustomForm(function(Player $player,?array $data) use($plugin,$t): void{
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
				"forceCenterPercent"=>(int)($data[20]??65),
				"forceBoundaryDeformationLevel"=>(int)($data[21]??1),
				"forceBoundaryDeformationIncrement"=>(int)($data[22]??1)
			];

			if(!$plugin->getWorldGeneratorManager()->updateFormationSettings($values)){
				$player->sendMessage($t->get("menu.formationsettingsform.send2"));
			}else{
				$player->sendMessage($t->get("menu.formationsettingsform.send3"));
			}

			DebugViewerForm::send($plugin,$player);
		});

		$form->setTitle($t->get("menu.formationsettingsform.title"));

		$form->addLabel($t->get("menu.formationsettingsform.section1"));
		$form->addToggle($t->get("menu.formationsettingsform.toggle1"),$settings->isOrganicSpawnEnabled());
		$form->addToggle($t->get("menu.formationsettingsform.toggle2"),$settings->isOrganicRespawnEnabled());

		$form->addLabel($t->get("menu.formationsettingsform.section2"));
		$form->addToggle($t->get("menu.formationsettingsform.toggle3"),$settings->isShieldEnabled());
		$form->addSlider($t->get("menu.formationsettingsform.slider1"),0,10,1,(int)$settings->getShieldMassThreshold());
		$form->addSlider($t->get("menu.formationsettingsform.slider2"),0,200,20,(int)$settings->getShieldBasaltMass());
		$form->addSlider($t->get("menu.formationsettingsform.slider3"),0,10,1,(int)$settings->getShieldMineralsAmount());
		$form->addSlider($t->get("menu.formationsettingsform.slider4"),0,10,1,(int)$settings->getShieldFerrousAmount());
		$form->addSlider($t->get("menu.formationsettingsform.slider5"),0,10,1,(int)$settings->getShieldPreciousAmount());

		$form->addLabel($t->get("menu.formationsettingsform.section3"));
		$form->addToggle($t->get("menu.formationsettingsform.toggle4"),$settings->isStratovolcanoEnabled());
		$form->addSlider($t->get("menu.formationsettingsform.slider6"),100,500,50,(int)$settings->getStratovolcanoStressThreshold());
		$form->addSlider($t->get("menu.formationsettingsform.slider7"),0,200,20,(int)$settings->getStratoBasaltMass());
		$form->addSlider($t->get("menu.formationsettingsform.slider8"),0,10,1,(int)$settings->getStratoMineralsAmount());
		$form->addSlider($t->get("menu.formationsettingsform.slider9"),0,10,1,(int)$settings->getStratoFerrousAmount());
		$form->addSlider($t->get("menu.formationsettingsform.slider10"),0,10,1,(int)$settings->getStratoPreciousAmount());

		$form->addLabel($t->get("menu.formationsettingsform.section4"));
		$form->addSlider($t->get("menu.formationsettingsform.slider11"),0,100,1,(int)$settings->getForceEdgePercent());
		$form->addSlider($t->get("menu.formationsettingsform.slider12"),0,100,1,(int)$settings->getForceMiddlePercent());
		$form->addSlider($t->get("menu.formationsettingsform.slider13"),0,100,1,(int)$settings->getForceCenterPercent());
		$form->addSlider($t->get("menu.formationsettingsform.slider14"),1,10,1,$settings->getForceBoundaryDeformationLevel());
		$form->addSlider($t->get("menu.formationsettingsform.slider15"),1,10,1,$settings->getForceBoundaryDeformationIncrementLevel());
		$player->sendForm($form);
	}
}