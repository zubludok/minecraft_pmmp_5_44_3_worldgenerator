<?php

declare(strict_types=1);

namespace WorldGenerator\UI\Form;

use Throwable;
use pocketmine\player\Player;
use pocketmine\scheduler\Task;
use pocketmine\scheduler\ClosureTask;
use WorldGenerator\WorldGenerator;

final class FormationStageTask extends Task{

    private float $lastLoggedProgress=-1.0;
    private string $lastLoggedStatus='';

    // Число операций Fragmenter за один тик.
    private const OPERATIONS_PER_TICK=100;

    public function __construct(
        private WorldGenerator $plugin,
        private Player $player
    ){}

    public function onRun(): void{
        if(!$this->player->isConnected()){
            $this->stop();
            return;
        }

        try{
            $manager=$this->plugin->getWorldGeneratorManager();
            $result=$manager->advanceFormationStage(self::OPERATIONS_PER_TICK);
            $progress=max(0.0,min(1.0,$manager->getFormationProgress()));
            $status=$manager->getFormationStatus();
            $progressPercent=(int)floor($progress*100);
            $lastPercent=$this->lastLoggedProgress<0 ? -5 : (int)floor($this->lastLoggedProgress*100);
            $translator=$this->plugin->getTranslator();
			if($status!==$this->lastLoggedStatus || $progressPercent>=$lastPercent+5 || $result!==null){
				$this->plugin->getLogger()->info($translator->get("menu.formationstagetask.text1").$progressPercent."% — ".$status);
				$this->lastLoggedProgress=$progress;
				$this->lastLoggedStatus=$status;
			}
            if($result===null){
                return;
            }
            $this->stop();
            if(!$this->player->isConnected()){
                return;
            }
			if($result){
				$this->player->sendMessage($translator->get("menu.formationstagetask.send1"));
			}else{
				$this->player->sendMessage($translator->get("menu.formationstagetask.send3"));
				$this->plugin->getLogger()->warning($translator->get("menu.formationstagetask.send2"));
			}

            $plugin=$this->plugin;
            $player=$this->player;

            $plugin->getScheduler()->scheduleDelayedTask(
                new ClosureTask(
                    static function() use($plugin,$player): void{
                        if($player->isConnected()){
                            DebugViewerForm::send($plugin,$player);
                        }
                    }
                ),
                10
            );

        }catch(Throwable $e){
            $this->stop();
            $this->plugin->getLogger()->logException($e);
            if($this->player->isConnected()){
                $this->player->sendMessage(
					$this->plugin->getTranslator()->get("menu.formationstagetask.send2")
				);
                DebugViewerForm::send($this->plugin,$this->player);
            }
        }
    }

    private function stop(): void{
        $this->getHandler()?->cancel();
        DebugViewerForm::clearFormationTask($this->player);
    }
}