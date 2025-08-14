<?php

namespace App\Providers;

use danog\MadelineProto\Logger as MadelineProtoLogger;
use danog\MadelineProto\Settings;
use danog\MadelineProto\Stream\Proxy\HttpProxy;
use danog\MadelineProto\Stream\Proxy\SocksProxy;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Contracts\Foundation\Application;
use danog\MadelineProto\Settings\Database\Mysql;
use danog\MadelineProto\Settings\Database\Redis;
use danog\MadelineProto\Settings\Logger as LoggerSettings;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(Settings::class, function (Application $app) {
            $settings = new Settings;
            $settings->getAppInfo()->setApiId(env('TG_API_ID'))->setApiHash(env('TG_API_HASH'));
            $settings->getConnection()->setPingInterval(300);
            $settings->getSerialization()->setInterval(120);

            if (config('tgproxy.database') == 'mysql') {
                $db = new Mysql();
                $db->setUri(sprintf('tcp://%s:%s', config('database.connections.mysql.host'), config('database.connections.mysql.port')))
                    ->setPassword(config('database.connections.mysql.password'))
                    ->setUsername(config('database.connections.mysql.username'))
                    ->setDatabase(config('database.connections.mysql.database'));
                $settings->setDb($db);
            } else if (config('tgproxy.database') == 'redis') {
                $db = new Redis();
                $db->setUri(sprintf('redis://%s:%s', config('database.redis.default.host'), config('database.redis.default.port')))
                    ->setDatabase(15);
                if (config('database.redis.default.password')) {
                    $db->setPassword(config('database.redis.default.password'));
                }
                $settings->setDb($db);
            }

            $logger = (new LoggerSettings);
            $logger->setExtra(storage_path('logs/MadelineProto.log'))
                ->setMaxSize(25 * 1024 * 1024)
                ->setType(MadelineProtoLogger::FILE_LOGGER);
            $settings->setLogger($logger);

            // add proxy
            if (config('tgproxy.enabled')) {
                foreach (config('tgproxy.http') as $v) {
                    $settings->getConnection()->addProxy(
                        HttpProxy::class,
                        array_filter($v)
                    );
                }
                foreach (config('tgproxy.socks') as $v) {
                    $settings->getConnection()->addProxy(
                        SocksProxy::class,
                        array_filter($v)
                    );
                }
            }

            return $settings;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if(str_starts_with(env('APP_URL'), 'https')) {
            URL::forceScheme('https');
        }
    }
}
