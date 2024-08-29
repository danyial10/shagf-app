<?php


namespace App\Helpers;


use App\Country_code;
use Illuminate\Support\Facades\Log;

class Msg91
{
    public function sendSMS($mobile, $sms)
    {

        //Your authentication key
        $authKey = "110450AH2e8hWCqkbC61161432P1";

        //Multiple mobiles numbers separated by comma
        $mobileNumber = $mobile;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "FARMAC";

        //Your message to send, Add URL encoding here.
        $message = $sms;

        //Define route
        $route = 4;
        //Prepare you post parameters
        $postData = array(
            'authkey' => $authKey,
            'mobiles' => $mobileNumber,
            'message' => $message,
            'sender' => $senderId,
            'route' => $route
        );

        //API URL
        $url = "https://control.msg91.com/api/sendhttp.php";

        // init the resource
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData
            //,CURLOPT_FOLLOWLOCATION => true
        ));

        //Ignore SSL certificate verification
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        //get response
        $json['sms']['smsid'] = curl_exec($ch);

        //Print error if any
        if (curl_errno($ch)) {
            $json['sms']['error'] = curl_error($ch);
        }

        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        return $json;
    }

    public function sendOtp($mobileno, $country_code)
    {
        Log::info('sendotp inside msg91 helper', [$country_code . $mobileno]);
        // authentication key
        $authKey = "375240A4Mg5Q8Lote62480c14P1";

        $mobileNumber = $country_code . $mobileno;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $template_id = "62517382807d7e62b27254e2";

        $url = 'https://api.msg91.com/api/v5/otp?template_id=' . $template_id . '&mobile=' . $mobileNumber . '&authkey=' . $authKey;

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json"
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        $data = json_decode($response, true);
        curl_close($curl);
        $msg = array();

        if ($data['type'] == "success") {
            $msg['status'] = "success";
            $msg['request_id'] = $data['request_id'];

            return $msg;
        } else {
            $msg['status'] = "smserror";
            $msg['message'] = $data['message'];
            return $msg;
        }
    }

    public function verifyOtp($mobileno, $country_code,$otp)
    {

        // authentication key
        $authKey = "375240A4Mg5Q8Lote62480c14P1";

        $country=Country_code::find($country_code);
        //Multiple mobiles numbers separated by comma
        $mobileNumber = $country->country_code.$mobileno;
        // dd($mobileNumber);
        //Sender ID,While using route4 sender id should be 6 characters long.
        $template_id = "62517382807d7e62b27254e2";

        $url='https://api.msg91.com/api/v5/otp/verify?otp='.$otp.'&authkey='.$authKey.'&mobile='.$mobileNumber ;

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
            CURLOPT_POSTFIELDS => "",
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json"
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        $data = json_decode($response, true);
        curl_close($curl);
        $msg=array();
        if ($data['type']=="success") {
            $msg['status']="success";
            return  $msg;
        } else {
            $msg['status']="smserror";
            $msg['message']=$data['message'];
            return  $msg;
        }
    }

}
