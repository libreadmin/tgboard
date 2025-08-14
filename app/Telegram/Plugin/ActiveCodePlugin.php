<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin;

use Amp\Http\Client\Request;
use danog\MadelineProto\EventHandler\Filter\FilterRegex;
use danog\MadelineProto\EventHandler\Message\GroupMessage;
use danog\MadelineProto\EventHandler\Message\PrivateMessage;
use danog\MadelineProto\EventHandler\SimpleFilter\Incoming;
use danog\MadelineProto\PluginEventHandler;

class ActiveCodePlugin extends PluginEventHandler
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
    #[FilterRegex('/^([a-zA-Z0-9]{10})$/')]
    public function handlePrivateMessage(Incoming&PrivateMessage $message): void
    {
        $this->logger(json_encode([__METHOD__, $message]));

        $webhook_url = env('TG_ACTIVE_CODE_WEBHOOK');
        if (empty($webhook_url)) {
            return;
        }

        if (filter_var($webhook_url, FILTER_VALIDATE_URL) === FALSE) {
            $this->logger("Invalid active code webhook: {$webhook_url}");
            return;
        }

        preg_match('/^([a-zA-Z0-9]{10})$/', $message->message, $matches);
        $code = $matches[1];

        $sender = $this->getInfo($message->senderId);

        if ($sender['type'] == 'user' && isset($sender['User']['first_name'])) {
            $first_name = $sender['User']['first_name'] ?? '';
            $phone = $sender['User']['phone'] ?? '';
            $username = $sender['User']['username'] ?? '';
            $lang_code = $sender['User']['lang_code'] ?? '';
            $sender_id = $message->senderId ?? '';

            $request = new Request($webhook_url, "POST");
            $request->setBody(json_encode(compact('code', 'first_name', 'sender_id', 'phone', 'username', 'lang_code')));
            $request->setHeader('Content-Type', 'application/json; charset=utf-8');
            $request->setHeader('Accept', 'application/json');

            $response = $this->getHTTPClient()->request($request);
            $res = $response->getBody()->buffer();
            $res_json = json_decode($res, true);
            if (json_last_error() == JSON_ERROR_NONE) {
                if (isset($res_json['code'])) {
                    if ($res_json['code'] == 0) {
                        // 成功
                        $message->sendText($res_json['message']);
                        return;
                    } else if ($res_json['code'] == 1) {
                        // 验证码不存在
                        $message->sendText($res_json['message']);
                        return;
                    }
                }
            }
            $this->logger("Invalid Response: {$res}");
        }
    }


    /**
     * Handle incoming updates from users, chats and channels.
     */
    #[FilterRegex('/^([a-zA-Z0-9]{10})$/')]
    public function handleGroupMessage(Incoming&GroupMessage $message): void
    {
        $webhook_url = env('TG_ACTIVE_CODE_WEBHOOK');
        if (empty($webhook_url)) {
            return;
        }

        if (filter_var($webhook_url, FILTER_VALIDATE_URL) === FALSE) {
            $this->logger("Invalid active code webhook: {$webhook_url}");
            return;
        }

        preg_match('/^([a-zA-Z0-9]{10})$/', $message->message, $matches);
        $code = $matches[1];
        $sender_id = $message->senderId ?? '';

        $request = new Request($webhook_url, "POST");
        $request->setBody(json_encode(compact('code', 'sender_id')));
        $request->setHeader('Content-Type', 'application/json; charset=utf-8');
        $request->setHeader('Accept', 'application/json');

        $response = $this->getHTTPClient()->request($request);
        $res = $response->getBody()->buffer();
        $res_json = json_decode($res, true);
        if (json_last_error() == JSON_ERROR_NONE) {
            if (isset($res_json['code'])) {
                if ($res_json['code'] == 0) {
                    // 成功
                    $message->sendText($res_json['message']);
                    return;
                } else if ($res_json['code'] == 1) {
                    // 验证码不存在
                    $message->sendText($res_json['message']);
                    return;
                }
            }
        }
        $this->logger("Invalid Response: {$res}");
    }
}
