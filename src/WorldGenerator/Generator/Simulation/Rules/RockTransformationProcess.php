<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation\Rules;

use WorldGenerator\Generator\Mass\MassCell;

interface RockTransformationProcess{
/* 	Используется: через RockTransformationRule. Интерфейс для всех процессов.
	Задача: задаёт общий интерфейс геологического процесса. */
    /**
     * Применяет физический процесс к содержимому ячейки.
     *
     * @return bool Было ли произведено изменение.
     */
    public function apply(MassCell $cell): bool;
}