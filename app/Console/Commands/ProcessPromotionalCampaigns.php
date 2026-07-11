<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\PromotionalCampaign;
use App\Device_token;
use App\Helpers\PlaceholderHelper;
use App\Mail\PromotionaMessagelMail;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class ProcessPromotionalCampaigns extends Command
{
    protected $signature = 'promo:process-campaigns';
    protected $description = 'Deliver queued promotional campaigns in batches (push/sms/email) and record a delivery report';

    /** How long a single run may spend, in seconds. Keeps the run inside the every-minute window. */
    const TIME_BUDGET = 50;

    /** How many recipients to load per DB fetch. */
    const CHUNK_SIZE = 200;

    public function handle()
    {
        $deadline = time() + self::TIME_BUDGET;

        try {
            $firebase  = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
            $messaging = $firebase->createMessaging();
        } catch (\Throwable $e) {
            Log::error('promo:process-campaigns could not init Firebase', ['error' => $e->getMessage()]);
            return;
        }

        while (time() < $deadline) {
            $campaign = PromotionalCampaign::whereIn('status', ['pending', 'processing'])
                ->whereHas('recipients', function ($q) {
                    $q->where('status', 'pending');
                })
                ->orderBy('id')
                ->first();

            if (!$campaign) {
                break; // nothing to do
            }

            if ($campaign->status === 'pending') {
                $campaign->status = 'processing';
                $campaign->started_at = $campaign->started_at ?: now();
                $campaign->save();
            }

            $types = $campaign->notification_types ?: ['push'];

            $recipients = $campaign->recipients()
                ->where('status', 'pending')
                ->with([
                    'user.userprofile',
                    'user.serviceProviderProfile',
                    'user.countrycode',
                    'user.orders.orderitems',
                    'user.sessions',
                ])
                ->limit(self::CHUNK_SIZE)
                ->get();

            if ($recipients->isEmpty()) {
                $this->closeIfDone($campaign);
                continue;
            }

            foreach ($recipients as $recipient) {
                try {
                    $this->processRecipient($campaign, $recipient, $types, $messaging);
                } catch (\Throwable $e) {
                    // Never let one bad recipient stall the whole campaign forever:
                    // mark it failed and move on.
                    Log::error("promo recipient #{$recipient->id} failed", ['error' => $e->getMessage()]);
                    $this->finish($campaign, $recipient, 'failed', ['error' => $e->getMessage()]);
                }

                // Stop cleanly if we blew way past the budget mid-chunk; the rest stays pending.
                if (time() > $deadline + 20) {
                    break;
                }
            }

            $this->closeIfDone($campaign);
        }
    }

    /**
     * Mark a campaign completed once no pending recipients remain.
     */
    protected function closeIfDone(PromotionalCampaign $campaign)
    {
        $remaining = $campaign->recipients()->where('status', 'pending')->count();
        if ($remaining === 0) {
            $campaign->status = 'completed';
            $campaign->completed_at = now();
            $campaign->save();
            Log::info("promo campaign #{$campaign->id} completed", $campaign->report());
        }
    }

    /**
     * Deliver a single recipient across the selected channels and update counters.
     */
    protected function processRecipient(PromotionalCampaign $campaign, $recipient, array $types, $messaging)
    {
        $user = $recipient->user;

        if (!$user) {
            $this->finish($campaign, $recipient, 'skipped', ['reason' => 'user not found']);
            return;
        }

        $variables = $this->buildVariables($user);
        $message   = PlaceholderHelper::replacePlaceholders($campaign->description, $variables);
        $subject   = PlaceholderHelper::replacePlaceholders($campaign->title, $variables);

        $info   = [];
        $status = 'sent';

        // ---------------- PUSH ----------------
        if (in_array('push', $types)) {
            $tokens = Device_token::where('user_id', $user->id)->pluck('token')->toArray();

            if (empty($tokens)) {
                $status = 'no_device';
                $info['push'] = 'no device token';
            } else {
                $push = $this->sendPush($messaging, $tokens, $subject, $message);
                $info['push'] = "success={$push['success']} failed={$push['failure']}";

                // Clean up dead tokens so they stop counting as "reachable".
                if (!empty($push['invalid'])) {
                    Device_token::whereIn('token', $push['invalid'])->delete();
                }

                if ($push['success'] === 0) {
                    $status = 'failed';
                }

                // In-app notification record (same as the old inline flow).
                try {
                    DB::table('notification_message')->insert([
                        'user_id'    => $user->id,
                        'title'      => $subject,
                        'message'    => $message,
                        'message_ar' => $message,
                        'mark_read'  => false,
                        'type'       => 'promotion',
                    ]);
                } catch (\Exception $e) {
                    Log::warning('promo notification_message insert failed', ['error' => $e->getMessage()]);
                }
            }
        }

        // ---------------- SMS ----------------
        if (in_array('sms', $types)) {
            try {
                $countryCode = optional($user->countrycode)->country_code ?? '';
                $mobile = $user->mobileno ?? '';
                $mshastra = new \App\Helpers\MShastra();
                $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $message, 0);

                if (isset($smsResponse['sms']['err']) && empty($smsResponse['sms']['err'])) {
                    $info['sms'] = 'sent';
                } else {
                    $info['sms'] = 'failed';
                    if ($status === 'sent') {
                        $status = 'failed';
                    }
                }
            } catch (\Exception $e) {
                $info['sms'] = 'error: ' . $e->getMessage();
                if ($status === 'sent') {
                    $status = 'failed';
                }
            }
        }

        // ---------------- EMAIL ----------------
        if (in_array('email', $types)) {
            // NOTE: previously a missing email did `return`, which aborted the whole
            // broadcast. Here we just skip this recipient's email and carry on.
            $email = $user->type == 7
                ? optional($user->serviceProviderProfile)->email
                : $user->email;

            if ($email) {
                try {
                    Mail::to($email)->send(new PromotionaMessagelMail($message, $email));
                    $info['email'] = 'sent';
                } catch (\Exception $e) {
                    $info['email'] = 'error: ' . $e->getMessage();
                }
            } else {
                $info['email'] = 'no email';
            }
        }

        $this->finish($campaign, $recipient, $status, $info);
    }

    /**
     * Persist the recipient outcome and bump the campaign counters atomically.
     */
    protected function finish(PromotionalCampaign $campaign, $recipient, $status, array $info)
    {
        $recipient->status = $status;
        $recipient->result = json_encode($info);
        $recipient->save();

        $updates = ['processed_count' => DB::raw('processed_count + 1')];
        if ($status === 'sent') {
            $updates['sent_count'] = DB::raw('sent_count + 1');
        } elseif ($status === 'failed') {
            $updates['failed_count'] = DB::raw('failed_count + 1');
        } elseif ($status === 'no_device') {
            $updates['no_device_count'] = DB::raw('no_device_count + 1');
        }

        PromotionalCampaign::where('id', $campaign->id)->update($updates);
    }

    /**
     * Send one push message to a user's tokens.
     * Uses FCM multicast (one call for all of a user's devices) when available,
     * with a per-token fallback so it still works across firebase-php versions.
     */
    protected function sendPush($messaging, array $tokens, $subject, $message)
    {
        $notification = Notification::create($subject, $message);
        $result = ['success' => 0, 'failure' => 0, 'invalid' => []];

        try {
            if (!method_exists($messaging, 'sendMulticast')) {
                throw new \Exception('sendMulticast unavailable');
            }

            $cloud  = CloudMessage::new()->withNotification($notification);
            $report = $messaging->sendMulticast($cloud, $tokens);

            $result['success'] = $report->successes()->count();
            $result['failure'] = $report->failures()->count();

            if (method_exists($report, 'invalidTokens')) {
                $result['invalid'] = $report->invalidTokens();
            }

            return $result;
        } catch (\Throwable $e) {
            // Fallback: send token by token.
            foreach ($tokens as $token) {
                try {
                    $cloud = CloudMessage::withTarget('token', $token)->withNotification($notification);
                    $messaging->send($cloud);
                    $result['success']++;
                } catch (\Throwable $ex) {
                    $result['failure']++;
                    $m = $ex->getMessage();
                    if (stripos($m, 'not a valid FCM') !== false
                        || stripos($m, 'Requested entity was not found') !== false
                        || stripos($m, 'not found') !== false) {
                        $result['invalid'][] = $token;
                    }
                }
            }

            return $result;
        }
    }

    /**
     * Placeholder values for a recipient (works for both customers and trainers).
     */
    protected function buildVariables($user)
    {
        $isCustomer = $user->type == 6;
        $profile = $isCustomer ? $user->userprofile : $user->serviceProviderProfile;
        $order = $user->orders ? $user->orders->first() : null;
        $session = $user->sessions ? $user->sessions->first() : null;

        return [
            '{name}'                 => (string) (optional($profile)->name ?? ''),
            '{phone_number}'         => (optional($user->countrycode)->country_code ?? '') . ($user->mobileno ?? ''),
            '{dob}'                  => (string) (optional($profile)->dob ?? ''),
            '{package_name}'         => $isCustomer ? (string) (optional(optional($order)->orderitems)->first()->item_name ?? '') : '',
            '{package_expiry_date}'  => $isCustomer ? (string) (optional($order)->expiry_date ?? '') : '',
            '{package_start_date}'   => $isCustomer ? (string) (optional($order)->created_at ?? '') : '',
            '{session_schedule_date}' => (string) (optional($session)->date ?? ''),
            '{session_delivery_date}' => optional($session)->status === 'completed'
                ? (string) (optional($session)->date ?? '')
                : '',
            '{customer_care_email}'  => 'customercare@shagfapp.com',
            '{customer_care_phone}'  => '+966 55 130 9323',
        ];
    }
}
