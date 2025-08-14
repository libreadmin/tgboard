<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/13 17:35
 */

namespace App\Process;

use Illuminate\Support\Facades\Storage;

class TgUserProcess
{
    /**
     * @param $account_id
     * @return bool
     */
   public static function start($account_id) {
       $session_path = Storage::disk('local')->path("telegram.session/user/{$account_id}");
       $process = new SupervisorProcess("account_{$account_id}");
       if (!$process->isExist()) {
           $process->createArtisanCommand("subscribe:message {$session_path}");
       } else if (!$process->isRunning()) {
           return $process->startProcess();
       }
       return true;
   }

    /**
     * @param $account_id
     * @return bool
     */
   public static function isRuning($account_id) {
       $process = new SupervisorProcess("account_{$account_id}");
       return $process->isRunning();
   }

    /**
     * @param $account_id
     * @return bool
     */
   public static function stop($account_id) {
       $process = new SupervisorProcess("account_{$account_id}");
       if ($process->isRunning()) {
           return $process->stopProcess();
       }

       return true;
   }

    /**
     * @param $account_id
     * @return bool
     */
   public static function remove($account_id) {
       $process = new SupervisorProcess("account_{$account_id}");
       return $process->remove();
   }
}
