<?php

namespace App\Console\Commands\Telegram\Demo;

use danog\MadelineProto\Settings;
use Illuminate\Console\Command;
use Amp\CancelledException;
use Amp\CompositeCancellation;
use danog\MadelineProto\API;
use danog\MadelineProto\Tools;

/**
 * @usage php artisan telegram:demo:login
 */
class Login extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:demo:login';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'login an user';

    /**
     * Execute the console command.
     */
    public function handle(Settings $settings)
    {
        $MadelineProto = new \danog\MadelineProto\API(storage_path("tg_session/demo"), $settings);
        do {
            $qr = $MadelineProto->qrLogin();
            if (!$qr) {
                if ($MadelineProto->getAuthorization() === API::WAITING_PASSWORD) {
                    $MadelineProto->complete2faLogin(Tools::readLine('Please enter your password (hint ' . $MadelineProto->getHint() . '): '));
                }
                // If null, we're already logged in
                return;
            }

            echo $qr->getQRText();  // Print QR code in text format

            $expire = $qr->getExpirationCancellation();
            $login = $qr->getLoginCancellation();

            $cancel = new CompositeCancellation($expire, $login);

            try {
                $result = Tools::readLine("Enter your phone number, or scan the above QR code to login: ", $cancel);
                break;
            } catch (CancelledException $e) {
                if ($login->isRequested()) {
                    echo(PHP_EOL . PHP_EOL . "QR code login successful!" . PHP_EOL);
                    if ($MadelineProto->getAuthorization() === API::WAITING_PASSWORD) {
                        $MadelineProto->complete2faLogin(Tools::readLine('Please enter your password (hint ' . $MadelineProto->getHint() . '): '));
                    }
                    return;
                }
                echo(PHP_EOL . "The QR code expired, generating a new one..." . PHP_EOL);
            }
        } while (true);

        $MadelineProto->phoneLogin($result);
        $authorization = $MadelineProto->completePhoneLogin(Tools::readLine('Enter the phone code: '));
        if ($authorization['_'] === 'account.password') {
            $MadelineProto->complete2falogin(Tools::readLine('Please enter your password (hint ' . $authorization['hint'] . '): '));
        }
        if ($authorization['_'] === 'account.needSignup') {
            $MadelineProto->completeSignup(Tools::readLine('Please enter your first name: '), Tools::readline('Please enter your last name (can be empty): '));
        }
        return 0;
    }
}
