<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use FormAPI\CustomForm;
use FormAPI\SimpleForm;
use pocketmine\player\Player;
use WorldGenerator\UI\Navigator\FormNavigator;
use WorldGenerator\UI\Form\Base\ClimateSettingsForm;
use WorldGenerator\UI\Form\Base\FormationSettingsForm;
use WorldGenerator\UI\Form\PreGenerationMenu;
use WorldGenerator\Generator\Simulation\SimulationState;
use WorldGenerator\WorldGenerator;

final class DebugViewerForm{

    private static array $viewports = [];		// @var array<string, MapViewport>
	private static array $cycleTasks = [];		// @var array<string, \pocketmine\scheduler\TaskHandler>
	private static array $formationTasks = [];	// @var array<string, \pocketmine\scheduler\TaskHandler>
	
	public static function send(WorldGenerator $plugin, Player $player): void{
        $manager = $plugin->getWorldGeneratorManager();
        $map = $manager->getDebugMassMap();
		$t=$plugin->getTranslator($player);
        if($map === null){
            $player->sendMessage($t->get("menu.debugviewer.send1"));
            return;
        }

        $simulation = $manager->getSimulationState();
        $name = $player->getName();

        if(!isset(self::$viewports[$name])){	// Сохранение настроек игрока на сессию
            self::$viewports[$name] = new MapViewport($map);
        }

        $viewport = self::$viewports[$name];
		$viewport->setWaterLevel($manager->getWaterLevel());
        $viewport->setSimulation($simulation);
        $viewport->setClimateSeasonalMaps($simulation?->getClimateSeasonalMaps() ?? []);
        $viewport->setClimateTemperatureMap($simulation?->getClimateTemperatureMap());
        $viewport->setClimateBaseMaps($simulation?->getClimateBaseMaps() ?? []);
        $viewport->setClimateHumidityMaps($simulation?->getClimateHumidityMaps() ?? []);
		$viewport->setClimateDayNightMaps($simulation?->getClimateDayNightMaps() ?? []);
		$viewport->setClimatePhenomenonRegions($simulation?->getClimatePhenomenonRegions() ?? []);

        $stage = $simulation?->getStage();
		$isPhenomenaView = $stage === SimulationState::STAGE_PHENOMENA && $viewport->getCurrentDisplayMode() === 'phenomena';
        $modeName = $viewport->getDisplayModeName();

        $form = new SimpleForm(
            function(Player $player, ?int $data) use($plugin): void{
				$t=$plugin->getTranslator($player);
                if($data === null){
                    return;
                }
                $viewport = self::$viewports[$player->getName()] ?? null;
                if($viewport === null){
                    return;
                }
				
				if($data >= 0 && $data < 100){
					$localX = $data % 10;
					$localZ = intdiv($data, 10);

					$x = $viewport->getX() + $localX;
					$z = $viewport->getZ() + $localZ;

					self::openCellDetails($plugin, $player, $x, $z);
					return;
				}

                $manager = $plugin->getWorldGeneratorManager();
                $simulation = $manager->getSimulationState();
                $stage = $simulation?->getStage();

                switch($data){
					
					// Первая колонка
                    case 100:	// Шаг 
						if($stage === SimulationState::STAGE_PHENOMENA && $viewport->getCurrentDisplayMode() === 'phenomena'){
							$viewport->previousPhenomenon();
							self::send($plugin, $player);
							return;
						}
                        $manager->nextSimulationStep();
                        self::send($plugin, $player);
                        return;
					
					case 101:	// Открыть отчёт по клетке
						self::openCellPositionForm($plugin, $player);
						return;
					
                    case 102:	// Просмотр в лево или ручное перемещение в лево
						self::handleMovementButton($plugin,$player,-1,0);
						return;

					case 103:	// Переключение на ручное управление force
						if(in_array($stage,[
							SimulationState::STAGE_FORMATION,
							SimulationState::STAGE_ISLANDS
						],true)){
							$viewport->toggleManualForceMode();
						}
						self::send($plugin,$player);
						return;
					
                    case 104:	// Предыдущий режим отображения.
                        $viewport->previousDisplayMode();
                        self::send($plugin, $player);
                        return;
					
					case 105:	// 2 этап: выбор предыдущего острова, на этапах климата выбор года.
						if($stage===SimulationState::STAGE_ISLANDS){
							$viewport->selectPreviousIsland();
						}else{
							$viewport->nextYear();
						}
						self::send($plugin,$player);
						return;
					
					// Вторая колонка
					case 106: // Завершить цикл
						$name = $player->getName();
						if($simulation!==null && in_array($stage,[
							SimulationState::STAGE_FORMATION,
							SimulationState::STAGE_ISLANDS
						],true)){
							$task=new SimulationCycleTask($plugin,$player);
							self::$cycleTasks[$name]=$plugin->getScheduler()->scheduleRepeatingTask($task,1);
						}else{
							self::send($plugin,$player);
						}
						return;
						
                    case 107:	// Просмотр Вверх или ручное перемещение в Вверх
						self::handleMovementButton($plugin,$player,0,-1);
						return;
						
                    case 108:	// Открыть координаты просмтора
                        self::openPositionForm($plugin, $player);
                        return;

                    case 109:	// Просмотр Вниз или ручное перемещение в Вниз
						self::handleMovementButton($plugin,$player,0,1);
						return;
					
					case 110: // Легенда режима
						$mode = $viewport->getCurrentDisplayMode();
						LegendForm::send($plugin, $player, $mode);
						return;
					
					case 111: // Выбор сезона
						$viewport->nextSeason();
						self::send($plugin, $player);
						return;
						
					// Третья колонка
					case 112: // Завершить текущий этап.    
						if($stage === SimulationState::STAGE_PHENOMENA && $viewport->getCurrentDisplayMode() === 'phenomena'){
							$viewport->nextPhenomenon();
							self::send($plugin, $player);
							return;
						}
						
						if($simulation === null){
							self::send($plugin, $player);
							return;
						}
		
						if($stage === SimulationState::STAGE_FORMATION){
							$name = $player->getName();
							if(isset(self::$formationTasks[$name])){
								return;
							}
							$fragmentCount = $simulation->getObjectCount();
							$manager = $plugin->getWorldGeneratorManager();
							if(!$manager->startFormationStage($fragmentCount)){
								$player->sendMessage($t->get("menu.debugviewer.send2"));
								self::send($plugin, $player);
								return;
							}
							$task = new FormationStageTask($plugin, $player);
							self::$formationTasks[$name] = $plugin->getScheduler()->scheduleRepeatingTask($task, 1);
							$plugin->getLogger()->info($t->get("menu.debugviewer.send3"));
							return;
						}

						if($stage === SimulationState::STAGE_ISLANDS){
							if(!$manager->completeYearMapsStage()){
								$player->sendMessage($t->get("menu.debugviewer.send4"));
							}else{
								$player->sendMessage($t->get("menu.debugviewer.send5"));
							}
							self::send($plugin, $player);
							return;
						}

						if($stage === SimulationState::STAGE_YEARS){
							if(!$manager->completeSeasonalStage()){
								$player->sendMessage($t->get("menu.debugviewer.send6"));
							}else{
								$player->sendMessage($t->get("menu.debugviewer.send7"));
							}
							self::send($plugin, $player);
							return;
						}
						
						if($stage === SimulationState::STAGE_SEASONS){
							if(!$manager->completeDayNightStage()){
								$player->sendMessage($t->get("menu.debugviewer.send8"));
							}else{
								$player->sendMessage($t->get("menu.debugviewer.send9"));
							}
							self::send($plugin, $player);
							return;
						}
						
						if($stage === SimulationState::STAGE_DAY_NIGHT){
							if(!$manager->completePhenomenaStage()){
								$player->sendMessage($t->get("menu.debugviewer.send10"));
							}else{
								$player->sendMessage($t->get("menu.debugviewer.send11"));
							}
							self::send($plugin, $player);
							return;
						}
						
						self::send($plugin, $player);
						return;
					
                    case 113: // Настройка области отображения
                        self::openSettingsForm($plugin, $player);
                        return;
					
                    case 114:	// Просмотр в право или ручное перемещение в право.
						self::handleMovementButton($plugin,$player,1,0);
						return;
					
					case 115: // Настройки климата
						if(in_array($stage,[
							SimulationState::STAGE_FORMATION,
							SimulationState::STAGE_ISLANDS
						],true)){
							FormationSettingsForm::send($plugin,$player);
						}else{
							ClimateSettingsForm::send($plugin,$player);
						}
						return;
						
                    case 116: // Следующий режим отображения легенды.
                        $viewport->nextDisplayMode();
                        self::send($plugin, $player);
                        return;
					
                    case 117:	// 2 этап: выбор следующего острова, на этапах климата выбор дня/ночи.
						if($stage===SimulationState::STAGE_ISLANDS){
							$viewport->selectNextIsland();
						}else{
							$viewport->toggleDaytime();
						}
						self::send($plugin,$player);
						return;
						
                    // Нижнее меню
                    case 118:
                        self::clear($player);
                        FormNavigator::open($player, function(Player $player) use($plugin): void{(
							new PreGenerationMenu($plugin))->send($player);}
						);
                        return;
                }
            }
        );

		// Текстуры для кнопок по этапам
		$stepTexture = match($stage){
			SimulationState::STAGE_FORMATION 	=> 'textures/ui/terrain_step',
			SimulationState::STAGE_ISLANDS 		=> 'textures/ui/islands_step',
			default 							=> 'textures/ui/legend_default'
		};
		$cicleTexture = match($stage){
			SimulationState::STAGE_FORMATION 	=> 'textures/ui/terrain_cicle',
			SimulationState::STAGE_ISLANDS 		=> 'textures/ui/islands_cicle',
			default 							=> 'textures/ui/legend_default'
		};
		$stagetexture = match($stage){
			SimulationState::STAGE_FORMATION 	=> 'textures/ui/stage_2',
			SimulationState::STAGE_ISLANDS 		=> 'textures/ui/stage_3',
			SimulationState::STAGE_YEARS 		=> 'textures/ui/stage_4',
			SimulationState::STAGE_SEASONS 		=> 'textures/ui/stage_5',
			SimulationState::STAGE_DAY_NIGHT 	=> 'textures/ui/stage_6',
			default 							=> 'textures/ui/legend_default'
		};
		$yearTexture = match($stage){
			SimulationState::STAGE_YEARS,
			SimulationState::STAGE_SEASONS,
			SimulationState::STAGE_DAY_NIGHT,
			SimulationState::STAGE_PHENOMENA => match($viewport->getYearKey()){
				'hot' 		=> 'textures/ui/year_hot',
				'normal' 	=> 'textures/ui/year_normal',
				'cold' 		=> 'textures/ui/year_cold',
				default 	=> 'textures/ui/year_normal'
			},
			default => 'textures/ui/legend_default'
		};
		$seasonsTexture = match($stage){
			SimulationState::STAGE_SEASONS,
			SimulationState::STAGE_DAY_NIGHT,
			SimulationState::STAGE_PHENOMENA => match($viewport->getSeasonKey()){
				'summer' 	=> 'textures/ui/seasons_summer',
				'autumn' 	=> 'textures/ui/seasons_autumn',
				'winter' 	=> 'textures/ui/seasons_winter',
				'spring' 	=> 'textures/ui/seasons_spring',
				default 	=> 'textures/ui/seasons_summer'
			},
			default => 'textures/ui/legend_default'
		};
		$daynighttexture = match($stage){
			SimulationState::STAGE_DAY_NIGHT,
			SimulationState::STAGE_PHENOMENA=> match($viewport->getTimeKey()){
				'day' 	=> 'textures/ui/day',
				'night' => 'textures/ui/night',
				default => 'textures/ui/legend_default'
			},
			default 	=> 'textures/ui/legend_default'
		};
		$legendTexture = match($viewport->getCurrentDisplayMode()){
			'height' 			=> 'textures/ui/legend_height',
			'terrain_objects' 	=> 'textures/ui/legend_terrain',
			'islands_water' 	=> 'textures/ui/legend_islands',
			'wind' 				=> 'textures/ui/legend_wind',
			'direction' 		=> 'textures/ui/legend_direction',
			'temperature' 		=> 'textures/ui/legend_temperature',
			'humidity' 			=> 'textures/ui/legend_humidity',
			'phenomena' 		=> 'textures/ui/stage_6',
			default 			=> 'textures/ui/legend_default'
		};
		$phenomenaTexture = match($viewport->getSelectedPhenomenonType()){
			'rain'  => 'textures/ui/phenomena_rain',
			'snow'  => 'textures/ui/phenomena_snow',
			'fog'   => 'textures/ui/phenomena_fog',
			'storm',
			'sand_storm' => 'textures/ui/phenomena_storm',
			default => 'textures/ui/legend_default'
		};
		$manualStage=in_array($stage,[
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS
		],true);
		$manualMode=$manualStage && $viewport->isManualForceMode();
		$manualTexture=$manualMode?'textures/ui/manual_on':'textures/ui/manual_off';
		$leftTexture=$manualMode?'textures/ui/man_for_l':'textures/ui/arrow_l';
		$upTexture=$manualMode?'textures/ui/man_for_u':'textures/ui/arrow_u';
		$downTexture=$manualMode?'textures/ui/man_for_d':'textures/ui/arrow_d';
		$rightTexture=$manualMode?'textures/ui/man_for_r':'textures/ui/arrow_r';
		
		// Сама форма
        $form->setTitle("Map Viewer Form");
		
        $form->setContent(strtr($t->get("menu.debugviewer.block3"),[
			"{getsizex}"=>(string)$map->getSizeX(),
			"{getsizez}"=>(string)$map->getSizeZ(),
			"{getx}"=>(string)$viewport->getX(),
			"{getz}"=>(string)$viewport->getZ(),
			"{getmaxx}"=>(string)$viewport->getMaxX(),
			"{getmaxz}"=>(string)$viewport->getMaxZ(),
			"{getendx}"=>(string)$viewport->getEndX(),
			"{getendz}"=>(string)$viewport->getEndZ()
		]));
		// Рендер карты кнопками
		for($localZ = 0; $localZ < 10; ++$localZ){
			for($localX = 0; $localX < 10; ++$localX){
				$x = $viewport->getX() + $localX;
				$z = $viewport->getZ() + $localZ;
				$texture = $viewport->getCellTexture($x, $z);
				$form->addButton("∎", 0, $texture);
			}
		}
		// 1 колонка
		if(in_array($stage, [ 									// Кнопка 100
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS,
		], true)){
			$form->addButton("☐", 0, $stepTexture);	// Шаг
		}else if($isPhenomenaView){
			$form->addButton("☐", 0, "textures/ui/arrow_f_l");	// Предыдущее явление 
		}else{
			$form->addButton(""); // Заглушка
		}
		$form->addButton("☐", 0, "textures/ui/cell_v"); 		// Кнопка 101
        $form->addButton("☐",0,$leftTexture);					// Кнопка 102
		if($manualStage){
			$form->addButton("☐",0,$manualTexture); 			// Кнопка 103
		}else{
			$form->addButton(""); // Заглушка
		}
        $form->addButton("☐", 0, "textures/ui/arrow_f_l"); 		// Кнопка 104
		if($stage===SimulationState::STAGE_ISLANDS){			// Кнопка 105
			$form->addButton("☐",0,"textures/ui/prev_land"); // выбор предыдущего острова
		}elseif(in_array($stage,[
			SimulationState::STAGE_FORMATION
		],true)){
			$form->addButton(""); // Заглушка
		}else{
			$form->addButton("☐",0,$yearTexture); // Выбор года
		}
		
		// 2 колонка
		if(in_array($stage, [									// Кнопка 106
			SimulationState::STAGE_YEARS,
			SimulationState::STAGE_SEASONS,
			SimulationState::STAGE_DAY_NIGHT,
		], true)){
			$form->addButton("");	// Заглушка
		}else if($isPhenomenaView){
			$form->addButton("☐", 0, $phenomenaTexture);	// Выбранный феномен
		}else if(in_array($stage, [							
			SimulationState::STAGE_PHENOMENA,
		], true)){
			$form->addButton("");	// Заглушка
		}else{
			$form->addButton("☐", 0, $cicleTexture);	// Цикл
		}
        $form->addButton("☐", 0, $upTexture);					// Кнопка 107
        $form->addButton("☐", 0, "textures/ui/xyc");			// Кнопка 108
        $form->addButton("☐", 0, $downTexture);					// Кнопка 109
        $form->addButton("☐", 0, $legendTexture);				// Кнопка 110
		if(in_array($stage, [ 									// Кнопка 111
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS,
			SimulationState::STAGE_YEARS,
		], true)){
			$form->addButton(""); // Заглушка
		}else{
			$form->addButton("☐", 0, $seasonsTexture);	// Смена сезона
		}		
		
		// 3 колонка
		if(in_array($stage, [ 									// Кнопка 112
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS,
			SimulationState::STAGE_YEARS,
			SimulationState::STAGE_SEASONS,
			SimulationState::STAGE_DAY_NIGHT,
		], true)){
			$form->addButton("☐", 0, $stagetexture);	// Следующий этап
		}else if($isPhenomenaView){
			$form->addButton("☐", 0, "textures/ui/arrow_f_r");	// Следующий явление
		}else{
			$form->addButton(""); // Заглушка
		}
        $form->addButton("☐", 0, "textures/ui/ew");				// Кнопка 113
        $form->addButton("☐", 0, $rightTexture);				// Кнопка 114
		if(in_array($stage, [									// Кнопка 115
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_ISLANDS,
			SimulationState::STAGE_YEARS,
			SimulationState::STAGE_SEASONS,
			SimulationState::STAGE_DAY_NIGHT,
			SimulationState::STAGE_PHENOMENA
		], true)){
			$form->addButton("☐", 0, "textures/ui/climat_settings");
		}else{
			$form->addButton("");
		}
        $form->addButton("☐", 0, "textures/ui/arrow_f_r");		// Кнопка 116
		if($stage===SimulationState::STAGE_ISLANDS){			// Кнопка 117
			$form->addButton("☐",0,"textures/ui/next_land"); // выбор следующего острова
		}elseif(in_array($stage,[
			SimulationState::STAGE_FORMATION,
			SimulationState::STAGE_YEARS,
			SimulationState::STAGE_SEASONS
		],true)){
			$form->addButton(""); // Заглушка
		}else{
			$form->addButton("☐",0,$daynighttexture); // Выбор дня/ночи
		}
        $form->addButton($t->get("menu.buck"));					// Кнопка 118
		
        $player->sendForm($form);
    }

