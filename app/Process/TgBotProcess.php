<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/13 17:35
 */

namespace App\Process;

use Illuminate\Support\Facades\Storage;

class TgBotProcess
{
    /**
     * @param $bot_id
     * @return bool
     */
   public static function start($bot_id) {
       $session_path = Storage::disk('local')->path("telegram.session/bot/{$bot_id}");
       $process = new SupervisorProcess("bot_{$bot_id}");
       if (!$process->isExist()) {
           $process->createArtisanCommand("telegram:handle-update {$session_path}");
       } else if (!$process->isRunning()) {
           return $process->startProcess();
       }
       return true;
   }

    /**
     * @param $bot_id
     * @return bool
     */
   public static function isRuning($bot_id) {
       $process = new SupervisorProcess("bot_{$bot_id}");
       return $process->isRunning();
   }

    /**
     * @param $bot_id
     * @return bool
     */
   public static function stop($bot_id) {
       $process = new SupervisorProcess("bot_{$bot_id}");
       if ($process->isRunning()) {
           return $process->stopProcess();
       }

       return true;
   }

    /**
     * @param $bot_id
     * @return bool
     */
   public static function remove($bot_id) {
       $process = new SupervisorProcess("bot_{$bot_id}");
       return $process->remove();
   }
}
