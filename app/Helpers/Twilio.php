<?php


namespace App\Helpers;


use App\Otp_log;
use App\User;
use Illuminate\Support\Facades\Auth;
use Twilio\Rest\Client;

class Twilio
{
    public function sendSMS($mobileNumber, $message)
    {
        $account_sid = env('TWILIO_ACCOUNT_SID');
        $auth_token = env('TWILIO_AUTH_TOKEN');
        $twilio_number = env('TWILIO_PHONE_NUMBER');

        $client = new Client($account_sid, $auth_token);

        $client->messages->create(
            $mobileNumber,
            array(
                'from' => $twilio_number,
                'body' => $message,
            )
        );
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

        $message = "Your OTP Verification Code from Chicking is ". $six_digit_random_number . " .Do not share it with anyone";

        $this->sendSMS('+' . $mobileNumber, $message);
    }
}
