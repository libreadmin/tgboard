<?php
/**
 * Created by PhpStorm.
 * Date: 2024/12/5 15:36
 */

namespace App\Process;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

abstract class AbstractProcess
{
    protected $command = '';

    public function start()
    {
        $caller = Str::snake(static::class);
        $command = ['sh', '-c', "$this->command 2>&1 | logger -t {$caller} &"];
        Log::info(sprintf("run command %s", join(" ", $command)));

        $process = new Process($command);
        $process->setWorkingDirectory(base_path());
        $process->setOptions(['create_new_console' => true]);
        $process->setTimeout(null);
        $process->start();
    }

    public function stop()
    {
        while ($this->isRunning()) {
            $command = [
                'sh',
                '-c',
                "ps -ef | grep -E '$this->command' | grep -v grep | awk '{print \$2}' | xargs kill -9"
            ];
            Log::info(sprintf("Run command: %s", join(" ", $command)));

            $process = new Process($command);
            $process->setWorkingDirectory(base_path());
            $process->run();
        }
    }

    /**
     * @return bool
     */
    public function isRunning()
    {
        $command = [
            'sh',
            '-c',
            "ps -ef | grep -E '$this->command' | grep -v grep | awk '{print \$2}'"
        ];
        Log::info(sprintf("Run command: %s", join(" ", $command)));

        $process = new Process($command);
        $process->setWorkingDirectory(base_path());
        $process->run();
        $result = $process->getOutput();
        if (empty($result)) {
            return false;
        } else {
            Log::info(sprintf("Run process: %s", join(" ", array_map(function ($v) {
                return trim($v);
            }, explode("\n", $result)))));
            return true;
        }
    }
}
