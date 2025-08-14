<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/5 15:41
 */

namespace App\Process;

use Symfony\Component\Process\PhpExecutableFinder;

class GroupMessageExportTaskProcess extends AbstractProcess
{
    public function __construct(private string $task_id) {
        $phpBinaryFinder = new PhpExecutableFinder();
        $phpBinaryPath = $phpBinaryFinder->find();
        $artisan = base_path('artisan');
        $this->command = "$phpBinaryPath $artisan telegram:task:export-messages $this->task_id";
    }

    /**
     * @param $restart
     * @return bool
     */
    public function run($restart = false) {
        if (!$this->isRunning()) {
            $this->start();
        } else if ($restart) {
            $this->stop();
            $this->start();
        }
        return $this->isRunning();
    }

    /**
     * @param $task_id
     * @return GroupMessageExportTaskProcess
     */
    static function build($task_id) {
        return new self($task_id);
    }
}
