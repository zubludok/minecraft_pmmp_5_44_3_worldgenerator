<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\CustomForm;
use pocketmine\player\Player;
use WorldGenerator\UI\Form\Base\BaseForm;
use WorldGenerator\UI\Navigator\FormNavigator;
use WorldGenerator\Generator\Simulation\SimulationState;

final class AdditionalGenerationForm extends BaseForm{

	public function send(Player $player): void{
		$preset=$this->getPreset($player);
		$generator=$preset->getGenerator();
		$t=$this->plugin->getTranslator($player);
		$settings=$generator->getFormationSettings();

		$form=new CustomForm(
			function(Player $player,?array $data) use($preset,$t): void{
				if($data===null)return;

				$generator=$preset->getGenerator();

				$generator->setMountainRangesPercent((int)($data[1]??$generator->getMountainRangesPercent()));
				$generator->setCapesPercent((int)($data[2]??$generator->getCapesPercent()));
				$generator->setBasinsPercent((int)($data[3]??$generator->getBasinsPercent()));

				$settings=$generator->getFormationSettings();
				$settings->setValues([
					"initialBasaltHeight"=>(int)($data[4]??$settings->getInitialBasaltHeight()),
					"groundHeightOffset"=>(int)($data[5]??$settings->getGroundHeightOffset()),

					"organicSpawnEnabled"=>(bool)($data[6]??$settings->isOrganicSpawnEnabled()),
					"organicRespawnEnabled"=>(bool)($data[7]??$settings->isOrganicRespawnEnabled()),

					"shieldEnabled"=>(bool)($data[8]??$settings->isShieldEnabled()),
					"shieldMassThreshold"=>(float)($data[9]??$settings->getShieldMassThreshold()),
					"shieldBasaltMass"=>(int)($data[10]??$settings->getShieldBasaltMass()),
					"shieldMineralsAmount"=>(int)($data[11]??$settings->getShieldMineralsAmount()),
					"shieldFerrousAmount"=>(int)($data[12]??$settings->getShieldFerrousAmount()),
					"shieldPreciousAmount"=>(int)($data[13]??$settings->getShieldPreciousAmount()),

					"stratovolcanoEnabled"=>(bool)($data[14]??$settings->isStratovolcanoEnabled()),
					"stratovolcanoStressThreshold"=>(float)($data[15]??$settings->getStratovolcanoStressThreshold()),
					"stratoBasaltMass"=>(int)($data[16]??$settings->getStratoBasaltMass()),
					"stratoMineralsAmount"=>(int)($data[17]??$settings->getStratoMineralsAmount()),
					"stratoFerrousAmount"=>(int)($data[18]??$settings->getStratoFerrousAmount()),
					"stratoPreciousAmount"=>(int)($data[19]??$settings->getStratoPreciousAmount())
				]);

				$generator->setFormationSettings($settings);

				$manager=$this->plugin->getWorldGeneratorManager();
				$simulation=$manager->getSimulationState();

				if($simulation!==null && in_array($simulation->getStage(),[
					SimulationState::STAGE_FORMATION,
					SimulationState::STAGE_ISLANDS
				],true)){
					$manager->updateFormationSettings($settings->toArray());
				}

				$player->sendMessage($t->get("menu.additionalgeneration.send1"));
				FormNavigator::back($player);
			}
		);

		$form->setTitle("Additional Generation Form");
		$form->addLabel($t->get("menu.additionalgeneration.addlabel1"));
		
		$form->addSlider($t->get("menu.additionalgeneration.addslider1"),0,50,1,$generator->getMountainRangesPercent());
		$form->addSlider($t->get("menu.additionalgeneration.addslider2"),0,50,1,$generator->getCapesPercent());
		$form->addSlider($t->get("menu.additionalgeneration.addslider3"),0,50,1,$generator->getBasinsPercent());
		
		$form->addSlider("Высота первоначального слоя базальта",0,100,1,$settings->getInitialBasaltHeight());
		$form->addSlider("Высота земли относительно уровня воды",-50,50,1,$settings->getGroundHeightOffset());
		
		$form->addToggle("Включить начальный спавн органики",$settings->isOrganicSpawnEnabled());
		$form->addToggle("Включить респавн органики каждый ход",$settings->isOrganicRespawnEnabled());

		$form->addToggle("§lВключить щитовой вулкан",$settings->isShieldEnabled());
		$form->addSlider("§lПорог срабатывания по высоте сектора",0,10,1,(int)$settings->getShieldMassThreshold());
		$form->addSlider("§lМасса выбрасываемого базальта",0,200,20,(int)$settings->getShieldBasaltMass());
		$form->addSlider("§lМинералы",0,10,1,(int)$settings->getShieldMineralsAmount());
		$form->addSlider("§lЧерные металлы",0,10,1,(int)$settings->getShieldFerrousAmount());
		$form->addSlider("§lБлагородные металлы",0,10,1,(int)$settings->getShieldPreciousAmount());

		$form->addToggle("§lВключить стратовулкан",$settings->isStratovolcanoEnabled());
		$form->addSlider("§lПорог срабатывания по стрессу",100,500,50,(int)$settings->getStratovolcanoStressThreshold());
		$form->addSlider("§lМасса выбрасываемого базальта",0,200,20,(int)$settings->getStratoBasaltMass());
		$form->addSlider("§lМинералы",0,10,1,(int)$settings->getStratoMineralsAmount());
		$form->addSlider("§lЧерные металлы",0,10,1,(int)$settings->getStratoFerrousAmount());
		$form->addSlider("§lБлагородные металлы",0,10,1,(int)$settings->getStratoPreciousAmount());

		$player->sendForm($form);
	}
}