	// Открыть конкретное положение просмотра.
    private static function openPositionForm(WorldGenerator $plugin, Player $player): void{
        $viewport = self::$viewports[$player->getName()] ?? null;
        if($viewport === null){
            self::send($plugin, $player);
            return;
        }
        $form = new CustomForm(
            function(Player $player, ?array $data) use($plugin): void{
                if($data === null){
                    self::send($plugin, $player);
                    return;
                }
                $viewport = self::$viewports[$player->getName()] ?? null;
                if($viewport === null){
                    return;
                }
                $viewport->setPosition(
                    (int)($data[0] ?? 0),
                    (int)($data[1] ?? 0)
                );
                self::send($plugin, $player);
            }
        );
        $form->setTitle("Open Position Form");
        $form->addSlider($t->get("menu.debugviewer.position_x"),0,$viewport->getMaxX(),1,$viewport->getX());
		$form->addSlider($t->get("menu.debugviewer.position_z"),0,$viewport->getMaxZ(),1,$viewport->getZ());
        $player->sendForm($form);
    }

	// Настройка перемещения области отображения
    private static function openSettingsForm(WorldGenerator $plugin, Player $player): void{
		$t=$plugin->getTranslator($player);
        $viewport = self::$viewports[$player->getName()] ?? null;
        if($viewport === null){
            self::send($plugin, $player);
            return;
        }
        $form = new CustomForm(
            function(Player $player, ?array $data) use($plugin): void{
                if($data === null){
                    self::send($plugin, $player);
                    return;
                }
                $viewport = self::$viewports[$player->getName()] ?? null;
                if($viewport === null){
                    return;
                }
                $viewport->setStep((int)($data[0] ?? 10));
                self::send($plugin, $player);
            }
        );
        $form->setTitle("Open Settings Form");
        $form->addSlider($t->get("menu.debugviewer.settings2"), 1, 15, 1, $viewport->getStep());
        $player->sendForm($form);
    }
	
