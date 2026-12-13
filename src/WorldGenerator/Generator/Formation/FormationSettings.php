<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Formation;

final class FormationSettings{
	public function __construct(
		private float $shieldMassThreshold=1.0,
		private float $stratovolcanoStressThreshold=50.0,
		private int $basaltMass=150,
		private int $mineralsAmount=3,
		private int $ferrousAmount=2,
		private int $preciousAmount=1,
		private int $forceEdgePercent=18,
		private int $forceMiddlePercent=22,
		private int $forceCenterPercent=65
	){}

	public function getShieldMassThreshold(): float{return $this->shieldMassThreshold;}
	public function getStratovolcanoStressThreshold(): float{return $this->stratovolcanoStressThreshold;}
	public function getBasaltMass(): int{return $this->basaltMass;}
	public function getMineralsAmount(): int{return $this->mineralsAmount;}
	public function getFerrousAmount(): int{return $this->ferrousAmount;}
	public function getPreciousAmount(): int{return $this->preciousAmount;}
	public function getForceEdgePercent(): int{return $this->forceEdgePercent;}
	public function getForceMiddlePercent(): int{return $this->forceMiddlePercent;}
	public function getForceCenterPercent(): int{return $this->forceCenterPercent;}

	public function setValues(array $values): void{
		$this->shieldMassThreshold=max(0.0,(float)($values["shieldMassThreshold"]??$this->shieldMassThreshold));
		$stress=max(100,min(500,(int)($values["stratovolcanoStressThreshold"]??$this->stratovolcanoStressThreshold)));
		$this->stratovolcanoStressThreshold=(float)(round($stress/50)*50);
		$this->basaltMass=max(0,min(500,(int)($values["basaltMass"]??$this->basaltMass)));
		$this->mineralsAmount=max(0,min(20,(int)($values["mineralsAmount"]??$this->mineralsAmount)));
		$this->ferrousAmount=max(0,min(20,(int)($values["ferrousAmount"]??$this->ferrousAmount)));
		$this->preciousAmount=max(0,min(20,(int)($values["preciousAmount"]??$this->preciousAmount)));
		$this->forceEdgePercent=max(0,min(100,(int)($values["forceEdgePercent"]??$this->forceEdgePercent)));
		$this->forceMiddlePercent=max(0,min(100,(int)($values["forceMiddlePercent"]??$this->forceMiddlePercent)));
		$this->forceCenterPercent=max(0,min(100,(int)($values["forceCenterPercent"]??$this->forceCenterPercent)));
	}

	public function toArray(): array{
		return [
			"shieldMassThreshold"=>$this->shieldMassThreshold,
			"stratovolcanoStressThreshold"=>$this->stratovolcanoStressThreshold,
			"basaltMass"=>$this->basaltMass,
			"mineralsAmount"=>$this->mineralsAmount,
			"ferrousAmount"=>$this->ferrousAmount,
			"preciousAmount"=>$this->preciousAmount,
			"forceEdgePercent"=>$this->forceEdgePercent,
			"forceMiddlePercent"=>$this->forceMiddlePercent,
			"forceCenterPercent"=>$this->forceCenterPercent
		];
	}

	public static function fromArray(array $data): self{
		$settings=new self();
		$settings->setValues($data);
		return $settings;
	}
}