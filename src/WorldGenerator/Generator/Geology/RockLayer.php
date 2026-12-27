<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

use InvalidArgumentException;

final class RockLayer{
    /** @var array<string,RockComponent> */
    private array $components=[];
    private float $compression=0.0;
    private float $stress=0.0;
    private float $fraction=0.5;
    private float $waterImpact=0.0;
    private float $waterContent=0.0;
	private float $development=0.0;
	private string $movementHistory="";
	/** @var array<int,array{0:int,1:int,2:float}> [step,cycle,direction] */
	private array $movementHistory=[];
	/** @var array<string,float> */
	private array $movementHistoryWeights=[];
    /** @param RockComponent[] $components */
    public function __construct(array $components){
        foreach($components as $component){
            if(!$component instanceof RockComponent){
                throw new InvalidArgumentException("Expected RockComponent.");
            }
            $this->addComponent($component->getRock(),$component->getMass());
        }
    }

    public static function single(RockType $rock,float $mass): self{return new self([new RockComponent($rock,$mass)]);}

    public function copy(): self{
        $copy=new self($this->getComponents());
        $copy->setCompression($this->compression);
        $copy->setStress($this->stress);
        $copy->setFraction($this->fraction);
        $copy->setWaterImpact($this->waterImpact);
        $copy->setWaterContent($this->waterContent);
		$copy->setDevelopment($this->development);
		$this->copyMovementHistoryTo($copy);
        return $copy;
    }

    public function addComponent(RockType $rock,float $mass): void{
        if($mass<=0.0)return;
        $id=$rock->getId();
        if(isset($this->components[$id])){
            $this->components[$id]->addMass($mass);
        }else{
            $this->components[$id]=new RockComponent($rock,$mass);
        }
    }

    public function removeComponentMass(string $id,float $mass): float{
        $component=$this->components[$id]??null;
        if($component===null || $mass<=0.0)return 0.0;
        $removed=min($mass,$component->getMass());
        $component->setMass($component->getMass()-$removed);
        if($component->isEmpty())unset($this->components[$id]);
        return $removed;
    }

    public function getComponent(string $id): ?RockComponent{return $this->components[$id]??null;}

    /** @return RockComponent[] */
    public function getComponents(): array{return array_values($this->components);}
	
	public function getComponentMass(string $id): float{
		$component=$this->components[$id]??null;
		return $component?->getMass()??0.0;
	}

    public function getComponentShare(string $id): float{
        $total=$this->getTotalMass();
        return $total>0.0?$this->getComponentMass($id)/$total:0.0;
    }

    public function getTotalMass(): float{
        $total=0.0;
        foreach($this->components as $component)$total+=$component->getMass();
        return $total;
    }

    public function getSolidMass(): float{
        $total=0.0;
        foreach($this->components as $component){
            if($component->getRock()->isSolid())$total+=$component->getMass();
        }
        return $total;
    }

    public function getWaterMass(): float{return $this->getComponentMass("WATER");}
    public function getEmptyMass(): float{return $this->getComponentMass("EMPTY");}

    public function getWeight(): float{
        $weight=0.0;
        foreach($this->components as $component){
            $weight+=$component->getMass()*$component->getRock()->getDensity();
        }
        return $weight;
    }

    public function getWeightedProperty(callable $getter): float{
        $mass=$this->getTotalMass();
        if($mass<=0.0)return 0.0;
        $value=0.0;
        foreach($this->components as $component){
            $value+=$component->getMass()*$getter($component->getRock());
        }
        return $value/$mass;
    }

    public function isEmpty(): bool{return $this->components!==[] && count($this->components)===1 && isset($this->components["EMPTY"]);}
    public function isWater(): bool{return $this->components!==[] && count($this->components)===1 && isset($this->components["WATER"]);}
    public function isSolid(): bool{return $this->getSolidMass()>0.0;}
    public function isWaterBearing(): bool{return $this->waterContent>0.0;}
    public function hasComponent(string $id): bool{return isset($this->components[$id]);}

    // Извлекает часть всех компонентов пропорционально их массе.
    public function extractPortion(float $mass): ?self{
        $total=$this->getTotalMass();
        if($total<=0.0 || $mass<=0.0)return null;
        $take=min($mass,$total);
        $ratio=$take/$total;
        $extracted=[];
        foreach($this->components as $id=>$component){
            $part=$component->getMass()*$ratio;
            if($part<=0.0)continue;
            $extracted[]=new RockComponent($component->getRock(),$part);
            $this->removeComponentMass($id,$part);
        }
        $result=new self($extracted);
		$result->setCompression(0.0);
		$result->setStress($this->stress);
        $result->setFraction($this->fraction);
        $result->setWaterImpact($this->waterImpact);
        $result->setWaterContent($this->waterContent*$ratio);
        $this->waterContent*=(1.0-$ratio);
		$result->setDevelopment($this->development);
		$this->splitMovementHistoryTo($result,$ratio);
        return $result;
    }

