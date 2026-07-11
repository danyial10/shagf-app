<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Device_token;

class PurgeInvalidDeviceTokens extends Command
{
    protected $signature = 'tokens:purge-invalid {--dry-run : Only report how many would be removed}';
    protected $description = 'Soft-delete accumulated junk device tokens (empty / null / undefined / too short) that silently block push';

    public function handle()
    {
        // Real FCM/APNs tokens are long; anything empty, "null", "undefined" or
        // shorter than 20 chars cannot receive a push.
        $query = Device_token::where(function ($q) {
            $q->whereNull('token')
              ->orWhereRaw('CHAR_LENGTH(TRIM(token)) < 20');
        });

        $count = $query->count();

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$count} invalid device tokens would be removed.");
            return;
        }

        $query->delete(); // soft delete (SoftDeletes)

        $this->info("Soft-deleted {$count} invalid device tokens.");
    }
}
