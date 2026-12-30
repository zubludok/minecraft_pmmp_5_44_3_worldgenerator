<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Mass;

use WorldGenerator\Generator\Geology\RockLayer;
use WorldGenerator\Generator\Geology\RockRegistry;
use WorldGenerator\Generator\Geology\RockType;
use WorldGenerator\Generator\Geology\FormationState;
use WorldGenerator\Generator\Formation\FormationEvent;
use WorldGenerator\Generator\Movement\MovementVector;
use WorldGenerator\Generator\Structure\Structure;

final class MassCell{
	// MassCell — ячейка геологической массы. Это базовая единица геологической модели.
    private int $x;
    private int $z;

    private int $density=self::EMPTY;
    /** @var int[] */
	private array $fragmentIds=[];
    private int $originObjectId=-1;

    private RockRegistry $rockRegistry;

    /** @var RockLayer[] */
    private array $layers=[];
	/** @var array<int,array{
	 *     structure:Structure,
	 *     neighbours:array<int,array{0:int,1:int}>
	 * }> */
	private array $structures=[];
    // @var FormationEvent[]
    private array $formationHistory=[];

    public const EMPTY=0;
    public const DENSE=1;
    public const MEDIUM=2;
    public const WEAK=3;
    public const LOOSE=4;

    private FormationState $formationState;

    private ?MovementVector $previousMovement=null;
    private ?MovementVector $currentMovement=null;
	
	/** @var array<int,array{0:int,1:int,2:int}> [stage,step,direction] */
	private array $movementHistory=[];
	private int $eruptionCount=0;
	
	private bool $land=false;
	private TechnicalLayer $technicalLayer;
	
    public function __construct(
        int $x,
        int $z,
        RockRegistry $rockRegistry
    ){
        $this->x=$x;
        $this->z=$z;
        $this->rockRegistry=$rockRegistry;
        $this->formationState=new FormationState();
		$this->technicalLayer=new TechnicalLayer();
    }
	
    public function getX(): int{return $this->x;}
    public function getZ(): int{return $this->z;}
    public function getDensity(): int{return $this->density;}
    public function setDensity(int $density): void{$this->density=$density;}
    public function getFragmentId(): int{return $this->fragmentIds[0]??-1;}
    public function setFragmentId(int $fragmentId): void{$this->fragmentIds=$fragmentId>=0?[$fragmentId]:[];}
    public function getFragmentIds(): array{return $this->fragmentIds;}
    public function setFragmentIds(array $fragmentIds): void{
		$this->fragmentIds=array_values(array_unique(array_filter(
			array_map("intval",$fragmentIds),
			static fn(int $id):bool=>$id>=0
		)));
	}
	public function addFragmentId(int $fragmentId): void{
		if($fragmentId<0 || in_array($fragmentId,$this->fragmentIds,true))return;
		$this->fragmentIds[]=$fragmentId;
	}

	public function removeFragmentId(int $fragmentId): void{
		$this->fragmentIds=array_values(array_filter(
			$this->fragmentIds,
			static fn(int $id):bool=>$id!==$fragmentId
		));
	}
    public function getOriginObjectId(): int{return $this->originObjectId;}
    public function setOriginObjectId(int $objectId): void{$this->originObjectId=$objectId;}
    public function getRockRegistry(): RockRegistry{return $this->rockRegistry;}
    public function getRock(string $id): ?RockType{return $this->rockRegistry->get($id);}
    public function getEmptyRock(): ?RockType{return $this->rockRegistry->get("EMPTY");}
    public function getWaterRock(): ?RockType{return $this->rockRegistry->get("WATER");}

    /* Добавляет физический слой без дополнительной логики.
     * Используется для первоначальной генерации и специальных
     * операций, где порядок слоёв задаётся вызывающим кодом. */
    public function addLayer(RockLayer $layer): void{$this->layers[]=$layer;}
	
