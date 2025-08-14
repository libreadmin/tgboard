<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/5/1 11:22
 */

namespace App\Telegram;

use App\Events\NewTGMessage;

use danog\MadelineProto\EventHandler\Message;
use danog\MadelineProto\EventHandler\Filter\FilterIncoming;
use danog\MadelineProto\SimpleEventHandler;
use danog\MadelineProto\EventHandler\Attributes\Handler;
use danog\MadelineProto\EventHandler\Attributes\Cron;

class MessageReceiveHandler extends SimpleEventHandler
{
    /**
     * Handle incoming updates from users, chats and channels.
     */
    #[Handler]
    public function handleMessage(Message $message): void
    {
        $self = $this->getSelf();

        // debug media 消息
        if ($message->media) {
            $this->logger($message);
        }

        broadcast(new NewTGMessage($self['id'], $message->chatId, $message->senderId,
            $message->message ?: ($message->media ? "[多媒体消息]  {$message->media->fileName}" : '[未知消息]'),
            date("Y-m-d H:i:s", $message->date)
        ));
    }
}
