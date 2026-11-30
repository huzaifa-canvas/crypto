<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * php artisan app:make-admin someone@example.com           → admin banao
 * php artisan app:make-admin someone@example.com --revoke  → wapas normal user
 */
class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email} {--revoke : Admin access wapas lo}';

    protected $description = 'Kisi user ko admin panel ka access do (ya wapas lo)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (!$user) {
            $this->error('User not found.');
            return self::FAILURE;
        }

        $user->role = $this->option('revoke') ? User::ROLE_USER : User::ROLE_ADMIN;
        $user->save();

        $this->info("{$user->email} is now: {$user->role}");

        return self::SUCCESS;
    }
}
