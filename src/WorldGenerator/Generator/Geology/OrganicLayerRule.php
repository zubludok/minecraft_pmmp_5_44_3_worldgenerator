<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Mass\MassMap;

final class OrganicLayerRule{
/* 	TODO:
	SOLORGANIC - наземная органика, 
	LIQORGANIC - водная живность, то что потом станет нефтью. 

	Спавн органики в секторах с чередованием за шаг: 
	В нейтральный шаг - везде где поверхность без органики,
	В жаркий шаг - на полярных территориях (25% от высоты карты сверху и снизу),
	В холодный шаг - в экваториальной зоне - 50% по центру. 
	Сектора в которых верхний слой любая органика - спавна нет.
	В водном секторе SOLORGANIC не считается органикой для спавна(не получает развития и прирост массы).
	SOLORGANIC в воде ниже верхнего слоя, считается что органика есть.
	На земной поверхности LIQORGANIC не считается органикой для спавна(не получает развития и прирост массы).
	SOLORGANIC - если оказалась в воде: опускается на дно.

	SOLORGANIC: растёт если выполнены условия: 
		- когда над ним пустота (EMPTY слой тоже считается пустотой), 
		- снизу не вода. 
	LIQORGANIC: растёт если выполнены условия: 
		- когда сверху или снизу вода, а не пустота. 

	Слой породы над SOLORGANIC - замена на DEADSOLORGANIC. 
	DEADSOLORGANIC не растет и не увеличивается, работает как обычный слой породы во всех остальных процессах (диффуззия, вкрапления и прочее).
	Если LIQORGANIC не имеет воды над или под собой - замена на DEADLIQORGANIC, слой участвует в преобразованиях как другие обычные слои.

	development динамический параметр - рост осуществляется каждый ход. Шаг роста за ход = 1/N за каждый ход. Где N - ширина карты в секторах.
	Пареметр development на этапе предгенерации отвечает за реакцию на force:
	0–5		Простая органика - перемещается с породой как обычный слой
	5–10	Сложная органика - перемещается случайным образом выше или ниже своего изначального уровня.
	10-20	Сформированная - перемещается всегда в наивыгоднейшее положение:
		SOLORGANIC всегда на поверхности, если сектор ниже воды, перемещается сразу на дно.
			Если рядом есть сектор воды - не перемещается.
		LIQORGANIC ищет воду, если воды нет, не перемещается.
			Не перемещается с вероятностью 50/50.
	При достижении значения 10 хотя бы одним слоем, спавн органики отключается, рост "живых" продолжается.
	20+		Разумная ступень - не превращается в DEADSOLORGANIC или LIQORGANIC даже если оказывается в неподходящих условиях, продолжает расти.
	То есть, сначало запускается force с переносом пород, если development выше 10 - слой игнорируется, если ниже, перемещается с остальными породами.
	После force органика выше 10 перемещается своим правилом.
	*/	
	
    private RockRegistry $rockRegistry;
    private const EPSILON=0.000001;
    private bool $spawningDisabled=false;
	private int $waterLevel;
	
    public function __construct(RockRegistry $rockRegistry,int $waterLevel){
		$this->rockRegistry=$rockRegistry;
		$this->waterLevel=$waterLevel;
	}
    public function isSpawningDisabled(): bool{return $this->spawningDisabled;}

	public function advance(MassMap $map,int $phase,bool $spawnEnabled=true,int $cycle=1,int $step=1): void{
		$sizeX=$map->getSizeX();
		$sizeZ=$map->getSizeZ();
		$growthStep=1.0/max(1,$sizeX);

		// Сначала обрабатываем уже существующую органику.
		for($x=0;$x<$sizeX;$x++){
			for($z=0;$z<$sizeZ;$z++){
				$cell=$map->get($x,$z);
				if($cell===null)continue;
				$layers=$cell->getLayers();
				if($layers===[])continue;
				$waterSector=$this->isWaterSector($layers);
				if($waterSector){
					$layers=$this->sinkSoilOrganic($layers);
				}
				foreach($layers as $index=>$layer){
					$this->processOrganicLayer(
						$cell,
						$layers,
						$index,
						$waterSector,
						$growthStep,
						$cycle,
						$step
					);
				}
				$layers=array_values(array_filter(
					$layers,
					static fn(RockLayer $layer):bool=>$layer->getTotalMass()>self::EPSILON
				));
				$cell->setLayers($layers);
			}
		}

		// Респавн выключен: рост существующей органики уже обработан.
		if(!$spawnEnabled)return;

		// Спавн прекращается, когда хотя бы один живой слой достиг development 10.
		if(!$this->spawningDisabled){
			$this->spawningDisabled=$this->hasDevelopedOrganic($map);
		}

		if($this->spawningDisabled)return;

		// Создаём новую органику в разрешённых климатом секторах.
		for($x=0;$x<$sizeX;$x++){
			for($z=0;$z<$sizeZ;$z++){
				if(!$this->shouldSpawn($z,$sizeZ,$phase))continue;
				$cell=$map->get($x,$z);
				if($cell===null)continue;
				$layers=$cell->getLayers();
				$waterSector=$this->isWaterSector($layers);
				if($this->hasOrganicForSpawn($layers,$waterSector))continue;
				$id=$waterSector?"LIQORGANIC":"SOLORGANIC";
				$cell->addLayer(RockLayer::single($this->rockRegistry->get($id),1.0));
			}
		}
	}