    // Извлекает только твёрдые компоненты, сохраняя их пропорции.
	public function extractSolidMass(float $mass): ?self{return $this->extractMatchingMass($mass,fn(RockType $rock):bool=>$rock->isSolid() && (!in_array($rock->getId(),["LIQORGANIC","SOLORGANIC"],true) || $this->development<=10.0));}
    public function extractWaterMass(): ?self{return $this->extractComponentMass("WATER",$this->getWaterMass());}
    public function extractEmptyMass(float $mass): ?self{return $this->extractComponentMass("EMPTY",$mass);}

    public function extractComponentMass(string $id,float $mass): ?self{
        $component=$this->components[$id]??null;
        if($component===null || $mass<=0.0)return null;
        $take=min($mass,$component->getMass());
        $ratio=$take/$this->getTotalMass();
        $rock=$component->getRock();
        $this->removeComponentMass($id,$take);
        $result=self::single($rock,$take);
        $result->setCompression(0.0);
		$result->setStress($this->stress);
        $result->setFraction($this->fraction);
        $result->setWaterImpact($this->waterImpact);
        $result->setWaterContent($this->waterContent*$ratio);
        $this->waterContent*=(1.0-$ratio);
		$result->setDevelopment($this->development);
		$this->splitMovementHistoryTo($result,$ratio);
        return $result;
    }

    private function extractMatchingMass(float $mass,callable $predicate): ?self{
        $available=0.0;
        foreach($this->components as $component){
            if($predicate($component->getRock()))$available+=$component->getMass();
        }
        if($available<=0.0 || $mass<=0.0)return null;
        $take=min($mass,$available);
        $ratio=$take/$available;
        $extracted=[];
        foreach($this->components as $id=>$component){
            if(!$predicate($component->getRock()))continue;
            $part=$component->getMass()*$ratio;
            if($part<=0.0)continue;
            $extracted[]=new RockComponent($component->getRock(),$part);
            $this->removeComponentMass($id,$part);
        }
        $layerRatio=$take/max(0.000001,$this->getTotalMass()+$take);
        $result=new self($extracted);
        $result->setCompression(0.0);
		$result->setStress($this->stress);
        $result->setFraction($this->fraction);
        $result->setWaterImpact($this->waterImpact);
        $result->setWaterContent($this->waterContent*$layerRatio);
        $this->waterContent*=(1.0-$layerRatio);
		$result->setDevelopment($this->development);
		$this->splitMovementHistoryTo($result,$layerRatio);
        return $result;
    }

	public function mergeFrom(self $other): void{
		$a=$this->getTotalMass();
		$b=$other->getTotalMass();
		$total=$a+$b;
		if($total<=0.0)return;

		$this->mergeMovementHistory($other);

		$this->development=($this->development*$a+$other->development*$b)/$total;
		$this->compression=max($this->compression,$other->compression);
		$this->fraction=($this->fraction*$a+$other->fraction*$b)/$total;
		$this->waterImpact=($this->waterImpact*$a+$other->waterImpact*$b)/$total;
		$this->stress=($this->stress*$a+$other->stress*$b)/$total;
		$this->waterContent=min($total,$this->waterContent+$other->waterContent);

		foreach($other->components as $component){
			$this->addComponent($component->getRock(),$component->getMass());
		}
	}

    public function hasSameComposition(self $other): bool{
        $a=$this->getTotalMass();
        $b=$other->getTotalMass();
        if($a<=0.0 || $b<=0.0)return false;
        $ids=array_unique(array_merge(array_keys($this->components),array_keys($other->components)));
        foreach($ids as $id){
            if(abs($this->getComponentShare($id)-$other->getComponentShare($id))>0.001){
                return false;
            }
        }
        return true;
    }
	
	// Работа с историе в слое
	public function recordMovementDirection(int $step,int $cycle,int $direction): void{
		if($step<0 || $cycle<0 || $direction<1 || $direction>8)return;
		$key=$step.":".$cycle;
		$weight=max(0.000001,$this->getTotalMass());
		foreach($this->movementHistory as &$entry){
			if($entry[0]===$step && $entry[1]===$cycle){
				$oldWeight=$this->movementHistoryWeights[$key]??1.0;
				$entry[2]=$this->averageDirection($entry[2],$oldWeight,(float)$direction,$weight);
				$this->movementHistoryWeights[$key]=$oldWeight+$weight;
				unset($entry);
				return;
			}
		}
		unset($entry);
		$this->movementHistory[]=[$step,$cycle,(float)$direction];
		$this->movementHistoryWeights[$key]=$weight;
		$this->sortMovementHistory();
	}

	public function getMovementHistory(): array{return $this->movementHistory;}
	public function getMovementHistoryWeights(): array{return $this->movementHistoryWeights;}

