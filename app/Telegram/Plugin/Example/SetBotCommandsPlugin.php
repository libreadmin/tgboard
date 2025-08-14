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

class SetBotCommandsPlugin extends PluginEventHandler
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
    #[FiltersAnd(new FilterTextCaseInsensitive('menu'), new FilterFromAdmin())]
    public function handleMessage(Incoming&Message $message): void
    {
        $this->bots->setBotCommands(
            scope: ['_' => 'botCommandScopeDefault'],
            commands: [
                ['_' => 'botCommand', 'command' => 'restart', 'description' => 'restart bot']
            ]);
    }
}