	/**
	 * Используется: IslandSimulation::stepFragment().
	 * Задача: извлечь заданный объём твёрдого материала,
	 * пропорционально разделив его объёмные характеристики.
	 *
	 * @return RockLayer[]
	 */
	public function extractSolidMass(float $amount): array{
		$amount=max(0.0,$amount);
		$extracted=[];
		foreach($this->layers as $layer){
			if($amount<=0.0)break;
			$part=$layer->extractSolidMass($amount);
			if($part===null)continue;
			$taken=$part->getTotalMass();
			if($taken<=0.0)continue;
			$extracted[]=$part;
			$amount-=$taken;
		}
		$this->removeEmptyLayers();
		$this->updateDensity();
		return $extracted;
	}
	
	public function extractWater(): array{
		$water=[];
		foreach($this->layers as $layer){
			$part=$layer->extractWaterMass();
			if($part!==null && $part->getTotalMass()>0.0){
				$water[]=$part;
			}
		}
		$this->removeEmptyLayers();
		$this->updateDensity();
		return $water;
	}
	
	/**
	 * Используется: IslandSimulation::stepFragment().
	 * Задача: принять перенесённую твёрдую массу,
	 * объединяя только соседние слои одинаковой породы.
	 *
	 * @param RockLayer[] $layers
	 */
	public function addSolidMass(array $layers): void{
		foreach($layers as $layer){
			if(!$layer instanceof RockLayer || $layer->getSolidMass()<=0.0){
				continue;
			}
			$topIndex=count($this->layers)-1;
			$top=$topIndex>=0?$this->layers[$topIndex]:null;
			if($top instanceof RockLayer && $top->hasSameComposition($layer) && !$top->isWater() && !$top->isEmpty()){
				$top->mergeFrom($layer);
			}else{
				$this->layers[]=$layer->copy();
			}
		}
		$this->updateDensity();
	}

    /* Добавляет воду как отдельный слой.
     * Фактическое поведение воды при контакте с породой
     * будет выполняться WaterSimulation.
     * @param RockLayer[] $water */
	public function addWater(array $water): void{
		foreach($water as $layer){
			if(!$layer instanceof RockLayer || $layer->getWaterMass()<=0.0){
				continue;
			}
			$this->layers[]=$layer->copy();
		}
		$this->updateDensity();
	}

    // Возвращает общее количество материи, включая воду, но без EMPTY.
	public function getMaterialAmount(): float{
		$amount=0.0;
		foreach($this->layers as $layer){
			$amount+=$layer->getTotalMass()-$layer->getEmptyMass();
		}
		return $amount;
	}
	
	// Высота клетки с учётом плотности каждого материала.
	public function getHeight(bool $includeWater=true): int{
		$height=0.0;
		foreach($this->layers as $layer){
			foreach($layer->getComponents() as $component){
				$rock=$component->getRock();
				$id=$rock->getId();
				if($id==="EMPTY" || (!$includeWater && $id==="WATER")){
					continue;
				}
				$density=$rock->getDensity();
				$amount=$component->getMass();
				if($density<=0.0 || $amount<=0.0){
					continue;
				}
				$height+=$amount/$density;
			}
		}

		return (int)ceil(round($height,2));
	}

    // Удаляет слои с нулевым количеством.
	public function removeEmptyLayers(): void{
		$this->layers=array_values(array_filter(
			$this->layers,
			static fn(RockLayer $layer):bool=>$layer->getTotalMass()>0.000001
		));
	}

    // @return RockLayer[]
    public function getLayers(): array{return $this->layers;}
	// Добавляет структуру в клетку.
	// Добавляет структуру в клетку.
	public function addStructure(Structure $structure): void{
		$id=$structure->getId();
		if(isset($this->structures[$id])){
			return;
		}
		$this->structures[$id]=["structure"=>$structure,"neighbours"=>[],];
	}

	/* Добавляет относительную связь клетки этой структуры с соседней клеткой той же структуры.
	 * @param array{0:int,1:int} $offset */
	public function addStructureNeighbour(int $structureId,array $offset): void{
		if(!isset($this->structures[$structureId])){
			return;
		}
		foreach($this->structures[$structureId]["neighbours"] as $existing){
			if($existing[0]===$offset[0] && $existing[1]===$offset[1]){
				return;
			}
		}
		$this->structures[$structureId]["neighbours"][]=[$offset[0],$offset[1],];
	}

