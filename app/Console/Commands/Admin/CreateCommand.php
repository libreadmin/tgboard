<?php

namespace App\Console\Commands\Admin;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Class InstallCommand
 *
 * @usage php artisan admin:create
 */
class CreateCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'admin:create';

    /**
     * The console command description.
     * @var string
     */
    protected $description = 'add admin super user';

    /**
     * InitAdmin constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     *
     * @return mixed
     */
    public function handle()
    {
        $this->info('Setting Admin user info');

        $email = $this->ask('What is admin email?');
        if (empty($email)) {
            $this->alert("email is not valid");
            return 1;
        }
        $user = User::where('email', $email)->first();
        if ($user) {
            $this->alert("[{$email}] is used");
            return 1;
        }

        $password = $this->secret('What is the password?');
        if (empty($password)) {
            $this->alert("password is not valid");
            return 3;
        }

        $newUser =  User::create([
            'name' => $email,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        if ($newUser) {
            $this->info("success: new user $email has been created.");
            return 0;
        }
    }
}
