<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis;

use pocketmine\world\ChunkManager;
use RuntimeException;

final class LandscapeAnalyzer{
/* 	1. Лавовое основание		Реализован
	2. Высота материалов		Реализован
	3. Виртуальная геометрия	Заглушка
	4. Соединение секторов		Заглушка
	5. Климатические карты		Загрузка реализована, назначение биомов — заглушка
	6. Флора и фауна			Заглушка
	7. Реки и течения			Заглушка, предусмотрен коэффициент извилистости
	8. История формирования		Заглушка
	9. Размещение блоков		Реализован существующий механизм RockBlockMapper
	10. Заполнение водой		Реализовано
	11. Климатические изменения	Заглушка 
	
	Сейчас есть виртуальная карта, содержащая:
	- сектора с координатами, стрессом, деформацией и принадлежностью к острову;
	- соседние сектора;
	- геологические пласты с компонентами и физическими характеристиками;
	- дробную высоту пластов;
	- отдельные фрагменты с размерами и углами поворота;
	- пустые пласты, представленные материалом EMPTY.
	Но есть несколько важных ограничений.
	Пересечения пластов и диффузия. 
	Пока фрагменты только создаются. Реального перемещения геометрии, пересечения объёмов 
	и сравнения before-after ещё нет. Для этого нужен следующий проход, который будет 
	преобразовывать геометрию, а не только описывать её.

	Пещеры. Слои EMPTY сохраняются как виртуальная геометрия, но цепи пещер ещё не строятся. 
	Для них лучше выделить CaveNetwork, CaveNode и CaveNetworkBuilder. Они смогут анализировать 
	расположение пустот, направление разломов и близость к вертикальной ориентации.

	Высота относительно воды. Сейчас высота сектора считается от нулевой отметки. Сглаживание 
	подводного дна и формирование горных пиков ещё предстоит реализовать отдельным геометрическим 
	преобразованием.

	Важная техническая оговорка: эта версия создаёт начальное описание фрагментов, но ещё не 
	является полноценным 3D-движком. В частности, углы поворота пока не меняют реальные границы 
	объёмов, а width и depth заданы в локальных координатах сектора. Следующий шаг — перейти от 
	описания фрагментов к расчёту их реальных границ и пересечений.

	Я бы следующим реализовал именно CaveNetworkBuilder и обработку пустот: они дадут геометрии 
	возможность хранить разломы и полости как полноценные объекты, которые смогут влиять на 
	последующие этапы генерации. */

    private LandscapeAnalysisContext $context;

    /** @var list<LandscapePass> */
    private array $passes=[];

    public function __construct(
        string $jsonPath,
        int $worldHeight
    ){
        if(!is_file($jsonPath)){
            throw new RuntimeException(
                "Formation file not found: ".$jsonPath
            );
        }

        $contents=file_get_contents($jsonPath);

        if($contents===false){
            throw new RuntimeException(
                "Cannot read formation file: ".$jsonPath
            );
        }

        try{
            $formation=json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        }catch(\JsonException $e){
            throw new RuntimeException(
                "Invalid formation JSON: ".$e->getMessage(),
                0,
                $e
            );
        }

        if(!is_array($formation)){
            throw new RuntimeException("Invalid formation structure");
        }

        $this->context=new LandscapeAnalysisContext(
            $formation,
            $worldHeight
        );

        $climateDirectory=dirname($jsonPath)
            .DIRECTORY_SEPARATOR."climate";

        $climateMaps=(new ClimateMapLoader())->load(
            $climateDirectory,
            $this->context->getSizeX(),
            $this->context->getSizeZ()
        );

        $this->context->setClimateMaps($climateMaps);

        $this->registerPasses();
        $this->runAnalysis();
    }

    private function registerPasses(): void{
        $blockMapper=new RockBlockMapper();

        $this->passes=[
            new LavaFoundationPass(),
            new MaterialHeightPass(),
            new VirtualGeometryPass(),
            new SectorConnectionPass(),
            new BiomeAssignmentPass(),
            new FloraFaunaPass(),
            new HydrologyPass(),
            new FormationHistoryPass(),
            new BlockPlacementPass($blockMapper),
            new WaterFillingPass(),
            new ClimateChangePass()
        ];
    }

    private function runAnalysis(): void{
        foreach($this->passes as $pass){
            try{
                $pass->analyze($this->context);
            }catch(\Throwable $e){
                throw new RuntimeException(
                    "Landscape analysis failed at pass ".
                    $pass->getName().": ".$e->getMessage(),
                    0,
                    $e
                );
            }
        }
    }

    public function getSizeX(): int{
        return $this->context->getBlockSizeX();
    }

    public function getSizeZ(): int{
        return $this->context->getBlockSizeZ();
    }

    public function getContext(): LandscapeAnalysisContext{
        return $this->context;
    }

    public function getPassNames(): array{
        return array_map(
            static fn(LandscapePass $pass): string=>$pass->getName(),
            $this->passes
        );
    }

    public function generateChunk(
        ChunkManager $world,
        int $chunkX,
        int $chunkZ
    ): void{
        foreach($this->passes as $pass){
            try{
                $pass->generateChunk(
                    $this->context,
                    $world,
                    $chunkX,
                    $chunkZ
                );
            }catch(\Throwable $e){
                throw new RuntimeException(
                    "Chunk generation failed at pass ".
                    $pass->getName().": ".$e->getMessage(),
                    0,
                    $e
                );
            }
        }
    }
}