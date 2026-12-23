<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Simulation;

use WorldGenerator\Generator\Geology\RockLayer;

final class WaterTransfer{
    /** @var RockLayer[] */
    private array $layers;
    /** @var RockLayer[] */
    private array $sourceLayers;
    private float $amount;
    private float $bottom;
    private float $top;

    private function __construct(
        array $layers,
        float $amount,
        float $bottom,
        float $top,
        array $sourceLayers
    ){
        $this->layers=$layers;
        $this->amount=$amount;
        $this->bottom=$bottom;
        $this->top=$top;
        $this->sourceLayers=$sourceLayers;
    }

    public static function create(array $layers): self{
        $water=[];
        $source=[];
        $height=0.0;
        $bottom=0.0;
        $top=0.0;
        $found=false;
        $amount=0.0;

        foreach($layers as $layer){
            if(!$layer instanceof RockLayer)continue;

            $source[]=$layer->copy();

            $waterMass=$layer->getWaterMass();
            if($waterMass>0.0){
                if(!$found){
                    $bottom=$height;
                    $found=true;
                }

                $waterLayer=RockLayer::single(
                    $layer->getComponent("WATER")->getRock(),
                    $waterMass
                );

                $water[]=$waterLayer;
                $amount+=$waterMass;
                $top=$height+$layer->getTotalMass();
            }

            $height+=$layer->getTotalMass();
        }

        return new self($water,$amount,$bottom,$top,$source);
    }

    public function getLayers(): array{return $this->layers;}
    public function getAmount(): float{return $this->amount;}
    public function getBottom(): float{return $this->bottom;}
    public function getTop(): float{return $this->top;}
    public function isEmpty(): bool{return $this->amount<=0.0 || $this->layers===[];}
    public function getSourceLayers(): array{return $this->sourceLayers;}
}