<?php


namespace App\Helpers;


use App\Otp_log;
use App\User;
use Illuminate\Support\Facades\Auth;
use Twilio\Rest\Client;

class Twilio
{
    public function sendSMS($mobileNumber, $message, $six_digit_random_number)
    {
        $account_sid = env('TWILIO_ACCOUNT_SID');
        $auth_token = env('TWILIO_AUTH_TOKEN');
        $twilio_number = env('TWILIO_PHONE_NUMBER');

        $client = new Client($account_sid, $auth_token);

        $response = $client->messages->create(
            $mobileNumber,
            array(
                'from' => $twilio_number,
                'body' => $message,
            )
        );
        
        $json['sms']['smsid'] = '';
        $json['sms']['err'] = '';
        $json['sms']['mobile'] = $mobileNumber;
        $json['otp'] = $six_digit_random_number;


        return $json;
    }

    public function sendOtp($mobileNumber)
    {
        $six_digit_random_number = mt_rand(1000, 9999);

        $expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

        $otplog = new Otp_log;
        $otplog->otp = $six_digit_random_number;
        $otplog->expire_at = $expiryTime;
        $otplog->phone = $mobileNumber;
        $otplog->save();

        $message = "Your OTP Verification Code from " . env('APP_NAME') . " is ". $six_digit_random_number . " .Do not share it with anyone";

        return $this->sendSMS('+' . $mobileNumber, $message, $six_digit_random_number);
    }
    
    public function sendTxSMS($params)
    {
        $message = $params['message'];
        $mobile = '+' . $params['country_code'] . $params['mobile'];

        return $this->sendSMS($mobile, $message, 0);
    }
}
