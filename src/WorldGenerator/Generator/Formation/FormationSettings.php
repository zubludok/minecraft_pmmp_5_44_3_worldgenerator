<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

final class FormationSettings{

	public function __construct(
		private int $initialBasaltHeight=10,
		private int $groundHeightOffset=50,
		
		private bool $organicSpawnEnabled=false,
		private bool $organicRespawnEnabled=false,

		private bool $shieldEnabled=true,
		private float $shieldMassThreshold=1.0,
		private int $shieldBasaltMass=150,
		private int $shieldMineralsAmount=3,
		private int $shieldFerrousAmount=2,
		private int $shieldPreciousAmount=1,

		private bool $stratovolcanoEnabled=true,
		private float $stratovolcanoStressThreshold=100.0,
		private int $stratoBasaltMass=150,
		private int $stratoMineralsAmount=3,
		private int $stratoFerrousAmount=2,
		private int $stratoPreciousAmount=1,

		private int $forceEdgePercent=18,
		private int $forceMiddlePercent=22,
		private int $forceCenterPercent=65,
		private int $forceBoundaryDeformationLevel=1,
		private int $forceBoundaryDeformationIncrement=1
	){}
	
	public function getInitialBasaltHeight(): int{return $this->initialBasaltHeight;}
	public function getGroundHeightOffset(): int{return $this->groundHeightOffset;}
	
	public function isOrganicSpawnEnabled(): bool{return $this->organicSpawnEnabled;}
	public function isOrganicRespawnEnabled(): bool{return $this->organicRespawnEnabled;}

	public function isShieldEnabled(): bool{return $this->shieldEnabled;}
	public function getShieldMassThreshold(): float{return $this->shieldMassThreshold;}
	public function getShieldBasaltMass(): int{return $this->shieldBasaltMass;}
	public function getShieldMineralsAmount(): int{return $this->shieldMineralsAmount;}
	public function getShieldFerrousAmount(): int{return $this->shieldFerrousAmount;}
	public function getShieldPreciousAmount(): int{return $this->shieldPreciousAmount;}

	public function isStratovolcanoEnabled(): bool{return $this->stratovolcanoEnabled;}
	public function getStratovolcanoStressThreshold(): float{return $this->stratovolcanoStressThreshold;}
	public function getStratoBasaltMass(): int{return $this->stratoBasaltMass;}
	public function getStratoMineralsAmount(): int{return $this->stratoMineralsAmount;}
	public function getStratoFerrousAmount(): int{return $this->stratoFerrousAmount;}
	public function getStratoPreciousAmount(): int{return $this->stratoPreciousAmount;}

	public function getForceEdgePercent(): int{return $this->forceEdgePercent;}
	public function getForceMiddlePercent(): int{return $this->forceMiddlePercent;}
	public function getForceCenterPercent(): int{return $this->forceCenterPercent;}

	// Совместимость со старой формой настроек.
	public function getBasaltMass(): int{return $this->shieldBasaltMass;}
	public function getMineralsAmount(): int{return $this->shieldMineralsAmount;}
	public function getFerrousAmount(): int{return $this->shieldFerrousAmount;}
	public function getPreciousAmount(): int{return $this->shieldPreciousAmount;}

