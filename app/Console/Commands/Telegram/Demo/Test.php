<?php

namespace App\Console\Commands\Telegram\Demo;

use danog\MadelineProto\Settings;
use Illuminate\Console\Command;


/**
 * @usage php artisan telegram:demo:test
 */
class Test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:demo:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check MadelineProto API is Working';

    /**
     * Execute the console command.
     */
    public function handle(Settings $settings)
    {
        $MadelineProto = new \danog\MadelineProto\API('storage/tg_session/demo/bot/5982419574', $settings);

        $this->info(sprintf("getSelf():\t\t%s", json_encode($MadelineProto->getSelf())));

        $dialogs = $MadelineProto->getDialogIds();
        $this->info(sprintf("all chats getDialogIds():\t%s", json_encode($dialogs)));


        $MadelineProto->sendMessage();
        foreach ($dialogs as $pear) {
            try {
                echo sprintf("get members getPwrChat(): \t %s \n", json_encode($MadelineProto->getInfo($pear)));
            } catch (\Exception $e) {
                $this->error(sprintf("get members getPwrChat(): %s [%s] ", $e->getMessage(), $pear));
            }
        }

        return 0;
    }
}
