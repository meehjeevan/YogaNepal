<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GrantAdminAccess extends Command
{
    protected $signature = 'site:grant-admin {email : Email of an existing user}';

    protected $description = 'Grant an existing user access to the Nepal Yoga Filament panel';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('User not found. Create the account with php artisan make:filament-user first.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();
        $this->info('Filament access granted.');

        return self::SUCCESS;
    }
}
