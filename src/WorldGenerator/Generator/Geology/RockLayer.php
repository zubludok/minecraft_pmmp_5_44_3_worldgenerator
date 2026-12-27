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
		$this->copyMovementHistoryTo($result);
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
		$this->copyMovementHistoryTo($result);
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
		$this->copyMovementHistoryTo($result);
        return $result;
    }

    public function mergeFrom(self $other): void{
        $a=$this->getTotalMass();
        $b=$other->getTotalMass();
        $total=$a+$b;
		$this->development=($this->development*$a+$other->development*$b)/$total;
        if($total<=0.0)return;
        $this->compression=max($this->compression,$other->compression); // Для усреднения $this->compression=($this->compression*$a+$other->compression*$b)/$total;
        $this->fraction=($this->fraction*$a+$other->fraction*$b)/$total;
        $this->waterImpact=($this->waterImpact*$a+$other->waterImpact*$b)/$total;
        $this->stress=($this->stress*$a+$other->stress*$b)/$total;
        $this->waterContent=min($total,$this->waterContent+$other->waterContent);
		if($other->movementHistory!==""){
			if($this->movementHistory!=="")$this->movementHistory.=",";
			$this->movementHistory.=$other->movementHistory;
		}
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
	
	public function recordMovementDirection(int $direction): void{
		if($direction<1 || $direction>8)return;
		$this->movementHistory.=$this->movementHistory!==""?",":"";
		$this->movementHistory.=(string)$direction;
	}

	public function getMovementHistory(): string{
		return $this->movementHistory;
	}

	public function setMovementHistory(string $history): void{
		$directions=array_filter(
			explode(",",$history),
			static fn(string $value):bool=>ctype_digit($value) && (int)$value>=1 && (int)$value<=8
		);
		$this->movementHistory=implode(",", $directions);
	}
	
	private function copyMovementHistoryTo(self $target): void{
		$target->movementHistory=$this->movementHistory;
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