	public function spawnInitial(MassMap $map,int $phase): void{
		$sizeX=$map->getSizeX();
		$sizeZ=$map->getSizeZ();

		for($x=0;$x<$sizeX;$x++){
			for($z=0;$z<$sizeZ;$z++){
				if(!$this->shouldSpawn($z,$sizeZ,$phase))continue;
				$cell=$map->get($x,$z);
				if($cell===null)continue;

				$layers=$cell->getLayers();
				$waterSector=$this->isWaterSector($layers);

				if($this->hasOrganicForSpawn($layers,$waterSector))continue;

				$id=$this->shouldSpawnLiquidOrganic($cell)?"LIQORGANIC":"SOLORGANIC";
				$cell->addLayer(RockLayer::single($this->rockRegistry->get($id),1.0));
			}
		}
	}

	private function processOrganicLayer(
		MassCell $cell,
		array &$layers,
		int $index,
		bool $waterSector,
		float $growthStep,
		int $cycle,
		int $step
	): void{
		$layer=$layers[$index]??null;
		if(!$layer instanceof RockLayer)return;
		$above=$layers[$index+1]??null;
		$below=$layers[$index-1]??null;
		foreach(["SOLORGANIC","LIQORGANIC"] as $id){
			$mass=$layer->getComponentMass($id);
			if($mass<=self::EPSILON)continue;
			$development=$this->getDevelopment($layer);
			if($development<20.0){
				if($id==="SOLORGANIC"){
					if($this->hasSolidRock($above)){
						$this->replaceOrganic($layer,$id,"DEADSOLORGANIC");
						$this->recordOrganicDeath($cell,$id,"buried_by_rock",$cycle,$step);
						continue;
					}
				}else{
					$hasWater=$this->isWaterLayer($above) || $this->isWaterLayer($below);
					if(!$hasWater){
						$this->replaceOrganic($layer,$id,"DEADLIQORGANIC");
						$this->recordOrganicDeath($cell,$id,"no_water_contact",$cycle,$step);
						continue;
					}
				}
			}
			if($id==="SOLORGANIC" && $waterSector)continue;
			if($id==="LIQORGANIC" && !$waterSector){
				$isSurface=$this->isSurfaceLayer($layers,$index);
				if($isSurface)continue;
			}

			$canGrow=match($id){
				"SOLORGANIC"=>($above===null || $above->isEmpty()) && !$this->isWaterLayer($below),
				"LIQORGANIC"=>$this->isWaterLayer($above) || $this->isWaterLayer($below),
				default=>false
			};
			if(!$canGrow)continue;
			$layer->addComponent($this->rockRegistry->get($id),$growthStep);
			$this->addDevelopment($layer,$growthStep);
		}
	}
	
	private function recordOrganicDeath(
		MassCell $cell,
		string $organic,
		string $reason,
		int $cycle,
		int $step
	): void{
		$type=match($organic){
			"SOLORGANIC"=>"solorganic_death",
			"LIQORGANIC"=>"liqorganic_death",
			default=>null
		};

		if($type===null)return;

		$cell->getTechnicalLayer()->addPhenomenon([
			"type"=>$type,
			"reason"=>$reason,
			"time"=>$cycle.":".$step
		]);
	}
	
    private function sinkSoilOrganic(array $layers): array{
        $soil=[];
        foreach($layers as $index=>$layer){
            if(!$layer->hasComponent("SOLORGANIC"))continue;
            $mass=$layer->getComponentMass("SOLORGANIC");
            $part=$layer->extractComponentMass("SOLORGANIC",$mass);
            if($part!==null){
                $part->setDevelopment($this->getDevelopment($layer));
                $soil[]=$part;
            }
        }
        $layers=array_values(array_filter($layers,static fn(RockLayer $layer):bool=>$layer->getTotalMass()>self::EPSILON));
        // Органика помещается под остальные слои.
        return array_merge($soil,$layers);
    }

    private function hasDevelopedOrganic(MassMap $map): bool{
        for($x=0;$x<$map->getSizeX();$x++){
            for($z=0;$z<$map->getSizeZ();$z++){
                $cell=$map->get($x,$z);
                if($cell===null)continue;
                foreach($cell->getLayers() as $layer){
                    if(($layer->hasComponent("SOLORGANIC") || $layer->hasComponent("LIQORGANIC")) && $this->getDevelopment($layer)>=10.0){
                        return true;
                    }
                }
            }
        }
        return false;
    }

