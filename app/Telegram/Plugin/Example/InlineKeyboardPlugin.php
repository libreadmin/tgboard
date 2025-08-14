<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin\Example;

use danog\MadelineProto\EventHandler\Filter\Combinator\FiltersAnd;
use danog\MadelineProto\EventHandler\Filter\FilterFromAdmin;
use danog\MadelineProto\EventHandler\Filter\FilterTextCaseInsensitive;
use danog\MadelineProto\EventHandler\Message;
use danog\MadelineProto\EventHandler\SimpleFilter\Incoming;
use danog\MadelineProto\PluginEventHandler;

class InlineKeyboardPlugin extends PluginEventHandler
{
    /**
     * Plugins may be enabled or disabled at startup
     * by returning true or false from this function.
     */
    public function isPluginEnabled(): bool
    {
        return true;
    }

    /**
     * Handle incoming updates from users, chats and channels.
     */
    #[FiltersAnd(new FilterTextCaseInsensitive('test'), new FilterFromAdmin())]
    public function handleMessage(Incoming&Message $message): void
    {
        if (!$this->isSelfBot()) return;

        $message->sendText('hello in test mode', replyMarkup: [
            '_' => 'replyInlineMarkup',
            'rows' => [
                [
                    '_' => 'keyboardButtonRow',
                    'buttons' => [
                        ['_' => 'keyboardButtonCallback', 'text' => 'button1', 'data' => '11'],
                        ['_' => 'keyboardButtonSwitchInline', 'text' => 'Need Help?', 'query' => 'help me', 'same_peer'=> true]
                    ]
                ],
                [
                    '_' => 'keyboardButtonRow',
                    'buttons' => [
                        ['_' => 'keyboardButtonUrl', 'text' => 'button3', 'url' => 'https://www.google.com/'],
                    ]
                ]
            ]
        ]);
    }

    /**
     * @param array $update
     * @return void
     */
    #[FilterFromAdmin]
    public function onUpdateBotCallbackQuery(array $update)
    {
        if (!$this->isSelfBot()) return;

        $this->messages->editMessage(id: $update['msg_id'], message: "button clicked", reply_markup: [
            '_' => 'replyInlineMarkup',
            'rows' => [
                [
                    '_' => 'keyboardButtonRow',
                    'buttons' => [
                        ['_' => 'keyboardButtonCallback', 'text' => 'button3', 'data' => '33'],
                        ['_' => 'keyboardButtonCallback', 'text' => 'button4', 'data' => '44']
                    ]
                ],
            ]
        ]);
    }

}
