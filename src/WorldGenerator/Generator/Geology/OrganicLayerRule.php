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

    public function __construct(RockRegistry $rockRegistry){
        $this->rockRegistry=$rockRegistry;
    }

    // Первоначальное покрытие всей карты.
    public function seed(MassMap $map): void{
        for($x=0;$x<$map->getSizeX();$x++){
            for($z=0;$z<$map->getSizeZ();$z++){
                $cell=$map->get($x,$z);
                if($cell===null)continue;
                $layers=$cell->getLayers();
                $top=$layers[count($layers)-1]??null;
                if($top instanceof RockLayer && $this->isOrganicLayer($top))continue;
                $id=$this->getOrganicIdAt($layers,count($layers));
                $cell->addLayer(RockLayer::single($this->rockRegistry->get($id),1.0));
            }
        }
    }

    // Обработка одного завершённого климатического хода.
    // 0 — нейтральная, 1 — холодная, 2 — нейтральная, 3 — горячая.
    public function advance(MassMap $map,int $phase): void{
        for($x=0;$x<$map->getSizeX();$x++){
            for($z=0;$z<$map->getSizeZ();$z++){
                $cell=$map->get($x,$z);
                if($cell===null)continue;
                $layers=$cell->getLayers();
                if($layers===[])continue;
                // Органика опускается максимум на один слой.
                for($i=count($layers)-1;$i>0;$i--){
                    if(!$this->isOrganicLayer($layers[$i]))continue;
                    if($this->isOrganicLayer($layers[$i-1]))continue;
                    [$layers[$i-1],$layers[$i]]=[$layers[$i],$layers[$i-1]];
                }
                // Контактные реакции.
                foreach($layers as $index=>$layer){
                    if(!$this->isOrganicLayer($layer))continue;
                    $mass=$layer->getComponentMass("LIQORGANIC")
                        +$layer->getComponentMass("SOLORGANIC");
                    if($mass<=0.0)continue;
					// Сохраняем исходный тип органики.
					// LIQORGANIC остаётся LIQORGANIC, SOLORGANIC остаётся SOLORGANIC.
					$organicId=$layer->getComponentMass("LIQORGANIC")>0.0 ? "LIQORGANIC" : "SOLORGANIC";
					$change=0.0;
					// Слой снизу.
					// Проверяем условие роста по типу органики.
					$above=$layers[$index+1]??null;
					$canGrow=match($organicId){
						"SOLORGANIC"=>$above===null || $above->isEmpty(),
						"LIQORGANIC"=>$above!==null && $above->getWaterMass()>0.0,
						default=>false
					};
					$change=0.0;
					if($canGrow){
						// Слой снизу.
						if($index>0){
							$below=$layers[$index-1];
							if($below->getWaterMass()>0.0)$change+=1.0;
							if($this->hasVolcanicRock($below))$change+=1.0;
						}
						// Слой сверху.
						if($above!==null){
							if($above->getWaterMass()>0.0)$change+=1.0;
							if($this->hasVolcanicRock($above))$change-=1.0;
						}
					}
					if($change>0.0){
						$layer->addComponent($this->rockRegistry->get($organicId),$change);
					}elseif($change<0.0){
						$layer->removeComponentMass($organicId,abs($change));
					}
                }
                // Удаляем опустевшие слои.
                $layers=array_values(array_filter(
                    $layers,
                    static fn(RockLayer $layer):bool=>$layer->getTotalMass()>0.000001
                ));
                // Климатическое восполнение поверхности.
                if($this->shouldSpawn($z,$map->getSizeZ(),$phase)){
                    $top=$layers[count($layers)-1]??null;
                    if(!$top instanceof RockLayer || !$this->isOrganicLayer($top)){
                        $id=$this->getOrganicIdAt($layers,count($layers));
                        $layers[]=RockLayer::single($this->rockRegistry->get($id),1.0);
                    }
                }
                $cell->setLayers($layers);
            }
        }
    }

    private function isOrganicLayer(RockLayer $layer): bool{
        return $layer->hasComponent("LIQORGANIC") || $layer->hasComponent("SOLORGANIC");
    }

    // Определяет тип органики относительно воды.
    private function getOrganicIdAt(array $layers,int $index): string{
        foreach($layers as $i=>$layer){
            if($layer->getWaterMass()<=0.0)continue;
            // Органика находится на уровне воды, ниже неё
            // или непосредственно над водным слоем.
            if($i>=$index || $i===$index-1){
                return "LIQORGANIC";
            }
        }
        return "SOLORGANIC";
    }

    private function hasVolcanicRock(RockLayer $layer): bool{
        foreach($layer->getComponents() as $component){
            if($component->getRock()->getCategory()==="VOLCANIC"){
                return true;
            }
        }
        return false;
    }

    private function shouldSpawn(int $z,int $sizeZ,int $phase): bool{
        $northEnd=intdiv($sizeZ,4);
        $southStart=$sizeZ-intdiv($sizeZ,4);
        return match($phase){
            1=>$z>=$northEnd && $z<$southStart,
            3=>$z<$northEnd || $z>=$southStart,
            default=>true
        };
    }
}