	// @return array<int,array{0:int,1:int}>
	public function getStructureNeighbours(int $structureId): array{return $this->structures[$structureId]["neighbours"] ?? [];}

	// Удаляет структуру из клетки.
	public function removeStructure(int $structureId): void{unset($this->structures[$structureId]);}

	// Проверяет наличие структуры.
	public function hasStructure(int $structureId): bool{return isset($this->structures[$structureId]);}

	// Проверяет наличие структуры указанного типа.
	public function hasStructureType(string $type): bool{
		foreach($this->structures as $data){
			if($data["structure"]->getType()===$type){
				return true;
			}
		}
		return false;
	}

	// @return Structure[]
	public function getStructures(): array{
		$result=[];
		foreach($this->structures as $data){
			$result[]=$data["structure"];
		}
		return $result;
	}

	// @param Structure[] $structures
	public function setStructures(array $structures): void{
		$this->structures=[];
		foreach($structures as $structure){
			$this->structures[$structure->getId()]=["structure"=>$structure,"neighbours"=>[],];
		}
	}

	public function clearStructures(): void{$this->structures=[];}
	
	// Переносит структуры вместе с их локальными связями.
	public function transferStructuresTo(MassCell $target): void{
		if($this===$target){
			return;
		}
		foreach($this->structures as $id=>$data){
			$target->structures[$id]=$data;
		}
		$this->structures=[];
	}

    // Возвращает общий вес всех слоёв.
    public function getWeight(): float{
        $weight=0.0;
        foreach($this->layers as $layer){
            $weight+=$layer->getWeight();
        }
        return $weight;
    }

    //Проверяет наличие материала в клетке.
	public function hasMaterial(string $rockId): bool{
		foreach($this->layers as $layer){
			if($layer->hasComponent($rockId))return true;
		}
		return false;
	}

    public function isEmpty(): bool{return $this->density===self::EMPTY;}
    public function getFormationState(): FormationState{return $this->formationState;}
    // Сохраняет последнее изменение формирования клетки.
    public function addFormationEvent(FormationEvent $event): void{$this->formationHistory=[$event];}
    // @return FormationEvent[]
    public function getFormationHistory(): array{return $this->formationHistory;}
    public function getFormationEventCount(): int{return count($this->formationHistory);}
    
	//Записывает последнее изменение направления воздействия.
    public function recordMovement(MovementVector $movement): void{
        $this->previousMovement=$this->currentMovement;
        $this->currentMovement=new MovementVector($movement->getX(),$movement->getZ());
    }
	
	public function recordForceMovement(int $stage,int $step,MovementVector $movement): void{
		$direction=match($movement->getX().":".$movement->getZ()){
			"-1:-1"=>1,
			"0:-1"=>2,
			"1:-1"=>3,
			"1:0"=>4,
			"1:1"=>5,
			"0:1"=>6,
			"-1:1"=>7,
			"-1:0"=>8,
			default=>0
		};
		if($direction===0)return;
		$this->movementHistory[]=[$stage,$step,$direction];
	}
	public function getMovementHistory(): array{return $this->movementHistory;}

    public function getPreviousMovement(): ?MovementVector{return $this->previousMovement;}
    public function getCurrentMovement(): ?MovementVector{return $this->currentMovement;}
    public function setPosition(int $x,int $z): void{$this->x=$x;$this->z=$z;}

	private function updateDensity(): void{
		$hasSolid=false;
		$hasWater=false;
		$hasOrganic=false;
		foreach($this->layers as $layer){
			if($layer->getSolidMass()>0.0)$hasSolid=true;
			if($layer->getWaterMass()>0.0)$hasWater=true;
			if($layer->hasComponent("LIQORGANIC") || $layer->hasComponent("SOLORGANIC")){
				$hasOrganic=true;
			}
		}
		if($hasSolid || $hasWater || $hasOrganic){
			if($this->density===self::EMPTY)$this->density=self::LOOSE;
		}else{
			$this->density=self::EMPTY;
		}
	}
	
