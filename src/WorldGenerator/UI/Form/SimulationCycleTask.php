<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use Throwable;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use WorldGenerator\WorldGenerator;

final class SimulationCycleTask extends Task{

    private int $stage;
    private int $cycle;
    private bool $finished=false;

    // Количество шагов за один тик.
    private const STEPS_PER_TICK=1;

    public function __construct(
        private WorldGenerator $plugin,
        private Player $player
    ){
        $simulation=$plugin->getWorldGeneratorManager()->getSimulationState();

        $this->stage=$simulation?->getStage()??-1;
        $this->cycle=$simulation?->getCycle()??-1;
    }

    public function onRun(): void{
        if($this->finished){
            return;
        }

        try{
            $manager=$this->plugin->getWorldGeneratorManager();
            $simulation=$manager->getSimulationState();

            if(
                !$this->player->isConnected() ||
                $simulation===null ||
                $simulation->getStage()!==$this->stage ||
                $simulation->getCycle()!==$this->cycle ||
                !$simulation->canStep()
            ){
                $this->finish();
                return;
            }

            for($i=0;$i<self::STEPS_PER_TICK;++$i){
                if(!$manager->nextSimulationStep(false)){
                    $this->finish();
                    return;
                }

                $simulation=$manager->getSimulationState();

                if(
                    $simulation===null ||
                    $simulation->getStage()!==$this->stage ||
                    $simulation->getCycle()!==$this->cycle ||
                    !$simulation->canStep()
                ){
                    $this->finish();
                    return;
                }
            }
        }catch(Throwable $e){
            $this->plugin->getLogger()->logException($e);

            if($this->player->isConnected()){
                $this->player->sendMessage(
                    "§cОшибка симуляции: ".$e->getMessage()
                );
            }

            $this->finish();
        }
    }

    private function finish(): void{
        if($this->finished){
            return;
        }

        $this->finished=true;

        try{
            $this->plugin->getWorldGeneratorManager()->persistSimulationState();
        }catch(Throwable $e){
            $this->plugin->getLogger()->logException($e);
        }

        $this->getHandler()?->cancel();

        DebugViewerForm::clearCycleTask($this->player);

        if($this->player->isConnected()){
            DebugViewerForm::send($this->plugin,$this->player);
        }
    }
}