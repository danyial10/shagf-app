<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Cake;

class AutoDeactivatePromoPackages extends Command
{
    protected $signature = 'packages:auto-deactivate';
    protected $description = 'Turn off limited-time packages that have reached their expiration date';

    public function handle()
    {
        // Find packages where the expiration date has passed, and turn them inactive
        $deactivated = Cake::where('status', 'active') // Or whatever your active flag is (e.g., 1)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now())
            ->update(['status' => 'inactive']); // Adjust 'inactive' to your DB value (e.g., 0)

        $this->info("Deactivated {$deactivated} expired promotional packages.");
    }
}
