<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Task\GroupChatFile;
use App\Models\Task\GroupChatFileRecord;
use danog\MadelineProto\RemoteUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Class ImportChatFileCommand
 *
 * @usage php artisan telegram:task:import-record {id}
 */
class ImportChatFileCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:import-record {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import file';

    /**
     * ResetPassword constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @return mixed
     */
    public function handle()
    {
        $id = $this->argument('id');

        $groupChatFile = GroupChatFile::find($id);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::path($groupChatFile->path));
        $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        array_shift($sheetData);

        foreach ($sheetData as $v) {
            if($v = array_filter($v)) {
                $model = new GroupChatFileRecord();
                $model->content = trim($v['A']);
                $model->file_id = $id;
                $model->is_send = 0;

                $v['B'] = $v['B'] ?? GroupChatFileRecord::MESSAGE_TXT;
                switch (strtoupper(trim($v['B']))) {
                    case '文件':
                        $model->message_type = GroupChatFileRecord::MESSAGE_DOCUMENT;
                        break;
                    case '音频':
                        $model->message_type = GroupChatFileRecord::MESSAGE_AUDIO;
                        break;
                    case 'GIF':
                        $model->message_type = GroupChatFileRecord::MESSAGE_GIF;
                        break;
                    case '照片':
                        $model->message_type = GroupChatFileRecord::MESSAGE_PHOTO;
                        break;
                    case '视频':
                        $model->message_type = GroupChatFileRecord::MESSAGE_VIDEO;
                        break;
                    default:
                        $model->message_type = GroupChatFileRecord::MESSAGE_TXT;
                }
                $model->account_id = 0;
                $model->save();
            }
        }
    }
}
