<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Task\GroupChatFile;
use App\Models\Task\GroupChatFileRecord;
use App\Models\Task\GroupInviteFile;
use App\Models\Task\GroupInviteFileRecord;
use danog\MadelineProto\RemoteUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Class ImportChatFileCommand
 *
 * @usage php artisan telegram:task:import-invite {id}
 */
class ImportInviteFileCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:import-invite {id}';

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

        $groupChatFile = GroupInviteFile::find($id);

        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::path($groupChatFile->path));
        $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        array_shift($sheetData);

        foreach ($sheetData as $v) {
            if($v = array_filter($v)) {
                $model = new GroupInviteFileRecord();
                $model->invite_account = trim($v['A']);
                $model->file_id = $id;
                $model->status = 0;
                $model->account_id = 0;
                $model->save();
            }
        }
    }
}
