<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class Install extends Command
{
    protected $signature = 'app:install';

    protected $description = 'Set up the database, brands and first administrator (safe to run again)';

    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--force' => true]);

        if (User::exists()) {
            $this->info('An administrator already exists; left unchanged.');

            return self::SUCCESS;
        }

        $admin = config('social.admin');
        if (! filter_var($admin['email'], FILTER_VALIDATE_EMAIL) || strlen((string) $admin['password']) < 12) {
            $this->error('Set ADMIN_EMAIL and ADMIN_PASSWORD (12+ characters) in .env, or run admin:create.');

            return self::FAILURE;
        }

        User::create(['name' => $admin['name'], 'email' => $admin['email'], 'password' => $admin['password']]);
        $this->warn('Administrator created. Now delete ADMIN_PASSWORD from .env.');

        return self::SUCCESS;
    }
}
