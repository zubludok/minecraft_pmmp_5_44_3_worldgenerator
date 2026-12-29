<?php

declare(strict_types=1);

namespace WorldGenerator\Generator;

use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\World;
use WorldGenerator\WorldGenerator;

final class FullWorldGenerationTask extends Task{

    private const PHASE_CHECK=0;
    private const PHASE_GENERATE=1;

    /** @var array<int,bool> */
    private static array $active=[];

    private int $phase=self::PHASE_CHECK;

    private int $x=0;
    private int $z=0;

    private int $checked=0;
    private int $generated=0;

    private int $total;

    private bool $pending=false;
    private bool $failed=false;

    private int $lastProgress=-1;

    private int $worldId;

    private function __construct(
        private WorldGenerator $plugin,
        private Player $player,
        private World $world,
        private int $sizeX,
        private int $sizeZ
    ){
        $this->total=$sizeX*$sizeZ;
        $this->worldId=spl_object_id($world);
    }

    public static function start(
        WorldGenerator $plugin,
        Player $player,
        World $world,
        int $sizeX,
        int $sizeZ
    ): bool{
        if($sizeX<1||$sizeZ<1){
            return false;
        }

        $id=spl_object_id($world);

        if(isset(self::$active[$id])){
            return false;
        }

        self::$active[$id]=true;

        $task=new self(
            $plugin,
            $player,
            $world,
            $sizeX,
            $sizeZ
        );

        $plugin->getScheduler()->scheduleRepeatingTask($task,1);

        $player->sendMessage(
            $plugin->getTranslator($player)->get(
                "menu.fullworldgeneration.started",
                ["name"=>$world->getFolderName()]
            )
        );

        return true;
    }

    public function onRun(): void{
        if(!$this->player->isOnline()){
            $this->finish();
            return;
        }

        if($this->failed){
            $this->player->sendMessage(
                $this->plugin->getTranslator($this->player)->get(
                    "menu.fullworldgeneration.error"
                )
            );
            $this->finish();
            return;
        }

        if($this->pending){
            return;
        }

        if($this->phase===self::PHASE_CHECK){
            $this->checkNextChunk();
            return;
        }

        $this->generateNextChunk();
    }

    private function checkNextChunk(): void{
        if($this->z>=$this->sizeZ){
            $this->phase=self::PHASE_GENERATE;
            $this->x=0;
            $this->z=0;

            if($this->checked===$this->total){
                $this->player->sendMessage(
                    $this->plugin->getTranslator($this->player)->get(
                        "menu.fullworldgeneration.checked"
                    )
                );
            }

            return;
        }

        $wasLoaded=$this->world->isChunkLoaded($this->x,$this->z);

        $populated=$this->world->isChunkPopulated(
            $this->x,
            $this->z
        );

        ++$this->checked;

        if(!$wasLoaded&&!$this->world->isChunkInUse($this->x,$this->z)){
            $this->world->unloadChunk(
                $this->x,
                $this->z,
                true,
                true
            );
        }

        $this->advanceCoordinates();
        $this->sendProgress(
            $this->checked,
            $this->total,
            "checking"
        );
    }

    private function generateNextChunk(): void{
        if($this->z>=$this->sizeZ){
            $this->player->sendMessage(
                $this->plugin->getTranslator($this->player)->get(
                    "menu.fullworldgeneration.finished",
                    ["name"=>$this->world->getFolderName()]
                )
            );

            $this->finish();
            return;
        }

        $wasLoaded=$this->world->isChunkLoaded($this->x,$this->z);

        if($this->world->isChunkPopulated($this->x,$this->z)){
            if(!$wasLoaded&&!$this->world->isChunkInUse($this->x,$this->z)){
                $this->world->unloadChunk(
                    $this->x,
                    $this->z,
                    true,
                    true
                );
            }

            $this->advanceCoordinates();
            ++$this->generated;

            return;
        }

        $chunkX=$this->x;
        $chunkZ=$this->z;

        $this->pending=true;

        $this->world->orderChunkPopulation(
            $chunkX,
            $chunkZ,
            null
        )->onCompletion(
            function() use($chunkX,$chunkZ): void{
                $this->pending=false;

                if(!$this->player->isOnline()){
                    $this->finish();
                    return;
                }

                ++$this->generated;

                if(
                    !$this->world->isChunkInUse($chunkX,$chunkZ)&&
                    $this->world->isChunkLoaded($chunkX,$chunkZ)
                ){
                    $this->world->unloadChunk(
                        $chunkX,
                        $chunkZ,
                        true,
                        true
                    );
                }

                $this->advanceCoordinates();

                $this->sendProgress(
                    $this->generated,
                    $this->total,
                    "generating"
                );
            },
            function(): void{
                $this->failed=true;
                $this->pending=false;
            }
        );
    }

    private function advanceCoordinates(): void{
        ++$this->z;

        if($this->z>=$this->sizeZ){
            $this->z=0;
            ++$this->x;
        }

        if($this->x>=$this->sizeX){
            $this->z=$this->sizeZ;
        }
    }

    private function sendProgress(
        int $completed,
        int $total,
        string $phase
    ): void{
        if($total<=0){
            return;
        }

        $percent=(int)floor(($completed/$total)*100);

        if($percent%5!==0||$percent===$this->lastProgress){
            return;
        }

        $this->lastProgress=$percent;

        $this->player->sendMessage(
            $this->plugin->getTranslator($this->player)->get(
                "menu.fullworldgeneration.progress",
                [
                    "phase"=>$phase,
                    "progress"=>(string)$percent,
                    "completed"=>(string)$completed,
                    "total"=>(string)$total
                ]
            )
        );
    }

    private function finish(): void{
        unset(self::$active[$this->worldId]);
        $handler=$this->getHandler();
        if($handler!==null){
            $handler->cancel();
        }
    }

    public function onCancel(): void{unset(self::$active[$this->worldId]);}
}