	private function hasOrganicForSpawn(
		array $layers,
		bool $waterSector
	): bool{
		if($layers===[])return false;
		$topIndex=count($layers)-1;
		$top=$layers[$topIndex];
		if($waterSector){ // В воде спавн блокирует водная органика.
			if($top->hasComponent("LIQORGANIC") || $top->hasComponent("DEADLIQORGANIC")){
				return true;
			}
			// Наземная органика под водой тоже считается присутствующей.
			for($i=0;$i<$topIndex;$i++){if($layers[$i]->hasComponent("SOLORGANIC"))return true;}
		}else{ // На суше спавн блокирует наземная органика.
			if($top->hasComponent("SOLORGANIC") || $top->hasComponent("DEADSOLORGANIC")){
				return true;
			}
		}
		return false;
	}

    private function hasAnyOrganic(RockLayer $layer): bool{
        foreach([
            "SOLORGANIC",
            "LIQORGANIC",
            "DEADSOLORGANIC",
            "DEADLIQORGANIC"
        ] as $id){
            if($layer->hasComponent($id))return true;
        }
        return false;
    }

	private function isWaterSector(array $layers): bool{
		for($i=count($layers)-1;$i>=0;$i--){
			$layer=$layers[$i];
			if($layer->isEmpty())continue;
			// Живая и мёртвая органика не определяет тип сектора.
			if(
				$layer->hasComponent("SOLORGANIC") ||
				$layer->hasComponent("LIQORGANIC") ||
				$layer->hasComponent("DEADSOLORGANIC") ||
				$layer->hasComponent("DEADLIQORGANIC")
			){
				continue;
			}
			return $this->isWaterLayer($layer);
		}
		return false;
	}

    private function isWaterLayer(?RockLayer $layer): bool{
        return $layer!==null && ($layer->isWater() || $layer->getWaterMass()>0.0);
    }

    private function hasSolidRock(?RockLayer $layer): bool{
        return $layer!==null
            && !$layer->isEmpty()
            && !$this->isWaterLayer($layer)
            && $layer->getSolidMass()>self::EPSILON;
    }

    private function isSurfaceLayer(array $layers,int $index): bool{
        for($i=count($layers)-1;$i>$index;$i--){
            if(!$layers[$i]->isEmpty())return false;
        }
        return true;
    }

    private function replaceOrganic(
        RockLayer $layer,
        string $from,
        string $to
    ): void{
        $mass=$layer->removeComponentMass($from,$layer->getComponentMass($from));
        if($mass<=self::EPSILON)return;
        $layer->addComponent($this->rockRegistry->get($to),$mass);
    }

    private function getDevelopment(RockLayer $layer): float{return $layer->getDevelopment();}
    private function addDevelopment(RockLayer $layer,float $amount): void{$layer->addDevelopment($amount);}
    private function shouldSpawn(int $z,int $sizeZ,int $phase): bool{
        $quarter=$sizeZ*0.25;
        $middleStart=$sizeZ*0.25;
        $middleEnd=$sizeZ*0.75;
        return match($phase){1=>$z>=$middleStart && $z<$middleEnd,3=>$z<$quarter || $z>=$sizeZ-$quarter,default=>true};
    }
	
	public function afterForce(MassMap $map,int $seed): void{
		$sizeX=$map->getSizeX();
		$sizeZ=$map->getSizeZ();
		for($x=0;$x<$sizeX;$x++){
			for($z=0;$z<$sizeZ;$z++){
				$cell=$map->get($x,$z);
				if($cell===null)continue;
				$tasks=[];
				foreach($cell->getLayers() as $index=>$layer){
					foreach(["SOLORGANIC","LIQORGANIC"] as $id){
						if($layer->getComponentMass($id)<=self::EPSILON)continue;
						$tasks[]=[
							"layer"=>$layer,
							"index"=>$index,
							"id"=>$id,
							"development"=>$layer->getDevelopment()
						];
					}
				}
				foreach($tasks as $task){
					$sourceLayer=$task["layer"];
					$id=$task["id"];
					$index=$task["index"];
					$development=$task["development"];
					// Слой мог быть удалён предыдущим перемещением.
					if(!in_array($sourceLayer,$cell->getLayers(),true))continue;
					if($sourceLayer->getComponentMass($id)<=self::EPSILON)continue;
					if($development<=5.0)continue;
					// Сложная органика: случайное смещение на один слой.
					if($development<=10.0){
						$layers=$cell->getLayers();
						$direction=$this->randomBit($seed,$x,$z,$id,$index,0)===0?-1:1;
						$targetIndex=max(0,min(count($layers)-1,$index+$direction));
						if($targetIndex===$index)continue;
						$this->moveOrganic(
							$cell,
							$cell,
							$sourceLayer,
							$id,
							$targetIndex
						);
						continue;
					}
					if($id==="SOLORGANIC"){
						if($this->hasAdjacentWater($map,$x,$z))continue;
						$layers=$cell->getLayers();
						$targetIndex=$this->isWaterSector($layers)?0:count($layers);
						$this->moveOrganic(
							$cell,
							$cell,
							$sourceLayer,
							$id,
							$targetIndex
						);
						continue;
					}
					// LIQORGANIC: половина случаев остаётся на месте.
					if($this->randomBit($seed,$x,$z,$id,$index,1)===0)continue;
					$waterPosition=$this->findNearestWater($map,$x,$z);
					if($waterPosition===null)continue;
					$target=$map->get($waterPosition[0],$waterPosition[1]);
					if($target===null)continue;
					$targetLayers=$target->getLayers();
					$waterIndex=$this->findWaterLayerIndex($targetLayers);
					if($waterIndex===null)continue;
					// Размещаем органику непосредственно над водой.
					$this->moveOrganic($cell,$target,$sourceLayer,$id,$waterIndex+1);
				}
			}
		}
	}

