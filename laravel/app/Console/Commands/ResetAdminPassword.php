<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetAdminPassword extends Command
{
    protected $signature = 'site:reset-admin-password {email : Email of an existing user}';

    protected $description = 'Reset a Nepal Yoga account password using hidden terminal prompts';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $user = User::where('email', trim($this->argument('email')))->first();
        if (! $user) {
            $this->error('User not found. Use the current account email or create an account with php artisan make:filament-user.');

            return self::FAILURE;
        }

        $password = $this->secret('New password', false);
        $confirmation = $this->secret('Confirm new password', false);
        $validator = Validator::make([
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => null,
        ])->save();

        $this->info('Password updated.');

        return self::SUCCESS;
    }
}
