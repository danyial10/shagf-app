<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use App\Mail\PackageExpiryNotification;
use Illuminate\Support\Facades\Mail;
use App\Order;
use Illuminate\Support\Facades\Log;
use App\Jobs\SendNotificationBeforePackageExpiration;

class SendPackageExpiryEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'emails:send-expiry-alerts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send emails to users whose latest package expires within 5 days';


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
        $now = Carbon::now();
        $in5Days = $now->copy()->addDays(5);

        $latestOrderIds = Order::selectRaw('MAX(id) as id')
            ->groupBy('user_id')
            ->pluck('id');

        $orders = Order::with('user.userProfile', 'orderitem.product')
            ->whereIn('id', $latestOrderIds)
            ->whereDate('expiry_date', '<=', $in5Days)
            ->whereDate('expiry_date', '>=', $now)
            ->whereNull('expiry_email_sent_at')
            ->get();

        Log::info('orders', [$orders]);

        foreach ($orders as $order) {
            try {
                if ($order->user && $order->user->email) {
                    Mail::to($order->user->email)->queue(new PackageExpiryNotification($order));

                    // Update flag only if mail was queued successfully
                    $order->expiry_email_sent_at = now();
                    $order->save();
                }
            } catch (\Exception $e) {
                // Log mail failure but do NOT stop the loop or prevent job dispatch
                Log::error("Failed to send expiry email for order ID {$order->id}", ['error' => $e->getMessage()]);
            }
        }

        // Dispatch job regardless of email success/failure
        try {
            SendNotificationBeforePackageExpiration::dispatch()->onQueue('notifications');
            $this->info('Job dispatched successfully.');
            Log::info('Subscription expiration notification job dispatched');
        } catch (\Exception $e) {
            $this->error('Failed to dispatch job: ' . $e->getMessage());
            Log::error('Failed to dispatch subscription expiration job', ['error' => $e->getMessage()]);
        }
    }
}