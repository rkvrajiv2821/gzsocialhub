<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create the administrator, or reset their password';

    public function handle(): int
    {
        $email = (string) $this->ask('Email');
        $password = (string) $this->secret('Password (at least 12 characters)');

        $validator = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email'],
            'password' => ['required', 'min:12'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        // Single-administrator application.
        if (User::where('email', '!=', $email)->exists()) {
            $this->error('An administrator with a different email already exists.');

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => 'Administrator', 'password' => $password]);
        $this->info('Administrator saved.');

        return self::SUCCESS;
    }
}
