<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

use Random\Engine\Mt19937;
use Random\Randomizer;
use WorldGenerator\Generator\Geology\RockComponent;
use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Mass\MassCell;
use WorldGenerator\Generator\Mass\MassMap;

final class VolcanoProcess{

	private const SHIELD="shieldvolcano";
	private const STRATO="stratovolcano";
	private bool $recordEvents=false;
	
	private const DIRECTIONS=[
		[-1,-1],[0,-1],[1,-1],
		[-1,0],		   [1,0],
		[-1,1], [0,1], [1,1]
	];

	private MassMap $map;
	private int $waterLevel;
	private Randomizer $randomizer;
	private FormationSettings $settings;

	public function __construct(?FormationSettings $settings=null){
		$this->settings=$settings??new FormationSettings();
	}
	
	public function apply(MassMap $map,int $seed,int $waterLevel,bool $recordEvents=false): void{
		$this->map=$map;
		$this->waterLevel=max(1,$waterLevel);
		$this->recordEvents=$recordEvents;
		$this->randomizer=new Randomizer(new Mt19937($seed));
		$candidates=$this->findCandidates();
		foreach($candidates as $candidate){
			$cell=$this->map->get($candidate["x"],$candidate["z"]);
			if($cell!==null){
				$cell->incrementEruptionCount();
			}
			$type=$candidate["type"]===self::STRATO?"страто вулкан":"щитовой вулкан";
			echo "[Volcano] Извержение: ".$type.
				" position=".$candidate["x"].":".$candidate["z"].
				($candidate["type"]===self::STRATO?" stress=".$candidate["stress"]:"").
				PHP_EOL;
			if($candidate["type"]===self::STRATO){
				$this->eruptStratovolcano(
					$candidate["x"],
					$candidate["z"],
					$candidate["stress"]
				);
			}else{
				$this->eruptShieldVolcano(
					$candidate["x"],
					$candidate["z"]
				);
			}
		}
	}

	/* @return array<int,array{x:int,z:int,type:string,stress:float}> */
	private function findCandidates(): array{
		$candidates=[];
		for($x=0;$x<$this->map->getSizeX();$x++){
			for($z=0;$z<$this->map->getSizeZ();$z++){
				$cell=$this->map->get($x,$z);
				if($cell===null)continue;
				$layers=$cell->getLayers();
				$bottom=$layers[0]??null;
				// Стратовулкан имеет приоритет над щитовидным.
				if($this->settings->isStratovolcanoEnabled() && $bottom!==null && $bottom->getStress()>$this->settings->getStratovolcanoStressThreshold()){
					$candidates[]=[
						"x"=>$x,
						"z"=>$z,
						"type"=>self::STRATO,
						"stress"=>$bottom->getStress()
					];
					continue;
				}

				if($this->settings->isShieldEnabled() && $cell->getSolidMass()<=$this->settings->getShieldMassThreshold()){
					$candidates[]=[
						"x"=>$x,
						"z"=>$z,
						"type"=>self::SHIELD,
						"stress"=>0.0
					];
				}
			}
		}
		return $candidates;
	}


	private function eruptShieldVolcano(int $x,int $z): void{
		$cell=$this->map->get($x,$z);
		if($cell===null)return;

		$basaltMass=$this->settings->getShieldBasaltMass();
		if($basaltMass>0){
			$this->addBasaltBottomLayer($cell,(float)$basaltMass);
			foreach(self::DIRECTIONS as [$dx,$dz]){
				$target=$this->map->get($x+$dx,$z+$dz);
				if($target===null)continue;
				$this->addBasaltBottomLayer($target,$basaltMass/2);
			}
		}
		[$dx,$dz]=$this->getWindDirection($x,$z);
		if($this->recordEvents){
			$this->recordEruption($cell,self::SHIELD,$dx,$dz,0.0);
		}
		$this->spreadEruptionProducts($x,$z,$dx,$dz,1,false);
	}

