<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Geology;

final class RockRegistry{
	
	/* 	id			идентификатор материала
		category	общая группа материала
		density		плотность материала (что то вроде веса на единицу в тоннах)
		strength	сопротивление разрушению/деформации
		hardness	сопротивление механическому воздействию
		compressibility	способность уплотняться
		brittleness	склонность к хрупкому разрушению
		cohesion	способность частиц удерживаться вместе
		
		initial		может появиться при первоначальной генерации
		generated	может образоваться в процессе
		solid		твёрдый материал или нет 
		
		IGNEOUS - жаркий?
		VOLCANIC - вулканический
		SEDIMENTARY - содержащий отложения
		SEDIMENT - осадок
		METAMORPHIC - метаморфический */
		
		/** @var array<string,RockType> */
    private array $rocks=[];

    public function __construct(){ 
		//				id				category		  density	 strength   hardness compressibility brittleness cohesion initial generated solid
		// Первичные материалы	
		// Туфф
		$this->register("TUFF",			"VOLCANIC",			2.2,		0.62,		0.55,		0.35,		0.56,		0.30,	true,	true);
		$this->register("tuff_a",		"TUFF",				0.7,		0.62,		0.55,		0.36,		0.54,		0.34,	true,	true);
		$this->register("tuff_b",		"TUFF",				0.8,		0.63,		0.55,		0.37,		0.54,		0.35,	true,	true);
		$this->register("tuff_c",		"TUFF",				0.8,		0.64,		0.55,		0.36,		0.53,		0.35,	true,	true);
		$this->register("tuff_d",		"TUFF",				0.8,		0.65,		0.55,		0.35,		0.55,		0.36,	true,	true);
		$this->register("tuff_e",		"TUFF",				0.9,		0.66,		0.55,		0.34,		0.56,		0.37,	true,	true);
        
		// Базальт
        $this->register("BASALT",		"VOLCANIC",			3.1,		0.83,		0.98,		0.05,		0.64,		0.47,	true,	true);
		$this->register("basalt_a",		"BASALT",			2.6,		0.83,		0.98,		0.05,		0.65,		0.48,	true,	true);
		$this->register("basalt_b",		"BASALT",			2.8,		0.84,		0.98,		0.04,		0.67,		0.49,	true,	true);
		$this->register("basalt_c",		"BASALT",			2.9,		0.85,		0.98,		0.04,		0.63,		0.50,	true,	true);
		$this->register("basalt_d",		"BASALT",			3.1,		0.86,		0.98,		0.03,		0.62,		0.49,	true,	true);
		$this->register("basalt_e",		"BASALT",			3.3,		0.87,		0.98,		0.03,		0.61,		0.48,	true,	true);
		
		// Гранит
		$this->register("GRANIT",		"IGNEOUS",			2.7,		0.91,		0.95,		0.05,		0.87,		0.76,	true,	false);
		$this->register("granit_a",		"GRANIT",			2.6,		0.91,		0.95,		0.05,		0.87,		0.77,	true,	false);
        $this->register("granit_b",		"GRANIT",			2.6,		0.92,		0.95,		0.04,		0.87,		0.78,	true,	false);
        $this->register("granit_c",		"GRANIT",			2.6,		0.93,		0.95,		0.04,		0.88,		0.79,	true,	false);
        $this->register("granit_d",		"GRANIT",			2.7,		0.94,		0.95,		0.05,		0.88,		0.80,	true,	false);
        $this->register("granit_e",		"GRANIT",			2.7,		0.95,		0.95,		0.05,		0.86,		0.79,	true,	false);
        $this->register("granit_f",		"GRANIT",			2.7,		0.96,		0.95,		0.06,		0.85,		0.78,	true,	false);
        $this->register("granit_g",		"GRANIT",			2.9,		0.97,		0.95,		0.06,		0.84,		0.76,	true,	false);
        $this->register("granit_h",		"GRANIT",			2.9,		0.98,		0.95,		0.07,		0.83,		0.76,	true,	false);
        $this->register("granit_i",		"GRANIT",			2.9,		0.99,		0.95,		0.05,		0.83,		0.75,	true,	false);
        $this->register("granit_j",		"GRANIT",			2.9,		0.99,		0.95,		0.05,		0.83,		0.75,	true,	false);
        $this->register("granit_k",		"GRANIT",			2.9,		0.99,		0.95,		0.05,		0.83,		0.75,	true,	false);
        
		// Диорит
		$this->register("DIORITE",		"IGNEOUS",			2.8,		0.89,		0.90,		0.03,		0.85,		0.81,	true,	false);
		$this->register("diorite_a",	"DIORITE",			2.6,		0.89,		0.90,		0.04,		0.88,		0.80,	true,	false);
		$this->register("diorite_b",	"DIORITE",			2.9,		0.90,		0.90,		0.05,		0.89,		0.79,	true,	false);
		$this->register("diorite_c",	"DIORITE",			3.1,		0.91,		0.90,		0.06,		0.90,		0.78,	true,	false);
		$this->register("diorite_d",	"DIORITE",			3.3,		0.92,		0.90,		0.07,		0.91,		0.77,	true,	false);
        
		// Андезит
		$this->register("ANDESITE",		"IGNEOUS",			2.2,		0.78,		0.87,		0.08,		0.95,		0.83,	true,	false);
		$this->register("andesite_a",	"ANDESITE",			2.2,		0.78,		0.87,		0.07,		0.94,		0.82,	true,	false);
		$this->register("andesite_b",	"ANDESITE",			2.5,		0.79,		0.87,		0.07,		0.93,		0.81,	true,	false);
		$this->register("andesite_c",	"ANDESITE",			2.7,		0.80,		0.87,		0.06,		0.92,		0.80,	true,	false);
		$this->register("andesite_d",	"ANDESITE",			3.0,		0.81,		0.87,		0.05,		0.91,		0.79,	true,	false);
        
		// Габбро
		$this->register("GABBRO",		"IGNEOUS",			3.0,		0.85,		0.95,		0.07,		0.73,		0.68,	true,	false);
		$this->register("gabbro_a",		"GABBRO",			2.9,		0.85,		0.95,		0.07,		0.74,		0.69,	true,	false);
		$this->register("gabbro_b",		"GABBRO",			3.0,		0.86,		0.95,		0.07,		0.75,		0.70,	true,	false);
		$this->register("gabbro_c",		"GABBRO",			3.1,		0.87,		0.95,		0.07,		0.76,		0.71,	true,	false);
        
		// Гнейс
		$this->register("GNEISS",		"METAMORPHIC",		2.6,		0.81,		0.97,		0.04,		0.75,		0.80,	false,	true);
		$this->register("gneiss_a",		"GNEISS",			2.5,		0.81,		0.97,		0.04,		0.73,		0.80,	false,	true);
		$this->register("gneissb",		"GNEISS",			2.5,		0.81,		0.97,		0.04,		0.74,		0.80,	false,	true);
		$this->register("gneiss_c",		"GNEISS",			2.5,		0.81,		0.97,		0.04,		0.73,		0.80,	false,	true);
		$this->register("gneiss_d",		"GNEISS",			2.6,		0.82,		0.97,		0.03,		0.74,		0.75,	false,	true);
		$this->register("gneisse",		"GNEISS",			2.6,		0.82,		0.97,		0.03,		0.75,		0.75,	false,	true);
		$this->register("gneiss_f",		"GNEISS",			2.6,		0.82,		0.97,		0.04,		0.74,		0.75,	false,	true);
		$this->register("gneiss_g",		"GNEISS",			2.7,		0.83,		0.97,		0.04,		0.75,		0.95,	false,	true);
		$this->register("gneissh",		"GNEISS",			2.7,		0.83,		0.97,		0.04,		0.76,		0.95,	false,	true);
		$this->register("gneiss_i",		"GNEISS",			2.7,		0.83,		0.97,		0.03,		0.75,		0.95,	false,	true);
        
		// Кальцит
		$this->register("CALCITE",		"SEDIMENTARY",		2.8,		0.33,		0.20,		0.48,		0.37,		0.35,	true,	true);	// 
		$this->register("calcite_a",	"CALCITE",			2.7,		0.33,		0.20,		0.47,		0.38,		0.36,	true,	true);	// 
		$this->register("calcite_b",	"CALCITE",			2.7,		0.32,		0.18,		0.46,		0.39,		0.37,	true,	true);	// 
		$this->register("calcite_c",	"CALCITE",			2.8,		0.31,		0.16,		0.45,		0.40,		0.38,	true,	true);	// 
		$this->register("calcite_d",	"CALCITE",			2.8,		0.30,		0.15,		0.43,		0.41,		0.37,	true,	true);	// 
		$this->register("calcite_e",	"CALCITE",			2.9,		0.34,		0.17,		0.48,		0.42,		0.36,	true,	true);	// 
		$this->register("calcite_f",	"CALCITE",			2.9,		0.35,		0.16,		0.49,		0.43,		0.35,	true,	true);	// 
        
		// Кварцит
		$this->register("QUARTZITES",	"METAMORPHIC",		2.8,		0.95,		0.40,		0.03,		0.82,		0.90,	false,	true);
		$this->register("quartzites_a",	"QUARTZITES",		2.5,		0.95,		0.25,		0.03,		0.81,		0.91,	false,	true);
		$this->register("quartzites_b",	"QUARTZITES",		2.6,		0.96,		0.30,		0.03,		0.80,		0.92,	false,	true);
		$this->register("quartzites_c",	"QUARTZITES",		2.7,		0.97,		0.35,		0.03,		0.79,		0.93,	false,	true);
		$this->register("quartzites_d",	"QUARTZITES",		2.8,		0.98,		0.40,		0.02,		0.78,		0.92,	false,	true);
		$this->register("quartzites_e",	"QUARTZITES",		2.9,		0.99,		0.45,		0.02,		0.77,		0.91,	false,	true);
		$this->register("quartzites_f",	"QUARTZITES",		3.0,		1.00,		0.50,		0.01,		0.76,		0.90,	false,	true);
        
		// Известняк
		$this->register("LIMESTONE",	"SEDIMENTARY",		2.7,		0.69,		0.25,		0.57,		0.20,		0.37,	true,	true);
		$this->register("limestone_a",	"LIMESTONE",		2.6,		0.69,		0.25,		0.52,		0.19,		0.38,	true,	true);
		$this->register("limestone_b",	"LIMESTONE",		2.6,		0.70,		0.34,		0.49,		0.18,		0.38,	true,	true);
		$this->register("limestone_c",	"LIMESTONE",		2.7,		0.71,		0.35,		0.58,		0.17,		0.37,	true,	true);
		$this->register("limestone_d",	"LIMESTONE",		2.8,		0.72,		0.36,		0.41,		0.16,		0.36,	true,	true);
        
		// Мрамор
		$this->register("MARBLE",		"METAMORPHIC",		2.7,		0.71,		0.33,		0.01,		0.69,		0.89,	false,	true);
		$this->register("marble_a",		"MARBLE",			2.6,		0.71,		0.33,		0.01,		0.75,		0.90,	false,	true);
		$this->register("marble_b",		"MARBLE",			2.6,		0.72,		0.34,		0.01,		0.78,		0.91,	false,	true);
		$this->register("marble_c",		"MARBLE",			2.7,		0.73,		0.35,		0.01,		0.80,		0.92,	false,	true);
		$this->register("marble_d",		"MARBLE",			2.7,		0.74,		0.36,		0.01,		0.82,		0.93,	false,	true);
		$this->register("marble_e",		"MARBLE",			2.8,		0.75,		0.37,		0.01,		0.84,		0.94,	false,	true);
		$this->register("marble_f",		"MARBLE",			2.9,		0.76,		0.38,		0.01,		0.86,		0.95,	false,	true);
        
		// Сланец
		$this->register("SHALE",		"SEDIMENTARY",		2.8,		0.43,		0.25,		0.68,		0.81,		0.31,	false,	true);
		$this->register("shales_a",		"SHALE",			2.7,		0.43,		0.26,		0.69,		0.78,		0.30,	false,	true);
		$this->register("shales_b",		"SHALE",			2.7,		0.44,		0.25,		0.70,		0.79,		0.29,	false,	true);
		$this->register("shales_c",		"SHALE",			2.8,		0.45,		0.24,		0.71,		0.80,		0.28,	false,	true);
		$this->register("shales_d",		"SHALE",			2.8,		0.46,		0.24,		0.68,		0.81,		0.27,	false,	true);
		$this->register("shales_e",		"SHALE",			2.9,		0.47,		0.23,		0.67,		0.82,		0.26,	false,	true);
        
		// Песок
		$this->register("SAND",			"SEDIMENT",			1.7,		0.05,		0.02,		0.51,		0.02,		0.10,	true,	true);
		$this->register("sand_w",		"SAND",				1.3,		0.05,		0.02,		0.45,		0.02,		0.10,	true,	true);
		$this->register("sand_b",		"SAND",				1.7,		0.05,		0.02,		0.47,		0.02,		0.10,	true,	true);
		$this->register("sand_c",		"SAND",				2.1,		0.05,		0.02,		0.52,		0.02,		0.10,	true,	true);
        
		// Песчаник
		$this->register("SANDSTONE",	"SEDIMENTARY",		2.4,		0.52,		0.24,		0.34,		0.09,		0.80,	false,	true);
		$this->register("sandstone_a",	"SANDSTONE",		2.2,		0.53,		0.25,		0.33,		0.10,		0.79,	false,	true);
		$this->register("sandstone_b",	"SANDSTONE",		2.3,		0.54,		0.26,		0.35,		0.11,		0.78,	false,	true);
		$this->register("sandstone_c",	"SANDSTONE",		2.4,		0.55,		0.27,		0.36,		0.12,		0.77,	false,	true);
		$this->register("sandstone_d",	"SANDSTONE",		2.5,		0.56,		0.28,		0.34,		0.13,		0.76,	false,	true);
        
		// Гравий
		$this->register("GRAVEL",		"SEDIMENT",			1.4,		0.10,		0.05,		0.54,		0.20,		0.10,	true,	true);
		$this->register("gravel",		"GRAVEL",			1.4,		0.10,		0.05,		0.55,		0.20,		0.10,	true,	true);
        
		// Глина
		$this->register("CLAY",			"SEDIMENT",			1.8,		0.20,		0.08,		0.75,		0.19,		0.15,	true,	true);
		$this->register("clay_a",		"CLAY",				1.6,		0.20,		0.09,		0.76,		0.19,		0.14,	true,	true);
		$this->register("clay_b",		"CLAY",				1.7,		0.21,		0.09,		0.77,		0.19,		0.14,	true,	true);
		$this->register("clay_c",		"CLAY",				1.8,		0.19,		0.08,		0.76,		0.19,		0.14,	true,	true);
		$this->register("clay_d",		"CLAY",				1.9,		0.21,		0.11,		0.73,		0.19,		0.15,	true,	true);
		$this->register("clay_e",		"CLAY",				2.0,		0.20,		0.10,		0.77,		0.19,		0.16,	true,	true);
		$this->register("clay_f",		"CLAY",				2.1,		0.12,		0.06,		0.74,		0.19,		0.14,	true,	true);
		$this->register("clay_g",		"CLAY",				2.2,		0.19,		0.08,		0.75,		0.19,		0.13,	true,	true);
		$this->register("clay_h",		"CLAY",				2.2,		0.18,		0.09,		0.76,		0.19,		0.12,	true,	true);
		$this->register("clay_i",		"CLAY",				2.2,		0.20,		0.10,		0.75,		0.19,		0.11,	true,	true);
        
		// Чёрные металлы
		$this->register("OREFERROUS",	"METAMORPHIC",		5.0,		0.50,		0.25,		0.10,		0.49,		0.75,	true,	true);
		$this->register("ferrou_a",		"OREFERROUS",		8.6,		0.78,		0.39,		0.13,		0.49,		0.70,	true,	true);	// cu prum
		$this->register("ferrou_d",		"OREFERROUS",		7.3,		0.73,		0.38,		0.12,		0.49,		0.71,	true,	true);	// st annum
		$this->register("ferrou_e",		"OREFERROUS",		11.3,		0.58,		0.29,		0.11,		0.49,		0.72,	true,	true);	// pl umbum
		$this->register("ferrou_f",		"OREFERROUS",		7.3,		0.85,		0.42,		0.12,		0.50,		0.73,	true,	true);	// fe rrum
		$this->register("ferrou_g",		"OREFERROUS",		7.1,		0.75,		0.39,		0.10,		0.50,		0.74,	true,	true);	// zi nc
		$this->register("ferrou_i",		"OREFERROUS",		7.2,		0.88,		0.44,		0.13,		0.50,		0.75,	true,	true);	// ch rome
		$this->register("ferrou_j",		"OREFERROUS",		7.3,		0.82,		0.41,		0.14,		0.50,		0.74,	true,	true);	// ma nganese
		$this->register("ferrou_k",		"OREFERROUS",		19.3,		0.92,		0.46,		0.13,		0.51,		0.73,	true,	true);	// wo lframium
		$this->register("ferrou_l",		"OREFERROUS",		2.7,		0.68,		0.34,		0.13,		0.51,		0.72,	true,	true);	// al uminum
		$this->register("ferrou_m",		"OREFERROUS",		8.9,		0.72,		0.36,		0.11,		0.51,		0.71,	true,	true);	// co balt
        
		// Благородные металлы
		$this->register("OREPRECIOUS",	"METAMORPHIC",		17.0,		0.50,		0.55,		0.10,		0.48,		0.67,	true,	true);	// Золото, серебро, платина ..
		$this->register("ferrou_b",		"OREPRECIOUS",		19.3,		0.55,		0.55,		0.11,		0.48,		0.66,	true,	true);	// au rum
		$this->register("ferrou_c",		"OREPRECIOUS",		10.5,		0.52,		0.55,		0.12,		0.46,		0.65,	true,	true);	// si lver
		$this->register("ferrou_h",		"OREPRECIOUS",		8.9,		0.65,		0.55,		0.13,		0.47,		0.64,	true,	true);	// ni ckel
		$this->register("ferrou_n",		"OREPRECIOUS",		13.5,		0.45,		0.55,		0.12,		0.48,		0.63,	true,	true);	// me rcury
        
		// Минералы
		$this->register("MINERALS",		"METAMORPHIC",		2.8,		0.70,		0.35,		0.04,		0.81,		0.80,	true,	true);	// Минералы, кварц, алмаз ...
		$this->register("mineral_a",	"MINERALS",			2.7,		0.75,		0.36,		0.03,		0.81,		0.80,	true,	true);	// on yx
		$this->register("mineral_b",	"MINERALS",			2.8,		0.75,		0.37,		0.05,		0.81,		0.60,	true,	true);	// ja sper
		$this->register("mineral_c",	"MINERALS",			2.6,		0.30,		0.15,		0.06,		0.82,		0.82,	true,	true);	// ob sidian
		$this->register("mineral_d",	"MINERALS",			4.0,		0.40,		0.20,		0.07,		0.83,		0.80,	true,	true);	// ma lachit
		$this->register("mineral_e",	"MINERALS",			1.0,		0.35,		0.17,		0.02,		0.84,		0.70,	true,	true);	// la zurite
		$this->register("mineral_f",	"MINERALS",			2.2,		0.30,		0.15,		0.01,		0.85,		0.50,	true,	true);	// tu rquoise
		$this->register("mineral_g",	"MINERALS",			2.8,		0.40,		0.19,		0.02,		0.84,		0.47,	true,	true);	// su lfur
		$this->register("mineral_h",	"MINERALS",			3.0,		0.40,		0.21,		0.03,		0.83,		0.32,	true,	true);	// ja de
        
		// Земля
		$this->register("grass",		"SEDIMENT",			1.2,		0.15,		0.07,		0.90,		0.05,		0.20,	false,	true);
		$this->register("DIRT",			"SEDIMENT",			1.2,		0.15,		0.07,		0.90,		0.05,		0.20,	false,	true);
		$this->register("tourbe_a",		"TOURBE",			0.3,		0.10,		0.05,		0.75,		0.08,		0.10,	false,	true);	// Сухой Торф
		$this->register("tourbeb",		"TOURBE",			0.6,		0.15,		0.07,		0.80,		0.12,		0.15,	false,	true);	// Влажный Торф
        
		$this->register("petroleum_a",	"SEDIMENT",			0.9,		0.01,		0.01,		0.80,		0.01,		0.01,	false,	true);
		$this->register("coal_g",		"COAL",			0.8,		0.35,		0.17,		0.81,		0.47,		0.24,	false,	true);
		$this->register("coal_l",		"COAL",			0.8,		0.35,		0.18,		0.82,		0.45,		0.20,	false,	true);
 
		// Комплексные
		
		// Специальные физические слои
        $this->register("EMPTY",		"VOID",				0.0,		0.0,		0.0,		0.0,		0.0,		0.0,	false,	false,	false);
        $this->register("WATER",		"FLUID",			1.0,		0.0,		0.0,		0.0,		0.0,		0.0,	false,	false,	false);
		
		// Флора и фауна
        $this->register("LIQORGANIC",	"FLUID",			1.0,		0.9,		0.0,		0.2,		0.0,		0.7,	true,	false);	
		$this->register("DEADSOLORGANIC","SEDIMENTARY",		1.2,		0.25,		0.15,		0.75,		0.15,		0.65,	false,	true);	// Нефт, газ
		
		$this->register("SOLORGANIC",	"FLUID",			1.0,		0.5,		0.1,		0.1,		0.0,		0.1,	true,	false);	
		$this->register("DEADLIQORGANIC","SEDIMENTARY",		1.1,		0.20,		0.10,		0.80,		0.10,		0.55,	false,	true);	// Серый уголь, каменный уголь, сера
       
		// В первоначальной генерации не участвует (заглушка на случай отсутсвия материала).
        $this->register("STONE",		"LEGACY",			2.5,		0.83,		0.83,		0.15,		0.65,		0.85,	false,	false);
    }

    private function register(
        string $id,
        string $category,
        float $density,
        float $strength,
        float $hardness,
        float $compressibility,
        float $brittleness,
        float $cohesion,
        bool $initial,
        bool $generated,
        bool $solid=true
    ): void{
        $this->rocks[$id]=new RockType(
            $id,
            $category,
            $density,
            $strength,
            $hardness,
            $compressibility,
            $brittleness,
            $cohesion,
            $initial,
            $generated,
            $solid
        );
    }

    public function get(string $id): RockType{return $this->rocks[$id];}
    public function has(string $id): bool{return isset($this->rocks[$id]);}

    /** @return RockType[] */
    public function getAll(): array{return array_values($this->rocks);}
}