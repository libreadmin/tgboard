<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin;

use App\Models\BotSetting;
use danog\MadelineProto\ParseMode;
use danog\MadelineProto\PluginEventHandler;
use danog\MadelineProto\EventHandler\Attributes\Cron;

class CronPlugin extends PluginEventHandler
{
    /**
     * Plugins may be enabled or disabled at startup
     * by returning true or false from this function.
     */
    public function isPluginEnabled(): bool
    {
        return true;
    }

    #[Cron(period: 60.0)]
    public function cronHour(): void
    {
        $self = $this->getSelf();
        $settings = BotSetting::where('bot_id', $self['id'])->where('key', 'cron_message')->get();
        foreach ($settings as $setting) {
            if ($setting && $setting->data['enabled']) {
                $current_hour = (int) date("G");
                $current_minute = (int) date("i");
                if ($current_hour == $setting->data['hour'] && $current_minute == $setting->data['minute']) {
                    $this->sendMessage(peer: $setting->data['dialog_id'],
                        message: filterTelegramHtml(str_replace('&nbsp;', '',$setting->data['message'])),
                        parseMode: ParseMode::HTML);
                }
            }
        }
    }
}
