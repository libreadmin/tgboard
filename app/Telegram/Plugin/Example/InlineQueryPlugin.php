<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin\Example;

use danog\MadelineProto\PluginEventHandler;

/**
 * inline functionality has to be enabled via @BotFather
 */
class InlineQueryPlugin extends PluginEventHandler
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
     * @param array $update
     * @return void
     */
    public function onUpdateBotInlineQuery(array $update): void
    {
        $this->messages->setInlineBotResults(query_id: $update["query_id"], results: [
            [
                '_' => 'inputBotInlineResult',
                'id' => '123-123-123',
                'type' => 'article',
                'title' => $update['query'] ?: "inline query test",
                'send_message' => [
                    '_' => 'inputBotInlineMessageText', 'message' => $update['query'] ?: "inline query test",
                ]
            ]
        ]);
    }


    /**
     * To know which of the provided results your users are sending to their chat partners,
     * send @Botfather the /setinlinefeedback command
     *
     * @param array $update
     * @return void
     */
    public function onUpdateBotInlineSend(array $update): void
    {
    }
}
