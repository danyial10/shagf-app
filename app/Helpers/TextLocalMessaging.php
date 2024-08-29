<?php


namespace App\Helpers;

use App\Otp_log;
use Rahulreghunath\Textlocal\Textlocal;

class TextLocalMessaging
{
    public function sendSMS($message, $mobile)
    {
            $sms = new Textlocal();
            $sms->send($message, $mobile);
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

        $message = "Your OTP Verification Code from ODDS is ". $six_digit_random_number . ". Do not share it with anyone";

        // Account details
        $apiKey = urlencode(config('textlocal.key'));
        // Message details
        $numbers = array($mobileNumber);
        $sender = urlencode('TXTLCL');
        $message = rawurlencode($message);
        
        $numbers = implode(',', $numbers);
        
        // Prepare data for POST request
        $data = array('apikey' => $apiKey, 'numbers' => $numbers, 'sender' => $sender, 'message' => $message);
        // Send the POST request with cURL
        $ch = curl_init('https://api.txtlocal.com/send/');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        return $response;
    }
}
