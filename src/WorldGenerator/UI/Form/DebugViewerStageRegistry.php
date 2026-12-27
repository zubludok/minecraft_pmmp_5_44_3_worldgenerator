<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use WorldGenerator\Generator\Simulation\SimulationState;

final class DebugViewerStageRegistry{

    public const MODE_HEIGHT = "height";
    public const MODE_TERRAIN = "terrain_objects";
    public const MODE_ISLANDS = "islands";
    public const MODE_WIND = "wind";
    public const MODE_DIRECTION = "direction";
    public const MODE_TEMPERATURE = "temperature";
    public const MODE_HUMIDITY = "humidity";
    public const MODE_PHENOMENA = "phenomena";

/*	Конфигурация легенды для каждого режима отображения.
    У каждого режима есть описание и две примерные текстуры.
    Текстуры можно менять независимо для каждого режима.
    @return array{
		description: string,
		buttons: list<array{text: string, texture: string}>
	} */
    public static function getLegendConfig(string $mode,callable $translate): array{
        return match($mode){
			self::MODE_HEIGHT => [
			"description" => $translate("menu.debugviewer.legend.height"),
			"buttons" => [
					["text" => "❏10", "texture" => "textures/map/h0"],
					["text" => "❏10", "texture" => "textures/map/h1"],
					["text" => "❏10", "texture" => "textures/map/h2"],
					["text" => "❏10", "texture" => "textures/map/h3"],
					["text" => "❏10", "texture" => "textures/map/h4"],
					["text" => "❏10", "texture" => "textures/map/h5"],
					["text" => "❏10", "texture" => "textures/map/h6"],
					["text" => "❏10", "texture" => "textures/map/h7"],
					["text" => "❏10", "texture" => "textures/map/h8"],
					["text" => "❏10", "texture" => "textures/map/h9"],
					["text" => "❏10", "texture" => "textures/map/h10"],
					["text" => "❏10", "texture" => "textures/map/h11"],
					["text" => "❏10", "texture" => "textures/map/h12"],
					["text" => "❏10", "texture" => "textures/map/h13"],
					["text" => "❏10", "texture" => "textures/map/h14"],
					["text" => "❏10", "texture" => "textures/map/h15"],
					["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_TERRAIN => [
				"description" => $translate("menu.debugviewer.legend.terrain"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/l"],
                    ["text" => "❏10", "texture" => "textures/map/w"],
                    ["text" => "❏10", "texture" => "textures/map/bas"],
                    ["text" => "❏10", "texture" => "textures/map/cap"],
                    ["text" => "❏10", "texture" => "textures/map/mou"],
                    ["text" => "❏10", "texture" => "textures/map/vshw"],
                    ["text" => "❏10", "texture" => "textures/map/vshl"],
                    ["text" => "❏10", "texture" => "textures/map/vstw"],
                    ["text" => "❏10", "texture" => "textures/map/vstl"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_ISLANDS => [
				"description" => $translate("menu.debugviewer.legend.islands"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/li1"],
                    ["text" => "❏10", "texture" => "textures/map/wi1"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_WIND => [
				"description" => $translate("menu.debugviewer.legend.wind"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/lw0"],
                    ["text" => "❏10", "texture" => "textures/map/lw1"],
                    ["text" => "❏10", "texture" => "textures/map/lw2"],
                    ["text" => "❏10", "texture" => "textures/map/lw3"],
                    ["text" => "❏10", "texture" => "textures/map/lw4"],
                    ["text" => "❏10", "texture" => "textures/map/lw5"],
                    ["text" => "❏10", "texture" => "textures/map/lw6"],
                    ["text" => "❏10", "texture" => "textures/map/lw7"],
                    ["text" => "❏10", "texture" => "textures/map/lw8"],
                    ["text" => "❏10", "texture" => "textures/map/lw9"],
                    ["text" => "❏10", "texture" => "textures/map/lwf"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_DIRECTION => [
				"description" => $translate("menu.debugviewer.legend.direction"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/lwd0"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_TEMPERATURE => [
				"description" => $translate("menu.debugviewer.legend.temperature"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/lt34"],
                    ["text" => "❏10", "texture" => "textures/map/lt29"],
                    ["text" => "❏10", "texture" => "textures/map/lt24"],
                    ["text" => "❏10", "texture" => "textures/map/lt19"],
                    ["text" => "❏10", "texture" => "textures/map/lt14"],
                    ["text" => "❏10", "texture" => "textures/map/lt9"],
                    ["text" => "❏10", "texture" => "textures/map/lt4"],
                    ["text" => "❏10", "texture" => "textures/map/lt2"],
                    ["text" => "❏10", "texture" => "textures/map/lt0"],
                    ["text" => "❏10", "texture" => "textures/map/lt-2"],
                    ["text" => "❏10", "texture" => "textures/map/lt-5"],
                    ["text" => "❏10", "texture" => "textures/map/lt-10"],
                    ["text" => "❏10", "texture" => "textures/map/lt-15"],
                    ["text" => "❏10", "texture" => "textures/map/lt-20"],
                    ["text" => "❏10", "texture" => "textures/map/lt-25"],
                    ["text" => "❏10", "texture" => "textures/map/lt-30"],
                    ["text" => "❏10", "texture" => "textures/map/lt-35"],
                ],
            ],

            self::MODE_HUMIDITY => [
				"description" => $translate("menu.debugviewer.legend.humidity"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/lh0"],
                    ["text" => "❏10", "texture" => "textures/map/lh1"],
                    ["text" => "❏10", "texture" => "textures/map/lh2"],
                    ["text" => "❏10", "texture" => "textures/map/lh3"],
                    ["text" => "❏10", "texture" => "textures/map/lh4"],
                    ["text" => "❏10", "texture" => "textures/map/lh5"],
                    ["text" => "❏10", "texture" => "textures/map/lh6"],
                    ["text" => "❏10", "texture" => "textures/map/lh7"],
                    ["text" => "❏10", "texture" => "textures/map/lh8"],
                    ["text" => "❏10", "texture" => "textures/map/lh9"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            self::MODE_PHENOMENA => [
				"description" => $translate("menu.debugviewer.legend.phenomena"),
				"buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/lpf"],
                    ["text" => "❏10", "texture" => "textures/map/lps"],
                    ["text" => "❏10", "texture" => "textures/map/lpss"],
                    ["text" => "❏10", "texture" => "textures/map/lpst"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],

            default => [
                "description" => $translate("menu.debugviewer.legend.default"),
                "buttons" => [
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                    ["text" => "❏10", "texture" => "textures/map/fon"],
                ],
            ],
        };
    }
}