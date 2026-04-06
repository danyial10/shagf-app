<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Http\Controllers\CommonController;
use App\NotificationCampaign;
use App\Device_token;
use App\User;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SendEventnotification implements ShouldQueue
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
        $today = Carbon::today();
        Log::info('notification sending to client');

        $campaigns = NotificationCampaign::where('is_active', 1)->get();

        foreach ($campaigns as $campaign) {

            $notifyDate = Carbon::parse($campaign->start_date)
                ->subDays($campaign->send_before_days);

            // Send ONLY on the exact calculated day
            if (!$today->equalTo($notifyDate)) {
                continue;
            }

            $users = User::with('userProfile')->get();

            foreach ($users as $user) {
                $this->sendCampaignNotification($campaign, $user);
            }
        }
    }


    protected function sendCampaignNotification($campaign, $user)
    {
        $tokens = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
        if (empty($tokens)) return;

        $translation_en = NotificationCampaign::where('message_en', $campaign->message_en)->first();
        $title = NotificationCampaign::where('title', $campaign->title)->first();

        $translation_ar = NotificationCampaign::where('message_ar', $campaign->message_ar)->first();

        $event_name = ucfirst(str_replace('_', ' ', $campaign->title));

        $replacements = [
            '{customer_name}' => $user->userProfile->name ?? '',
            '{event_date}'    => Carbon::parse($campaign->start_date)->format('d M Y'),
        ];

        $message_en = str_replace(array_keys($replacements), array_values($replacements), $translation_en->message_en ?? '');
        $message_ar = str_replace(array_keys($replacements), array_values($replacements), $translation_ar->message_ar ?? '');

        $sendData = [
            'customer_tokens' => $tokens,
            'message_en'      => $message_en,
            'message_ar'      => $message_ar,
            'message'         => $message_en,
            'subject'         => "{$event_name}",
            'subject_ar'      => "{$event_name}",
            'customer'        => $user,
            'sms'             => false,
            'email'           => false,
            'push'            => 'active',
        ];



        (new CommonController())->SendNotificationcustom($sendData);
    }






}