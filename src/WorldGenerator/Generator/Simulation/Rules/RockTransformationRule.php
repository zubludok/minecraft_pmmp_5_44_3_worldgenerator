<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Mass\MassCell;

final class RockTransformationRule{
/* 	Используется: нет. Это диспетчер.
	Задача: создаёт диспетчер и регистрирует переданные процессы. */
	/*	├── RockTransformationRule       ← дирижёр
		│
		├── FractureRule                 ← разрушение твёрдого материала
		├── MaterialSeparationRule       ← разделение рыхлого/фрагментированного материала
		├── CompactionRule               ← уплотнение
		├── MixingRule                   ← смешивание материалов
		├── CementationRule              ← скрепление / образование более связного материала
		├── WaterRule                    ← воздействие воды
		├── LayeringRule                 ← порядок и формирование слоёв
		└── CellFinalizationRule         ← приведение MassCell в валидное состояние */
    // @var RockTransformationProcess[]
    private array $processes = [];

    // @param RockTransformationProcess[] $processes
    public function __construct(array $processes = []){
        foreach($processes as $process){
            $this->addProcess($process);
        }
    }
	
/* 	Используется: нет.
	Задача: добавляет геологический процесс в диспетчер. */
    public function addProcess(RockTransformationProcess $process): void{$this->processes[] = $process;}
	
/* 	Используется: нет.
	Задача: последовательно запускает зарегистрированные процессы для клетки. */
	public function apply(MassCell $cell): bool{
        $changed = false;
        foreach($this->processes as $process){
            if($process->apply($cell)){
                $changed = true;
            }
        }
        return $changed;
    }
}