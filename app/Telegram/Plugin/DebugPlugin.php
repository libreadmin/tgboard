<?php declare(strict_types=1);
/**
 * Created by PhpStorm.
 * Date: 2024/10/29 09:38
 */

namespace App\Telegram\Plugin;

use danog\MadelineProto\PluginEventHandler;

class DebugPlugin extends PluginEventHandler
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
     * catches all updates that aren’t catched by any other filter
     */
    public function onAny(array $update): void
    {
        $this->logger(json_encode([__METHOD__, $update]));
    }
}
