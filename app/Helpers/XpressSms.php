<?php


namespace App\Helpers;


use App\Otp_log;
use Illuminate\Support\Facades\Log;

class XpressSms
{
    public function sendSMS($mobile, $message, $template_id)
    {
        $message = urlencode($message);
        // $url = "http://sms.xpresssms.in/api/api.php?ver=1&mode=1&action=push_sms&type=1&route=4&login_name=chicking&api_password=48dbeec202bc562cc3e5&message=$message&number=$mobile&sender=Chikng";
        // $url = "http://sms.xpresssms.in/api/api.php?ver=1&mode=1&action=push_sms&type=1&route=4&login_name=chicking&api_password=48dbeec202bc562cc3e5&message=$message&number=$mobile&sender=Chikng";
        //$url = "http://sms.xpresssms.in/api/api.php?ver=1&mode=1&action=push_sms&type=1&route=4&login_name=chicking&api_password=48dbeec202bc562cc3e5&message=".$message."&number=".$mobile."&sender=CHCKNG&template_id=".$template_id;
        
        
        $url = "https://api.xpresssms.in/api/v2/SendSMS?ApiKey=uPPmnPzkShufhA2Jafeaf4nQdJP9FVmUcncoJw0Z/0g=&ClientId=7b51e6b0-ce0f-49f1-8508-7ca3850c6668&SenderId=CHCKNG&Message=" . $message . "&MobileNumbers=" . $mobile . "&principleEntityId=1201159662056909168&templateId=1707168026207299811";


        // create a new cURL resource
        $ch = curl_init();

        // set URL and other appropriate options
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            // ,CURLOPT_FOLLOWLOCATION => true
        ));
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_POSTREDIR, 3);

        // grab URL and pass it to the browser

        $response = curl_exec($ch);
        // Log::info('reponse from xpresssms', [$response]);
        $data = json_decode($response, true);
        $json['sms']['smsid'] = $response;

        if (curl_errno($ch)) {
            $json['sms']['error'] = curl_error($ch);
            return $json;
        }

        curl_close($ch);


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

        $message = "Chicking.Your Mobile App One Time Password is:" .  $six_digit_random_number;
        $template_id = "1707168026207299811";

        return $this->sendSMS($mobileNumber, $message, $template_id);
    }
}