    public static function clear(Player $player): void{unset(self::$viewports[$player->getName()]);}
	public static function clearCycleTask(Player $player): void{unset(self::$cycleTasks[$player->getName()]);}
	public static function clearFormationTask(Player $player): void{unset(self::$formationTasks[$player->getName()]);}
	
	// Форма открытой клетки, тут вообще всё
	private static function openCellDetails(WorldGenerator $plugin,Player $player,int $x,int $z): void{
		$t=$plugin->getTranslator($player);
		$tr=static fn(string $key): string=>$t->get("menu.debugviewer.detail.".$key);

		$viewport=self::$viewports[$player->getName()] ?? null;
		if($viewport===null){
			self::send($plugin,$player);
			return;
		}
		$cell=$viewport->getCell($x,$z);
		if($cell===null){
			return;
		}

		$simulation=$plugin->getWorldGeneratorManager()->getSimulationState();
		$missing=$tr("menu.debugviewer.missing");
		$format=static function(mixed $value,int $precision=2) use($missing,$tr): string{
			if($value===null){
				return $missing;
			}
			if(is_bool($value)){
				return $value ? $tr("menu.debugviewer.yes") : $tr("menu.debugviewer.no");
			}
			if(is_int($value) || is_float($value)){
				return (string) round((float) $value,$precision);
			}
			if($value instanceof \BackedEnum){
				return (string) $value->value;
			}
			if($value instanceof \UnitEnum){
				return $value->name;
			}
			if(is_string($value)){
				return $value;
			}
			return $missing;
		};

		$content="";

		// Координаты
		$content.="§l§6".$tr("menu.debugviewer.coordinates")."§r\n";
		$content.=$tr("x").": ".$x."\n";
		$content.=$tr("z").": ".$z."\n";

		// Этап симуляции
		$stageName=match($simulation?->getStage()){
			SimulationState::STAGE_FORMATION=>$tr("menu.debugviewer.stage.formation"),
			SimulationState::STAGE_ISLANDS=>$tr("menu.debugviewer.stage.islands"),
			SimulationState::STAGE_YEARS=>$tr("menu.debugviewer.stage.years"),
			SimulationState::STAGE_SEASONS=>$tr("menu.debugviewer.stage.seasons"),
			SimulationState::STAGE_DAY_NIGHT=>$tr("menu.debugviewer.stage.day_night"),
			SimulationState::STAGE_PHENOMENA=>$tr("menu.debugviewer.stage.phenomena"),
			default=>$missing,
		};

		$content.="\n§l§6".$tr("menu.debugviewer.simulation")."§r\n";
		$content.=$tr("menu.debugviewer.stage").": ".$stageName."\n";
		$content.=$tr("menu.debugviewer.cycle").": ".$format($simulation?->getCycle())."\n";
		$content.=$tr("menu.debugviewer.step").": ".$format($simulation?->getStep())."\n";
		$content.=$tr("menu.debugviewer.total_steps").": ".$format($simulation?->getTotalSteps())."\n";

		// Масса и формирование
		$content.="\n§l§6".$tr("menu.debugviewer.mass_formation")."§r\n";
		$content.=$tr("menu.debugviewer.density").": ".$format($cell->getDensity())."\n";
		$content.=$tr("menu.debugviewer.weight").": ".$format($cell->getWeight())."\n";
		$content.=$tr("menu.debugviewer.material_amount").": ".$format($cell->getMaterialAmount())."\n";
		$content.=$tr("menu.debugviewer.island_id").": ".$format($cell->getFragmentId())."\n";
		$content.=$tr("menu.debugviewer.land").": ".$format($cell->isLand())."\n";

		$formation=$cell->getFormationState();
		$content.=$tr("menu.debugviewer.stress").": ".$format($formation->getStress())."\n";
		$content.=$tr("menu.debugviewer.deformation").": ".$format($formation->getDeformation())."\n";
		$content.=$tr("menu.debugviewer.redistribution_count").": ".$format($formation->getRedistributionCount())."\n";

		// Слои
		$content.="\n§l§6".$tr("menu.debugviewer.layers")."§r\n";
		$layers=$cell->getLayers();

		// Технический слой
		$phenomena=$cell->getTechnicalLayer()->getPhenomena();
		$content.="\n§e".$tr("menu.debugviewer.technical_layer")."§r\n";
		$content.=$tr("menu.debugviewer.events_count").": ".count($phenomena)."\n";

		if($phenomena===[]){
			$content.=$missing."\n";
		}else{
			foreach($phenomena as $index=>$phenomenon){
				$content.="\n§6".$tr("menu.debugviewer.event")." ".($index+1)."§r\n";
				foreach($phenomenon as $key=>$value){
					if(is_array($value)){
						$value=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
					}
					$content.=$key.": ".$format($value)."\n";
				}
			}
		}

		if($layers===[]){
			$content.=$missing."\n";
		}else{
			foreach($layers as $index=>$layer){
				$content.="\n§e".$tr("layer")." ".($index+1)."§r\n";
				$content.=$tr("menu.debugviewer.total_mass").": ".$format($layer->getTotalMass())."\n";
				$content.=$tr("menu.debugviewer.solid_mass").": ".$format($layer->getSolidMass())."\n";
				$content.=$tr("menu.debugviewer.water_mass").": ".$format($layer->getWaterMass())."\n";
				$content.=$tr("menu.debugviewer.empty_mass").": ".$format($layer->getEmptyMass())."\n";
				$content.=$tr("menu.debugviewer.weight").": ".$format($layer->getWeight())."\n";
				$content.=$tr("menu.debugviewer.compression").": ".$format($layer->getCompression())."\n";
				$content.=$tr("menu.debugviewer.components").":\n";

				foreach($layer->getComponents() as $component){
					$content.="  ".$component->getRock()->getId().": ".$format($component->getMass())."\n";
					$content.="  ".$tr("menu.debugviewer.share").": ".$format($layer->getComponentShare($component->getRock()->getId())*100)."%\n";
				}
			}
		}

		// Структуры
		$content.="\n§l§6".$tr("menu.debugviewer.structures")."§r\n";
		$structures=$cell->getStructures();

		if($structures===[]){
			$content.=$missing."\n";
		}else{
			foreach($structures as $structure){
				$content.="\n".$tr("menu.debugviewer.id").": ".$format($structure->getId())."\n";
				$content.=$tr("menu.debugviewer.type").": ".$format($structure->getType())."\n";

				$neighbours=$cell->getStructureNeighbours($structure->getId());
				if($neighbours===[]){
					$content.=$tr("menu.debugviewer.neighbours").": ".$missing."\n";
				}else{
					$neighbourNames=[];
					foreach($neighbours as $neighbour){
						$neighbourNames[]="(".$neighbour[0].", ".$neighbour[1].")";
					}
					$content.=$tr("menu.debugviewer.neighbours").": ".implode(", ",$neighbourNames)."\n";
				}
			}
		}

		// Ландшафт
		$content.="\n§l§6".$tr("menu.debugviewer.landscape")."§r\n";
		$landscape=$simulation?->getClimateLandscapeMap()?->get($x,$z);
		$content.=$tr("menu.debugviewer.surface_height").": ".$format($landscape?->getSurfaceHeight())."\n";
		$content.=$tr("menu.debugviewer.water").": ".$format($landscape?->isWater())."\n";
		$content.=$tr("menu.debugviewer.mountain").": ".$format($landscape?->isMountain())."\n";
		$content.=$tr("menu.debugviewer.relative_height").": ".$format($landscape?->getRelativeHeight())."\n";
		$content.=$tr("menu.debugviewer.height_difference").": ".$format($landscape?->getHeightDifference())."\n";
		$content.=$tr("menu.debugviewer.surface_rock").": ".$format($landscape?->getSurfaceRockId())."\n";
		$content.=$tr("menu.debugviewer.climate_type").": ".$format($landscape?->getClimateType())."\n";

		// Отдельная температурная карта
		$content.="\n§l§6".$tr("menu.debugviewer.base_temperature_map")."§r\n";
		$temperatureCell=$simulation?->getClimateTemperatureMap()?->get($x,$z);
		$content.=$tr("menu.debugviewer.temperature").": ".$format($temperatureCell?->getTemperature())."\n";

		// Все годовые карты
		$content.="\n§l§6".$tr("menu.debugviewer.yearly_maps")."§r\n";
		$baseMaps=$simulation?->getClimateBaseMaps() ?? [];

		if($baseMaps===[]){
			$content.=$missing."\n";
		}else{
			foreach($baseMaps as $year=>$map){
				$climateCell=$map->get($x,$z);
				$content.="\n§e".$tr("menu.debugviewer.year").": ".$year."§r\n";
				$content.=$tr("menu.debugviewer.temperature").": ".$format($climateCell?->getTemperature())."\n";
				$content.=$tr("menu.debugviewer.wind_coefficient").": ".$format($climateCell?->getWindCoefficient())."\n";
			}
		}

		// Все сезонные карты
		$content.="\n§l§6".$tr("menu.debugviewer.seasonal_maps")."§r\n";
		$seasonalMaps=$simulation?->getClimateSeasonalMaps() ?? [];

		if($seasonalMaps===[]){
			$content.=$missing."\n";
		}else{
			foreach($seasonalMaps as $year=>$seasons){
				$content.="\n§e".$tr("menu.debugviewer.year").": ".$year."§r\n";
				foreach($seasons as $season=>$map){
					$climateCell=$map->get($x,$z);
					$content.="\n".$tr("menu.debugviewer.season").": ".$season."\n";
					$content.=$tr("menu.debugviewer.temperature").": ".$format($climateCell?->getTemperature())."\n";
					$content.=$tr("menu.debugviewer.wind_coefficient").": ".$format($climateCell?->getWindCoefficient())."\n";
					$content.=$tr("menu.debugviewer.wind_direction").": ".$format($climateCell?->getWindDirection())."\n";
				}
			}
		}

		// Все карты дня и ночи
		$content.="\n§l§6".$tr("menu.debugviewer.day_night_maps")."§r\n";
		$dayNightMaps=$simulation?->getClimateDayNightMaps() ?? [];

		if($dayNightMaps===[]){
			$content.=$missing."\n";
		}else{
			foreach($dayNightMaps as $year=>$seasons){
				$content.="\n§e".$tr("menu.debugviewer.year").": ".$year."§r\n";
				foreach($seasons as $season=>$times){
					$content.="\n".$tr("menu.debugviewer.season").": ".$season."\n";
					foreach($times as $time=>$map){
						$climateCell=$map->get($x,$z);
						$content.="\n".$tr("menu.debugviewer.time").": ".$time."\n";
						$content.=$tr("menu.debugviewer.temperature").": ".$format($climateCell?->getTemperature())."\n";
						$content.=$tr("menu.debugviewer.wind_coefficient").": ".$format($climateCell!==null ? $climateCell->getWindSpeed()/30.0 : null)."\n";
						$content.=$tr("menu.debugviewer.wind_speed").": ".$format($climateCell?->getWindSpeed())."\n";
						$content.=$tr("menu.debugviewer.wind_direction").": ".$format($climateCell?->getWindDirection())."\n";
					}
				}
			}
		}

		// Все карты влажности
		$content.="\n§l§6".$tr("menu.debugviewer.humidity_maps")."§r\n";
		$humidityMaps=$simulation?->getClimateHumidityMaps() ?? [];

		if($humidityMaps===[]){
			$content.=$missing."\n";
		}else{
			foreach($humidityMaps as $year=>$seasons){
				$content.="\n§e".$tr("menu.debugviewer.year").": ".$year."§r\n";
				foreach($seasons as $season=>$map){
					$humidityCell=$map->get($x,$z);
					$content.=$tr("menu.debugviewer.season").": ".$season."\n";
					$content.=$tr("menu.debugviewer.humidity").": ".$format($humidityCell?->getHumidity())."\n";
				}
			}
		}

		// Погодные явления в выбранной клетке
		$content.="\n§l§6".$tr("menu.debugviewer.weather_phenomena")."§r\n";
		$phenomena=$viewport->getPhenomenaAt($x,$z);

		if($phenomena===[]){
			$content.=$missing."\n";
		}else{
			$content.=$tr("menu.debugviewer.types").": ".implode(", ",$phenomena)."\n";

			foreach($simulation?->getClimatePhenomenonRegions() ?? [] as $region){
				if(!$region->hasCell($x,$z)){
					continue;
				}
				$content.="\n".$tr("menu.debugviewer.region").": ".$format($region->getId())."\n";
				$content.=$tr("menu.debugviewer.phenomenon").": ".$format($region->getPhenomenon())."\n";
				$content.=$tr("menu.debugviewer.year").": ".$format($region->getYearType())."\n";
				$content.=$tr("menu.debugviewer.season").": ".$format($region->getSeason())."\n";
				$content.=$tr("menu.debugviewer.hemisphere").": ".$format($region->getHemisphere())."\n";
				$content.=$tr("menu.debugviewer.region_cells").": ".$format($region->getTotalCells())."\n";
			}
		}

		// Кнопка возврата
		$form=new SimpleForm(
			function(Player $player,?int $data) use($plugin): void{
				if($data!==0){
					return;
				}
				FormNavigator::open(
					$player,
					function(Player $player) use($plugin): void{
						self::send($plugin,$player);
					}
				);
			}
		);

		$form->setTitle($tr("menu.debugviewer.sector").": ".$x."|".$z);
		$form->setContent($content);
		$form->addButton($tr("menu.buck"));

		$player->sendForm($form);
	}
	
