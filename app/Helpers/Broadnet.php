<?php


namespace App\Helpers;


use App\Otp_log;
use Illuminate\Support\Facades\Log;

class Broadnet
{
    public function sendSMS($mobile, $message)
    {
        $username = "AlBayanTR";
        $password = "1@79HkoI";
        $sid = "Chicking";
        $type= 1;

        $message =  rawurlencode($message);
        
        $url = "http://51.210.118.93:8080/websmpp/websms?user=" . $username . "&pass=" . $password . "&sid=" . $sid . "&mno=" . $mobile . "&type=" . $type . "&text=" . $message;

        // Log::info('broadnet url', [$url]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $err = curl_error($ch);  //if you need
        curl_close($ch);

        $json['sms']['smsid'] = $response;
        $json['sms']['err'] = $err;
        $json['sms']['mobile'] = $mobile;


        return $json;
    }

    public function sendOtp($mobileNumber)
    {
        $six_digit_random_number = mt_rand(1000, 9999);

        $expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour', strtotime(date("Y-m-d H:i:s"))));

        $otplog = new Otp_log;
        $otplog->otp = $six_digit_random_number;
        $otplog->expire_at = $expiryTime;
        $otplog->phone = $mobileNumber;
        $otplog->save();

        $message = "Chicking: Your One Time Password is:" . $six_digit_random_number;

        return $this->sendSMS($mobileNumber, $message);
    }
}
