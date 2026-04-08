<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\ImageUploadRequest;
use File;

use App\Order;
use App\Notificationmessages;
use App\Sms_log;
use App\Sendsms_log;
use App\Packages_image;
use App\Sms_allocation;
use App\Card;
use App\RedeemLog;

use App\Mail\SendTransactionMail;

use SoapBox\Formatter\Formatter;
use Illuminate\Support\Facades\Mail;
use Validator;
use DateTime;
use DateInterval;
use DatePeriod;
use Carbon\Carbon;
use XmLWriter;
use Storage;
use Illuminate\Support\Facades\Log;
// use PHPMailer\PHPMailer\PHPMailerAutoload; 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Tymon\JWTAuth\Facades\JWTAuth;
use GuzzleHttp\Client;
use DB;
class CommonController extends ApiBaseController
{
    /**
     * To insert image in the file directory.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     *
     * URL: localhost:8003/api/v1/insertImage
     * METHOD: POST

   * JSON INPUT FORMAT

    *{
        *image_name: file,
        *folder_name:"users"
    *}
     */

    public function insertImage(Request $request)
    {
        if ($request->hasFile('image_name')) {
            $messages = [
                'image' => 'The <b>File</b> must be an image.',
                'mimes' => 'The <b>Image</b> must be a file of type jpeg.',
            ];

            $validator = Validator::make($request->all(), [
                'image_name' => 'required|image|mimes:jpeg,bmp,png',
            ], $messages);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'notok',
                    'statuscode' => '2001',
                    'message' => 'Validation Failed',
                    'data' => $validator->messages()
                ]);
            }

            // $imageName = date("Ymdhis").'_'.time().'_'.$request->image_name->getClientOriginalName(); //image renamed.
            $imageName = date("Ymdhis") . '_' . time() . '.' . $request->image_name->getClientOriginalExtension();
            // $imageName = date("Ymdhis").'_'.time(); 

            if (File::exists(public_path('images/' . $request->get('folder_name') . '/' . $imageName))) {
                $status = [
                    'status' => 'notok',
                    'statuscode' => '4000',
                    'message' => 'error',
                    'data' => 'File Name Already Exist.'
                ];
                return response()->json($status);
            }

            $image_stored = $request->image_name->move(public_path('images/' . $request->get('folder_name') . '/'), $imageName); //storing Image

            $status = [
                'status' => 'ok',
                'statuscode' => '4001',
                'message' => 'success',
                'data' => ['image_name' => $imageName]
            ];
            return response()->json($status);
        }

        $status = [
            'status' => 'notok',
            'statuscode' => '4002',
            'message' => 'error',
            'data' => 'Image Upload Failed'
        ];
        return response()->json($status);
    }


    /**
     * Remove the specified Image from File storage and Database.
     *
     * 
     * @return \Illuminate\Http\Response
     *
     *  URL: localhost:8003/api/v1/deleteImage
     *  METHOD: POST
     */
    public function imageDelete(Request $request)
    {

        // return $request->image_name;
        if ($request->image_name) {
            $filename = public_path('images/users/' . $request->image_name);
            if (File::exists($filename)) {
                if (File::delete($filename)) {
                    Packages_image::where('image', $request->image_name)->delete();
                    $status = [
                        'status' => 'ok',
                        'statuscode' => '4010',
                        'message' => 'success',
                        'data' => 'The File Deletes Successfully'
                    ];
                    return response()->json($status);
                }
            }

            $status = [
                'status' => 'notok',
                'statuscode' => '4000',
                'message' => 'error',
                'data' => 'We Cannot Process Your Request.'
            ];
            return response()->json($status);
        }
    }


    /**
     * Send SMS
     *
     * 
     * @return \Illuminate\Http\Response
     *
     *
     */
    public function sendSMS($mobile, $sms)
    {

        //Your authentication key
        $authKey = "110450AMFiXaNMZw57148979";

        //Multiple mobiles numbers separated by comma
        $mobileNumber = $mobile;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "BRADMASTORE";

        //Your message to send, Add URL encoding here.
        $message = $sms;

        //Define route 
        $route = 4;
        //Prepare you post parameters
        // $postData = array(
        //     'authkey' => $authKey,
        //     'mobiles' => $mobileNumber,
        //     'message' => $message,
        //     'sender' => $senderId,
        //     'route' => $route
        // );

        $postData = array(
            'User' => 'bradmastore',
            'passwd' => 'bradma@123',
            'mobilenumber' => $mobileNumber,
            'message' => $message,
            'sid' => $senderId,
            'mtype' => 'N',
            'DR' => 'Y',
        );

        //API URL
        // $url = "https://control.msg91.com/api/sendhttp.php";
        $url = "http://api.smscountry.com/SMSCwebservice_bulk.aspx?";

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


    public function sendOrderSMS($mobile, $sms)
    {

        //Your authentication key
        $authKey = "110450AMFiXaNMZw57148979";

        //Multiple mobiles numbers separated by comma
        $mobileNumber = $mobile;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "TMZONE";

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
        // return $json;

    }

    public function sendSMSMsg91($mobile, $sms)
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


    public function sendSMSUAEOld($mobile, $sms)
    {
        //Your authentication key
        $authKey = "4265930F-0BAD-471E-BDD6-BE37666A1BA1200622";

        //Multiple mobiles numbers separated by comma
        //  $mobileNumber = '+971569605343';
        $mobileNumber = $mobile;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "LABRIO";

        //Your message to send, Add URL encoding here.
        $msg = $sms;
        $message = urlencode($msg);
        //Define route 
        $route = 4;

        //Prepare you post parameters
        $postData = array(
            // 'authkey' => $authKey,
            'MobileNumber' => $mobileNumber,
            'MessageText' => $message,
            // 'UserId' =>'screencheck@smartcall.ae',
            'Password' => 'sc901',
            'unicode' => 0,
        );


        $url = "https://api.axonme.com/rest/smsapi/SendSms?apikey=$authKey&msg=$message&msgtype=0&sid=chicking&mobiles=$mobileNumber&dlr=1";
        //API URL
        // $url="http://smartcall.ae/incontactclientapiv2/submithttp.aspx?MessageText=$message&MobileNumber=$mobileNumber&UserId=screencheck@smartcall.ae&Password=sc901&unicode=0";

        // init the resource
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            //,CURLOPT_FOLLOWLOCATION => true
        ));



        //Ignore SSL certificate verification
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);


        //get response
        $response = curl_exec($ch);
        $data = json_decode($response, true);

        if ($data[0]['Code'] == '0') {
            $json['sms']['smsid'] = $data[0]['Value'];
        } else {
            $json['sms']['fail'] = $data[0]['Desc'];
        }
        // dump($ch);
        //    $json['sms']['smsid'] = curl_exec($ch);

        //Print error if any
        if (curl_errno($ch)) {
            $json['sms']['error'] = curl_error($ch);
        }

        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        return $json;
    }






    public function sendSMSUAE($mobile, $sms)
    {
        //return $mobile;


        $userName = "chickingotp";
        $password = "eNzgaXhfvn";
        $senderId = "Chicking1";


        $msg = $sms;
        $message = urlencode($msg);

        $url = "https://smartsmsgateway.com/api/api_http.php?username=" . $userName . "&password=" . $password . "&senderid=" . $senderId . "&to=" . $mobile . "&text=" . $message . "&type=text";

        // create a new cURL resource
        $ch = curl_init();

        // set URL and other appropriate options
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            // ,CURLOPT_FOLLOWLOCATION => true
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        // grab URL and pass it to the browser

        $response = curl_exec($ch);


        $data = json_decode($response, true);
        $json['sms']['smsid'] = $response;


        // close cURL resource, and free up system resources
        curl_close($ch);

        return $json;



        //        if($data[0]['Code']=='0'){
        //            $json['sms']['smsid']=$data[0]['Value']; 
        //        }else{
        //            $json['sms']['fail'] = $data[0]['Desc'];
        //        }
        //       // dump($ch);
        //    //    $json['sms']['smsid'] = curl_exec($ch);

        //        //Print error if any
        //        if(curl_errno($ch))
        //        {
        //            $json['sms']['error'] = curl_error($ch);
        //        }

        //        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        //  return $response;


    }






    public function sendSMSUAEtest($mobile)
    {
        //return $mobile;


        $userName = "chickingotp";
        $password = "eNzgaXhfvn";
        $senderId = "Chicking1";


        $msg = "test message";
        $message = urlencode($msg);

        $url = "https://smartsmsgateway.com/api/api_http.php?username=" . $userName . "&password=" . $password . "&senderid=" . $senderId . "&to=" . $mobile . "&text=" . $message . "&type=text";

        // create a new cURL resource
        $ch = curl_init();

        // set URL and other appropriate options
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            // ,CURLOPT_FOLLOWLOCATION => true
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        // grab URL and pass it to the browser

        $response = curl_exec($ch);


        $data = json_decode($response, true);
        $json['sms']['smsid'] = $response;


        // close cURL resource, and free up system resources
        curl_close($ch);

        return $json;



        //        if($data[0]['Code']=='0'){
        //            $json['sms']['smsid']=$data[0]['Value']; 
        //        }else{
        //            $json['sms']['fail'] = $data[0]['Desc'];
        //        }
        //       // dump($ch);
        //    //    $json['sms']['smsid'] = curl_exec($ch);

        //        //Print error if any
        //        if(curl_errno($ch))
        //        {
        //            $json['sms']['error'] = curl_error($ch);
        //        }

        //        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        //  return $response;


    }



    public function sendSMSUAEtest2($mobile)
    {
        //return $mobile;


        //  $userName = "chickingotp";
        //  $password = "eNzgaXhfvn";
        //  $senderId = "Chicking1";


        $msg = "test message";
        $message = urlencode($msg);
        $url = "http://sms.xpresssms.in/api/api.php?ver=1&mode=1&action=push_sms&type=1&route=2&login_name=demo&api_password=0a2c4f234cb51ef59c74&message=$message&number=$mobile&sender=YoCHNA";
        //   $url = "https://smartsmsgateway.com/api/api_http.php?username=".$userName."&password=".$password."&senderid=".$senderId."&to=".$mobile."&text=".$message."&type=text";

        // create a new cURL resource
        $ch = curl_init();

        // set URL and other appropriate options
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            // ,CURLOPT_FOLLOWLOCATION => true
        ));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        // grab URL and pass it to the browser

        $response = curl_exec($ch);


        $data = json_decode($response, true);
        $json['sms']['smsid'] = $response;


        // close cURL resource, and free up system resources
        curl_close($ch);

        return $json;



        //        if($data[0]['Code']=='0'){
        //            $json['sms']['smsid']=$data[0]['Value']; 
        //        }else{
        //            $json['sms']['fail'] = $data[0]['Desc'];
        //        }
        //       // dump($ch);
        //    //    $json['sms']['smsid'] = curl_exec($ch);

        //        //Print error if any
        //        if(curl_errno($ch))
        //        {
        //            $json['sms']['error'] = curl_error($ch);
        //        }

        //        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        //  return $response;


    }










    /**
     * Send SMS
     *
     * 
     * @return \Illuminate\Http\Response
     *
     */
    public function updateSendingSMSlog($user_id, $mobile, $sms, $sms_id)
    {
        $sendSmsLog = Sendsms_log::create([
            'destination_number' => $mobile,
            'from' => $user_id,
            'content' => $sms,
            'sms_id' => $sms_id
        ]);

        return $sendSmsLog;
    }


    /**
     * UPDATE SMS LOG
     * 
     * @return \Illuminate\Http\Response
     *
     *  Update SMS LOG in the Database
     *
     *  URL: localhost:8003/api/v1/updateSMSlog  || to give serjas sir, Updating DLR push
     *  METHOD: POST
     *  
     */
    public function updateSMSlog(Request $request)
    {
        $jsonData = json_decode($request, true);
        foreach ($jsonData as $key => $value) {
            // request id
            $requestID = $value['requestId'];
            $userId = $value['userId'];
            $senderId = $value['senderId'];
            foreach ($value['report'] as $key1 => $value1) {
                //detail description of report
                $desc = $value1['desc'];
                // status of each number
                $status = $value1['status'];
                // destination number
                $receiver = $value1['number'];
                //delivery report time
                $date = $value1['date'];

                $smsLog = Sms_log::create([
                    'request_id' =>  $requestID,
                    'user_id' => $userId,
                    'sender_id' => $senderId,
                    'date' => $date,
                    'receiver' => $receiver,
                    'status' => $status,
                    'description' => $desc
                ]);
            }
        }
    }


    /**
     * Send SMS
     *
     * 
     * @return \Illuminate\Http\Response
     *
     *
     */

    public function sendSMSwithMobileSMSandUserID($mobile, $sms, $user_id)
    {
        //check sms credit - allocated or not, if allocated checking the sms credit is zero
        $allocation = Sms_allocation::where('user_id', $user_id)->first();

        if (!$allocation) {
            return [
                'status' => 'notok',
                'statuscode' => '2006',
                'message' => 'NO SMS CREDIT',
                'data' => 'No SMS Credit You have.'
            ];
        }

        if ($allocation) {
            if ($allocation->sms_allocated <= 0) {
                return [
                    'status' => 'notok',
                    'statuscode' => '2006',
                    'message' => 'NO SMS CREDIT',
                    'data' => 'SMS Credit is Zero'
                ];
            }
        }
        //--SMS credit check End --//

        //send sms to the user and updating the table if successfull
        if ($allocation) {
            if ($allocation->sms_allocated > 0) {
                $result = $this->sendSMS($mobile, $sms);    //uncomment this line 

                if (isset($result['sms']['smsid']))           //uncomment this line 
                {                                            //uncomment this line 
                    //updateing counter values - sms_allocations - table
                    $allocation->sms_allocated = $allocation->sms_allocated - 1;
                    $allocation->sms_counter = $allocation->sms_counter + 1;
                    $allocation->save();
                    //--end of update

                    $updatesms = $this->updateSendingSMSlog($user_id, $mobile, $sms, $result['sms']['smsid']);
                }                                               //uncomment this line 

                if (isset($result['sms']['error'])) {
                    return [
                        'status' => 'notok',
                        'statuscode' => '2006',
                        'message' => 'Something Went Wrong',
                        'data' => $result['sms']['error']
                    ];
                }

                return [
                    'status' => 'ok',
                    'statuscode' => '2006',
                    'message' => 'Success',
                    'data' => $result
                ];
            }
        }
    }


    /**
     * Send an e-mail - Password Information
     *
     *
     * @param  Request  $request
     * @param  int  $id
     * @return Response
     *
     *  URL: http://localhost:8003/api/v1/sendEmailAfterRegisterUser  
     *  METHOD: POST
     *

        JSON INPUT DATA
        {   
            "name":"Jees K Denny"
            "to": "jees.jees5@gmail.com",
            "password" : "123",
            "mobileno" : "9633450433"
        }   
     */
    public function sendEmailAfterRegisterUser(Request $request)
    {

        $mail = new PHPMailer;
        $params = $request->all();

        $view =  view('emails.registerPasswordSend', ['password' => $params['password'], 'name' => $params['name'], 'mobileno' =>  $params['mobileno']]);

        $bodyTag = $view->render();

        try {

            /*$mail->SMTPDebug = 2;
            $mail->isSMTP(); // tell to use smtp
            $mail->CharSet = "utf-8"; // set charset to utf8
            $mail->SMTPAuth = true;  // use smpt auth
            $mail->SMTPSecure = "tls"; // or ssl
            $mail->Host ="smtp.zoho.com";
            $mail->Port = 587; // most likely something different for you. This is the mailtrap.io port i use for testing. 
            $mail->Username = "jees.denny@cgtindia.in";
            $mail->Password = "spacebound";
            $mail->setFrom("jees.denny@cgtindia.in", "Jees K Denny");
            $mail->Subject = "Test";
            $mail->MsgHTML("This is a test");
            $mail->addAddress("libin.babu97@gmail.com", "Libn Babu");
            $mail->send();*/


            //Server settings
            // $mail->SMTPDebug = 2;                                 // Enable verbose debug output
            // $mail->isSMTP();                                      // Set mailer to use SMTP
            // $mail->CharSet = "utf-8"; // set charset to utf8
            // $mail->Host = 'smtp.zoho.com';  // Specify main and backup SMTP servers
            // $mail->SMTPAuth = true;                               // Enable SMTP authentication
            // $mail->Username = 'jees.denny@cgtindia.in';                 // SMTP username
            // $mail->Password = 'spacebound';                           // SMTP password
            // $mail->SMTPSecure = 'tls';                            // Enable TLS encryption, `ssl` also accepted
            // $mail->Port = 587;                                    // TCP port to connect to


            //Recipients
            $mail->setFrom('jees.denny@cgtindia.in', 'SEPT');
            $mail->addAddress($params['to'], $params['name']);     // Add a recipient
            // $mail->addAddress('ellen@example.com');               // Name is optional
            // $mail->addReplyTo('info@example.com', 'Information');
            // $mail->addCC('cc@example.com');
            // $mail->addBCC('bcc@example.com');

            //Attachments
            // $mail->addAttachment('/var/tmp/file.tar.gz');         // Add attachments
            // $mail->addAttachment('/tmp/image.jpg', 'new.jpg');    // Optional name

            //Content
            $mail->isHTML(true);                                  // Set email format to HTML
            $mail->Subject = 'SEPT Password Generation';

            // $mail->Body    = 'This is the HTML message body-'.$params['password'];

            $mail->Body = $bodyTag;
            $mail->AltBody = 'SEPT Password - ' . $params['password'];
            $mail->send();

            // echo 'Message has been sent';
        } catch (Exception $e) {
            echo 'Message could not be sent.';
            echo 'Mailer Error: ' . $mail->ErrorInfo;
        }



        /*if($request->get('password'))
        {   
            $params = $request->all();

            Mail::send('emails.registerPasswordSend', ['password' => $params['password']], function ($m) use ($params) 
            {
                $m->from('jees.denny@cgtindia.in', 'SEPT');

                $m->to($params['to'], $params['name'])->subject('User Registerd Successfully!');
            });
        }*/
    }


    public function sendTestUae(Request $request)
    {

        //Your authentication key
        $authKey = "4265930F-0BAD-471E-BDD6-BE37666A1BA1200622";

        //Multiple mobiles numbers separated by comma
        $mobileNumber = '+971569605343';
        // $mobileNumber = '+919645777789';

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "LABRIO";

        //Your message to send, Add URL encoding here.
        $msg = 'Testing purpose only';
        $message = urlencode($msg);
        //Define route 
        $route = 4;

        //Prepare you post parameters
        $postData = array(
            // 'authkey' => $authKey,
            'MobileNumber' => $mobileNumber,
            'MessageText' => $message,
            // 'UserId' =>'screencheck@smartcall.ae',
            'Password' => 'sc901',
            'unicode' => 0,
        );


        $url = "https://api.axonme.com/rest/smsapi/SendSms?apikey=$authKey&msg=$message&msgtype=0&sid=chicking&mobiles=$mobileNumber&dlr=1";
        //API URL
        // $url="http://smartcall.ae/incontactclientapiv2/submithttp.aspx?MessageText=$message&MobileNumber=$mobileNumber&UserId=screencheck@smartcall.ae&Password=sc901&unicode=0";

        // init the resource
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true
            // CURLOPT_POST => true,
            // CURLOPT_POSTFIELDS => $postData
            //,CURLOPT_FOLLOWLOCATION => true
        ));



        //Ignore SSL certificate verification
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);


        //get response
        $response = curl_exec($ch);
        $data = json_decode($response, true);
        // return $data;
        if ($data[0]['Code'] == '0') {
            $json['sms']['smsid'] = $data[0]['Value'];
        } else {
            $json['sms']['error'] = $data[0]['Desc'];
        }
        // dump($ch);
        //    $json['sms']['smsid'] = curl_exec($ch);

        //Print error if any
        if (curl_errno($ch)) {
            $json['sms']['error'] = curl_error($ch);
        }

        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        return $json;
    }


    public function xmlTest(Request $request)
    {

        $order =   Order::with(
            'orderstatus',
            'orderitems.order_item_addon_relation',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation',
            'user',
            'order_rating.rating_food_attribute',
            'order_rating.rating_delivery_attribute'
        )->find(25);
        $formatter = Formatter::make($order, Formatter::XML);
        $xml   = $formatter->toXml();
        return $xml;
    }

    public function xmlGenerate($id)
    {
        $count = 0;
        $menuCount = 1;
        $order = Order::with(
            'orderstatus',
            'branch.city',
            'orderitems.order_item_addon_relation',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected',
            'user.userprofile',
            'order_rating.rating_food_attribute',
            'order_rating.rating_delivery_attribute',
            'payment_details'
        )->find($id);

        // Log::debug("xml order", [$order]);

        //  $xmlFile = '/mobileappindia/input/' . $order->order_id . '.xml';
        // $myfile = fopen($xmlFile, "w") or die("Unable to open file!");
        //$xmlFile = '/mobileappindia/input/' . $order->order_id . '.xml';
        $xmlFile = 'xml/' . $order->order_id . '.xml';
        $writer = new XMLWriter();
        $writer->openURI($xmlFile);
        $writer->startDocument("1.0", "UTF-8");
        $writer->setIndent(15);

        $writer->startElement("xml");
        $writer->startElement("Orderdetails");

        $writer->startElement("OrderNo");
        $writer->text($order->order_id);
        $writer->endElement();

        $writer->startElement("OrderID");
        $writer->text($order->id);
        $writer->endElement();

        $writer->startElement("OrderDate");
        $writer->text($order->created_at);
        $writer->endElement();

        $writer->startElement("OrderType");
        $writer->text($order->source);
        $writer->endElement();

        $mobile = $order->user->countrycode->country_code . $order->user->mobileno;
        $writer->startElement("CustomerMobile");
        $writer->text($mobile);
        $writer->endElement();

        $writer->startElement("CustomerName");
        $writer->text($order->user->userprofile->name);
        $writer->endElement();

        $writer->startElement("DeliveryContactName");
        $writer->text($order->delivery_contact_name);
        $writer->endElement();

        $writer->startElement("DeliveryContactNo");
        $writer->text($order->delivery_contact_phone);
        $writer->endElement();

        $writer->startElement("transactiontype");
        if ($order->transaction_type) {
            $writer->text($order->transaction_type);
        } else {
            $writer->text("delivery");
        }
        $writer->endElement();

        $writer->startElement("outletcode");
        if ($order->outlet_code) {
            $writer->text($order->outlet_code);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("pickuptime");
        if ($order->pick_up_time) {
            $writer->text($order->pick_up_time);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("FlatNo");
        if ($order->flat_name) {
            $writer->text($order->flat_name);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("Building");
        if ($order->building) {
            $writer->text($order->building);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("Street");
        if ($order->street) {
            $writer->text($order->street);
        } else {
            $writer->text("NA");
        }

        $writer->endElement();

        if ($order->address_other_details) {
            $landmark = $order->landmark . "," . $order->address_other_details;
        } else {
            $landmark = $order->landmark;
        }

        $writer->startElement("AreaName");
        if ($order->landmark) {
            $writer->text($landmark);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("LatLng");
        if ($order->latlng) {
            $writer->text($order->latlng);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("Landmark");
        if ($order->area_name) {
            $writer->text($order->area_name);
        } else {
            $writer->text("NA");
        }

        $writer->endElement();

        $writer->startElement("CustomerType");
        $writer->text($order->address_type);
        $writer->endElement();

        $writer->startElement("AreaCode");
        if ($order->area_code) {
            $writer->text($order->area_code);
        } else {
            $writer->text("NA");
        }
        $writer->endElement();

        $writer->startElement("TotalAmount");
        $writer->text($order->actual_total);
        $writer->endElement();

        $writer->startElement("Tax");
        $writer->text($order->tax);
        $writer->endElement();


        $writer->startElement("PromoCodeUsed");
        if ($order->discount_code) {
            $writer->text($order->discount_code);
        } elseif($order->discount_price) {
            $writer->text('BALIPROMO');
        } else {
            $writer->text("NA");
        }

        $writer->endElement();

        $writer->startElement("Discount");
        if ($order->discount_price) {
            $writer->text($order->discount_price);
        } else {
            $writer->text("NA");
        }

        $writer->endElement();

        $writer->startElement("DeliveryCharge");
        $writer->text($order->delivery_charge);
        $writer->endElement();

        $writer->startElement("PackingCharge");
        $writer->text($order->packing_charge);
        $writer->endElement();

        $writer->startElement("Remarks");
        if ($order->remarks) {
            $writer->text($order->remarks);
        } else {
            $writer->text("NA");
        }

        $writer->endElement();
        $card_details = Card::where('user_id', $order->user_id)->where('status', 'activated')->first();
        $card_no = ($card_details) ? $card_details->card_uuid : 'NA';
        $redeem_log = RedeemLog::where('invoice_no', $order->order_id)->first();
        $amount = ($redeem_log) ? $redeem_log->amount : 0;
        //
        $purchase_value = $credit_value = 0;
        if ($card_details) {
            $log_plus_card = LogValuePlusCard::where('phone', $card_details->phone)->latest()->first();

            if ($log_plus_card) {
                $purchase_value = $log_plus_card->purchase_value;
                $credit_value = $log_plus_card->credit_value;
            }
        }

        $writer->startElement("ValuePlusCardNo");
        $writer->text($card_no);
        $writer->endElement();
        ///
        $writer->startElement("PurchaseValue");
        $writer->text($purchase_value);
        $writer->endElement();
        $writer->startElement("CreditAmount");
        $writer->text($credit_value);
        $writer->endElement();
        ///
        $writer->startElement("ValuePlusCardRedeem");
        $writer->text($amount);
        $writer->endElement();
        $writer->startElement("PaymentType");
        if ($order->payment_option == 'cod') {
            $PaymentType = "cash on delivery";
        } else {
            $PaymentType = "online payment";
        }
        $writer->text($PaymentType);
        $writer->endElement();

        $writer->startElement("bankrefno");
        if ($order->payment_option == "online payment") {
            // $writer->text($order->payment_details->last()->razor_payment_id);
        } else {
            $writer->text("NA");
        }

        $writer->endElement();

        $writer->startElement("MenuItems");

        foreach ($order->orderitems as $key => $order_item) {
            if ($order_item->price != 0) {
                $writer->startElement("MenuItem");

                $writer->startElement("ItemNo");
                $writer->text($menuCount);
                $writer->endElement();
                $menuCount++;

                $writer->startElement("MenuCode");
                $writer->text($order_item->code);
                $writer->endElement();

                $writer->startElement("Qty");
                $writer->text($order_item->qty);
                $writer->endElement();

                $writer->startElement("Rate");
                $writer->text($order_item->price);
                $writer->endElement();

                $writer->startElement("Notes");
                $writer->text($order_item->customized);
                $writer->endElement();

                $writer->startElement("Options");
                foreach ($order_item->order_item_list_relation as $key1 => $list_item) {
                    $writer->startElement("Option");

                    $writer->startElement("OptionNo");
                    $writer->text($count = $key1 + 1);
                    $writer->endElement();

                    $writer->startElement("OptionCode");
                    $writer->text($list_item->code);
                    $writer->endElement();

                    $writer->startElement("TotalAvailableQty");
                    $writer->text($list_item->qty);
                    $writer->endElement();

                    if ($list_item->order_item_list_attribute_relation->isNotEmpty()) {
                        foreach ($list_item->order_item_list_attribute_relation as $key3 => $attribute) {
                            foreach ($attribute->order_item_list_attribute_value_relation_withselected as $key4 => $value) {
                                if ($value->qty > 0) {
                                    $writer->startElement("OptionSelected");
                                    $writer->startElement("OptionSelectedNo");
                                    $writer->text($key4 + 1);
                                    $writer->endElement();

                                    $writer->startElement("OptionSelectedCode");
                                    $writer->text($value->code);
                                    $writer->endElement();

                                    $writer->startElement("OptionSelectedName");
                                    $writer->text($value->title);
                                    $writer->endElement();

                                    $writer->startElement("OptionSelectedQty");
                                    $writer->text($value->qty);
                                    $writer->endElement();

                                    $writer->startElement("OptionSelectedCharge");
                                    $writer->text($value->price);
                                    $writer->endElement();
                                    $writer->endElement();
                                }
                            }
                        }


                        $writer->endElement();
                    }
                }
                $writer->endElement();

                $writer->startElement("AddOns");
                if ($order_item->order_item_addon_relation->isNotEmpty()) {
                    foreach ($order_item->order_item_addon_relation as $key8 => $addon) {
                        if ($addon->qty > 0) {
                            $writer->startElement("AddOn");

                            $writer->startElement("AddOnsNo");
                            $writer->text($menuCount);
                            $writer->endElement();

                            $menuCount++;
                            $writer->startElement("AddOnCode");
                            $writer->text($addon->code);
                            $writer->endElement();

                            $writer->startElement("AddOnQty");

                            if ($order_item->price == 0) {
                                $addon_qty = $order_item->qty;
                            } else {
                                $addon_qty = $addon->qty;
                            }
                            $writer->text($addon_qty);
                            $writer->endElement();

                            $writer->startElement("AddOnRate");
                            $writer->text($addon->price);
                            $writer->endElement();

                            $writer->endElement();
                        }
                    }
                }
                $writer->endElement();

                $writer->endElement();
            }
        }

        if ($order_item->price == 0) {
            if ($order_item->order_item_addon_relation->isNotEmpty()) {
                foreach ($order_item->order_item_addon_relation as $key8 => $addon) {
                    if ($addon->qty > 0) {
                        $writer->startElement("MenuItem");

                        $writer->startElement("ItemNo");
                        $writer->text($menuCount);
                        $writer->endElement();

                        $menuCount++;
                        $writer->startElement("MenuCode");
                        $writer->text($addon->code);
                        $writer->endElement();

                        $writer->startElement("Qty");

                        if ($order_item->price == 0) {
                            $addon_qty = $order_item->qty;
                        } else {
                            $addon_qty = $addon->qty;
                        }
                        $writer->text($addon_qty);
                        $writer->endElement();

                        $writer->startElement("Rate");
                        $writer->text($addon->price);
                        $writer->endElement();

                        $writer->startElement("Notes");
                        $writer->text($order_item->customized);
                        $writer->endElement();

                        $writer->endElement();
                    }
                }
            }
        }

        $writer->endElement();

        $writer->endDocument();
        $writer->flush();

        if (env("APP_NAME") != 'chickingdev' && $order->user->mobileno != '9746153932' && $order->user->mobileno != '8606478885') {
            //$this->sendXML($xmlFile, $order->order_id, $order->branch->city->country_id);
            if($order->branch->city->country_id == 1) {
                $s3_path = "InputIndia/app_orders/" . $xmlFile;
            } elseif($order->branch->city->country_id == 3) {
                $s3_path = "InputUAE/app_orders/" . $xmlFile;
            }

            try {
                
                $result = Storage::disk('s3')->put($s3_path, file_get_contents($xmlFile));
                // Log::debug("xml s3 bucket success", [$result]);;
            }
            catch (\Exception $e) {
                Log::debug("xml s3 bucket error", [$e->getMessage()]);
            }
        } else {
            // Log::debug("xml app name", [env("APP_NAME")]);
            
            
        }


        return "true";
    }

    public function sendSMSTest(Request $request)
    {

        //Your authentication key
        $authKey = "110450AMFiXaNMZw57148979";

        //Multiple mobiles numbers separated by comma
        $mobileNumber = "+919645777789";

        //Sender ID,While using route4 sender id should be 6 characters long.
        $senderId = "LABRIO";

        //Your message to send, Add URL encoding here.
        $message = "dfdfdfdfds";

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
        $result = curl_exec($ch);
        //  dump($ch);

        //Print error if any
        if (curl_errno($ch)) {
            $json['sms']['error'] = curl_error($ch);
        }

        curl_close($ch);

        // $json['sms']['smsid'] = 155555545454545454553;
        return $result;
    }





    public function paymentview($id)
    {
        return "ok";
        return view('payment', compact('id'));
    }



    // xml file  addon(menu) wuth option
    //     public function xmlGenerateWithOptions($id)
    //     {
    //         $count =0;
    //         $menuCount = 1;
    //         $order=   Order::with('orderstatus','orderitems.order_item_addon_relation'
    //         ,'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected','user.userprofile','order_rating.rating_food_attribute','order_rating.rating_delivery_attribute')->find($id);
    //        // $sample ='/mobileappuae/input/'.$order->order_id.'.xml';
    //         $sample ='xml/'.$order->order_id.'.xml';
    //       //  return $order;
    //         $writer = new XMLWriter();
    //         $writer->openURI($sample);
    // $writer->startDocument("1.0","UTF-8");
    //  $writer->setIndent(15);  

    // $writer->startElement("xml");
    // $writer->startElement("Orderdetails");
    // $writer->startElement("OrderNo");
    // $writer->text($order->order_id);
    // $writer->endElement();

    // $writer->startElement("OrderDate");
    // $writer->text($order->created_at);
    // $writer->endElement();

    // $writer->startElement("CustomerMobile");
    // $writer->text($order->user->mobileno);
    // $writer->endElement();


    // $writer->startElement("CustomerName");
    // $writer->text($order->user->userprofile->name);
    // $writer->endElement();

    // $writer->startElement("FlatNo");
    // $writer->text($order->flat_name);
    // $writer->endElement();

    // $writer->startElement("Building");
    // $writer->text($order->address);
    // $writer->text(",");
    // $writer->text($order->address_other_details);
    // $writer->endElement();

    // $writer->startElement("Street");
    // //$writer->text($order->address);
    // $writer->text("NA");
    // $writer->endElement();

    // $writer->startElement("Landmark");
    // $writer->text($order->landmark);
    // $writer->endElement();

    // $writer->startElement("AreaName");
    // $writer->text($order->area_name);
    // $writer->endElement();


    // $writer->startElement("CustomerType");
    // $writer->text($order->address_type);
    // $writer->endElement();

    // $writer->startElement("AreaCode");
    // $writer->text($order->area_code);
    // $writer->endElement();

    // $writer->startElement("TotalAmount");
    // $writer->text($order->total_price);
    // $writer->endElement();

    // $writer->startElement("Discount");
    // if ($order->discount_price) {
    //     $writer->text($order->discount_price);
    // }else {
    //     $writer->text("NA");
    // }


    // $writer->endElement();

    // $writer->startElement("DeliveryCharge");
    // $writer->text($order->delivery_charge);
    // $writer->endElement();

    // $writer->startElement("Remarks");
    // if($order->remarks){
    //     $writer->text($order->remarks);
    // }else {
    //     $writer->text("NA");
    // }

    // $writer->endElement();

    // $writer->startElement("PaymentType");
    // $writer->text($order->payment_option);
    // $writer->endElement();


    // $writer->startElement("MenuItems");

    // foreach ($order->orderitems as $key => $order_item) {
    //     $writer->startElement("MenuItem"); 

    //     $writer->startElement("ItemNo"); 
    //     $writer->text($menuCount );
    //     $writer->endElement();
    //     $menuCount++;

    //     $writer->startElement("MenuCode"); 
    //     $writer->text($order_item->code);
    //     $writer->endElement();

    //     $writer->startElement("Qty"); 
    //     $writer->text($order_item->qty);
    //     $writer->endElement();

    //     $writer->startElement("Rate"); 
    //     $writer->text($order_item->price);
    //     $writer->endElement();


    //     $writer->startElement("Options"); 

    //     foreach ($order_item->order_item_list_relation as $key1 => $list_item) {
    //         $writer->startElement("Option"); 

    //         $writer->startElement("OptionNo"); 
    //         $writer->text($count =$key1+1);
    //         $writer->endElement();

    //         $writer->startElement("OptionCode"); 
    //         $writer->text($list_item->code);
    //         $writer->endElement();

    //         $writer->startElement("TotalAvailableQty"); 
    //         $writer->text($list_item->qty);
    //         $writer->endElement();

    //       if($list_item->order_item_list_attribute_relation->isNotEmpty()){
    //         foreach ($list_item->order_item_list_attribute_relation as $key3 => $attribute) {
    //             foreach ($attribute->order_item_list_attribute_value_relation_withselected as $key4  => $value) {
    //                 $writer->startElement("OptionSelected"); 
    //                 $writer->startElement("OptionSelectedNo"); 
    //                 $writer->text($key4+1);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedCode"); 
    //                 $writer->text($value->code);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedName"); 
    //                  $writer->text($value->title);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedQty"); 
    //                  $writer->text($value->qty);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedCharge"); 
    //                  $writer->text($value->price);
    //                  $writer->endElement();
    //                  $writer->endElement();

    //             }
    //         }



    //         // $writer->startElement("OptionCode"); 
    //         // $writer->text($list_item->code);
    //         // $writer->endElement();





    //         $writer->endElement();
    //         //
    //     }

    // }
    //     // $writer->startElement("Option"); 

    //     //     $writer->startElement("OptionNo"); 
    //     //     $writer->text($count+1);
    //     //     $writer->endElement();

    //         // $writer->startElement("OptionCode"); 
    //         // $writer->text('$ADDON');
    //         // $writer->endElement();
    //         // $writer->startElement("TotalAvailableQty"); 
    //         //  $writer->text($order_item->order_item_addon_relation->count());
    //         //  $writer->endElement();


    //     // foreach ($order_item->order_item_addon_relation as $key8 => $addon) {



    //     //     $writer->startElement("OptionSelected"); 


    //     //             $writer->startElement("OptionSelectedNo"); 
    //     //             $writer->text($key8+1);
    //     //             $writer->endElement();

    //     //             $writer->startElement("OptionSelectedCode"); 
    //     //             $writer->text($addon->code);
    //     //             $writer->endElement();

    //     //             $writer->startElement("OptionSelectedName"); 
    //     //              $writer->text($addon->title);
    //     //              $writer->endElement();

    //     //              $writer->startElement("OptionSelectedQty"); 
    //     //              $writer->text($addon->qty);
    //     //              $writer->endElement();

    //     //              $writer->startElement("OptionSelectedCharge"); 
    //     //              $writer->text($addon->price);
    //     //              $writer->endElement();



    //     //     // $writer->startElement("OptionCode"); 
    //     //     // $writer->text($list_item->code);
    //     //     // $writer->endElement();





    //     //     $writer->endElement();
    //     // }
    //     // $writer->endElement();

    //     $writer->endElement();


    //     $writer->endElement();

    //    if($order_item->order_item_addon_relation->isNotEmpty()){
    //         $writer->startElement("MenuItem"); 

    //         $writer->startElement("ItemNo"); 
    //         $writer->text($menuCount);
    //         $writer->endElement();

    //         $menuCount++;
    //         $writer->startElement("MenuCode"); 
    //         $writer->text('$ADDON');
    //         $writer->endElement();

    //         $writer->startElement("Qty"); 
    //         $writer->text("1");
    //         $writer->endElement();

    //         $writer->startElement("Rate"); 
    //         $writer->text($order_item->order_item_addon_relation->sum('price'));
    //         $writer->endElement();

    //         $writer->startElement("Options"); 
    //              $writer->startElement("Option"); 

    //         $writer->startElement("OptionNo"); 
    //         $writer->text("1");
    //         $writer->endElement();

    //         $writer->startElement("OptionCode"); 
    //         $writer->text('$ADDON');
    //         $writer->endElement();
    //         $writer->startElement("TotalAvailableQty"); 
    //          $writer->text($order_item->order_item_addon_relation->count());
    //          $writer->endElement();
    //          foreach ($order_item->order_item_addon_relation as $key8 => $addon) {
    //              $writer->startElement("OptionSelected"); 


    //                 $writer->startElement("OptionSelectedNo"); 
    //                 $writer->text($key8+1);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedCode"); 
    //                 $writer->text($addon->code);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedName"); 
    //                  $writer->text($addon->title);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedQty"); 
    //                  $writer->text($addon->qty);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedCharge"); 
    //                  $writer->text($addon->price);
    //                  $writer->endElement();



    //         // $writer->startElement("OptionCode"); 
    //         // $writer->text($list_item->code);
    //         // $writer->endElement();





    //         $writer->endElement();

    //      }
    //      $writer->endElement();
    //      $writer->endElement();
    //      $writer->endElement();
    //     }

    // }




    // $writer->endElement();


    // $writer->endElement();
    // $writer->endDocument();
    // $writer->flush();



    //     return "true";

    //     }










    // // xml before addon as menu item
    //     public function xmlGeneratebeforeAddon($id)
    //     {
    //         $count =0;
    //         $order=   Order::with('orderstatus','orderitems.order_item_addon_relation'
    //         ,'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation','user.userprofile','order_rating.rating_food_attribute','order_rating.rating_delivery_attribute')->find($id);
    //         $sample ='/mobileappuae/input/'.$order->order_id.'.xml';

    //       //  return $order;
    //         $writer = new XMLWriter();
    //         $writer->openURI($sample);
    // $writer->startDocument("1.0","UTF-8");
    //  $writer->setIndent(8);  

    // $writer->startElement("xml");
    // $writer->startElement("Orderdetails");
    // $writer->startElement("OrderNo");
    // $writer->text($order->order_id);
    // $writer->endElement();

    // $writer->startElement("OrderDate");
    // $writer->text($order->created_at);
    // $writer->endElement();

    // $writer->startElement("CustomerMobile");
    // $writer->text($order->user->mobileno);
    // $writer->endElement();


    // $writer->startElement("CustomerName");
    // $writer->text($order->user->userprofile->name);
    // $writer->endElement();

    // $writer->startElement("FlatNo");
    // $writer->text($order->flat_name);
    // $writer->endElement();

    // $writer->startElement("Building");
    // $writer->text($order->address);
    // $writer->text(",");
    // $writer->text($order->address_other_details);
    // $writer->endElement();

    // $writer->startElement("Street");
    // //$writer->text($order->address);
    // $writer->text("NA");
    // $writer->endElement();

    // $writer->startElement("Landmark");
    // $writer->text($order->landmark);
    // $writer->endElement();

    // $writer->startElement("AreaName");
    // $writer->text($order->area_name);
    // $writer->endElement();


    // $writer->startElement("CustomerType");
    // $writer->text($order->address_type);
    // $writer->endElement();

    // $writer->startElement("AreaCode");
    // $writer->text($order->area_code);
    // $writer->endElement();

    // $writer->startElement("TotalAmount");
    // $writer->text($order->total_price);
    // $writer->endElement();

    // $writer->startElement("Discount");
    // if ($order->discount_price) {
    //     $writer->text($order->discount_price);
    // }else {
    //     $writer->text("NA");
    // }


    // $writer->endElement();

    // $writer->startElement("DeliveryCharge");
    // $writer->text($order->delivery_charge);
    // $writer->endElement();

    // $writer->startElement("Remarks");
    // if($order->remarks){
    //     $writer->text($order->remarks);
    // }else {
    //     $writer->text("NA");
    // }

    // $writer->endElement();

    // $writer->startElement("PaymentType");
    // $writer->text($order->payment_option);
    // $writer->endElement();


    // $writer->startElement("MenuItems");

    // foreach ($order->orderitems as $key => $order_item) {
    //     $writer->startElement("MenuItem"); 

    //     $writer->startElement("ItemNo"); 
    //     $writer->text($key+1);
    //     $writer->endElement();


    //     $writer->startElement("MenuCode"); 
    //     $writer->text($order_item->code);
    //     $writer->endElement();

    //     $writer->startElement("Qty"); 
    //     $writer->text($order_item->qty);
    //     $writer->endElement();

    //     $writer->startElement("Rate"); 
    //     $writer->text($order_item->price);
    //     $writer->endElement();


    //     $writer->startElement("Options"); 

    //     foreach ($order_item->order_item_list_relation as $key1 => $list_item) {
    //         $writer->startElement("Option"); 

    //         $writer->startElement("OptionNo"); 
    //         $writer->text($count =$key1+1);
    //         $writer->endElement();

    //         $writer->startElement("OptionCode"); 
    //         $writer->text($list_item->code);
    //         $writer->endElement();

    //         $writer->startElement("TotalAvailableQty"); 
    //         $writer->text($list_item->qty);
    //         $writer->endElement();


    //         foreach ($list_item->order_item_list_attribute_relation as $key3 => $attribute) {
    //             foreach ($attribute->order_item_list_attribute_value_relation as $key4  => $value) {
    //                 $writer->startElement("OptionSelected"); 
    //                 $writer->startElement("OptionSelectedNo"); 
    //                 $writer->text($key4+1);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedCode"); 
    //                 $writer->text($value->code);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedName"); 
    //                  $writer->text($value->title);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedQty"); 
    //                  $writer->text($value->qty);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedCharge"); 
    //                  $writer->text($value->price);
    //                  $writer->endElement();
    //                  $writer->endElement();

    //             }
    //         }



    //         // $writer->startElement("OptionCode"); 
    //         // $writer->text($list_item->code);
    //         // $writer->endElement();





    //         $writer->endElement();
    //     }
    //     $writer->startElement("Option"); 

    //         $writer->startElement("OptionNo"); 
    //         $writer->text($count+1);
    //         $writer->endElement();

    //         $writer->startElement("OptionCode"); 
    //         $writer->text('$ADDON');
    //         $writer->endElement();
    //         $writer->startElement("TotalAvailableQty"); 
    //          $writer->text($order_item->order_item_addon_relation->count());
    //          $writer->endElement();


    //     foreach ($order_item->order_item_addon_relation as $key8 => $addon) {



    //         $writer->startElement("OptionSelected"); 


    //                 $writer->startElement("OptionSelectedNo"); 
    //                 $writer->text($key8+1);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedCode"); 
    //                 $writer->text($addon->code);
    //                 $writer->endElement();

    //                 $writer->startElement("OptionSelectedName"); 
    //                  $writer->text($addon->title);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedQty"); 
    //                  $writer->text($addon->qty);
    //                  $writer->endElement();

    //                  $writer->startElement("OptionSelectedCharge"); 
    //                  $writer->text($addon->price);
    //                  $writer->endElement();



    //         // $writer->startElement("OptionCode"); 
    //         // $writer->text($list_item->code);
    //         // $writer->endElement();





    //         $writer->endElement();
    //     }
    //     $writer->endElement();

    //     $writer->endElement();


    //     $writer->endElement();
    // }



    // $writer->endElement();


    // $writer->endElement();
    // $writer->endDocument();
    // $writer->flush();



    //     return "true";

    //     }



    public function TimecheckExample()
    {
        $from_time = '09:30 AM';
        $from  = date("H:i", strtotime($from_time));

        $to_time = '10:40 AM';
        $to  = date("H:i", strtotime($to_time));


        $current_date  = date("H:i");
        if ($current_date > $from && $current_date < $to) {
            return $current_date;
            // }

        }
    }





    public function test()
    {
        $start = new DateTime('01-10-2019');
        $end = new DateTime('15-10-2019');
        $oneday = new DateInterval("P1D");
        $holidays = array('2019-10-07', '2019-10-15');
        $days = array();
        $data = "7.5";

        /* Iterate from $start up to $end+1 day, one day in each iteration.
           We add one day to the $end date, because the DatePeriod only iterates up to,
           not including, the end date. */
        foreach (new DatePeriod($start, $oneday, $end->add($oneday)) as $day) {
            $day_num = $day->format("N"); /* 'N' number days 1 (mon) to 7 (sun) */
            if (($day_num < 6)  && (!in_array($day->format('Y-m-d'), $holidays))) { /* weekday */

                array_push($days, $day->format("Y-m-d"));
                //$days[$day->format("Y-m-d")] = $data;
            }
        }

        dump($days);
        print_r($days);









        // $holidays = ["2015-01-01", "2015-01-02"];

        // $date = "12/31/14";
        // $MyDateCarbon = Carbon::parse($date);

        // $MyDateCarbon->addWeekdays(3);

        // for ($i = 1; $i <= 3; $i++) {

        //     if (in_array(Carbon::parse($date)->addWeekdays($i)->toDateString(), $holidays)) {

        //         $MyDateCarbon->addDay();
        //     }
        // }

        // dd($MyDateCarbon);
    }

    public function sendXML($xmlfile, $order_id, $country_id)
    {

        // send xml to uae server for POS
        $xmlBase64 = base64_encode(file_get_contents($xmlfile));

        $postData = array(
            'xml' => $xmlBase64,
            'order_id' => $order_id,
            'country_id' => $country_id
        );

        Log::debug("xml postdata", [$postData]);

        //API URL
        $url = "https://uae.chickingdelivery.com/api/sendXML";

        // init the resource
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postData,
            //,CURLOPT_FOLLOWLOCATION => true
        ));

        //Ignore SSL certificate verification
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);

        //get response
        $result = curl_exec($ch);
        //  dump($ch);
        if ($result) {
            Log::debug("xml result", [$result]);
        }

        //Print error if any
        if (curl_errno($ch)) {
            Log::debug("xml result", [curl_error($ch)]);
        }

        curl_close($ch);
        return true;
    }

    public function calculateDistance(Request $request)
    {
        $lat1 = $request->lat1;
        $lon1 = $request->lon1;
        $lat2 = $request->lat2;
        $lon2 = $request->lon2;
        $unit = $request->unit;
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        $miles = $dist * 60 * 1.1515;
        $unit = strtoupper($unit);

        if ($unit == "K") {
            return ($miles * 1.609344);
        } else if ($unit == "N") {
            return ($miles * 0.8684);
        } else {
            return $miles;
        }
    }

    public function checkIosVersion(Request $request)
    {
        Log::debug("ios check input", [$request->all()]);
        return  $this->sendOk([$request->all()], 'Logged', '304');
    }

    public function importCSV($file)
    {
        try{
            if ($file) {
                $filename = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension(); //Get extension of uploaded file
                $tempPath = $file->getRealPath();
                $fileSize = $file->getSize(); //Get size of uploaded file in bytes
                //Check for file extension and size
                $check = $this->checkUploadedFileProperties($extension, $fileSize);
                if ($check) {
                    //Where uploaded file will be stored on the server 
                    $location = 'uploads'; //Created an "uploads" folder for that
                    // Upload file
                    $file->move($location, $filename);
                    // In case the uploaded file path is to be stored in the database 
                    $filepath = public_path($location . "/" . $filename);
                    // Reading file
                    $file = fopen($filepath, "r");
                    $importData_arr = array(); // Read through the file and store the contents as an array
                    $i = 0;
                    //Read the contents of the uploaded file 
                    while (($filedata = fgetcsv($file, 1000, ",")) !== FALSE) {
                        $num = count($filedata);
                        // Skip first row (Remove below comment if you want to skip the first row)
                        if ($i == 0) {
                            $i++;
                            continue;
                        }
                        for ($c = 0; $c < $num; $c++) {
                            $importData_arr[$i][] = $filedata[$c];
                        }
                        $i++;
                    }
                    fclose($file); //Close after reading
                    // dd($importData_arr);
                    Log::debug("csv data", [$importData_arr]);
                    return $importData_arr;
                }
                return false;
            } else {
                //no file was uploaded
                // throw new \Exception('No file was uploaded', Response::HTTP_BAD_REQUEST);
                Log::debug("csv error - file not uploaded");
                return false;
            }
        } catch(\Exception $e){
            Log::error("csv error", [$e->getMessage()]);
            return false;
        }
        
        
    }
    public function checkUploadedFileProperties($extension, $fileSize)
    {
        $valid_extension = array("csv", "xlsx"); //Only want csv and excel files
        $maxFileSize = 2097152; // Uploaded file size limit is 2mb
        if (in_array(strtolower($extension), $valid_extension)) {
            if ($fileSize <= $maxFileSize) {
                return true;
            } else {
                // throw new \Exception('No file was uploaded', Response::HTTP_REQUEST_ENTITY_TOO_LARGE); //413 error
                Log::debug("csv error - large file");
                return false;
            }
        } else {
            // throw new \Exception('Invalid file extension', Response::HTTP_UNSUPPORTED_MEDIA_TYPE); //415 error
            Log::debug("csv error - invalid extension " . $extension);
            return false;
        }
    }
    
    public function SendNotification1($data) {
        Log::info('data', [$data]);


        $smsProvider = $data['customer']['countrycode']['sms_provider'];
        $params['country_code'] = $data['customer']['countrycode']['country_code'];
        $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
        $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
        $params['message'] = $data['message'];
        $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
        $params['customer_care_email'] = 'customercare@shagfapp.com';
        $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
        
        if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                    
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                    break;
            }
        }
        
         if ($data['email'] === 'active' && isset($data['customer']['email'])) {
            try {
                $mail_sent = Mail::send(new SendTransactionMail($params));
                Log::info("mail sent", [$mail_sent]);
            } catch (\Exception $e) {
                Log::info("mail sent error", [$e->getMessage()]);
            }
        }


        if ($data['push'] === 'active') {
            try {
                $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                $messaging = $firebase->createMessaging();
                $notification = Notification::create($data['subject'], $data['message']);

                $deviceTokens = DB::table('device_tokens')
                    ->where('user_id', $data['customer']['id'])
                    ->whereIn('token', $data['customer_tokens'])
                    ->pluck('device', 'token')
                    ->toArray();

                $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));

                Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                    foreach ($tokens as $token) {
                        Log::info("Sending notification to $platform", ['token' => $token]);
                        try {
                            $message = CloudMessage::withTarget('token', $token)->withNotification($notification);
                            $messaging->send($message);
                        } catch (\Exception $e) {
                            Log::error("Failed to send $platform notification", [
                                'token' => $token,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                };

                $sendNotification($androidTokens, 'Android');
                $sendNotification($iosTokens, 'iOS');

                if (empty($iosTokens)) {
                    Log::warning('No iOS tokens found for the user.');
                }
                if (empty($androidTokens)) {
                    Log::warning('No Android tokens found for the user.');
                }

            } catch (\Exception $e) {
                Log::error('Push notification failed', ['error' => $e->getMessage()]);
            }
        }

        $notifcation = new Notificationmessages();
        $notifcation->user_id = $data['customer']['id'];
        $notifcation->title = $params['subject'];
        $notifcation->message = $params['message'];
        $notifcation->mark_read = false;
        $notifcation->type = "booking";
        
        $notifcation->save();


    }

    public function SendNotification($data) 
    {   
   
    $smsProvider = $data['customer']['countrycode']['sms_provider'];
    $params['country_code'] = $data['customer']['countrycode']['country_code'];
    $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
    $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
    $params['message'] = $data['message_en'] ?? '';
    $params['message_en'] = $data['message_en'] ?? '';
    $params['message_ar'] = $data['message_ar'] ?? '';
    $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
    $params['customer_care_email'] = 'customercare@shagfapp.com';
    $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
    $params['subject_ar'] = isset($data['subject_ar']) ? $data['subject_ar'] : '';


    
    
    if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
        switch ($smsProvider) {
            case(\App\SettingsSmsProvider::MSG91):
                $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                break;
            case(\App\SettingsSmsProvider::XPRESS_SMS):
                $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                
                break;
            case(\App\SettingsSmsProvider::TWILIO):
                $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                break;
            case(\App\SettingsSmsProvider::TEXT_LOCAL):
                $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                break;

            case(\App\SettingsSmsProvider::CONNECT_BIND):
                $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                break;

            case(\App\SettingsSmsProvider::I_SMART):
                $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                break;
                
            case(\App\SettingsSmsProvider::BROADNET):
                $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                break;
                
            case(\App\SettingsSmsProvider::MSHASTRA):
                $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                break;
        }
    }
    
    if ($data['email'] === 'active' && isset($data['customer']['email'])) {
        try {
            $mail_sent = Mail::send(new SendTransactionMail($params));
            Log::info("mail sent", [$mail_sent]);
        } catch (\Exception $e) {
            Log::info("mail sent error", [$e->getMessage()]);
        }
    }
    
     if ($data['push'] === "active") {
        try {
            // Firebase setup
            $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
            $messaging = $firebase->createMessaging();
            $notification = Notification::create($data['subject'], $data['message']);

            // Fetch device tokens from the database based on user ID and provided tokens
            $deviceTokens = DB::table('device_tokens')
                ->where('user_id', $data['customer']['id'])
                ->whereIn('token', $data['customer_tokens'])
                ->pluck('device', 'token')
                ->toArray(); // Convert to an array for better processing

            // Separate Android and iOS tokens
            $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
            $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
            // Log the retrieved tokens
            Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

            // Function to send notifications
            $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                foreach ($tokens as $token) {
                    Log::info("Sending notification to $platform", ['token' => $token]);
                    try {
                        $message = CloudMessage::withTarget('token', $token)->withNotification($notification);

                        $messaging->send($message);
                    } catch (\Exception $e) {
                        Log::error("Failed to send $platform notification", [
                            'token' => $token,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            };

            // Send notifications
            $sendNotification($androidTokens, 'Android');
            $sendNotification($iosTokens, 'iOS');

            DB::table('notification_message')->insert([
            'user_id' => $data['customer']['id'],
            'title' => $params['subject'],
            'title_ar' => $params['subject_ar'],
            'message' => $params['message'],
            'message_en' => $data['message_en'] ?? '',
            'message_ar' => $data['message_ar'] ?? '',
            'mark_read' => false,
            'type'=>"booking",
        ]);

            // Log if no tokens were found for a platform
            if (empty($iosTokens)) {
                Log::warning('No iOS tokens found for the user.');
            }
            if (empty($androidTokens)) {
                Log::warning('No Android tokens found for the user.');
            }

            return true;
        } catch (\Exception $e) {
            Log::error('Push notification failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
   
    // if ($data['push'] === 'active') {
    //     try {
    //         // Initialize Firebase Messaging
    //         $firebase = (new Factory)
    //             ->withServiceAccount(public_path('firebase/firebase.json'));
    //         $messaging = $firebase->createMessaging();

    //         // Notification payload
    //         $title = $data['subject'];
    //         $body  = $data['message'];

    //         // Fetch all device tokens for this user
    //         $deviceTokens = DB::table('device_tokens')
    //             ->where('user_id', $data['customer']['id'])
    //             ->pluck('device', 'token')
    //             ->toArray();

    //         // Separate by platform
    //         $androidTokens = array_keys(array_filter($deviceTokens, fn($d) => $d === 'android'));
    //         $iosTokens     = array_keys(array_filter($deviceTokens, fn($d) => $d === 'ios'));

    //         // Clean invalid/empty tokens
    //         $filterTokens = fn($tokens) => array_filter($tokens, fn($t) => !empty($t) && strlen($t) > 50);
    //         $androidTokens = $filterTokens($androidTokens);
    //         $iosTokens     = $filterTokens($iosTokens);

    //         // Log found tokens
    //         Log::info('User device tokens found', [
    //             'user_id'       => $data['customer']['id'],
    //             'android_count' => count($androidTokens),
    //             'ios_count'     => count($iosTokens),
    //         ]);

    //         /**
    //          * Helper function: Send to all tokens of a platform
    //          */
    //         $sendNotification = function (array $tokens, string $platform) use ($messaging, $title, $body) {
    //             if (empty($tokens)) {
    //                 Log::warning("No {$platform} tokens found for push.");
    //                 return;
    //             }

    //             Log::info("Sending {$platform} push notification(s)", [
    //                 'token_count' => count($tokens),
    //             ]);

    //             // Create the Notification object
    //             $notification = Notification::create($title, $body);

    //             // Build CloudMessage objects for all tokens
    //             $messages = array_map(fn($token) =>
    //                 CloudMessage::withTarget('token', $token)
    //                     ->withNotification($notification)
    //                     ->withData([
    //                         'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
    //                         'type'         => 'promotion',
    //                     ]),
    //                 $tokens
    //             );

    //             try {
    //                 // Send batch
    //                 $responses = $messaging->sendAll($messages);

    //                 Log::info("{$platform} notification results", [
    //                     'success_count' => $responses->successes()->count(),
    //                     'failure_count' => $responses->failures()->count(),
    //                 ]);

    //                 // Remove invalid tokens
    //                 foreach ($responses->failures()->getItems() as $failure) {
    //                     $error = $failure->error();
    //                     $token = $failure->target()->value();

    //                     if (str_contains($error->getMessage(), 'not a valid FCM registration token')) {
    //                         DB::table('device_tokens')->where('token', $token)->delete();
    //                         Log::warning("Removed invalid {$platform} token", ['token' => $token]);
    //                     }
    //                 }
    //             } catch (\Throwable $e) {
    //                 Log::error("Failed to send {$platform} push notification(s)", [
    //                     'error' => $e->getMessage(),
    //                 ]);
    //             }
    //         };

    //         // Send to all devices
    //         $sendNotification($androidTokens, 'Android');
    //         $sendNotification($iosTokens, 'iOS');

    //         // Store in DB
    //         DB::table('notification_message')->insert([
    //              'user_id' => $data['customer']['id'],
    //             'title' => $params['subject'],
    //             'title_ar' => $params['subject_ar'],
    //             'message' => $params['message'],
    //             'message_en' => $data['message_en'] ?? '',
    //             'message_ar' => $data['message_ar'] ?? '',
    //             'mark_read' => false,
    //             'type'=>"booking",
    //         ]);

    //         Log::info('✅ Push notification sent successfully', [
    //             'user_id' => $data['customer']['id'],
    //             'title'   => $title,
    //         ]);

    //         return true;

    //     } catch (\Throwable $e) {
    //         Log::error('❌ Push notification failed', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString(),
    //         ]);
    //         return false;
    //     }
    // }
    


    
        return "Push notifications were not enabled for this message";
    }


    public function SendNotificationcronjob($data)
    {
        

        Log::info('data', [$data]);

        // Check if customer is set and is not null
        if (!isset($data['customer']) || $data['customer'] == null) {
           
            Log::error('Customer data is missing');
            return false; // Return early if customer data is missing
        }

        // Check if countrycode is set and not null
        if (!isset($data['customer']['countrycode']) || $data['customer']['countrycode'] == null) {
           
            Log::error('Countrycode data is missing');
            return false;
        }
        

        $smsProvider = $data['customer']['countrycode']['sms_provider'] ?? null; // Use null coalescing to prevent undefined index error
        $params['country_code'] = $data['customer']['countrycode']['country_code'] ?? ''; // Default to empty string if not set
        $params['mobile'] = $data['customer']['mobileno'] ?? ''; // Default to empty string if not set
        $params['email'] = $data['customer']['email'] ?? ''; // Default to empty string if not set
        $params['message'] = $data['message'];
        $params['customer_name'] = $data['customer']['userprofile']['name'] ?? "Customer"; // Default to "Customer" if name not set
        $params['customer_care_email'] = 'customercare@shagfapp.com';
        $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
        $params['subject_ar'] = isset($data['subject_ar']) ? $data['subject_ar'] : '';
    
        if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                    
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                    break;
            }
        }
    
        if ($data['email'] === 'active' && isset($data['customer']['email'])) {
            try {
                $mail_sent = Mail::send(new SendTransactionMail($params));
                Log::info("mail sent", [$mail_sent]);
            } catch (\Exception $e) {
                Log::info("mail sent error", [$e->getMessage()]);
            }
        }
    
        if ($data['push'] === "active") {
            try {
                // Firebase setup
                $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                $messaging = $firebase->createMessaging();
                $notification = Notification::create($data['subject'], $data['message']);

                // Fetch device tokens from the database based on user ID and provided tokens
                $deviceTokens = DB::table('device_tokens')
                    ->where('user_id', $data['customer']['id'])
                    ->whereIn('token', $data['customer_tokens'])
                    ->pluck('device', 'token')
                    ->toArray(); // Convert to an array for better processing

                // Separate Android and iOS tokens
                $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
                // Log the retrieved tokens
                Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                // Function to send notifications
                $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                    foreach ($tokens as $token) {
                        Log::info("Sending notification to $platform", ['token' => $token]);
                        try {
                            $message = CloudMessage::withTarget('token', $token)->withNotification($notification);

                            $messaging->send($message);
                             
                        } catch (\Exception $e) {
                        
                            Log::error("Failed to send $platform notification", [
                                'token' => $token,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                };

                // Send notifications
                $sendNotification($androidTokens, 'Android');
                $sendNotification($iosTokens, 'iOS');

                DB::table('notification_message')->insert([
                    'user_id' => $data['customer']['id'],
                    'title' => $params['subject'],
                    'title_ar' => $params['subject_ar'],
                    'message' => $params['message'],
                    'message_en' => $data['message_en'] ?? '',
                    'message_ar' => $data['message_ar'] ?? '',
                    'mark_read' => false,
                    'type'=>"booking",
                ]);

                // Log if no tokens were found for a platform
                if (empty($iosTokens)) {
                    Log::warning('No iOS tokens found for the user.');
                }
                if (empty($androidTokens)) {
                    Log::warning('No Android tokens found for the user.');
                }

                return true;
            } catch (\Exception $e) {
                Log::error('Push notification failed', ['error' => $e->getMessage()]);
                return false;
            }
        }


    
        return "Push notifications were not enabled for this message";
    }



    public function SendNotification2($data) 
    {
       
        $smsProvider = $data['customer']['countrycode']['sms_provider'];
        $params['country_code'] = $data['customer']['countrycode']['country_code'];
        $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
        $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
        $params['message'] = $data['message'] ?? '';
        $params['message_en'] = $data['message_en'] ?? '';
        $params['message_ar'] = $data['message_ar'] ?? '';
        $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
        $params['customer_care_email'] = 'customercare@shagfapp.com';
        $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
        $params['subject_ar'] = isset($data['subject_ar']) ? $data['subject_ar'] : '';
        
        if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                    
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                    break;
            }
        }
        
        if ($data['email'] === 'active' && isset($data['customer']['email'])) {
            try {
                $mail_sent = Mail::send(new SendTransactionMail($params));
                Log::info("mail sent", [$mail_sent]);
            } catch (\Exception $e) {
                Log::info("mail sent error", [$e->getMessage()]);
            }
        }
        
         if ($data['push'] === "active") {
           
            try {
                // Firebase setup
                $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                $messaging = $firebase->createMessaging();

                $notification = Notification::create($data['subject'], $data['message']);

                // Fetch device tokens from the database based on user ID and provided tokens
                $deviceTokens = DB::table('device_tokens')
                    ->where('user_id', $data['customer']['id'])
                    ->whereIn('token', $data['customer_tokens'])
                    ->pluck('device', 'token')
                    ->toArray(); // Convert to an array for better processing
                // Separate Android and iOS tokens
                $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
                // Log the retrieved tokens
                Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                // Function to send notifications
                $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                    foreach ($tokens as $token) {
                        Log::info("Sending notification to $platform", ['token' => $token]);
                        try {
                            $message = CloudMessage::withTarget('token', $token)->withNotification($notification);
                        dd($message);


                            $messaging->send($message);
                        } catch (\Exception $e) {
                            dd($e);
                            Log::error("Failed to send $platform notification", [
                                'token' => $token,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                };

                // Send notifications
                $sendNotification($androidTokens, 'Android');
                $sendNotification($iosTokens, 'iOS');

                DB::table('notification_message')->insert([
                'user_id' => $data['customer']['id'],
                'title' => $params['subject'],
                'title_ar' => $params['subject_ar'],
                'message' => $params['message'],
                'message_en' => $data['message_en'] ?? '',
                'message_ar' => $data['message_ar'] ?? '',
                'mark_read' => false,
                'type'=>"booking",
            ]);

                // Log if no tokens were found for a platform
                if (empty($iosTokens)) {
                    Log::warning('No iOS tokens found for the user.');
                }
                if (empty($androidTokens)) {
                    Log::warning('No Android tokens found for the user.');
                }

                return true;
            } catch (\Exception $e) {
                Log::error('Push notification failed', ['error' => $e->getMessage()]);
                return false;
            }
        }
       
        // if ($data['push'] === 'active') {
        //     try {
        //         // Initialize Firebase Messaging
        //         $firebase = (new Factory)
        //             ->withServiceAccount(public_path('firebase/firebase.json'));
        //         $messaging = $firebase->createMessaging();

        //         // Notification payload
        //         $title = $data['subject'];
        //         $body  = $data['message'];

        //         // Fetch all device tokens for this user
        //         $deviceTokens = DB::table('device_tokens')
        //             ->where('user_id', $data['customer']['id'])
        //             ->pluck('device', 'token')
        //             ->toArray();

        //         // Separate by platform
        //         $androidTokens = array_keys(array_filter($deviceTokens, fn($d) => $d === 'android'));
        //         $iosTokens     = array_keys(array_filter($deviceTokens, fn($d) => $d === 'ios'));

        //         // Clean invalid/empty tokens
        //         $filterTokens = fn($tokens) => array_filter($tokens, fn($t) => !empty($t) && strlen($t) > 50);
        //         $androidTokens = $filterTokens($androidTokens);
        //         $iosTokens     = $filterTokens($iosTokens);

        //         // Log found tokens
        //         Log::info('User device tokens found', [
        //             'user_id'       => $data['customer']['id'],
        //             'android_count' => count($androidTokens),
        //             'ios_count'     => count($iosTokens),
        //         ]);

        //         /**
        //          * Helper function: Send to all tokens of a platform
        //          */
        //         $sendNotification = function (array $tokens, string $platform) use ($messaging, $title, $body) {
        //             if (empty($tokens)) {
        //                 Log::warning("No {$platform} tokens found for push.");
        //                 return;
        //             }

        //             Log::info("Sending {$platform} push notification(s)", [
        //                 'token_count' => count($tokens),
        //             ]);

        //             // Create the Notification object
        //             $notification = Notification::create($title, $body);

        //             // Build CloudMessage objects for all tokens
        //             $messages = array_map(fn($token) =>
        //                 CloudMessage::withTarget('token', $token)
        //                     ->withNotification($notification)
        //                     ->withData([
        //                         'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        //                         'type'         => 'promotion',
        //                     ]),
        //                 $tokens
        //             );

        //             try {
        //                 // Send batch
        //                 $responses = $messaging->sendAll($messages);

        //                 Log::info("{$platform} notification results", [
        //                     'success_count' => $responses->successes()->count(),
        //                     'failure_count' => $responses->failures()->count(),
        //                 ]);

        //                 // Remove invalid tokens
        //                 foreach ($responses->failures()->getItems() as $failure) {
        //                     $error = $failure->error();
        //                     $token = $failure->target()->value();

        //                     if (str_contains($error->getMessage(), 'not a valid FCM registration token')) {
        //                         DB::table('device_tokens')->where('token', $token)->delete();
        //                         Log::warning("Removed invalid {$platform} token", ['token' => $token]);
        //                     }
        //                 }
        //             } catch (\Throwable $e) {
        //                 Log::error("Failed to send {$platform} push notification(s)", [
        //                     'error' => $e->getMessage(),
        //                 ]);
        //             }
        //         };

        //         // Send to all devices
        //         $sendNotification($androidTokens, 'Android');
        //         $sendNotification($iosTokens, 'iOS');

        //         // Store in DB
        //         DB::table('notification_message')->insert([
        //              'user_id' => $data['customer']['id'],
        //             'title' => $params['subject'],
        //             'title_ar' => $params['subject_ar'],
        //             'message' => $params['message'],
        //             'message_en' => $data['message_en'] ?? '',
        //             'message_ar' => $data['message_ar'] ?? '',
        //             'mark_read' => false,
        //             'type'=>"booking",
        //         ]);

        //         Log::info('✅ Push notification sent successfully', [
        //             'user_id' => $data['customer']['id'],
        //             'title'   => $title,
        //         ]);

        //         return true;

        //     } catch (\Throwable $e) {
        //         Log::error('❌ Push notification failed', [
        //             'error' => $e->getMessage(),
        //             'trace' => $e->getTraceAsString(),
        //         ]);
        //         return false;
        //     }
        // }
        


        
            return "Push notifications were not enabled for this message";
        }

         public function SendNotificationcustom($data) 
        {
           
            $smsProvider = $data['customer']['countrycode']['sms_provider'];
            $params['country_code'] = $data['customer']['countrycode']['country_code'];
            $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
            $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
            $params['message'] = $data['message_en'] ?? '';
            $params['message_en'] = $data['message_en'] ?? '';
            $params['message_ar'] = $data['message_ar'] ?? '';
            $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
            $params['customer_care_email'] = 'customercare@shagfapp.com';
            $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
            $params['subject_ar'] = isset($data['subject_ar']) ? $data['subject_ar'] : '';
            
            if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
                switch ($smsProvider) {
                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                        
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                        break;
                }
            }
            
            if ($data['email'] === 'active' && isset($data['customer']['email'])) {
                try {
                    $mail_sent = Mail::send(new SendTransactionMail($params));
                    Log::info("mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::info("mail sent error", [$e->getMessage()]);
                }
            }
            
             if ($data['push'] === "active") {
                try {
                    // Firebase setup
                    $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                    $messaging = $firebase->createMessaging();
                    $notification = Notification::create($data['subject'], $data['message']);

                    // Fetch device tokens from the database based on user ID and provided tokens
                    $deviceTokens = DB::table('device_tokens')
                        ->where('user_id', $data['customer']['id'])
                        ->whereIn('token', $data['customer_tokens'])
                        ->pluck('device', 'token')
                        ->toArray(); // Convert to an array for better processing

                    // Separate Android and iOS tokens
                    $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                    $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
                    // Log the retrieved tokens
                    Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                    // Function to send notifications
                    $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                        foreach ($tokens as $token) {
                            Log::info("Sending notification to $platform", ['token' => $token]);
                            try {
                                $message = CloudMessage::withTarget('token', $token)->withNotification($notification);

                                $messaging->send($message);
                            } catch (\Exception $e) {
                                Log::error("Failed to send $platform notification", [
                                    'token' => $token,
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }
                    };

                    // Send notifications
                    $sendNotification($androidTokens, 'Android');
                    $sendNotification($iosTokens, 'iOS');

                    DB::table('notification_message')->insert([
                    'user_id' => $data['customer']['id'],
                    'title' => $params['subject'],
                    'title_ar' => $params['subject_ar'],
                    'message' => $params['message'],
                    'message_en' => $data['message_en'] ?? '',
                    'message_ar' => $data['message_ar'] ?? '',
                    'mark_read' => false,
                    'type'=>$params['subject'],
                ]);

                    // Log if no tokens were found for a platform
                    if (empty($iosTokens)) {
                        Log::warning('No iOS tokens found for the user.');
                    }
                    if (empty($androidTokens)) {
                        Log::warning('No Android tokens found for the user.');
                    }

                    return true;
                } catch (\Exception $e) {
                    Log::error('Push notification failed', ['error' => $e->getMessage()]);
                    return false;
                }
            }
           
                return "Push notifications were not enabled for this message";
            }


        public function SendNotificationcronjob2($data)
        {
            

            Log::info('data', [$data]);

            // Check if customer is set and is not null
            if (!isset($data['customer']) || $data['customer'] == null) {
               
                Log::error('Customer data is missing');
                return false; // Return early if customer data is missing
            }

            // Check if countrycode is set and not null
            if (!isset($data['customer']['countrycode']) || $data['customer']['countrycode'] == null) {
               
                Log::error('Countrycode data is missing');
                return false;
            }
            

            $smsProvider = $data['customer']['countrycode']['sms_provider'] ?? null; // Use null coalescing to prevent undefined index error
            $params['country_code'] = $data['customer']['countrycode']['country_code'] ?? ''; // Default to empty string if not set
            $params['mobile'] = $data['customer']['mobileno'] ?? ''; // Default to empty string if not set
            $params['email'] = $data['customer']['email'] ?? ''; // Default to empty string if not set
            $params['message'] = $data['message'];
            $params['customer_name'] = $data['customer']['userprofile']['name'] ?? "Customer"; // Default to "Customer" if name not set
            $params['customer_care_email'] = 'customercare@shagfapp.com';
            $params['subject'] = $data['subject'] ?? '';

            // Check if SMS is enabled and mobileno exists before processing SMS
            if ($data['sms'] === 'active' && isset($data['customer']['mobileno'])) {
                switch ($smsProvider) {
                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code . $mobileno);
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code . $mobileno, $message);
                        break;
                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code . $mobileno, $message);
                        break;
                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code . $mobileno, $message);
                        break;
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code . $mobileno, $message);
                        break;
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                        break;
                }
            }

            // Check if email is enabled and email exists before processing email
            if ($data['email'] === 'active' && isset($data['customer']['email'])) {
                try {
                    $mail_sent = Mail::send(new SendTransactionMail($params));
                    Log::info("Mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::error("Mail sent error", [$e->getMessage()]);
                }
            }


            if ($data['push'] === 'active') {
                // Firebase setup
                $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                $notification = Notification::create($data['subject'], $data['message']);
                $messaging = $firebase->createMessaging();

                // Fetch the Android token (first token in the array)
                $androidToken = null;
                if (isset($data['customer_tokens'][0])) {
                    // Get the Android token from the database
                    $androidToken = DB::table('device_tokens')
                        ->where('user_id', $data['customer']['id'])
                        ->where('device', 'android')
                        ->where('token', $data['customer_tokens'][0]) // Match Android token by index 0
                        ->value('token');
                }


                // Fetch the iOS token (second token in the array)
                $iosToken = null;
                if (isset($data['customer_tokens'][1])) {
                    // Get the iOS token from the database
                    $iosToken = DB::table('device_tokens')
                        ->where('user_id', $data['customer']['id'])
                        ->where('device', 'ios')
                        ->where('token', $data['customer_tokens'][1]) // Match iOS token by index 1
                        ->value('token');
                }

                
                // Debugging: Log token retrieval for Android and iOS
                logger('Tokens retrieved', [
                    'androidToken' => $androidToken,
                    'iosToken' => $iosToken,
                    'customerTokens' => $data['customer_tokens'] // Log the customer_tokens for additional context
                ]);

                // Send notification to Android device (if the Android token is available)
                if ($androidToken) {
                    logger('Sending notification to Android device', ['token' => $androidToken]);

                    $message = CloudMessage::withTarget('token', $androidToken)
                        ->withNotification($notification);
                    // Send the message
                    $messaging->send($message);
                }

                // Send notification to iOS device (if the iOS token is available)
                if ($iosToken) {
                    logger('Sending notification to iOS device', ['token' => $iosToken]);

                    $message = CloudMessage::withTarget('token', $iosToken)
                        ->withNotification($notification);
                    // Send the message
                    $messaging->send($message);
                } else {
                    // Debugging if iOS token is not found
                    logger('iOS token not found or missing in database.');
                }

                return true; // Ensure this happens after processing both tokens
            }

            
        }

        
        public function SendTrainerNotification($data) {
            Log::info("push sent trainer init"); 
            $params['country_code'] = 966;
             $params['mobile'] = $data['mobile'];
             $smsProvider = 'mshatra';
             $params['message'] = $data['message'];
            if($data['sms']) {
                switch ($smsProvider) {
                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                        
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                        break;
                }
            }
            if($data['push']) {
                try {

                    
                    foreach($data['trainer_tokens'] as $token) {
                        $notificationData = [
                            'to' => $token,
                            'title' => $data['subject'],
                            'body' => $data['message'],
                        ];


                        log::info('Notification',[$notificationData]);
                        
                        // Instantiate Guzzle HTTP client
                        $client = new Client();
                
                        // Send notification to Expo using Guzzle HTTP client
                        $response = $client->post('https://exp.host/--/api/v2/push/send', [
                            'headers' => [
                                'Accept' => 'application/json',
                                'Content-Type' => 'application/json',
                            ],
                            'json' => $notificationData,
                        ]);
                    }
                    
                    
                } catch (\Exception $e){
                    Log::info("push sent error", [$e->getMessage()]);  
                }
            }
            
            return true;
        }

        public function SendPromotionalNotification($data) 
        {
            
            Log::info('SendPromotionalNotification', [$data]);

            $smsProvider = $data['customer']['countrycode']['sms_provider'];
            $params['country_code'] = $data['customer']['countrycode']['country_code'];
            $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
            $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
            $params['message'] = $data['message'];
            $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
            $params['customer_care_email'] = 'customercare@shagfapp.com';
            $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
            
            if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
                switch ($smsProvider) {
                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                        
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                        break;
                }
            }
            
            if ($data['email'] === 'active' && isset($data['customer']['email'])) {
                try {
                    $mail_sent = Mail::send(new SendTransactionMail($params));
                    Log::info("mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::info("mail sent error", [$e->getMessage()]);
                }
            }

             if ($data['push'] === 'active') {


                try {
                    // Firebase setup
                    $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                    $messaging = $firebase->createMessaging();
                    $notification = Notification::create($data['subject'], $data['message']);

                  // dd($data['customer_tokens']);
                    // Fetch device tokens from the database based on user ID and provided tokens
                    $deviceTokens = DB::table('device_tokens')
                        ->where('user_id', $data['customer']['id'])
                        ->whereIn('token', $data['customer_tokens'])
                        ->pluck('device', 'token')
                        ->toArray(); // Convert to an array for better processing

                    // Separate Android and iOS tokens
                    $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                    $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
                    // Log the retrieved tokens
                    Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                    // Function to send notifications
                    $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                        foreach ($tokens as $token) {
                            Log::info("Sending notification to $platform", ['token' => $token]);
                            try {
                                $message = CloudMessage::withTarget('token', $token)->withNotification($notification);
                                
                               
                                $messaging->send($message);
                            } catch (\Exception $e) {
                                
                                Log::error("Failed to send $platform notification", [
                                    'token' => $token,
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }
                    };

                    // Send notifications
                    $sendNotification($androidTokens, 'Android');
                    $sendNotification($iosTokens, 'iOS');

                    DB::table('notification_message')->insert([
                    'user_id' => $data['customer']['id'],
                    'title' => $params['subject'],
                    'message' => $params['message'],
                    'message_ar' => $params['message'],
                    'mark_read' => false,
                    'type'=>"promotion",
                ]);

                    // Log if no tokens were found for a platform
                    if (empty($iosTokens)) {
                        Log::warning('No iOS tokens found for the user.');
                    }
                    if (empty($androidTokens)) {
                        Log::warning('No Android tokens found for the user.');
                    }

                    return true;
                } catch (\Exception $e) {
                    Log::error('Push notification failed', ['error' => $e->getMessage()]);
                    return false;
                }
            }

        //   if ($data['push'] === 'active') {
        //     try {
        //         // Initialize Firebase Messaging
        //         $firebase = (new Factory)
        //             ->withServiceAccount(public_path('firebase/firebase.json'));
        //         $messaging = $firebase->createMessaging();

        //         // Notification payload (FCM Notification structure)
        //         $title = $params['subject'];
        //         $body  = $params['message'];

        //         // Fetch all device tokens for this user
        //         $deviceTokens = DB::table('device_tokens')
        //             ->where('user_id', $data['customer']['id'])
        //             ->pluck('device', 'token')
        //             ->toArray();

        //         // Separate by platform
        //         $androidTokens = array_keys(array_filter($deviceTokens, fn($d) => $d === 'android'));
        //         $iosTokens     = array_keys(array_filter($deviceTokens, fn($d) => $d === 'ios'));

        //         // Clean invalid/empty tokens
        //         $filterTokens = fn($tokens) => array_filter($tokens, fn($t) => !empty($t) && strlen($t) > 50);
        //         $androidTokens = $filterTokens($androidTokens);
        //         $iosTokens     = $filterTokens($iosTokens);

        //         // Log found tokens
        //         Log::info('User device tokens found', [
        //             'user_id'       => $data['customer']['id'],
        //             'android_count' => count($androidTokens),
        //             'ios_count'     => count($iosTokens),
        //         ]);

        //         /**
        //          * Helper function: Send to all tokens of a platform
        //          */
        //         $sendNotification = function (array $tokens, string $platform) use ($messaging, $title, $body) {
        //             if (empty($tokens)) {
        //                 Log::warning("No {$platform} tokens found for push.");
        //                 return;
        //             }

        //             Log::info("Sending {$platform} push notification(s)", [
        //                 'token_count' => count($tokens),
        //             ]);

        //             // Build CloudMessage objects for all tokens
        //             $messages = [];
        //             foreach ($tokens as $token) {
        //                 $messages[] = CloudMessage::withTarget('token', $token)
        //                     ->withNotification([
        //                         'title' => $title,
        //                         'body'  => $body,
        //                     ])
        //                     ->withData([
        //                         'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
        //                         'type'         => 'promotion',
        //                     ]);
        //             }

        //             try {
        //                 // Send to all tokens (batch)
        //                 $responses = $messaging->sendAll($messages);
                        
        //                 Log::info("{$platform} notification results", [
        //                     'success_count' => $responses->successes()->count(),
        //                     'failure_count' => $responses->failures()->count(),
        //                 ]);

        //                 // Clean invalid tokens
        //                 foreach ($responses->failures()->getItems() as $failure) {
        //                     $error = $failure->error();
        //                     $token = $failure->target()->value();

        //                     if (str_contains($error->getMessage(), 'not a valid FCM registration token')) {
        //                         DB::table('device_tokens')->where('token', $token)->delete();
        //                         Log::warning("Removed invalid {$platform} token", ['token' => $token]);
        //                     }
        //                 }

        //             } catch (\Throwable $e) {
                        
        //                 Log::error("Failed to send {$platform} push notification(s)", [
        //                     'error' => $e->getMessage(),
        //                 ]);
        //             }
        //         };

        //         // Send to all devices
        //         $sendNotification($androidTokens, 'Android');
        //         $sendNotification($iosTokens, 'iOS');

        //         // Store in DB
        //         DB::table('notification_message')->insert([
        //             'user_id'     => $data['customer']['id'],
        //             'title'       => $title,
        //             'message'     => $body,
        //             'message_ar'  => $body,
        //             'mark_read'   => false,
        //             'type'        => 'promotion',
        //             'created_at'  => now(),
        //         ]);

        //         Log::info('✅ Push notification sent successfully', [
        //             'user_id' => $data['customer']['id'],
        //             'title'   => $title,
        //         ]);

        //         return true;

        //     } catch (\Throwable $e) {
        //         Log::error('❌ Push notification failed', [
        //             'error' => $e->getMessage(),
        //             'trace' => $e->getTraceAsString(),
        //         ]);
        //         return false;
        //     }
        // }

     
            return "Push notifications were not enabled for this message";
        }

        public function SendticketNotification($data) 
        {
            Log::info('SendPromotionalNotification', [$data]);

             
            $smsProvider = $data['customer']['countrycode']['sms_provider'];

           
            $params['country_code'] = $data['customer']['countrycode']['country_code'];
            $params['mobile'] = isset($data['customer']['mobileno']) ? $data['customer']['mobileno'] : '';
            $params['email'] = isset($data['customer']['email']) ? $data['customer']['email'] : '';
            $params['message'] = $data['message'];
            $params['customer_name'] = isset($data['customer']['userprofile']['name']) ? $data['customer']['userprofile']['name'] : "Customer";
            $params['customer_care_email'] = 'customercare@shagfapp.com';
            $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
            
            if ($data['sms'] === 'active'  && isset($data['customer']['mobileno'])) {
                switch ($smsProvider) {

                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendTxSMS($mobileno, $country_codes_details->country_code, $message);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendTxSMS($country_code.$mobileno);
                        
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendTxSMS($params);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;

                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendTxSMS($country_codes_details->country_code.$mobileno, $message);
                        break;
                        
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendTxSMS($params);
                        break;
                }
            }
            
            if ($data['email'] === 'active' && isset($data['customer']['email'])) {
                try {
                    $mail_sent = Mail::send(new SendTransactionMail($params));
                    Log::info("mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::info("mail sent error", [$e->getMessage()]);
                }
            }

             if ($data['push'] === 'active') {


                try {
                    // Firebase setup
                    $firebase = (new Factory)->withServiceAccount(public_path('firebase/firebase.json'));
                    $messaging = $firebase->createMessaging();
                    $notification = Notification::create($data['subject'], $data['message']);

                  
                    // Fetch device tokens from the database based on user ID and provided tokens
                    $deviceTokens = DB::table('device_tokens')
                        ->where('user_id', $data['customer']['id'])
                        ->whereIn('token', $data['customer_tokens'])
                        ->pluck('device', 'token')
                        ->toArray(); // Convert to an array for better processing
                    // Separate Android and iOS tokens
                    $androidTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'android'));
                    $iosTokens = array_keys(array_filter($deviceTokens, fn($device) => $device === 'ios'));
                    // Log the retrieved tokens
                    Log::info('Tokens retrieved', compact('androidTokens', 'iosTokens'));

                    // Function to send notifications
                    $sendNotification = function ($tokens, $platform) use ($messaging, $notification) {
                        foreach ($tokens as $token) {
                            Log::info("Sending notification to $platform", ['token' => $token]);
                            try {
                                $message = CloudMessage::withTarget('token', $token)->withNotification($notification);

                                $messaging->send($message);


                                
                            } catch (\Exception $e) {

                                Log::error("Failed to send $platform notification", [
                                    'token' => $token,
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }
                    };

                    // Send notifications
                    $sendNotification($androidTokens, 'Android');
                    $sendNotification($iosTokens, 'iOS');

                    $data =  DB::table('notification_message')->insert([
                    'user_id' => $data['customer']['id'],
                    'title' => $params['subject'],
                    'message' => $params['message'],
                    'message_ar' => $params['message'],
                    'mark_read' => false,
                    'type'=>"tickets",
                ]);
            

                    

                    // Log if no tokens were found for a platform
                    if (empty($iosTokens)) {
                        Log::warning('No iOS tokens found for the user.');
                    }
                    if (empty($androidTokens)) {
                        Log::warning('No Android tokens found for the user.');
                    }

                    return true;
                } catch (\Exception $e) {
                    Log::error('Push notification failed', ['error' => $e->getMessage()]);
                    return false;
                }
            }


           
              
            return "Push notifications were not enabled for this message";
        }

        
        public function SendNotificationAdmin($data) {
            Log::info('data', [$data]);
            $params['email'] = 'customercare@shagfapp.com';
            $params['customer_name'] = 'Admin';
            $params['message'] = $data['message'];
            $params['customer_care_email'] = 'customercare@shagfapp.com';
            $params['subject'] = isset($data['subject']) ? $data['subject'] : '';
            
            if($data['email']) {
                try {
                    // $mail_sent = Mail::send(new SendTransactionMail($params));
                    Log::info("mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::info("mail sent error", [$e->getMessage()]);  
                }    
                
            }
            
            return true;
        }
    }

