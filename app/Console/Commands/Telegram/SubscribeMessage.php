<?php

namespace App\Console\Commands\Telegram;

use App\Telegram\MessageReceiveHandler;
use danog\MadelineProto\Exception;
use danog\MadelineProto\Settings;
use Illuminate\Console\Command;

/**
 * @usage php artisan subscribe:message {path}
 */
class SubscribeMessage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscribe:message {path}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'subscribe telegram message for user';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle(Settings $settings)
    {
        $path = $this->argument('path');
        MessageReceiveHandler::startAndLoop($path, $settings);
    }
}
