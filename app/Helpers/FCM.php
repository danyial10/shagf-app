<?php

namespace App\Helpers;

use App\Notification;
use App\Device_token;

use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FCM
{
    private  function curl($data)
    {

        $fields = array(
            "notification" => array(
                "title" => $data['title'],
                "body" => $data['message'],
                "image" => $data['image']
        
            ),
            "registration_ids" => $data['tokens'],
            "data" => array(
                "type" => $data['type'],
                "id" => $data['notification_id'],
                "order_id" => $data['id'],
                "user_id" => $data['user_id']
            )
        );

        Log::info('fcm curl fields', [$fields]);

        $url = 'https://fcm.googleapis.com/fcm/send';

        //building headers for the request
        $headers = array(
            'Authorization: key =' . config('constants.fcm.serverKey'),
            'Content-Type:  application/json',
        );

        Log::info('fcm curl headers', [$headers]);

        //Initializing curl to open a connection
        $ch = curl_init();

        //Setting the curl url
        curl_setopt($ch, CURLOPT_URL, $url);

        //setting the method as post
        curl_setopt($ch, CURLOPT_POST, true);

        //adding headers
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        //disabling ssl support
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        //adding the fields in json format
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

        //finally executing the curl request
        $result = curl_exec($ch);
        Log::info('fcm curl result', [$result]);

        // print_r($result6);

        if ($result === false) {
            
            $error = curl_error($ch);
            Log::info('fcm curl result', [$error]);
        }

        //Now close the connection
        curl_close($ch);

        
        return true;
    }

    public function sendFCM($type, $title, $message, $inputData)
    {
        // Save to notifcations table
        $data['title'] = $title;
        $data['message'] = $message;
        $data['type'] = $type;
        if($type == 'order') {
            $data['image'] = env("APP_URL") . $inputData->orderitems->last()->image;
            $data['id'] = $inputData->id;
            $data['user_id'] = $inputData->user_id;
            $tokens = Device_token::where('user_id', $data['user_id'])->where('token', '<>', '')
            ->whereNotNull('token')->get();

            foreach($tokens as $token) {
                $data['tokens'][] = $token->token;
            }

        } elseif($type == 'product' || $type == 'product list') {
            $data['image'] = $inputData['image'];
            $data['id'] = $inputData['common_id'];
            $data['user_id'] = $inputData['user_id'];
            
            $tokens = Device_token::whereHas('user', function($q) use ($inputData) {
                $q->where('country_code_id', $inputData['country_code_id']);
            })
            ->where('token', '<>', '')
            ->whereNotNull('token')
            ->get();
            
            foreach($tokens as $token) {
                $data['tokens'][] = $token->token;
            }
        }

        
        $notification = new Notification;
        $notification->title = $data['title'];
        $to = Carbon::now();
        $today = $to->toDateString();
        $notification->date_of_notification = $today;
        $notification->type = $data['type'];
        $notification->common_id = $data['id'];
        $notification->description = $data['message'];
        $notification->image =  $data['image'];
        $notification->status = 'unread';
        $notification->user_id = $data['user_id'];
        $notification->country_code_id = $inputData['country_code_id'];

        $result = $notification->save();

        $data['notification_id'] = $notification->id;
        $data['image'] = env("APP_URL") . $data['image'];
        

        // Log::info('fcm data', [$data]);

        if(!$tokens->isEmpty())
            $this->curl($data);
        
        if($result) {
            return true;
        } else {
            return false;
        }
        
    }
}