	private function addBasaltBottomLayer(MassCell $cell,float $mass): void{
		if($mass<=0.0)return;
		$layers=$cell->getLayers();
		array_unshift(
			$layers,
			RockLayer::single($this->map->getRockRegistry()->get("BASALT"),$mass)
		);
		$cell->setLayers($layers);
	}

	private function eruptStratovolcano(int $x,int $z,float $stress): void{
		$cell=$this->map->get($x,$z);
		if($cell===null)return;
		$this->redistributeExistingLayers($cell);
		$basaltMass=$this->settings->getStratoBasaltMass();
		$cell->setLayers([]);
		if($basaltMass>0){
			$cell->addSolidMass([RockLayer::single($this->map->getRockRegistry()->get("BASALT"),(float)$basaltMass)]);
		}
		[$dx,$dz]=$this->getWindDirection($x,$z);
		if($this->recordEvents){
			$this->recordEruption($cell,self::STRATO,$dx,$dz,$stress);
		}
		$this->spreadEruptionProducts($x,$z,$dx,$dz,2,true);
	}

/*	Преобразует исходные слои сектора.
	Вода и органика удаляются. */
	private function metamorphoseInitialLayers(MassCell $cell): void{
		$transformations=[
			"BASALT"=>"ANDESITE",
			"ANDESITE"=>"GRANIT",
			"GRANIT"=>"DIORITE",
			"DIORITE"=>"GNEISS"
		];
		$registry=$this->map->getRockRegistry();
		$result=[];
		foreach($cell->getLayers() as $layer){
			$components=[];
			foreach($layer->getComponents() as $component){
				$id=$component->getRock()->getId();
				if(in_array($id,["WATER","LIQORGANIC","SOLORGANIC","EMPTY"],true)){
					continue;
				}
				$targetId=$transformations[$id]??"SAND";
				$components[]=new RockComponent($registry->get($targetId),$component->getMass());
			}
			if($components===[])continue;
			$newLayer=new RockLayer($components);
			$newLayer->setCompression($layer->getCompression());
			$newLayer->setStress($layer->getStress());
			$newLayer->setFraction($layer->getFraction());
			$newLayer->setWaterImpact($layer->getWaterImpact());
			$newLayer->setWaterContent(0.0);
			$result[]=$newLayer;
		}
		$cell->setLayers($result);
	}

/*	Переносит твёрдые компоненты исходных слоёв
	в соседние сектора. Органика и вода не переносятся. */
	private function redistributeExistingLayers(MassCell $source): void{
		$layers=$source->getLayers();
		if($layers===[])return;
		$targets=[];
		foreach(self::DIRECTIONS as [$dx,$dz]){
			$target=$this->map->get($source->getX()+$dx,$source->getZ()+$dz);
			if($target!==null){$targets[]=$target;}
		}
		if($targets===[])return;
		$index=0;
		foreach($layers as $layer){
			$copy=$layer->copy();
			$solid=$copy->extractSolidMass($copy->getSolidMass());
			if($solid===null || $solid->getSolidMass()<=0.0){
				continue;
			}
			$targets[$index%count($targets)]->addSolidMass([$solid]);
			$index++;
		}
	}

/*	Распределяет минералы, руды и вулканический пепел.
	$scale увеличивает количество отложений стратовулкана. */
	private function spreadEruptionProducts(
		int $originX,
		int $originZ,
		int $windX,
		int $windZ,
		int $scale,
		bool $stratovolcano
	): void{
		$registry=$this->map->getRockRegistry();
		if($stratovolcano){
			$mineralsAmount=$this->settings->getStratoMineralsAmount();
			$ferrousAmount=$this->settings->getStratoFerrousAmount();
			$preciousAmount=$this->settings->getStratoPreciousAmount();
		}else{
			$mineralsAmount=$this->settings->getShieldMineralsAmount();
			$ferrousAmount=$this->settings->getShieldFerrousAmount();
			$preciousAmount=$this->settings->getShieldPreciousAmount();
		}
		$mineralLayers=$this->getDepositAmount($mineralsAmount,2);
		$ferrousLayers=$this->getDepositAmount($ferrousAmount,1);
		$preciousLayers=$this->getDepositAmount($preciousAmount,1);
		$deposits=[
			["rock"=>"MINERALS","count"=>$mineralLayers],
			["rock"=>"OREFERROUS","count"=>$ferrousLayers],
			["rock"=>"OREPRECIOUS","count"=>$preciousLayers]
		];
		for($distance=1;$distance<=3;$distance++){
			foreach(self::DIRECTIONS as [$dx,$dz]){
				$x=$originX+$dx*$distance;
				$z=$originZ+$dz*$distance;
				$target=$this->map->get($x,$z);
				if($target===null)continue;
				$alignment=$dx*$windX+$dz*$windZ;
				$probability=match($distance){1=>85,2=>55,default=>25};
				$probability+=(int)max(-20,min(20,$alignment*10));
				$probability=min(95,max(5,$probability));
				if($this->randomizer->getInt(1,100)>$probability){
					continue;
				}
				if($stratovolcano){
					$this->depositAsh($target,$distance);
				}
				foreach($deposits as $deposit){
					$count=$this->getDepositCount($deposit["count"],$distance,$scale);
					for($i=0;$i<$count;$i++){
						$mass=$this->randomizer->getInt(1,3)*$scale;
						$target->addSolidMass([RockLayer::single($registry->get($deposit["rock"]),(float)$mass)]);
					}
				}
			}
		}
	}

