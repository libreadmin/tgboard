<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/5 15:41
 */

namespace App\Process;

use Symfony\Component\Process\PhpExecutableFinder;

class GroupInviteTaskProcess
{
    /**
     * @param $task_id
     * @return bool
     */
    public static function start($task_id) {
        $process = new SupervisorProcess("task_invite_{$task_id}");
        if (!$process->isExist()) {
            $process->createArtisanCommand("telegram:task:group-invite {$task_id}");
        } else if (!$process->isRunning()) {
            return $process->startProcess();
        }
        return true;
    }

    /**
     * @param $task_id
     * @return bool
     */
    public static function isRuning($task_id) {
        $process = new SupervisorProcess("task_invite_{$task_id}");
        return $process->isRunning();
    }

    /**
     * @param $task_id
     * @return bool
     */
    public static function stop($task_id) {
        $process = new SupervisorProcess("task_invite_{$task_id}");
        if ($process->isRunning()) {
            return $process->stopProcess();
        }
        return true;
    }

    /**
     * @param $task_id
     * @return bool
     */
    public static function remove($task_id) {
        $process = new SupervisorProcess("task_invite_{$task_id}");
        return $process->remove();
    }
}
