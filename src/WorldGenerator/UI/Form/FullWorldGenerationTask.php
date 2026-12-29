<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\world\World;
use pocketmine\world\format\Chunk;
use Throwable;
use WorldGenerator\WorldGenerator;

final class FullWorldGenerationTask extends Task{

    private static array $activeTasks=[];

    private int $chunkX=0;
    private int $chunkZ=0;
    private int $completed=0;
    private int $lastProgress=0;
    private bool $waiting=false;
    private bool $failed=false;

    private function __construct(
        private WorldGenerator $plugin,
        private Player $player,
        private World $world,
        private int $totalX,
        private int $totalZ
    ){}

    public static function start(
        WorldGenerator $plugin,
        Player $player,
        World $world,
        int $totalX,
        int $totalZ
    ): bool{
        $key=(string)$world->getId();
        if(isset(self::$activeTasks[$key])){
            return false;
        }
        if($totalX<1 || $totalZ<1){
            return false;
        }
        $task=new self($plugin,$player,$world,$totalX,$totalZ);
        self::$activeTasks[$key]=$task;
        $player->sendMessage("§aНачата полная генерация мира. Размер: ".$totalX." × ".$totalZ." чанков.");
        $plugin->getScheduler()->scheduleRepeatingTask($task,1);
        return true;
    }

    public function onRun(): void{
        if($this->failed){
            $this->finish(false);
            return;
        }
        if($this->waiting){
            return;
        }
        if($this->chunkX>=$this->totalX){
            $this->finish(true);
            return;
        }
        $x=$this->chunkX;
        $z=$this->chunkZ;
        ++$this->chunkZ;
        if($this->chunkZ>=$this->totalZ){
            $this->chunkZ=0;
            ++$this->chunkX;
        }
        $this->waiting=true;
        try{
			$this->world->orderChunkPopulation($x,$z,null)->onCompletion(
                function(Chunk $chunk): void{
                    $this->waiting=false;
                    ++$this->completed;
                    $this->updateProgress();
                },
                function(): void{
                    $this->waiting=false;
                    $this->failed=true;
                }
            );
        }catch(Throwable $e){
            $this->plugin->getLogger()->logException($e);
            $this->failed=true;
            $this->waiting=false;
        }
    }

    private function updateProgress(): void{
        $total=$this->totalX*$this->totalZ;
        $progress=(int)floor(($this->completed/$total)*100);
        if($progress>=$this->lastProgress+5 || $progress>=100){
            $this->lastProgress=$progress;
            if($this->player->isConnected()){
                $this->player->sendMessage("§eГенерация мира: ".$progress."% "."(".$this->completed."/".$total.")");
            }
        }
    }

    private function finish(bool $success): void{
        $key=(string)$this->world->getId();
        if(isset(self::$activeTasks[$key]) && self::$activeTasks[$key]===$this){
            unset(self::$activeTasks[$key]);
        }
        $this->getHandler()?->cancel();
        try{
			$this->world->save(true);
        }catch(Throwable $e){
            $this->plugin->getLogger()->logException($e);
            $success=false;
        }

        if($success){$this->plugin->getLogger()->info("Full world generation completed: ".$this->world->getFolderName());
            if($this->player->isConnected()){
				$this->player->sendMessage("§aПолная генерация мира завершена!");
            }
        }else{
            $this->plugin->getLogger()->error("Full world generation failed: ".$this->world->getFolderName());
            if($this->player->isConnected()){
                $this->player->sendMessage("§cОшибка полной генерации мира. "."Подробности находятся в консоли.");
            }
        }
    }
}