	public function setValues(array $values): void{
		$this->initialBasaltHeight=$this->clampInt($values["initialBasaltHeight"]??$this->initialBasaltHeight,0,100);
		$this->groundHeightOffset=$this->clampInt($values["groundHeightOffset"]??$this->groundHeightOffset,-50,50);
		
		$this->organicSpawnEnabled=(bool)($values["organicSpawnEnabled"]??$this->organicSpawnEnabled);
		$this->organicRespawnEnabled=(bool)($values["organicRespawnEnabled"]??$this->organicRespawnEnabled);

		$this->shieldEnabled=(bool)($values["shieldEnabled"]??$this->shieldEnabled);
		$this->shieldMassThreshold=max(0.0,min(10.0,(float)($values["shieldMassThreshold"]??$this->shieldMassThreshold)));
		$this->shieldBasaltMass=$this->clampStep($values["shieldBasaltMass"]??$values["basaltMass"]??$this->shieldBasaltMass,0,200,20);
		$this->shieldMineralsAmount=$this->clampInt($values["shieldMineralsAmount"]??$values["mineralsAmount"]??$this->shieldMineralsAmount,0,10);
		$this->shieldFerrousAmount=$this->clampInt($values["shieldFerrousAmount"]??$values["ferrousAmount"]??$this->shieldFerrousAmount,0,10);
		$this->shieldPreciousAmount=$this->clampInt($values["shieldPreciousAmount"]??$values["preciousAmount"]??$this->shieldPreciousAmount,0,10);

		$this->stratovolcanoEnabled=(bool)($values["stratovolcanoEnabled"]??$this->stratovolcanoEnabled);
		$stress=max(100,min(500,(int)($values["stratovolcanoStressThreshold"]??$this->stratovolcanoStressThreshold)));
		$this->stratovolcanoStressThreshold=(float)(round($stress/50)*50);
		$this->stratoBasaltMass=$this->clampStep($values["stratoBasaltMass"]??$this->stratoBasaltMass,0,200,20);
		$this->stratoMineralsAmount=$this->clampInt($values["stratoMineralsAmount"]??$this->stratoMineralsAmount,0,10);
		$this->stratoFerrousAmount=$this->clampInt($values["stratoFerrousAmount"]??$this->stratoFerrousAmount,0,10);
		$this->stratoPreciousAmount=$this->clampInt($values["stratoPreciousAmount"]??$this->stratoPreciousAmount,0,10);

		$this->forceEdgePercent=$this->clampInt($values["forceEdgePercent"]??$this->forceEdgePercent,0,100);
		$this->forceMiddlePercent=$this->clampInt($values["forceMiddlePercent"]??$this->forceMiddlePercent,0,100);
		$this->forceCenterPercent=$this->clampInt($values["forceCenterPercent"]??$this->forceCenterPercent,0,100);
		$this->forceBoundaryDeformationLevel=$this->clampInt($values["forceBoundaryDeformationLevel"]??$this->forceBoundaryDeformationLevel,1,10);
		$this->forceBoundaryDeformationIncrement=$this->clampInt($values["forceBoundaryDeformationIncrement"]??$this->forceBoundaryDeformationIncrement,1,10);
	}

	private function clampInt(mixed $value,int $min,int $max): int{return max($min,min($max,(int)$value));}

	private function clampStep(mixed $value,int $min,int $max,int $step): int{
		$value=$this->clampInt($value,$min,$max);
		return (int)(round(($value-$min)/$step)*$step+$min);
	}

	public function toArray(): array{
		return [
			"initialBasaltHeight"=>$this->initialBasaltHeight,
			"groundHeightOffset"=>$this->groundHeightOffset,
			
			"organicSpawnEnabled"=>$this->organicSpawnEnabled,
			"organicRespawnEnabled"=>$this->organicRespawnEnabled,

			"shieldEnabled"=>$this->shieldEnabled,
			"shieldMassThreshold"=>$this->shieldMassThreshold,
			"shieldBasaltMass"=>$this->shieldBasaltMass,
			"shieldMineralsAmount"=>$this->shieldMineralsAmount,
			"shieldFerrousAmount"=>$this->shieldFerrousAmount,
			"shieldPreciousAmount"=>$this->shieldPreciousAmount,

			"stratovolcanoEnabled"=>$this->stratovolcanoEnabled,
			"stratovolcanoStressThreshold"=>$this->stratovolcanoStressThreshold,
			"stratoBasaltMass"=>$this->stratoBasaltMass,
			"stratoMineralsAmount"=>$this->stratoMineralsAmount,
			"stratoFerrousAmount"=>$this->stratoFerrousAmount,
			"stratoPreciousAmount"=>$this->stratoPreciousAmount,

			"forceEdgePercent"=>$this->forceEdgePercent,
			"forceMiddlePercent"=>$this->forceMiddlePercent,
			"forceCenterPercent"=>$this->forceCenterPercent,
			
			"forceBoundaryDeformationLevel"=>$this->forceBoundaryDeformationLevel,
			"forceBoundaryDeformationIncrement"=>$this->forceBoundaryDeformationIncrement
		];
	}

	public static function fromArray(array $data): self{
		$settings=new self();
		$settings->setValues($data);
		return $settings;
	}
	
	public function getForceBoundaryDeformationLevel(): int{return $this->forceBoundaryDeformationLevel;}
	public function getForceBoundaryDeformationThreshold(): float{return 0.5+($this->forceBoundaryDeformationLevel-1)/9.0;}
	public function getForceBoundaryDeformationIncrementLevel(): int{return $this->forceBoundaryDeformationIncrement;}
	public function getForceBoundaryDeformationIncrement(): float{return $this->forceBoundaryDeformationIncrement/10.0;}
}