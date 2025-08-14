<?php

namespace App\Console\Commands\Telegram\Demo;

use danog\MadelineProto\API;
use Illuminate\Console\Command;


/**
 * @usage php artisan telegram:demo:test-bot
 */
class TestBot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:demo:test-bot';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check MadelineProto API is Working';

    /**
     * Execute the console command.
     * @link https://core.telegram.org/bots/features#keyboards
     */
    public function handle()
    {
        $MadelineProto = new API('storage/tg_session/demo/bot/' . env('TG_API_ID'));
        $this->info(sprintf("getSelf():\t\t%s", json_encode($MadelineProto->getSelf())));
        $this->info(sprintf("getAdminIds():\t\t%s", json_encode($MadelineProto->getAdminIds())));

//        $this->testBotMenu($MadelineProto);
//        $this->testGetDialogIds($MadelineProto);

//        $this->testCreateInviteLink($MadelineProto);
//        $this->testRemoveInviteLink($MadelineProto);
//        $this->testInlineButton($MadelineProto);
//        $this->testSendMessage($MadelineProto);
//        $this->testInlineButton($MadelineProto);

        return 0;
    }

    /**
     * Only has a single menu button
     * @param $MadelineProto
     * @return void
     */
    public function testBotMenu(API $MadelineProto)
    {
        $menuButton = $MadelineProto->bots->getBotMenuButton();
        $this->info(sprintf("getBotMenuButton():\t\t%s", json_encode($menuButton)));

//        $MadelineProto->bots->setBotMenuButton(button: ['_' => 'botMenuButton', 'text' => 'Google', 'url' => 'https://www.google.com/']);
        $MadelineProto->bots->setBotMenuButton(button: ['_' => 'botMenuButton', 'text' => 'Bing', 'url' => 'https://www.bing.com/']);
        $MadelineProto->bots->setBotMenuButton(button: ['_' => 'botMenuButtonCommands']); // can reset link when no commands available

        //scope @link https://tl.telethon.dev/types/bot_command_scope.html
//        $botCommands = $MadelineProto->bots->getBotCommands(scope: ['_' => 'botCommandScopeDefault']);
//        $this->info(sprintf("getBotCommands():\t\t%s", json_encode($botCommands)));
//        $MadelineProto->bots->setBotCommands(scope: ['_' => 'botCommandScopeDefault'],
//            commands: [
//                ['_' => 'botCommand', 'command' => 'test', 'description' => 'for test']
//            ]);
//        $MadelineProto->bots->resetBotCommands(scope: ['_' => 'botCommandScopeDefault']);
    }


    /**
     * @param $MadelineProto
     *
     * Getting all chats
     *
     * @return void
     * @link https://docs.madelineproto.xyz/docs/DIALOGS.html
     */
    public function testGetDialogIds(API $MadelineProto)
    {
        $dialogs = $MadelineProto->getDialogIds();
        $this->info(sprintf("all chats getDialogIds():\t%s", json_encode($dialogs)));


        foreach ($dialogs as $pear) {
            try {
                echo sprintf("get members getPwrChat(): \t %s \n", json_encode($MadelineProto->getPwrChat($pear)));
            } catch (\Exception $e) {
                $this->error(sprintf("get members getPwrChat(): %s [%s] ", $e->getMessage(), $pear));
            }
        }
    }


    /**
     * @param API $MadelineProto
     * @return void
     */
    public function testSendMessage(API $MadelineProto)
    {
        $MadelineProto->messages->sendMessage(peer: 1263805114, message: 'Dummy');
    }

    /**
     * @param $MadelineProto
     *
     * keyboardButton
     * @return void
     */
    public
    function testInlineButton(API $MadelineProto)
    {
        $MadelineProto->messages->sendMessage(peer: 1263805114,
            message: 'Dummy',
            reply_markup: [
                '_' => 'replyInlineMarkup',
                'rows' => [
                    [
                        '_' => 'keyboardButtonRow', 'buttons' =>
                        [
                            ['_' => 'keyboardButtonUrl', 'text' => 'google', 'url' => 'https://google.com'],
                            ['_' => 'keyboardButtonCallback', 'text' => 'callback', 'data' => 'hello dummy'],
                        ]
                    ],
                    [
                        '_' => 'keyboardButtonRow', 'buttons' =>
                        [
                            ['_' => 'keyboardButtonUrl', 'text' => 'bing', 'url' => 'https://bing.com'],
                        ]
                    ],
                ]
            ]
        );
    }

    public function testCreateInviteLink(API $MadelineProto)
    {
        $ExportedChatInvite = $MadelineProto->messages->exportChatInvite(peer: -1002090997669, title: 'u_' . rand());
        $this->info(sprintf("exportChatInvite():\t\t%s", json_encode($ExportedChatInvite)));
    }

}
