<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteAdmin extends Command
{
    protected $signature = 'users:promote-admin {email : Email address of the registered account}';

    protected $description = 'Grant administrator access to an existing account';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower(trim($this->argument('email'))))->first();
        if (! $user) {
            $this->error('No account exists with that email address.');

            return self::FAILURE;
        }

        $user->update(['role' => 'admin', 'is_active' => true]);
        $this->info("Administrator access granted to {$user->email}.");

        return self::SUCCESS;
    }
}
