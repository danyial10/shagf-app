<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Cake_category;
use DB;

class AutoDeactivateCategory extends Command
{
    protected $signature = 'category:auto-deactivate';
    protected $description = 'Turn off limited-time category that have reached their expiration date';

    public function handle()
    {
        $now = now();

        // Target rows where status is still active, but the end_date has completely passed
        $deactivated = DB::table('cake_categories')
            ->where('status', 'active') 
            ->whereNotNull('end_date')
            ->where('end_date', '<', $now) // Meaning: end_date is in the past compared to right now
            ->update(['status' => 'inactive']); 

        $this->info("Deactivated {$deactivated} expired promotional packages.");
    }
}
