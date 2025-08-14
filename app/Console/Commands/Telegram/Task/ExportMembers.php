<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Task\GroupMemberExport;
use App\Models\Task\GroupMessageExport;
use danog\MadelineProto\Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * @usage php artisan telegram:task:export-members {id}
 */
class ExportMembers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:export-members {id}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'export members';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle()
    {
        $id = $this->argument('id');
        $exportTask = GroupMemberExport::find($id);
        $exportTask->process_id = getmypid();
        $exportTask->save();

        $this->trap([SIGTERM, SIGQUIT], function (int $signal) use ($exportTask) {
            $exportTask->process_status = GroupMemberExport::STATUS_EXIT;
            $exportTask->process_id = 0;
            $exportTask->save();
        });
        set_exception_handler(function () use ($exportTask) {
            $exportTask->process_status = GroupMemberExport::STATUS_EXIT;
            $exportTask->process_id = 0;
            $exportTask->save();
        });

        $account_id = $exportTask->account_id;
        $dialog_id = $exportTask->dialog_id;
        $madelineProto = build_user_api($account_id);

        $file_path = sprintf('public/account/%s/members_%s.csv', $account_id, $dialog_id);
        Storage::makeDirectory("public/account/{$account_id}");
        $csvfile = new \SplFileObject(Storage::path($file_path), 'w');
        // Add UTF-8 BOM header
        $csvfile->fwrite("\xEF\xBB\xBF");
        $csvfile->fputcsv(['account_id', 'first_name', 'username', 'phone', 'date']);

        $start_time = microtime(true); // Start time
        $exportTask->start_time = now();
        $exportTask->file_path = $file_path;
        $exportTask->save();

        $pwr_chat = $madelineProto->getPwrChat($dialog_id);
        foreach ($pwr_chat['participants'] as $participant) {
            $user = $participant['user'];
            $csvfile->fputcsv([$user['id'], $user['first_name']??'',  isset($user['username']) && $user['username']? "@{$user['username']}" : "", $user['phone']??"", isset($participant['date']) ? date("Y-m-d H:i:s", $participant['date']) : '']);
        }

        $end_time = microtime(true);
        $exportTask->end_time = now();
        $exportTask->execute_time = $end_time - $start_time;
        $exportTask->process_status = GroupMemberExport::STATUS_END;
        $exportTask->file_path = $file_path;
        $exportTask->save();
        $this->info('task finished');
        return 0;
    }
}