	private function moveOrganic(
		MassCell $source,
		MassCell $target,
		RockLayer $sourceLayer,
		string $id,
		int $targetIndex
	): void{
		$sourceLayers=$source->getLayers();
		$sourceIndex=null;
		foreach($sourceLayers as $index=>$layer){
			if($layer===$sourceLayer){
				$sourceIndex=$index;
				break;
			}
		}
		if($sourceIndex===null)return;
		$mass=$sourceLayer->getComponentMass($id);
		if($mass<=self::EPSILON)return;
		$organic=$sourceLayer->extractComponentMass($id,$mass);
		if($organic===null)return;
		$sameCell=$source===$target;
		$sourceLayerRemoved=$sourceLayer->getTotalMass()<=self::EPSILON;
		if($sameCell){
			$sourceLayers=array_values(array_filter($sourceLayers,static fn(RockLayer $layer):bool=>$layer->getTotalMass()>self::EPSILON));
			if($sourceLayerRemoved && $sourceIndex<$targetIndex){--$targetIndex;}
			$source->setLayers($sourceLayers);
			$targetLayers=$source->getLayers();
		}else{
			$source->setLayers($sourceLayers);
			$targetLayers=$target->getLayers();
		}
		$targetIndex=max(0,min(count($targetLayers),$targetIndex));
		array_splice($targetLayers,$targetIndex,0,[$organic]);
		$target->setLayers($targetLayers);
	}

    private function hasAdjacentWater(
        MassMap $map,
        int $x,
        int $z
    ): bool{
        for($dx=-1;$dx<=1;$dx++){
            for($dz=-1;$dz<=1;$dz++){
                if($dx===0 && $dz===0)continue;
                $cell=$map->get($x+$dx,$z+$dz);
                if($cell===null)continue;
                if($this->isWaterSector($cell->getLayers())){
                    return true;
                }
            }
        }
        return false;
    }

    private function findNearestWater(
        MassMap $map,
        int $x,
        int $z
    ): ?array{
        $nearest=null;
        $nearestDistance=PHP_INT_MAX;
        for($tx=0;$tx<$map->getSizeX();$tx++){
            for($tz=0;$tz<$map->getSizeZ();$tz++){
                $cell=$map->get($tx,$tz);
                if($cell===null)continue;
                $layers=$cell->getLayers();
                if(!$this->isWaterSector($layers))continue;
                $distance=abs($tx-$x)+abs($tz-$z);
                if($distance<$nearestDistance){
                    $nearestDistance=$distance;
                    $nearest=[$tx,$tz];
                }
            }
        }
        return $nearest;
    }

    private function findWaterLayerIndex(array $layers): ?int{
        for($i=count($layers)-1;$i>=0;$i--){
            if($this->isWaterLayer($layers[$i]))return $i;
        }
        return null;
    }

    private function randomBit(
        int $seed,
        int $x,
        int $z,
        string $id,
        int $index,
        int $salt
    ): int{
        return (int)(sprintf("%u",crc32("$seed:$x:$z:$id:$index:$salt"))%2);
    }
	
	private function shouldSpawnLiquidOrganic(MassCell $cell): bool{
		// Клетка находится ниже глобального уровня воды.
		if($cell->getMaterialAmount()<$this->waterLevel){
			return true;
		}
		// Верхний слой непосредственно является водой.
		$layers=$cell->getLayers();
		if($layers===[])return false;
		$top=$layers[count($layers)-1];
		return $this->isWaterLayer($top);
	}
}