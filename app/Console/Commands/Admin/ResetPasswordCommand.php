<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Class ResetPasswordCommand
 *
 * @usage php artisan admin:password
 */
class ResetPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:password';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset Password';

    /**
     * ResetPassword constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @return mixed
     */
    public function handle()
    {
        $this->info($this->description);
        $input = $this->ask("What is email?");
        $user = User::where('email', $input)->first();

        if (empty($user)) {
            $this->alert("[{$input}] is not found");
            return 2;
        }

        $password = $this->secret('What is the new password?');
        if (empty($password)) {
            $this->alert("password is not valid");
            return 3;
        }

        $user->password = Hash::make($password);

        if ($user->save()) {
            $this->info("success: password has been reset");
            return 0;
        }
    }
}
