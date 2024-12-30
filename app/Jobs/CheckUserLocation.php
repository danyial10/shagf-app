<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Http\Controllers\CommonController;
use App\Gymdetail;
use App\UserLocation;
use App\User;
use App\User_profile;
use App\Device_token;

class CheckUserLocation implements ShouldQueue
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
        
       

        // Get users whose location was updated 15 minutes ago
        $users = UserLocation::whereNotNull('latitude')->whereNotNull('longitude') ->where('updated_at', '>=', now()->subMinutes(15))->get();
       

        foreach ($users as $userLocation) {
            $nearestGyms = Gymdetail::selectRaw("id, name, latitude, longitude,
                    ( 6371000 * acos( cos( radians(?) ) *
                      cos( radians(latitude) ) *
                      cos( radians(longitude) - radians(?) ) +
                      sin( radians(?) ) *
                      sin( radians(latitude) ) ) ) AS distance",
                      [$userLocation->latitude, $userLocation->longitude, $userLocation->latitude])
                ->having("distance", "<", $userLocation->distance)
                ->orderBy("distance")
                ->get();
                
            if ($nearestGyms->isNotEmpty()) {
                $closestGym = $nearestGyms->first();
                

                // Prepare and send a notification
                $data['customerprofile'] = User_profile::where('user_id',$userLocation->user_id)->first();
                $data['customer'] = User::where('id',$userLocation->user_id)->first();
                

                if ($data['customer']) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']->id)->pluck('token')->toArray();
                    $sendData['sms'] = $data['customerprofile']->sms_notify ?? false;
                    $sendData['email'] = $data['customerprofile']->email_notify ?? false;
                    $sendData['push'] = $data['customerprofile']->push_notify ?? false;
                    $sendData['message'] = "The nearest gym to your location is " . $closestGym->name . ". Check it out!";
                    $sendData['subject'] = "Nearest Gym Notification";
                    $sendData['customer'] = $data['customer']; // Ensure this is set

                    // Ensure that 'customer' exists in sendData before calling SendNotification
                    if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {

                     $data['notifications'] = (new CommonController())->SendNotificationcronjob($sendData);

                   
                    } else {
                        ;
                        Log::error('Customer data missing in sendData');
                    }
                }
            }
        }

    }

}
