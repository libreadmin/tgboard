<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/5/1 11:22
 */

namespace App\Telegram;

use App\Telegram\Plugin\ActiveCodePlugin;
use App\Telegram\Plugin\CronPlugin;
use App\Telegram\Plugin\DebugPlugin;
use App\Telegram\Plugin\SpamPlugin;
use App\Telegram\Plugin\Example;
use App\Telegram\Plugin\WelcomePlugin;
use danog\MadelineProto\EventHandler\Plugin\RestartPlugin;
use danog\MadelineProto\SimpleEventHandler;

class EventHandler extends SimpleEventHandler
{
    /**
     * Get peer(s) where to report errors.
     *
     * @return int|string|array
     */
    public function getReportPeers()
    {
        return [env('TG_ADMIN')];
    }

    /**
     * Returns a set of plugins to activate.
     *
     * See here for more info on plugins: https://docs.madelineproto.xyz/docs/PLUGINS.html
     */
    public static function getPlugins(): array
    {
        return [
            // Offers a /restart command to admins that can be used to restart the bot, applying changes.
            // Make sure to run in a bash while loop when running via CLI to allow self-restarts.
            RestartPlugin::class,

            DebugPlugin::class,
            SpamPlugin::class,
            WelcomePlugin::class,
            ActiveCodePlugin::class,
            CronPlugin::class,
            Example\InlineKeyboardPlugin::class,
            Example\InlineQueryPlugin::class,
            Example\SetBotCommandsPlugin::class
        ];
    }

    /**
     * Initialization logic.
     */
    public function onStart(): void
    {
        $this->sendMessageToAdmins("The TG-Board EventHandler Started!");
    }
}
