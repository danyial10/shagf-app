<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use App\ServiceProviderSlot;
use App\Order;
use Illuminate\Support\Facades\Log;
class AutoConfirmSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'autoconfirm:sessions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        Log::info('Auto confirm sessions every 6 hours');

        $sessions = ServiceProviderSlot::where('status', 'completed')
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', Carbon::now()->subDays(2))
            ->get();

        foreach ($sessions as $data) {

            // Skip if already confirmed/rejected
            if (in_array($data->status, ['confirmed', 'rejected'])) {
                continue;
            }

            // ✅ AUTO CONFIRM
            $data->status = 'confirmed';
            $data->save();

            // ✅ UPDATE ORDER STATUS (same logic as confirmSession)
            $order = Order::with('orderitems.product')
                ->where('id', $data->order_id)
                ->first();

            if ($order) {
                $no_of_sessions = $order->orderitems[0]->product->sessions;

                $availed = ServiceProviderSlot::where('order_id', $data->order_id)
                    ->whereIn('status', ['confirmed', 'rejected'])
                    ->count();

                if ($no_of_sessions == $availed) {
                    $order->order_status_id = 5;
                    $order->save();
                }
            }

            Log::info("Auto confirmed session ID: " . $data->id);
        }

        Log::info('Auto confirm sessions cron end');
    }
}
