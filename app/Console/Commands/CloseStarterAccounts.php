<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\StoreOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Stops the two accounts a new site starts with, without deleting them. It is told which admin keeps the site,
 * and does nothing unless that account really can sign in as an admin, so that nobody is locked out.
 */
class CloseStarterAccounts extends Command
{
    private const STARTERS = ['admin@cmptch.sa', 'teacher@cmptch.sa'];

    protected $signature = 'site:close-starter-accounts {keep : Email of the admin who keeps the site}';

    protected $description = 'Stop the accounts a new site starts with';

    public function handle(): int
    {
        $keep = strtolower(trim($this->argument('keep')));
        $admin = User::where('email', $keep)->where('is_active', true)->whereNotNull('email_verified_at')
            ->whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->exists();

        if (! $admin || in_array($keep, self::STARTERS, true)) {
            $this->error('NOTHING CHANGED: the account to keep is not an active admin.');

            return self::FAILURE;
        }

        foreach (self::STARTERS as $email) {
            $user = User::where('email', $email)->first();
            $user?->forceFill(['is_active' => false])->save();
            $this->line($email.': '.($user ? 'stopped' : 'not here'));
        }

        // Nobody can have paid before the site opened, so any number here deserves a look
        $this->line('Paid so far: '.Transaction::where('type', Transaction::TYPE_PAYMENT)->where('status', Transaction::STATUS_COMPLETED)->where('amount', '>', 0)->count()
            .' subscriptions, '.StoreOrder::where('status', StoreOrder::STATUS_PAID)->where('total', '>', 0)->count().' store orders');

        return self::SUCCESS;
    }
}
