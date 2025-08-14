<?php

namespace App\Console\Commands\Telegram;

use App\Models\Account;
use App\Models\Bot;
use App\Telegram\EventHandler;
use App\Telegram\MessageReceiveHandler;
use danog\MadelineProto\API;
use danog\MadelineProto\Exception;
use danog\MadelineProto\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * @usage php artisan telegram:handle-update {path}
 */
class HandleUpdate extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:handle-update {path}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'subscribe telegram event for bot user';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle(Settings $settings)
    {
        $path = $this->argument('path');
        EventHandler::startAndLoop($path, $settings);
    }
}
