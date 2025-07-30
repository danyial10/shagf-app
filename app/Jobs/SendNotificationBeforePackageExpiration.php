<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Http\Controllers\CommonController;
use App\Order;
use App\Device_token;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendNotificationBeforePackageExpiration implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        $now = Carbon::now();
        $in5Days = $now->copy()->addDays(5);

        $latestOrderIds = Order::selectRaw('MAX(id) as id')
            ->groupBy('user_id')
            ->pluck('id');

        $orders = Order::with('user.userProfile', 'orderItem.product')->whereIn('id', $latestOrderIds)
            ->whereDate('expiry_date', '<=', $in5Days)
            ->whereDate('expiry_date', '>=', $now)
            ->whereNull('expiry_notification_sent_at') // <-- Only if not emailed yet
            ->with('user')
            ->get();

        log::info("test job", [$orders]);

        foreach ($orders as $order) {
            $this->sendNotification($order);
        }
    }
    protected function sendNotification($order)
    {
        $user = $order->user;
        log::info("userrr", [$user->mobileno]);

        if (!$user) {
            return;
        }

        $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();

        $sendData['message_en'] = "";
        $sendData['message_ar'] = "";
        $sendData['message'] = "Dear {$order->user->userprofile->name},\nYour current package {$order->orderitem->product->title} is expiring on " 
        . Carbon::parse($order->expiry_date)->format('d M Y') . 
        ".\nPlease renew it soon to avoid interruption of services.";
        $sendData['subject'] = "Your Package is Expiring Soon";
        $sendData['subject_ar'] = "";
        $sendData['customer'] = $user;
        $sendData['sms'] =  false;
        $sendData['email'] =  false;
        $sendData['push'] =  "active";
        log::info("tokeeen", [$sendData['customer_tokens']]);


        (new CommonController())->SendNotification($sendData);

        $order->expiry_notification_sent_at = now();
        $order->save();
    }
}