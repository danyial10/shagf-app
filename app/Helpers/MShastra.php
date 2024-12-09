<?php
namespace App\Helpers;

use App\Otp_log;
use App\Helpers\TranslationHelper;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Log;

class MShastra
{
    public function sendSMS($country_code, $mobile, $message, $six_digit_random_number)
    {
        $user = "SAUDIGYMTR";
        $pwd = "Dd@335tThd";
        $senderid = "ShagfApp";
        $CountryCode = $country_code;
        $smstype = 0; 
        
        $mobileno = $mobile;
        $msgtext =  rawurlencode($message);

        $url = "https://saudi.mshastra.com/sendurl.aspx?user=" . $user . "&pwd=" . $pwd . "&senderid=" . $senderid . "&CountryCode=" . $CountryCode . "&mobileno=" . $mobileno . "&msgtext=" . $msgtext . "&smstype=" . $smstype;

        Log::info('url mshastra', [$url]);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $err = curl_error($ch);
        $response = curl_exec($ch);
        Log::info('response mshastra', [$response]);
        curl_close($ch);

        // $ch = curl_init();
        // curl_setopt($ch, CURLOPT_URL, $url);
        // curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        // $response = curl_exec($ch);
        // $err = curl_error($ch);  //if you need
        // Log::info('reponse from mshastra success', [$response]);
        // Log::info('reponse from mshastra err', [$err]);
        // curl_close($ch);

        $json['sms']['smsid'] = $response;
        $json['sms']['err'] = $err;
        $json['sms']['mobile'] = $mobile;


        return $json;
    }

    public function sendOtp($country_code, $mobileNumber)
    {
        $six_digit_random_number = mt_rand(1000, 9999);

        $expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour', strtotime(date("Y-m-d H:i:s"))));

        $otplog = new Otp_log;
        $otplog->otp = $six_digit_random_number;
        $otplog->expire_at = $expiryTime;
        $otplog->phone = $country_code.$mobileNumber;
        $otplog->save();

        $message = "Greeting from " . env('APP_NAME') . ", Your onetime code is : ". $six_digit_random_number;

        // $translation = DB::table('sms_customize') // Assuming you have a 'translations' table
        //             ->where('key', 'messages.Register/Forgot')
        //             ->first();

    // Define default message
    // $message = '';

    // // Check for language and use the appropriate translation
    // if ($language == 'en' && $translation && isset($translation->translation_en)) {
    //     $message = str_replace(
    //         ['{app_name}', '{otp}'],
    //         [env('APP_NAME'), $six_digit_random_number],
    //         $translation->translation_en
    //     );
    // } elseif ($language == 'ar' && $translation && isset($translation->translation_ar)) {
    //     $message = str_replace(
    //         ['{app_name}', '{otp}'],
    //         [env('APP_NAME'), $six_digit_random_number],
    //         $translation->translation_ar
    //     );
    // } else {
    //     // Fallback language to English
    //     $message = str_replace(
    //         ['{app_name}', '{otp}'],
    //         [env('APP_NAME'), $six_digit_random_number],
    //         $translation->translation_en
    //     );
    // }

        // $message = getTranslation(
        // 'messages.Register/Forgot', // Translation key
        //     $translation,
        //     [
        //         'app_name' => env('APP_NAME'),
        //         'otp'      => $six_digit_random_number
        //     ]
        // );

        return $this->sendSMS($country_code, $mobileNumber, $message, $six_digit_random_number);
    }
    
    public function sendTxSMS($params)
    {

        return $this->sendSMS($params['country_code'], $params['mobile'], $params['message'], 0);
    }
}
