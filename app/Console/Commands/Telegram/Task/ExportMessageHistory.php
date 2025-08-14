<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Task\GroupMessageExport;
use danog\MadelineProto\Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * @usage php artisan telegram:task:export-messages {id}
 */
class ExportMessageHistory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:export-messages {id}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'export message';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle()
    {
        $id = $this->argument('id');
        $exportTask = GroupMessageExport::find($id);
        $exportTask->process_id = getmypid();
        $exportTask->save();

        $this->trap([SIGTERM, SIGQUIT], function (int $signal) use ($exportTask) {
            $exportTask->process_status = GroupMessageExport::STATUS_EXIT;
            $exportTask->process_id = 0;
            $exportTask->save();
        });
        set_exception_handler(function () use ($exportTask) {
            $exportTask->process_status = GroupMessageExport::STATUS_EXIT;
            $exportTask->process_id = 0;
            $exportTask->save();
        });



        $account_id = $exportTask->account_id;
        $dialog_id = $exportTask->dialog_id;
        $madelineProto = build_user_api($account_id);

        $file_path = sprintf('public/account/%s/message_%s.csv', $account_id, $dialog_id);
        Storage::makeDirectory("public/account/{$account_id}");
        $csvfile = new \SplFileObject(Storage::path($file_path), 'w');
        $exportTask->file_path = $file_path;
        // Add UTF-8 BOM header
        $csvfile->fwrite("\xEF\xBB\xBF");
        $csvfile->fputcsv(['id', 'date', 'account_id', 'username', 'message']);

        $start_time = microtime(true); // Start time
        $exportTask->start_time = now();
        $exportTask->save();

        $offset_id = null;
        do {
            if (is_null($offset_id)) {
                $messages = $madelineProto->messages->getHistory(peer: $dialog_id);
                $pre_offset_id = PHP_INT_MAX;
            } else {
                $messages = $madelineProto->messages->getHistory(peer: $dialog_id, offset_id:$offset_id);
                $pre_offset_id = $offset_id;
            }

            $total = $messages['count'] ?? 0;
            foreach ($messages['users'] as $item) {
                $users[$item['id']] = $item;
            }

            foreach ($messages['messages'] as $item) {
                if ($item['_'] == 'message') {
                    if (isset($item['from_id']) && isset($users[$item['from_id']])) {
                        $user = $users[$item['from_id']];
                        $msg = [$item['id'], date("Y-m-d H:i:s", $item['date']), $item['from_id'], isset($user['username']) && $user['username'] ? "@{$user['username']}": '', $item['message']];
                    } else  {
                        $msg = [$item['id'], date("Y-m-d H:i:s", $item['date']), $item['from_id'] ?? '', '', $item['message']];
                    }
                    if ($total) {
                        $this->info(sprintf("[%s/%s] %s", $total, $item['id'], date("Y-m-d H:i:s", $item['date'])));
                    } else {
                        $this->info(sprintf("[%s] %s", $item['id'], date("Y-m-d H:i:s", $item['date'])));
                    }

                    $csvfile->fputcsv($msg);
                }
                $offset_id = is_null($offset_id) ? $item['id'] : min($item['id'], $offset_id);
            }

            usleep(rand(500, 1500));
        } while($pre_offset_id > $offset_id);

        $end_time = microtime(true);
        $exportTask->end_time = now();
        $exportTask->execute_time = $end_time - $start_time;
        $exportTask->process_status = GroupMessageExport::STATUS_END;
        $exportTask->file_path = $file_path;
        $exportTask->save();
        $this->info('task finished');
        return 0;
    }
}
