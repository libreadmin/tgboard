<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin;

use App\Models\BotSetting;
use danog\MadelineProto\ParseMode;
use danog\MadelineProto\PluginEventHandler;

class WelcomePlugin extends PluginEventHandler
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
     * A user has joined or left a specific chat
     */
    public function onUpdateChatParticipant(array $update): void
    {
        if (!isset($update['new_participant']) || !$update['new_participant']) return;

        // read welcome message config from database
        $self = $this->getSelf();
        $setting = BotSetting::where('bot_id', $self['id'])->where('key', 'welcome_message')->first();
        if ($setting && $setting->data['enabled']) {
            $msg = $setting->data['message'];
        }

        if (isset($update['new_participant']['user_id']) && $update['new_participant']['user_id']) {
            $new_uid = $update['new_participant']['user_id'];
            try {
                $participant = $this->channels->getParticipant(channel: $update['channel_id'], participant: $new_uid);
                if ($participant && $participant['users']) {
                    $user = $participant['users'][0];
                    $first_name = $user['first_name'] ?? '';
                    $username = $user['username'] ?? '';
                }
            } catch (\Throwable $e) {
                $first_name = '';
                $username = '';
            }
        } else {
            $new_uid = 0;
            $first_name = '';
            $username = '';
        }

        if (!empty($msg) && $new_uid) {
            // @see https://docs.madelineproto.xyz/API_docs/methods/messages.sendMessage.html#usage-of-parse-mode
            if ($first_name) {
                $who = $first_name;
            } else if ($username) {
                $who = $username;
            } else {
                $who = "🎊";
            }
            $this->sendMessage($update['chat_id'],
                sprintf('<a href="mention:%s">%s</a> %s', $new_uid, $who, $msg),
                ParseMode::HTML);
        }
    }

    /**
     *  A participant has left, joined, was banned or admined in a channel or supergroup
     */
    public function onUpdateChannelParticipant(array $update): void
    {
        if (!isset($update['new_participant']) || !$update['new_participant']) return;

        // read welcome message config from database
        $self = $this->getSelf();
        $setting = BotSetting::where('bot_id', $self['id'])->where('key', 'welcome_message')->first();
        if ($setting && $setting->data['enabled']) {
            $msg = $setting->data['message'];
        }

        if (isset($update['new_participant']['user_id']) && $update['new_participant']['user_id']) {
            $new_uid = $update['new_participant']['user_id'];
            try {
                $participant = $this->channels->getParticipant(channel: $update['channel_id'], participant: $new_uid);
                if ($participant && $participant['users']) {
                    $user = $participant['users'][0];
                    $first_name = $user['first_name'] ?? '';
                    $username = $user['username'] ?? '';
                }
            } catch (\Throwable $e) {
                $first_name = '';
                $username = '';
            }
        } else {
            $new_uid = 0;
            $first_name = '';
            $username = '';
        }

        if (!empty($msg) && $new_uid) {
            // @see https://docs.madelineproto.xyz/API_docs/methods/messages.sendMessage.html#usage-of-parse-mode
            if ($first_name) {
                $who = $first_name;
            } else if ($username) {
                $who = $username;
            } else {
                $who = "🎊";
            }
            $this->sendMessage($update['channel_id'],
                sprintf('<a href="mention:%s">%s</a> %s', $new_uid, $who, $msg),
                ParseMode::HTML);
        }
    }
}
