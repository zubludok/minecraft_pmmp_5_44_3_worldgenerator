<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Generators;

use pocketmine\world\ChunkManager;
use pocketmine\world\generator\Generator;
use RuntimeException;
use WorldGenerator\Generator\Analysis\LandscapeAnalyzer;

final class LandscapeGenerator extends Generator{
	// отвечает за создание первоначального рельефа ландшафта на основе уже подготовленной карты мира.
    private LandscapeAnalyzer $analyzer;

    public function __construct(
        int $seed,
        string $options
    ){
        parent::__construct($seed, $options);
        $data = json_decode($options, true);
        if(!is_array($data)){
            throw new RuntimeException("Invalid LandscapeGenerator options");
        }
        $path = (string)($data["landscapePath"] ?? "");
        if($path === ""){
            throw new RuntimeException("Missing landscapePath in generator options");
        }
        $worldHeight = (int)($data["worldHeight"] ?? 320);
		$createWater=(bool)($data["createWater"]??true);
		$initialBasaltHeight=(int)($data["initialBasaltHeight"]??10);
		$groundHeightOffset=(int)($data["groundHeightOffset"]??50);
		$surfaceNoisePercent=(int)($data["surfaceNoisePercent"]??5);

		$this->analyzer=new LandscapeAnalyzer(
			$path,
			$worldHeight,
			$createWater,
			$initialBasaltHeight,
			$groundHeightOffset,
			$surfaceNoisePercent
		);
    }

    public function generateChunk(ChunkManager $world,int $chunkX,int $chunkZ): void{$this->analyzer->generateChunk($world,$chunkX,$chunkZ);}
    public function populateChunk(ChunkManager $world,int $chunkX,int $chunkZ): void{}
}