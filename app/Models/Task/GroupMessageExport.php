<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models\Task;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class GroupMessageExport extends Model
{
    protected $table = 'task_group_message_export';

    const STATUS_STOP = 0;
    const STATUS_RUNNING = 1;
    const STATUS_END = 2;
    const STATUS_EXIT = 3;

    protected $casts = [
        'process_status' => 'integer',
        'process_id' => 'integer',
    ];

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }

    /**
     * @param $account_id
     * @param $dialog_id
     * @return array|string[]
     */
    static function getStatus($account_id, $dialog_id) {
        $messageExportProcess = self::where('account_id', $account_id)
            ->where('dialog_id', $dialog_id)
            ->orderBy('id', 'DESC')
            ->first();

        if (empty($messageExportProcess)) {
            $process =  [
                'download_link' => '',
                'status' => 'stop'
            ];
        } else  if ($messageExportProcess->process_status === GroupMessageExport::STATUS_RUNNING) {
            $lines = 0;
            if (Storage::fileExists($messageExportProcess->file_path)) {
                $command = ['wc', '-l',  Storage::path($messageExportProcess->file_path)];
                $process = new Process($command);
                $process->setWorkingDirectory(base_path());
                $process->run();
                $lines = $process->getOutput();
                if ($lines) {
                    $lines = explode(" ", $lines);
                    $lines = intval($lines[0]) - 1;
                }
            }
            $process =  [
                'download_link' => $messageExportProcess->file_path ? Storage::url($messageExportProcess->file_path) : "",
                'status' => 'running',
                'lines' => $lines ? max(0, $lines) : 0
            ];
        } else if ($messageExportProcess->process_status === GroupMessageExport::STATUS_END) {
            $process =  [
                'download_link' =>  Storage::url($messageExportProcess->file_path),
                'status' => 'finished'
            ];
        } else {
            $process =  [
                'download_link' => $messageExportProcess->file_path ? Storage::url($messageExportProcess->file_path) : "",
                'status' => 'stopped'
            ];
        }

        return $process;
    }
}
