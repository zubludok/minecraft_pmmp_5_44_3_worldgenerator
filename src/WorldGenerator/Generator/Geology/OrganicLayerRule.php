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

    public function __construct(RockRegistry $rockRegistry){$this->rockRegistry=$rockRegistry;}
    public function isSpawningDisabled(): bool{return $this->spawningDisabled;}

    public function advance(MassMap $map,int $phase): void{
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
                // Наземная органика, попавшая в воду, опускается на дно.
                if($waterSector){
                    $layers=$this->sinkSoilOrganic($layers);
                }
                foreach($layers as $index=>$layer){
                    $this->processOrganicLayer(
                        $layers,
                        $index,
                        $waterSector,
                        $growthStep
                    );
                }
                $layers=array_values(array_filter($layers,static fn(RockLayer $layer):bool=>$layer->getTotalMass()>self::EPSILON));
                $cell->setLayers($layers);
            }
        }

        // Спавн прекращается сразу, как только любой живой слой достиг 10.
        if(!$this->spawningDisabled){
            $this->spawningDisabled=$this->hasDevelopedOrganic($map);
        }

        if($this->spawningDisabled)return;

        // Затем создаём новую органику в разрешённых климатом секторах.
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

    private function processOrganicLayer(
        array &$layers,
        int $index,
        bool $waterSector,
        float $growthStep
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
                        continue;
                    }
                }else{
                    $hasWater=$this->isWaterLayer($above) || $this->isWaterLayer($below);
                    if(!$hasWater){
                        $this->replaceOrganic($layer,$id,"DEADLIQORGANIC");
                        continue;
                    }
                }
            }
            // Наземная органика в водном секторе не развивается.
            if($id==="SOLORGANIC" && $waterSector)continue;
            // Водная органика на сухой поверхности не развивается.
            if($id==="LIQORGANIC" && !$waterSector){$isSurface=$this->isSurfaceLayer($layers,$index);if($isSurface)continue;}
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
        // Любая органика на поверхности блокирует спавн,
        // кроме неподходящего для данного типа сектора вида.
        if($this->hasAnyOrganic($top)){
            if($waterSector && $top->hasComponent("SOLORGANIC")){
                // SOLORGANIC на поверхности воды не блокирует спавн.
            }elseif(!$waterSector && $top->hasComponent("LIQORGANIC")){
                // LIQORGANIC на поверхности суши не блокирует спавн.
            }else{
                return true;
            }
        }
        // SOLORGANIC под поверхностью воды считается присутствующей.
        if($waterSector){
            for($i=0;$i<$topIndex;$i++){
                if($layers[$i]->hasComponent("SOLORGANIC"))return true;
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
}