	// Открывает клетку по указанным координатам.
	private static function openCellPositionForm(WorldGenerator $plugin,Player $player): void{
		$viewport = self::$viewports[$player->getName()] ?? null;
		if($viewport === null){
			self::send($plugin, $player);
			return;
		}
		$manager = $plugin->getWorldGeneratorManager();
		$map = $manager->getDebugMassMap();
		if($map === null){
			self::send($plugin, $player);
			return;
		}
		$maxX = max(0, $map->getSizeX() - 1);
		$maxZ = max(0, $map->getSizeZ() - 1);
		$form = new CustomForm(
			function(Player $player, ?array $data) use($plugin, $maxX, $maxZ): void{
				if($data === null){
					self::send($plugin, $player);
					return;
				}
				$x = max(0, min($maxX, (int)($data[0] ?? 0)));
				$z = max(0, min($maxZ, (int)($data[1] ?? 0)));
				self::openCellDetails($plugin, $player, $x, $z);
			}
		);
		$form->setTitle("Open Cell");
		$form->addSlider($t->get("menu.debugviewer.position_x"),0,$maxX,1,min($viewport->getX(),$maxX));
		$form->addSlider($t->get("menu.debugviewer.position_z"),0,$maxZ,1,min($viewport->getZ(),$maxZ));
		$player->sendForm($form);
	}
	
	private static function handleMovementButton(WorldGenerator $plugin,Player $player,int $directionX,int $directionZ): void{
		$viewport=self::$viewports[$player->getName()]??null;
		$simulation=$plugin->getWorldGeneratorManager()->getSimulationState();
		if($viewport===null || $simulation===null){
			self::send($plugin,$player);
			return;
		}
		$stage=$simulation->getStage();
		if($viewport->isManualForceMode() && in_array($stage,[SimulationState::STAGE_FORMATION,SimulationState::STAGE_ISLANDS],true)){
			$fragmentIndex=$stage===SimulationState::STAGE_ISLANDS?$viewport->getSelectedIslandIndex():null;
			$plugin->getWorldGeneratorManager()->manualSimulationStep($directionX,$directionZ,$fragmentIndex);
		}else{
			$viewport->move($directionX,$directionZ);
		}
		self::send($plugin,$player);
	}
}