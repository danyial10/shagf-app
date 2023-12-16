<?php

namespace App\Http\Controllers;
use DB;
use JWTAuth;
use Auth;
use JWTAuthException;
use App\Otp_log;
use App\Sms_allocation;
use App\Country_code;
use App\User;
use Config;
use Validator;
use App\Send_sms_log;
use Illuminate\Http\Request;
use App\Http\Controllers\SendSmsLogController as SendSmsLogController;
use App\MobileNumberReset;
use Illuminate\Support\Facades\Log;

class OtpLogController extends SendSmsLogController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function generateOtpNewRegister($mobileno,$country_code,$user)
	{
        $done=true;
		if(is_numeric($mobileno))
		{
			// $validator = Validator::make($request->all(), [
	        //     'mobileno' 		=> 'required|digits_between:9,10',
	        //     'country_code' 	=> 'required',
	        // ]);

	        // if($validator->fails()){
            //     return  $this->sendError('Validation Failed',$validator->messages());
	        // }
	        

			$six_digit_random_number = mt_rand(1000, 9999);

			$expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

			//check sms credit - allocated or not, if allocated checking the sms credit is zero
			// $allocated_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_allocated) as allocated_sms')
            // ->first();
            
            

			// $used_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_counter) as used_sms')
			// ->first();

			if($done)
			{
				// if($done)
				// {
                //     return [
		        //                 'status'	=>'nocredit',
		        //                 'statuscode'=>'2006',
		        //                 'message'	=>'No SMS credit',
		                        
		        //             ];
                   
				// }

				if($done)
				{
					$allocation = Sms_allocation::all()->last();

					if($allocation)
					{
                    $otplog=new Otp_log;
                        $otplog->otp=$six_digit_random_number;
                        $otplog->expire_at=$expiryTime;
                        $user->otpLog()->save($otplog);
							

                        $mesg = "Chicking Your One Time Password is ". $six_digit_random_number;
                        // if($country_code=='+971'){
                           
                        //     $result = (new CommonController)->sendSMSUAE($country_code.$mobileno, $mesg);
                        // }
                       if($country_code=='+91' || $country_code=='+974'){
                            $result = $this->generateOtpNewSmsRegister($mobileno, $user->country_code_id,$user);
                        }

                       
                        
	             
		                if($result['status']=="success")
		                {
		                    //updateing counter values - sms_allocations - table
		                    $allocation->sms_counter = $allocation->sms_counter + 1;
		                    $allocation->save();
		                    //--end of update

		                    // $updatesms = (new CommonController)->updateSendingSMSlog(0,
                            // $request->get('mobileno'), $mesg , $result['sms']['smsid']);
                            
                            $sendSmsLog =new Send_sms_log;
                            $sendSmsLog->destination_number=$country_code.$mobileno;
                            $sendSmsLog->from=$user->id;
                            $sendSmsLog->sms_id=$result['request_id'];
                            $sendSmsLog->content=$mesg;
                            $sendSmsLog->save();
                            return [
                                'status'	=>'otpsent',
                                'statuscode'=>'2006',
                                'message'	=>'OTP successfully sent',
                                'number' =>$six_digit_random_number,
                                'data' 		=> $mesg
                            ];


                            

		                }

		                if($result['status']=="smserror")
		                {
		                    return [
		                        'status'	=>'smserror',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ];
                        }
                        if($result['status']=="smserror")
		                {
		                    return [
		                        'status'	=>'smsfail',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ];
		                }

		                // return [
		                //     'status'	=>'otpsent',
		                //     'statuscode'=>'2006',
		                //     'message'	=>'OTP successfully sent',
		                //     'data' 		=> $mesg
                        // ];
                        
                        // return $mesg;
					}
				}
			}

		}else{
			return response()->json([ 
		    	'status'	=> 'notok',
		    	'statuscode'=> '1002',
			    'message'	=> 'please enter valid mobile number.',
			    'data' 		=> 'please enter valid mobile number'
			]);
		}
	}


    /**
     * Verify OTP.
     *
     * URL: http://localhost:8003/api/NewUserOtpVerify
     * METHOD: post
     *
     * JSON Input format
     * 
     *  {
		
		"user_id" : "44",
        "otp" : "186675",
        "token": {
				"device": "ios",// or andorid
				"value": "654C4DB3-3F68-4969-8ED2-80EA16B46EB0"
			}
		
	    }
     * @return \Illuminate\Http\Response
     */

    
    public function NewUserOtpVerify(Request $request){
        $validator = Validator::make($request->all(), [
            'user_id' 		=> 'required',
            'otp' 	=> 'required',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }

        $otp=$request->otp;

        $user= User::find($request->user_id);
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
        $otp_exist =$this->verifyOtpNewSms($user->mobileno,$user->country_code_id,$otp);
       // dd($otp_exist);
        if($otp_exist['status']=="smserror"){
            return $this->sendNotOk('Invalid OTP','303');
        }
       

        $expiryTime = date("Y-m-d H:i:s", strtotime('-1 hour',strtotime(date("Y-m-d H:i:s"))));

		$currentTime = date("Y-m-d H:i:s");
                
		// if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
        //     return $this->sendNotOk('OTP expired','1002');
        // }
        if($otp_exist['status']=="success"){
            // $otp_exist->expire_at = $expiryTime;
            // $otp_exist->save();
            $user->status="active";
            if($user->save()) {
                Config::set('jwt.user', 'App\User'); 
                Config::set('auth.providers.users.model', \App\User::class);
                $token = null;
                $token = JWTAuth::fromUser($user);
                if($request->get('token'))
                {

                    $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$user->id);
                 }
                if($token){

                    return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'OTP verified,user logged in successfully',
                    'token' => $token,
                    'data'    => $user,
                    ]);
                }              
                      
            }
            }
         return $this->sendNotOk('Invalid OTP','304');
    }

    /**
     * Generate OTP for nonverified users(registered)
     *URL: http://localhost:8003/api/otpForRegisteredUser
     * METHOD: post
     *
     * JSON Input format
     * 
     * 
     *  {
		
		"user_id" : "44"
		
	    }
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function otpForRegisteredUser(Request $request)
	{
	
			$validator = Validator::make($request->all(), [
                'user_id' 	=> 'required',
            ]);
            
            $done=true;
            
	        if($validator->fails()){
                return  $this->sendError('Validation Failed',$validator->messages());
            }
            $user_id=$request->user_id;
            $user=User::find($user_id);
            Log::info('Showing user profile for user: ', [$user]);
            $mobileno=$user->mobileno;
            if(!$user){

                return $this->sendNotOk('Invalid User','1002');
            }
            $country_code = $user->countrycode->country_code;
			$six_digit_random_number = mt_rand(1000, 9999);

			$expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

			//check sms credit - allocated or not, if allocated checking the sms credit is zero
			// $allocated_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_allocated) as allocated_sms')
            // ->first();
            
			// $used_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_counter) as used_sms')
			// ->first();

			if($done)
			{
				// if($used_sms->used_sms >= $allocated_sms->allocated_sms)
				// {
                //     return  $this->sendNotOk('NO sms Credit','305');
				// }

				if($done)
				{
					$allocation = Sms_allocation::all()->last();

					if($allocation)
					{
                        $otplog=new Otp_log;
                        $otplog->otp=$six_digit_random_number;
                        $otplog->expire_at=$expiryTime;
                        $user->otpLog()->save($otplog);
							

						$mesg = "Your OTP Verification Code from FarmaSea is " . $six_digit_random_number . ". Do not share it with anyone.";

                       // $result = (new CommonController)->sendSMS($country_code.$mobileno, $mesg);
                        // if($country_code=='+971'){
                        //     $result = (new CommonController)->sendSMSUAE($country_code.$mobileno, $mesg);
                        // }
                        if($country_code=='+91' || $country_code=='+974'){
                            $result = $this->generateOtpNewSmsRegister($mobileno, $user->country_code_id,$user);
                        }
                        
		                if($result['status']=="success")
		                {
		                    //updateing counter values - sms_allocations - table
		                    $allocation->sms_counter = $allocation->sms_counter + 1;
		                    $allocation->save();
		                    //--end of update

		                    // $updatesms = (new CommonController)->updateSendingSMSlog(0,
                            // $request->get('mobileno'), $mesg , $result['sms']['smsid']);
                            
                            $sendSmsLog =new Send_sms_log;
                            $sendSmsLog->destination_number=$country_code.$mobileno;
                            $sendSmsLog->from=$user->id;
                            $sendSmsLog->sms_id='';
                            $sendSmsLog->content=$mesg;
                            $sendSmsLog->save();
                            return response()->json([
                                'status'	=>'otpsent',
                                'statuscode'=>'2006',
                                'message'	=>'OTP successfully sent',
                               // 'data' 		=> $mesg
                            ]);


                            

		                }

                        if($result['status']=="smserror")
		                {
		                    return  response()->json([
		                        'status'	=>'smserror',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ]);
                        }
                        if($result['status']=="smserror")
		                {
		                    return [
		                        'status'	=>'smsfail',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=>  $result['message']
		                    ];
		                }

		               
                        
                        // return $mesg;
					}
				}
			}

		
	}


    /**
     * Display the specified resource.
     *
     * @param  \App\Otp_log  $otp_log
     * @return \Illuminate\Http\Response
     */
    // public function show(Otp_log $otp_log)
    // {
    //     //
    // }

    /**
     * Get new OTP.
     *
     * @param  \App\Otp_log  $otp_log
     * @return \Illuminate\Http\Response
     */
    public function getNewOtp()
	{
	
		$done=true;	
        $user = JWTAuth::parseToken()->toUser(); 
   
            if(!$user){

                return $this->sendNotOk('Invalid User','1002');
            }
            $mobileno=$user->mobileno;
            $country_code = $user->countrycode->country_code;
			$six_digit_random_number = mt_rand(1000, 9999);

			$expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

			//check sms credit - allocated or not, if allocated checking the sms credit is zero
			// $allocated_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_allocated) as allocated_sms')
            // ->first();
            
			// $used_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_counter) as used_sms')
			// ->first();

			if($done)
			{
				// if($used_sms->used_sms >= $allocated_sms->allocated_sms)
				// {
                //     return  $this->sendNotOk('NO sms Credit','305');
				// }

				if($done)
				{
					$allocation = Sms_allocation::all()->last();

					if($allocation)
					{
                        $otplog=new Otp_log;
                        $otplog->otp=$six_digit_random_number;
                        $otplog->expire_at=$expiryTime;
                        $user->otpLog()->save($otplog);
							

						$mesg = "Bradma Store : Your One Time Password is : ". $six_digit_random_number;

                       // $result = (new CommonController)->sendSMS($country_code.$mobileno, $mesg);
                        // if($country_code=='+971'){
                        //     $result = (new CommonController)->sendSMSUAE($country_code.$mobileno, $mesg);
                        // }
                        if($country_code=='+91'){
                            $result = (new CommonController)->sendSMS($country_code.$mobileno, $mesg);
                        }
                        
		                if(isset($result['sms']['smsid']))
		                {
		                    //updateing counter values - sms_allocations - table
		                    $allocation->sms_counter = $allocation->sms_counter + 1;
		                    $allocation->save();
		                    //--end of update

		                    // $updatesms = (new CommonController)->updateSendingSMSlog(0,
                            // $request->get('mobileno'), $mesg , $result['sms']['smsid']);
                            
                            $sendSmsLog =new Send_sms_log;
                            $sendSmsLog->destination_number=$country_code.$mobileno;
                            $sendSmsLog->from=$user->id;
                            $sendSmsLog->sms_id=$result['sms']['smsid'];
                            $sendSmsLog->content=$mesg;
                            $sendSmsLog->save();
                            return response()->json([
                                'status'	=>'otpsent',
                                'statuscode'=>'2006',
                                'message'	=>'OTP successfully sent',
                               // 'data' 		=> $mesg
                            ]);


                            

		                }

		                if(isset($result['sms']['error']))
		                {
		                    return  response()->json([
		                        'status'	=>'smserror',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['sms']['error']
		                    ]);
                        }
                        if(isset($result['sms']['fail']))
		                {
		                    return [
		                        'status'	=>'smsfail',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['sms']['fail']
		                    ];
		                }

		               
                        
                        // return $mesg;
					}
				}
			}

		
	}

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Otp_log  $otp_log
     * @return \Illuminate\Http\Response
     */
    public function OtpForMobileChange(Request $request)
	{
        $validator = Validator::make($request->all(), [
           
          
            'mobile_no'  => 'required|digits_between:9,10',
            'country_code_id'  => 'required',
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
		$done=true;	
        $user = JWTAuth::parseToken()->toUser(); 
   
            if(!$user){

                return $this->sendNotOk('Invalid User','1002');
            }
          //  $mobileno=$request->mobile_no;
            $firstNumber = substr($request->mobile_no, 0, 1);
            if($firstNumber== "0"){
                $mobileno =  ltrim($request->mobile_no, $request->mobile_no[0]); 
            }else{
                
                $mobileno=$request->mobile_no;
            }
            $newNumberExist = User::where('mobileno',$mobileno)
            ->where('status','active')
            ->first();

            // return $newNumberExist;

            if ($newNumberExist) {
                return  $this->sendNotOk('This Mobile Number is already used in another account','307');
            }

           
            $cc = Country_code::find($request->country_code_id);
            $country_code = $cc->country_code;
			$six_digit_random_number = mt_rand(1000, 9999);

			$expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

			//check sms credit - allocated or not, if allocated checking the sms credit is zero
			// $allocated_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_allocated) as allocated_sms')
            // ->first();
            
			// $used_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_counter) as used_sms')
			// ->first();

			if($done)
			{
				// if($used_sms->used_sms >= $allocated_sms->allocated_sms)
				// {
                //     return  $this->sendNotOk('NO sms Credit','305');
				// }

				if($done)
				{
					$allocation = Sms_allocation::all()->last();

					if($allocation)
					{
                        $otplog=new Otp_log;
                        $otplog->otp=$six_digit_random_number;
                        $otplog->expire_at=$expiryTime;
                        $user->otpLog()->save($otplog);

                        $mobilenoResets = new MobileNumberReset;
                        $mobilenoResets->mobileno = $mobileno;
                        $mobilenoResets->user_id = $user->id;
                        $mobilenoResets->country_code_id = $request->country_code_id;	
                        $mobilenoResets->save();

						$mesg = "Bradma Store : Your One Time Password is : ". $six_digit_random_number;

                       // $result = (new CommonController)->sendSMS($country_code.$mobileno, $mesg);
                        // if($country_code=='+971'){
                        //     $result = (new CommonController)->sendSMSUAE($country_code.$mobileno, $mesg);
                        // }
                        if($country_code=='+91'){
                            $result = $this->generateOtpNewSmsRegister($mobileno, $user->country_code_id,$user);
                        }
                        
		                if($result['status']=="success")
		                {
		                    //updateing counter values - sms_allocations - table
		                    $allocation->sms_counter = $allocation->sms_counter + 1;
		                    $allocation->save();
		                    //--end of update

		                    // $updatesms = (new CommonController)->updateSendingSMSlog(0,
                            // $request->get('mobileno'), $mesg , $result['sms']['smsid']);
                            
                            $sendSmsLog =new Send_sms_log;
                            $sendSmsLog->destination_number=$country_code.$mobileno;
                            $sendSmsLog->from=$user->id;
                            $sendSmsLog->sms_id=$result['request_id'];
                            $sendSmsLog->content=$mesg;
                            $sendSmsLog->save();
                            return response()->json([
                                'status'	=>'otpsent',
                                'statuscode'=>'2006',
                                'message'	=>'OTP successfully sent',
                               // 'data' 		=> $mesg
                            ]);


                            

		                }

		                if($result['status']=="smserror")
		                {
		                    return  response()->json([
		                        'status'	=>'smserror',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ]);
                        }
                        if($result['status']=="smserror")
		                {
		                    return [
		                        'status'	=>'smsfail',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ];
		                }

		               
                        
                        // return $mesg;
					}
				}
			}

		
	}

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Otp_log  $otp_log
     * @return \Illuminate\Http\Response
     */
    // public function destroy(Otp_log $otp_log)
    // {
    //     //
    // }


    public function generateOtpNewSmsRegister($mobileno, $country_code,$user){


        // authentication key
        $authKey = "375240A4Mg5Q8Lote62480c14P1";

        $country=Country_code::find($country_code);
        //Multiple mobiles numbers separated by comma
        $mobileNumber = $country->country_code.$mobileno;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $template_id = "62517382807d7e62b27254e2";

         $url='https://api.msg91.com/api/v5/otp?template_id='.$template_id.'&mobile='.$mobileNumber.'&authkey='.$authKey;
     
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
            $msg['request_id']=$data['request_id'];
            
            return  $msg;
        } else {
            $msg['status']="smserror";
            $msg['message']=$data['message'];
            return  $msg;
        }
    }


    public function verifyOtpNewSms($mobileno, $country_code,$otp){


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
    //resend
    public function otpForResendUserNewSms($mobileno, $country_code,$otp){


        // authentication key
        $authKey = "375240A4Mg5Q8Lote62480c14P1";

        $country=Country_code::find($country_code);
        //Multiple mobiles numbers separated by comma
        $mobileNumber = $country->country_code.$mobileno;

        //Sender ID,While using route4 sender id should be 6 characters long.
        $template_id = "62517382807d7e62b27254e2";

        $url='https://api.msg91.com/api/v5/otp/retry?authkey='.$authKey.'&retrytype=text&mobile='.$mobileNumber  ;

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

    public function resendOtp(Request $request)
	{
	
			$validator = Validator::make($request->all(), [
                'user_id' 	=> 'required',
            ]);
            
            $done=true;
            
	        if($validator->fails()){
                return  $this->sendError('Validation Failed',$validator->messages());
            }
            $user_id=$request->user_id;
            $user=User::find($user_id);
            Log::info('Showing user profile for user: ', [$user]);
            $mobileno=$user->mobileno;
            if(!$user){

                return $this->sendNotOk('Invalid User','1002');
            }
            $country_code = $user->countrycode->country_code;
			$six_digit_random_number = mt_rand(1000, 9999);

			$expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));

			//check sms credit - allocated or not, if allocated checking the sms credit is zero
			// $allocated_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_allocated) as allocated_sms')
            // ->first();
            
			// $used_sms = DB::table('sms_allocations')
			// ->selectRaw('sum(sms_counter) as used_sms')
			// ->first();

			if($done)
			{
				// if($used_sms->used_sms >= $allocated_sms->allocated_sms)
				// {
                //     return  $this->sendNotOk('NO sms Credit','305');
				// }

				if($done)
				{
					$allocation = Sms_allocation::all()->last();

					if($allocation)
					{
                        $otplog=new Otp_log;
                        $otplog->otp=$six_digit_random_number;
                        $otplog->expire_at=$expiryTime;
                        $user->otpLog()->save($otplog);
							

						$mesg = "Chicking Your One Time Password is ". $six_digit_random_number;

                       // $result = (new CommonController)->sendSMS($country_code.$mobileno, $mesg);
                        // if($country_code=='+971'){
                        //     $result = (new CommonController)->sendSMSUAE($country_code.$mobileno, $mesg);
                        // }
                        if($country_code=='+91' || $country_code=='+974'){
                            $result = $this->otpForResendUserNewSms($mobileno, $user->country_code_id,$user);
                        }
                        
		                if($result['status']=="success")
		                {
		                    //updateing counter values - sms_allocations - table
		                    $allocation->sms_counter = $allocation->sms_counter + 1;
		                    $allocation->save();
		                    //--end of update

		                    // $updatesms = (new CommonController)->updateSendingSMSlog(0,
                            // $request->get('mobileno'), $mesg , $result['sms']['smsid']);
                            
                            $sendSmsLog =new Send_sms_log;
                            $sendSmsLog->destination_number=$country_code.$mobileno;
                            $sendSmsLog->from=$user->id;
                            $sendSmsLog->sms_id='';
                            $sendSmsLog->content=$mesg;
                            $sendSmsLog->save();
                            return response()->json([
                                'status'	=>'otpsent',
                                'statuscode'=>'2006',
                                'message'	=>'OTP successfully sent',
                               // 'data' 		=> $mesg
                            ]);


                            

		                }

                        if($result['status']=="smserror")
		                {
		                    return  response()->json([
		                        'status'	=>'smserror',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=> $result['message']
		                    ]);
                        }
                        if($result['status']=="smserror")
		                {
		                    return [
		                        'status'	=>'smsfail',
		                        'statuscode'=>'2006',
		                        'message'	=>'Something Went Wrong',
		                        'data' 		=>  $result['message']
		                    ];
		                }

		               
                        
                        // return $mesg;
					}
				}
			}

		
	}

}