	public function setMovementHistory(array|string $history,array $weights=[]): void{
		$this->movementHistory=[];
		$this->movementHistoryWeights=[];
		// Поддержка старого формата: строка направлений через запятую.
		if(is_string($history)){
			$directions=explode(",",$history);
			$history=[];
			foreach($directions as $index=>$direction){
				if(ctype_digit($direction)){
					$history[]=[$index+1,0,(float)$direction];
				}
			}
		}

		foreach($history as $entry){
			if(!is_array($entry) || count($entry)<3)continue;
			$step=(int)$entry[0];
			$cycle=(int)$entry[1];
			$direction=(float)$entry[2];
			if($step<0 || $cycle<0 || !is_finite($direction) || $direction<1.0 || $direction>=9.0)continue;
			$key=$step.":".$cycle;
			$weight=max(0.000001,(float)($weights[$key]??1.0));
			$found=false;
			foreach($this->movementHistory as &$existing){
				if($existing[0]===$step && $existing[1]===$cycle){
					$oldWeight=$this->movementHistoryWeights[$key]??1.0;
					$existing[2]=$this->averageDirection($existing[2],$oldWeight,$direction,$weight);
					$this->movementHistoryWeights[$key]=$oldWeight+$weight;
					$found=true;
					break;
				}
			}
			unset($existing);
			if(!$found){
				$this->movementHistory[]=[$step,$cycle,round($direction,1)];
				$this->movementHistoryWeights[$key]=$weight;
			}
		}
		$this->sortMovementHistory();
	}

	private function mergeMovementHistory(self $other): void{
		foreach($other->movementHistory as $entry){
			[$step,$cycle,$direction]=$entry;
			$key=$step.":".$cycle;
			$otherWeight=$other->movementHistoryWeights[$key]??1.0;
			$found=false;
			foreach($this->movementHistory as &$existing){
				if($existing[0]===$step && $existing[1]===$cycle){
					$oldWeight=$this->movementHistoryWeights[$key]??1.0;
					$existing[2]=$this->averageDirection($existing[2],$oldWeight,$direction,$otherWeight);
					$this->movementHistoryWeights[$key]=$oldWeight+$otherWeight;
					$found=true;
					break;
				}
			}
			unset($existing);
			if(!$found){
				$this->movementHistory[]=$entry;
				$this->movementHistoryWeights[$key]=$otherWeight;
			}
		}
		$this->sortMovementHistory();
	}

	private function averageDirection(float $a,float $weightA,float $b,float $weightB): float{
		$angleA=($a-1.0)*M_PI/4.0;
		$angleB=($b-1.0)*M_PI/4.0;
		$x=cos($angleA)*$weightA+cos($angleB)*$weightB;
		$y=sin($angleA)*$weightA+sin($angleB)*$weightB;
		// Противоположные направления: выбираем меньшее.
		if(abs($x)<0.000000001 && abs($y)<0.000000001){
			return round(min($a,$b),1);
		}
		$angle=atan2($y,$x);
		if($angle<0.0)$angle+=2.0*M_PI;
		$direction=round(1.0+$angle/(M_PI/4.0),1);
		// 9 эквивалентно 1.
		if($direction>=9.0)$direction=1.0;
		return $direction;
	}

	private function sortMovementHistory(): void{
		usort($this->movementHistory,static function(array $a,array $b):int{
			return ($a[1]<=>$b[1])?:($a[0]<=>$b[0]);
		});
	}

	private function splitMovementHistoryTo(self $target,float $ratio): void{
		$ratio=max(0.0,min(1.0,$ratio));
		$target->movementHistory=$this->movementHistory;
		$target->movementHistoryWeights=[];
		foreach($this->movementHistoryWeights as $key=>$weight){
			$target->movementHistoryWeights[$key]=$weight*$ratio;
			$this->movementHistoryWeights[$key]=$weight*(1.0-$ratio);
		}
	}

	private function copyMovementHistoryTo(self $target): void{
		$target->movementHistory=$this->movementHistory;
		$target->movementHistoryWeights=$this->movementHistoryWeights;
	}

    public function getCompression(): float{return $this->compression;}
    public function setCompression(float $v): void{$this->compression=max(0.0,$v);}
    public function addCompression(float $v): void{$this->setCompression($this->compression+$v);}
    public function getStress(): float{return $this->stress;}
    public function setStress(float $v): void{$this->stress=max(0.0,$v);}
    public function addStress(float $v): void{$this->stress=max(0.0,$this->stress+$v);}
    public function getFraction(): float{return $this->fraction;}
    public function setFraction(float $v): void{$this->fraction=max(0.0,min(1.0,$v));}
    public function getWaterImpact(): float{return $this->waterImpact;}
    public function setWaterImpact(float $v): void{$this->waterImpact=max(0.0,$v);}
    public function addWaterImpact(float $v): void{$this->setWaterImpact($this->waterImpact+$v);}
    public function getWaterContent(): float{return $this->waterContent;}
    public function setWaterContent(float $v): void{$this->waterContent=max(0.0,min($this->getSolidMass(),$v));}
    public function addWaterContent(float $v): void{$this->setWaterContent($this->waterContent+$v);}
	public function getDevelopment(): float{return $this->development;}
	public function setDevelopment(float $value): void{$this->development=max(0.0,$value);}
	public function addDevelopment(float $value): void{$this->setDevelopment($this->development+$value);}
	public function isOrganic(): bool{return $this->hasComponent("SOLORGANIC") || $this->hasComponent("LIQORGANIC");}
	public function isDeadOrganic(): bool{return $this->hasComponent("DEADSOLORGANIC") || $this->hasComponent("DEADLIQORGANIC");}
}