	private function getDepositCount(int $total,int $distance,int $scale): int{
		if($total<=0)return 0;
		if($distance===1){
			$min=2*$scale;
			$max=min($total,3*$scale);
			return $this->randomizer->getInt(min($min,$max),$max);
		}
		if($distance===2){
			$min=$scale;
			$max=min($total,2*$scale);
			return $this->randomizer->getInt(min($min,$max),$max);
		}
		return $this->randomizer->getInt(0,100)<35?$scale:0;
	}

	private function depositAsh(MassCell $cell,int $distance): void{
		$mass=max(1,4-$distance);
		$cell->addSolidMass([
			RockLayer::single(
				$this->map->getRockRegistry()->get("TUFF"),
				(float)$mass
			)
		]);
		if($this->recordEvents){
			$this->replacePhenomenon($cell,[
				"type"=>"ash",
				"step"=>0,
				"cycle"=>0,
				"distance"=>$distance
			]);
		}
	}

	// Запись события
	private function recordEruption(
		MassCell $cell,
		string $type,
		int $directionX,
		int $directionZ,
		float $stress
	): void{
		$this->replacePhenomenon($cell,[
			"type"=>"volcan",
			"volcanoType"=>$type,
			"step"=>0,
			"cycle"=>0,
			"directionX"=>$directionX,
			"directionZ"=>$directionZ,
			"stress"=>$stress
		]);
	}
	
	// Перезапись события
	private function replacePhenomenon(MassCell $cell,array $phenomenon): void{
		$technicalLayer=$cell->getTechnicalLayer();
		$phenomena=$technicalLayer->getPhenomena();
		$type=$phenomenon["type"];

		$phenomena=array_values(array_filter(
			$phenomena,
			static fn(array $existing):bool=>($existing["type"]??null)!==$type
		));

		$phenomena[]=$phenomenon;
		$technicalLayer->setPhenomena($phenomena);
	}

/*	Детерминированное направление ветра.
	Сезонные карты ещё не существуют на этапе извержения.
	@return array{0:int,1:int} */
	private function getWindDirection(int $x,int $z): array{
		$random=new Randomizer(new Mt19937(crc32($x.":".$z.":".$this->waterLevel)));
		return self::DIRECTIONS[$random->getInt(0,count(self::DIRECTIONS)-1)];
	}
	
	private function getDepositAmount(int $amount,int $spread): int{
		if($amount<=0)return 0;
		return $this->randomizer->getInt(
			max(1,$amount-$spread),
			$amount+$spread
		);
	}
}