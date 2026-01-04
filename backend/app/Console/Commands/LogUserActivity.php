<?php

namespace App\Console\Commands;

use App\Models\UserActivityLog;
use Illuminate\Console\Command;

class LogUserActivity extends Command
{
    protected $signature = 'activity:cleanup {--days=90}';
    protected $description = 'Clean up old user activity logs';

    public function handle()
    {
        $days = $this->option('days');
        $deleted = UserActivityLog::where('created_at', '<', now()->subDays($days))->delete();

        $this->info("Deleted {$deleted} old activity logs.");
    }
}