	// @param RockLayer[] $layers
	public function setLayers(array $layers): void{
		$this->layers=array_values($layers);
		$this->removeEmptyLayers();
		$this->updateDensity();
	}
	
	public function isLand(): bool{return $this->land;}
	public function setLand(bool $land): void{$this->land=$land;}
	
	// @param FormationEvent[] $events
	public function setFormationHistory(array $events): void{$this->formationHistory=$events;}
	
	// Извлекает органику отдельно от обычной твёрдой массы.
	public function extractOrganicLayers(): array{
		$organic=[];
		foreach($this->layers as $layer){
			if($layer->getDevelopment()>10.0)continue;
			foreach(["LIQORGANIC","SOLORGANIC"] as $id){
				$mass=$layer->getComponentMass($id);
				if($mass<=0.0)continue;
				$part=$layer->extractComponentMass($id,$mass);
				if($part!==null)$organic[]=$part;
			}
		}
		$this->removeEmptyLayers();
		$this->updateDensity();
		return $organic;
	}

	// Принимает перенесённые органические слои отдельно.
	public function addOrganicLayers(array $layers): void{
		foreach($layers as $layer){
			if(!$layer instanceof RockLayer)continue;
			if(!$layer->hasComponent("LIQORGANIC") && !$layer->hasComponent("SOLORGANIC")){
				continue;
			}
			$this->layers[]=$layer->copy();
		}
		$this->updateDensity();
	}
	
	// Для технического слоя
	public function getTechnicalLayer(): TechnicalLayer{return $this->technicalLayer;}
	public function setTechnicalLayer(TechnicalLayer $layer): void{$this->technicalLayer=$layer;}

	// Извлекает технический слой для переноса.
	public function extractTechnicalLayer(): TechnicalLayer{
		$layer=$this->technicalLayer;
		$this->technicalLayer=new TechnicalLayer();
		return $layer;
	}

	// Принимает технический слой.
	public function addTechnicalLayer(TechnicalLayer $layer): void{$this->technicalLayer->addLayer($layer);}
	
	public function getSolidMass(): float{
		$total=0.0;
		foreach($this->layers as $layer){
			$total+=$layer->getSolidMass();
		}
		return $total;
	}

/*	Извлекает твёрдые компоненты целыми слоями.
	Последний слой забирается полностью, даже если
	его масса превышает оставшийся запрошенный объём.
	@return RockLayer[] */
	public function extractSolidMassRoundedUp(float $amount): array{
		$amount=max(0.0,$amount);
		$extracted=[];
		$taken=0.0;
		foreach($this->layers as $layer){
			if($taken>=$amount)break;
			$solidMass=$layer->getSolidMass();
			if($solidMass<=0.0)continue;
			$part=$layer->extractSolidMass($solidMass);
			if($part===null)continue;
			$partMass=$part->getSolidMass();
			if($partMass<=0.0)continue;
			$extracted[]=$part;
			$taken+=$partMass;
		}
		$this->removeEmptyLayers();
		$this->updateDensity();
		return $extracted;
	}
	
	// Восстановление истории
	public function setMovementHistory(array $history): void{
		$this->movementHistory=[];
		foreach($history as $entry){
			if(!is_array($entry) || count($entry)<3){
				continue;
			}
			$stage=(int)$entry[0];
			$step=(int)$entry[1];
			$direction=(int)$entry[2];
			if(!in_array($stage,[1,2],true)
				|| $step<0
				|| $direction<1
				|| $direction>8){
				continue;
			}
			$this->movementHistory[]=[$stage,$step,$direction];
		}
	}
	
	// Счётчики вулканической активности
	public function getEruptionCount(): int{return $this->eruptionCount;}
	public function setEruptionCount(int $count): void{$this->eruptionCount=max(0,$count);}
	public function incrementEruptionCount(): void{++$this->eruptionCount;}
}