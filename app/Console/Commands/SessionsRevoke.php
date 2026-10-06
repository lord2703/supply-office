<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Signs every user out on every device: deletes all sessions and clears the
 * "remember me" tokens. For emergencies, e.g. a leaked password or APP_KEY
 * (see docs/DEPLOYMENT.md, "If there is a security incident").
 */
class SessionsRevoke extends Command
{
    protected $signature = 'sessions:revoke {--force : Don\'t ask for confirmation}';

    protected $description = 'Sign out all users on all devices';

    public function handle(): int
    {
        if (!$this->option('force') && !$this->confirm('Sign out ALL users on all devices?')) {
            $this->line('Cancelled.');
            return self::SUCCESS;
        }

        $driver = config('session.driver');
        $sessions = match ($driver) {
            'database' => DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->delete(),
            'file'     => $this->deleteSessionFiles(),
            default    => null,
        };

        // Without this, a "remember me" cookie would sign the user straight back in.
        $users = User::whereNotNull('remember_token')->update(['remember_token' => null]);

        if ($sessions === null) {
            $this->warn("Sessions are stored with the \"$driver\" driver, which this command can't clear; "
                . 'clear that store, or change APP_KEY to make every session unreadable.');
        } else {
            $this->info("Deleted $sessions session(s).");
        }
        $this->info("Cleared \"remember me\" for $users user(s). Everyone must sign in again.");

        ActivityLog::record('sessions.revoke', 'All users were signed out on all devices (sessions:revoke).');

        return self::SUCCESS;
    }

    private function deleteSessionFiles(): int
    {
        $files = array_filter(File::files(config('session.files')), fn ($f) => $f->getFilename() !== '.gitignore');
        File::delete(array_map(fn ($f) => $f->getPathname(), $files));

        return count($files);
    }
}
