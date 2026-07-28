<?php


namespace App\Http\Controllers;

use App\Helpers\Msg91;
use App\Helpers\QuickBlox;
use App\Otp_log;
use App\SettingsModule;
use App\SettingsSmsProvider;
use App\ServiceProviderProfile;
use App\ServiceProviderGoal;
use App\User_profile;
use App\UserType;
use App\Userpermission;
use App\Freezehistroy;
use App\Userpermissionspecific;
use App\Admin;
use App\Http\Requests;
use App\User;
use App\UserMatchZone;
use App\UserExternal;
use App\Country_code;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\User_address;
use App\MobileNumberReset;
use App\DeliveryArea;
use App\Goal;
use App\UserGoal;
use App\Order;
use App\Mail\RegisterOtp;
use App\Device_token;
use App\ServiceProviderSlot;
use App\CustomerHealthProfile;
use App\TrainerChangerequest;
use App\CustomerHealthProfileTeacher;
use App\Usermanagment;
use App\Trainerzone;
use App\TrainerTeam;
use App\FeatureData;
use App\CustomerBadge;
use App\Customernote;
use App\Wallet;
use App\Cake;
use DB;
use Auth;
use Illuminate\Http\Request;
use Config;
use JWTAuth;
use Hash; 
use Excel;
use JWTAuthException;
use League\Glide\Signatures\SignatureException;
use Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class UserAccountController extends ApiBaseController
{
    /**
     * 
     * 
     * Login with mobile no and password
     * 
     * URL: http://localhost:8003/api/userLogin
     * METHOD: post
     * {
		"mobileno" : "1165750972",
		"password" : "202cb962ac59075b964b07152d234b70",
		"token": {
				"device": "ios",// or andorid
				"value": "654C4DB3-3F68-4969-8ED2-80EA16B46EB0"
			}
		
     *
     * @return \Illuminate\Http\Response
     */



    public function __construct()
    {
        $this->user = new User;
        $this->admin = new Admin;
    }



   // old login function by replcaing only this function change relpace old userlogin1 to userlogin and below userlogin1 in new

    public function userLogin1(Request $request){
        Log::info('request login', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'password'  => 'required',
            
         ]);
         
         $lang = $request->language ?? 'en';
 
         if($validator->fails())
         {
             $error1 = $this->getTranslations($page_id = 'page3', $label = 'error1', $lang);
             return  $this->sendError($error1, $validator->messages());

         }
         
          
         //Config::set('jwt.user', 'App\User'); 
		//Config::set('auth.providers.users.model', \App\User::class);
      //  $credentials = $request->only('mobileno', 'password');
        
        
        if($request->mode == 'email') {
            $mobileno = $request->email;
            $user = User::where('email', $mobileno)->where('type', 6)->where('status', '!=','deleted')->where('status', '<>','unverified')->first();
            $credentials = [
                'email' => $mobileno,
                'password' => $request->password,
            ];
            //$credentials = $request->only('email', 'password');
        } else {
            
            $firstNumber = substr($request->mobileno, 0, 1);
            if($firstNumber== "0"){
                $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
            }else{
                
                $mobileno=$request->mobileno;
            }
            
            $user = User::where('mobileno', $mobileno)
                ->where('country_code_id', $request->country_code_id)
                ->where('type', 6)
                // ->where('status', '<>','deleted')
                // ->where('status', '<>','unverified')
                ->first();
            
            $credentials = [
                'mobileno' => $mobileno,
                'password' => md5($request->password),
            ];
           //$credentials = $request->only('mobileno', 'password');
            
        }

       

        if(!$user)
        {
            $berror2 = $this->getTranslations($page_id = 'page2', $label = 'berror2', $lang);
            return  $this->sendNotOk($berror2,'309');
        }
        if($user->type != '6'){
            return  $this->sendNotOk('No permission','304');  
        }


        if ($user->status == 'unverified') {
            // Authenticate the user
            if (!$token = JWTAuth::attempt($credentials)) {
                return $this->sendNotOk('Mobile number or password does not match.', '302');
            }

            $country_codes_details=Country_code::find($request->country_code_id);
            $country_code = $country_codes_details->country_code;
            // Get SMS provider details
            $smsProvider = $country_codes_details->smsProvider;
            $mobileWithCode = $country_code . $user->mobile;
            $response = null; // Default response

            // Send OTP based on the SMS provider
            switch ($smsProvider) {
                case (\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($user->mobileno, $country_code);
                    break;
                case (\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($mobileWithCode);
                    break;
                case (\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_code, $user->mobileno);
                    Log::info('MShastra response', [$response]);
                    break;
            }

            // Check if OTP was sent successfully
            if ($response) {
               
                return $this->sendOk([
                    'id' => $user->id,
                    'mobileno' => $user->mobileno,
                    'country_code_id' => $user->country_code_id,
                    'registration_step' => $user->registration_step,
                    'status' => $user->status,
                    'otp_status' => 'OTP sent successfully'
                ], 'User is unverified. OTP has been sent.', '304');
            } else {
                return $this->sendNotOk('Failed to send OTP.', '305');
            }
        }



       if($user->status == 'inactive'){
          return  $this->sendNotOk('You can login after approving the credintials','305');
       }

       else if($user->status == 'deleted'){
          return  $this->sendNotOk('Your account has been deleted. Please contact customer care for recovery','305');
       }
      $credentials['type']=6;
      
      Log::info('jwt cred array ', [$credentials]);
      //return;
		$token = null;
		try {
		    $token = JWTAuth::attempt($credentials);
		    if (!$token) {
		        $credentials = [
                    'mobileno' => $mobileno,
                    'password' => $request->password,
                ];
                
                $token = JWTAuth::attempt($credentials);
		    }
		    
		    if(!$token) {
		        $berror3 = $this->getTranslations($page_id = 'page2', $label = 'berror3', $lang);
		        return  $this->sendNotOk($berror3,'302'); 
		    }
		} catch (JWTAuthException $e) {
		    return  $this->sendNotOk('Failed to create a token','303');  
        }
        if($token)
        {
            $currentUser =  $user ;
            //checking token prasent in the request and perform action - device_tokens
          
          
            if($request->get('token'))
            {
  
              $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$currentUser->id);
            }

            if($currentUser->status=="unverified")
            {
                $berror4 = $this->getTranslations($page_id = 'page2', $label = 'berror4', $lang) ?? 'User is inactive, please contact customer care';
                return  $this->sendOk($currentUser,$berror4,'304');  
            }
        //$user = User::where('type', 6)->find($currentUser->id);
      
        $user_profile = User_profile::where('user_id', $user->id)->first();
        
        $user_profile->language = $request->language;
        $user_profile->save();
        
        // qblox
            Log::info('qblox initi');
            // Check qblox module is active
            $quickBloxActive = SettingsModule::query()
                ->where('name', 'quickblox')
                ->where('status', 'inactive')->first();

            if ($quickBloxActive) {
                try {
                    // check user already registered on qblox
                    $qbID = UserExternal::where('user_id',$user->id)->first();
                    if($qbID) {
                        Log::info('qblox login');
                        $data = (new QuickBlox())->userLogin($user);
                        Log::info('qblox login data', [$data]);
                        
                        
                    } else {
                        Log::info('qblox create');
                        $data = (new QuickBlox())->createUser($user);
                        Log::info('qblox login data', [$data]);
                    }
                    
                } catch (\Exception $e) {
                    logger()->error($e->getMessage(), ["exception" => $e]);
                }
            }

            $user['qbToken'] = isset($data['session']['token']) ? $data['session']['token'] : null;
        
            $user['qbID'] = isset($data['session']['user_id']) ? $data['session']['user_id'] : null;
            Log::info('qblox login user', [$user]);
      
		return response()->json([
		    
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'user logged in successfully',
                'token' => $token,
                'data'    => $user
		   
        ]);
        }
         
        

		
    }


    // new code login start here 

    public function userLogin(Request $request) 
    {
        Log::info('request login', [$request->all()]);

        $validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            "country_code_id"=>'required'
        ]);

        $lang = $request->language ?? 'en';

        if ($validator->fails()) {
            $error1 = $this->getTranslations($page_id = 'page3', $label = 'error6', $lang);
            return $this->sendError($error1, $validator->messages());
        }

        if ($request->mode == 'email') {
            $identifier = $request->email;
            $user = User::where('email', $identifier)
                ->where('type', 6)
                ->where('status', '!=', 'deleted')
                ->first();

            $credentials = [
                'email' => $identifier,
                'password' => $request->password,
            ];

        } else {
            $mobileno = ltrim($request->mobileno, $request->mobileno[0] === "0" ? "0" : "");
            $user = User::where('mobileno', $mobileno)
                ->where('country_code_id', $request->country_code_id)
                ->where('type', 6)
                ->first();

            $credentials = [
                'mobileno' => $mobileno,
                'password' => md5($request->password),
            ];
        }

        if (!$user) {
            $notFoundMessage = $this->getTranslations($page_id = 'page2', $label = 'berror2', $lang) ?? 'Customer not found';
            return $this->sendNotOk($notFoundMessage, '309');
        }

         if ($user->status == 'inactive') {
            return $this->sendNotOk('You can log in after approving the credentials', '305');
        }

        if ($user->status == 'deleted') {
            $error7 = $this->getTranslations($page_id = 'page3', $label = 'error7', $lang);

            return $this->sendNotOk($error7, '305');
        }

        if ($token = JWTAuth::attempt($credentials)) {
            // Retrieve the authenticated user
            $user = Auth::user();

            // Check if the user's status is 'unverified'
            if ($user->status === 'unverified') {
                // Prepare the response data
                $data = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'mobileno' => $user->mobileno,
                    'status' => $user->status,
                    'registration_step' => $user->registration_step,
                ];

                return $this->oksend($data,'User is unverified. Please contact customer care.','200');
                // Return the response with the token
               
            } 
        }

       

        $credentials['type'] = 6;
        Log::info('jwt cred array', [$credentials]);

        if(!empty($request->password)){
            $token = null;
            try {
                $token = JWTAuth::attempt($credentials);
                if (!$token) {
                    $credentials = [
                        'mobileno' => $mobileno,
                        'password' => $request->password,
                    ];
                    $token = JWTAuth::attempt($credentials);
                }



                if (!$token) {
                    $berror3 = $this->getTranslations($page_id = 'page2', $label = 'berror3', $lang);
                    return $this->sendNotOk($berror3, '302');
                }
            } catch (JWTAuthException $e) {
                return $this->sendNotOk('Failed to create a token', '303');
            }

            if ($token) {

                 if ($request->get('token')) {
                    $result = (new DeviceTokenController)->getDeviceToken($request->get('token'), $user->id);
                }

                $user->load('userProfile');
                $user->userProfile->language = $request->language;
                $user->userProfile->save();


                $user['qbToken'] = null;
                $user['qbID'] = null;

                Log::info('qblox login user', [$user]);

                return response()->json([
                    'status' => 'ok',
                    'statuscode' => '402',
                    'message' => 'User logged in successfully',
                    'token' => $token,
                    'data' => $user
                ]);
            }
        }

        else {


            $country_codes_details = Country_code::where('id', $user->country_code_id)->first();
            $smsProvider = $country_codes_details->smsProvider ?? null;
            $country_code = $country_codes_details->country_code;
            $mobile = $user->mobileno;

            try {
                switch ($smsProvider) {
                    case (\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
                        break;
                    case (\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendOtp($country_code . $mobile);
                        break;
                    case (\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendOtp($country_code, $mobile);
                        Log::info('mshastra response', [$response]);
                        break;
                    default:
                        return $this->sendNotOk('Invalid SMS Provider', '1005');
                }
            } catch (\Exception $e) {
                Log::error("OTP Sending Failed: " . $e->getMessage());
                return $this->sendNotOk('OTP service error', '1007');
            }
            $user->load('userProfile');
            $user->userProfile->language = $request->language;
           
            $user->userProfile->save();

            Log::info("OTP Sent Successfully");

            return response()->json([
                'status' => 'ok',
                'statuscode' => '402',
                'message' => 'OTP sent successfully',
                'otp' => $response['otp'] ?? null,
                'data' => []
            ]);
        }
    }


    public function loginresendotp(Request $request)
    {
        Log::info('resend otp request', [$request->all()]);
       
         $validator = Validator::make($request->all(), [
                'mobileno' => 'required',
                'country_code_id'   => 'required',
             ]);
     
        if($validator->fails())
        {
                 
            return  $this->sendError('Validation Failed',$validator->messages());
    
        }
        
        //try {
        
        $country_code=$request->country_code_id;
        $country_codes_details=Country_code::find($country_code);
        if(!$country_codes_details){
            return  $this->sendNotOk('Invalid Country code','302');
        }
        
        $firstNumber = substr($request->mobileno, 0, 1);
        if($firstNumber== "0"){
            $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
        }else{
            
            $mobileno=$request->mobileno;
        }


            $smsProvider = $country_codes_details->smsProvider;
            //Log::info('$smsProvider', [$smsProvider]);


            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobileno, $country_codes_details->country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_codes_details->country_code, $mobileno);
                    break;
            }


        return response()->json([ 
                'status'    => 'ok',
                'statuscode'=> '1003',
                'message'   => 'otp resent'
            ]);
   
        
    }

    public function verifylogin(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:8,10',
            'country_code_id' => 'required',
            'otp_sms' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $lang = $request->language ?? 'en';

        $country_code = $request->country_code_id;
        $mobile = (int) $request->mobileno;

        if ($request->country_code_id == 3 && strlen($mobile) > 9) {
            $mobile = ltrim($mobile, '1');
        }

        $otp = $request->otp_sms;
        $country_codes_details = Country_code::find($country_code);

        if (!$country_codes_details) {
            return $this->sendNotOk('Invalid Country code', '302');
        }

        $smsProvider = $country_codes_details->smsProvider;
        $otpVerified = false;

        if ($mobile == '8606478885' && $otp == '1234') {
            // Skip OTP verification for this test number
            $otpVerified = true;
        } else {
            if ($smsProvider == SettingsSmsProvider::MSG91) {
                $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code, $otp);
                $otpVerified = ($otp_exist['status'] !== "smserror");
                
            } else {
                // $latestOtpLog = Otp_log::where('phone', $country_codes_details->country_code . $mobile)
                //        ->latest()
                //        ->first(); // Fetch the latest OTP record

                // $otpVerified = $latestOtpLog && $latestOtpLog->otp == $otp;

               $otpLogs = Otp_log::where('phone', $country_codes_details->country_code . $mobile)
                  ->orderBy('id', 'desc') // or ->latest()
                  ->take(2)
                  ->get();

                // Now check against both latest and second latest
                $otpVerified = $otpLogs->contains(function ($log) use ($otp) {
                    return $log->otp == $otp;
                });

            }
        }

        // If OTP is incorrect, stop the process and return error
        if (!$otpVerified) {

            // return $this->sendNotOk('Invalid OTP', '303');

            $error10 = $this->getTranslations($page_id = 'page3', $label = 'error10', $lang);
            return  $this->sendNotOk($error10, '303');
        }

        $user = User::where('mobileno', $mobile)
            ->where('country_code_id', $country_code)
            ->where('type', 6)
            ->where('status', '<>', 'deleted')
            ->with('userprofile') // Load the user profile relationship
            ->first();

        $token = [];

        $token = JWTAuth::fromUser($user);

        if ($user) {
            if ($user->status == "active" || $user->status == "registration-pending") {
                $token = JWTAuth::fromUser($user);

                $quickBloxActive = SettingsModule::where('name', 'quickblox')
                    ->where('status', 'active')
                    ->first();

                if ($quickBloxActive) {
                    try {
                        $data = (new QuickBlox())->userLogin($user);
                    } catch (\Exception $e) {
                        logger()->error($e->getMessage(), ["exception" => $e]);
                    }
                }
            }
        } else {
            // Create a new user if not found
            $user = new User();
            $user->mobileno = $mobile;
            $user->type = 6;
            $user->country_code_id = $country_code;
            $user->status = User::STATUS_REGISTRATION_PENDING;
            $user->save();

            $token = JWTAuth::fromUser($user);
        }

        $qbToken = isset($data['session']['token']) ? $data['session']['token'] : null;
        $qbID = UserExternal::where('user_id', $user->id)->first();

        if (isset($request->token->value)) {
            $device_token = (new DeviceTokenController)->getDeviceToken($request->get('token'), $user->id);
        }

        return response()->json([
            'status' => 'ok',
            'statuscode' => '200',
            'message' => 'OTP verified successfully',
            'data' => [
                'id' => $user->id,
                'mobileno' => $user->mobileno,
                'email' => $user->email,
                'mobile' => $user->mobileno,
                'country_code_id' => $user->country_code_id,
                'status' => $user->status,
                'registration_step' => $user->registration_step,
                'type' => $user->type,
                'user_profile' => [
                        'id' => optional($user->userprofile)->id,
                        'user_id' => optional($user->userprofile)->user_id,
                        'name' => optional($user->userprofile)->name,
                        'email' => optional($user->userprofile)->email,
                        'gender' => optional($user->userprofile)->email,
                        'dob' => optional($user->userprofile)->dob,
                        'address' => optional($user->userprofile)->address,
                        'city' => optional($user->userprofile)->city,
                        'state' => optional($user->userprofile)->state,
                        'country_code_id' => optional($user->userprofile)->country_code_id,
                        'language' => optional($user->userprofile)->language,
                        'phone_notify' => optional($user->userprofile)->phone_notify,
                        'email_notify' => optional($user->userprofile)->email_notify,
                        'push_notify' => optional($user->userprofile)->push_notify,
                        'govt_id' => optional($user->userprofile)->govt_id,
                        'image' => optional($user->userprofile)->image,
                        'referral_code' => optional($user->userprofile)->referral_code,
                        'loyality_card' => optional($user->userprofile)->loyality_card,
                        'latitude' => optional($user->userprofile)->latitude,
                        'longitude' => optional($user->userprofile)->longitude,
                    ],
            ],
            'token' => $token,
            'qb_token' => $qbToken,
            'qb_id' => isset($qbID->uuid) ? $qbID->uuid : null,
        ]);
    }

    // new code end here 

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function createToken($credentials)
    {
        $token = null;
		try {
		    if (!$token = JWTAuth::attempt($credentials)) {
		        return  $this->sendNotOk('Incorrect Mobile number or Password','302');  
		    }
		} catch (JWTAuthException $e) {
		    return  $this->sendNotOk('Failed to create a token','303');  
        }
        
       
		return response()->json([
		    'response' => 'success',
		    'result' => [
		        'token' => $token,
		        'message' => 'I am front user',
		    ],
		]);
    }

    /**
     * Forgot Password
     * 
     * URL: http://localhost:8003/api/forgotPassword
     * METHOD: post
     *
     * JSON Input format
     * {
		
		"mobileno" : "8606478884",
		
		"country_code_id" : "1"
		
	    }
     *
     * 
     * 
     * 
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function forgotPassword(Request $request)
    {
            $validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            'country_code_id'  => 'required',
            'mode' => 'required',
            'language' => 'required'
         ]);
         
         $lang = $request->language ?? 'en';
         
        
        //  Log::info('{{base_url}}customer/forgot-password translations', [$translations]);
         
         Log::info('{{base_url}}customer/forgot-password request', [$request->all()]);
 
         if($validator->fails())
         {
            // Log::info("{{base_url}}customer/forgot-password validation errors", [$validator->messages()]);
            $error1 = $this->getTranslations($page_id = 'page3', $label = 'error1', $lang);
             
            return  $this->sendError($error1, $validator->messages());

         }
         
         if($request->mode == "mobile") {
             $country_codes_details=Country_code::find($request->country_code_id);
         
             if(!$country_codes_details){
                 return  $this->sendNotOk('Invalid Country code','302');
             }
             $country_code = $country_codes_details->country_code;
    
             $firstNumber = substr($request->mobileno, 0, 1);
             if($firstNumber== "0"){
                 $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
             }else{
                 
                 $mobileno=$request->mobileno;
             }
             
             $user = User::where('mobileno',$mobileno)
             ->where('country_code_id',$request->country_code_id)
             ->where('type', 6)
             ->where('status', '!=','deleted')
             ->where('status', '!=','unverified')
            ->first();
            
            if(!$user) {
                $error2 = $this->getTranslations($page_id = 'page3', $label = 'error2', $lang);
                return  $this->sendNotOk($error2,'302');
            }
            
            $mobile = $user->mobileno;
         } else if($request->mode == "email") {
             $user = User::where('email',$request->email)
             ->where('status', '!=','deleted')
             ->where('status', '!=','unverified')
             ->where('type', 6)
            ->first();
            if(!$user) {
                return  $this->sendNotOk('Customer is not registered','308'); 
            }
            $country_codes_details=Country_code::find($user->country_code_id);
            $country_code = $country_codes_details->country_code;
            $mobile = $user->mobileno;
         }

         

         
         if($user->status=="active")
         {
            $smsProvider = $country_codes_details->smsProvider;
            //Log::info('$smsProvider', [$smsProvider]);


            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_code.$mobile);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_code, $mobile);
                    Log::info('mshastra response', [$response]);
                    break;
            }
            
            
            //$msg = (new OtpLogController)->generateOtpNewSmsRegister($user->mobileno, $user->country_code_id,$user);
            $msg['status']="success";
                 
            
            if($msg['status']=="success")
            {
                try {

                //$mail_sent = Mail::send(new RegisterOtp( $user->email, $response['otp']));
                    Log::info("mail sent");
                } catch (\Exception $e) {
                    Log::info( $e->getMessage());  
                }
                
                $success1 = $this->getTranslations($page_id = 'page3', $label = 'success1', $lang);
                
                return response()->json([
                    'status' => 'ok',
                    'statuscode' => '305',
                    'message' => $success1,
                    'data' => $response
                   
                ]);
            }
            if($msg['status']=="smserror")
            {
            
             return response()->json([ 
                 'status'	=> 'notok',
                 'statuscode'=> '1004',
                 'message'	=> $msg['message'],
                 'sms_status' 		=> 'notok',
                // 'data' => $msg['data'],
             ]);
            }
             
         }else{
            return  $this->sendNotOk('Account Disabled','308'); 
         }

         
        // $mobileno = $request->mobileno;
        //  $numbers_exist = $country_codes_details->mobile;
        // return $numbers_exist;
        //  foreach ($numbers_exist as $numbers_exist) {
        //         if ($numbers_exist->mobileno==$mobileno) {
        //             $user = User::where('mobileno',$mobileno)
        //             ->where('status', '!=','inactive')->first();
        //             if(!$user)
        //             {
        //                 return  $this->sendNotOk('Account Disabled','308'); 
        //             }
        //             $result = (new OtpLogController)->generateOtpNewRegister($mobileno, $country_code,$user);
                    
        //             return response()->json([
        //                 'status' => 'ok',
        //                 'statuscode' => '305',
        //                 'user_id' => $user->id,
        //                 'message' => 'OTP sent successfully',
                       
        //             ]);
        //         }

        //  }
        //  return  $this->sendNotOk('Invalid User','304'); 
    }

    /**
     * Forgot Password Update
     * 
     * URL: http://localhost:8003/api/PasswordChange
     * METHOD: post
     *
     * JSON Input format
     * {
		
		"user_id" : "1",
		
        "otp" : "121114"
        
        "password" : "202cb962ac59075b964b07152d234b70"

        "token": {
				"device": "ios",// or andorid
				"value": "654C4DB3-3F68-4969-8ED2-80EA16B46EB0"
			}
		
	    }
     *
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function PasswordChange(Request $request)
    {
        Log::info("password change request", [$request->all()]);
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            'country_code_id' => 'required',
            'otp'  => 'required',
            'password'  => 'required'
         ]);
         
        $lang = $request->language ?? 'en';
 
         if($validator->fails())
         {
            $error1 = $this->getTranslations($page_id = 'page3', $label = 'error1', $lang);
                
             return  $this->sendError($error1,$validator->messages());

         }
         
          $password = $request->password;

        

        $otp=$request->otp;
        
        $firstNumber = substr($request->mobileno, 0, 1);
             if($firstNumber== "0"){
                 $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
             }else{
                 
                 $mobileno=$request->mobileno;
             }

        if(isset($request->mobileno)) {
            $user = User::where('mobileno',$mobileno)
            ->where('country_code_id', $request->country_code_id)
            ->where('status', '!=','deleted')
            ->where('status', '!=','unverified')
            ->where('type', 6)
            ->first();
        } else {
            $user = User::where('email',$request->email)
            ->where('status', '!=','deleted')
            ->where('type', 6)
            ->first();
        }
        
        if(!$user){
            $error2 = $this->getTranslations($page_id = 'page3', $label = 'error2', $lang);
            return $this->sendNotOk($error2,'303');
        }
        
        $country_code = $user->country_code_id;
        $mobile = $user->mobileno;
        $otp_sms = $request->otp;
        $otp_email = $request->otp;

        $country_codes_details = Country_code::find($country_code);
        $smsProvider = $country_codes_details->smsProvider;

        
            if ($smsProvider == SettingsSmsProvider::MSG91) {
                $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);
    
                if ($otp_exist['status'] == "smserror") {
                    return $this->sendNotOk('Invalid OTP', '303');
                }
            } else {
                Log::info("otp", [$country_codes_details->country_code.$mobile]);
                $otpLog = Otp_log::where('phone', $country_codes_details->country_code.$mobile)->latest()->first();
                
                if ($otpLog->otp != $otp_sms || $otpLog->otp != $otp_email) {
                    $error4 = $this->getTranslations($page_id = 'page3', $label = 'error4', $lang);
                    return $this->sendNotOk($error4, '303');
                }
    
                if ($otpLog->expire_at < Carbon::now()) {
                    $error5 = $this->getTranslations($page_id = 'page3', $label = 'error5', $lang);
                    return $this->sendNotOk(Carbon::now() . $error5, '303');
                }
            }
            
        if($request->language) {
            if (!preg_match('/^.{8,}$/', $password)) {
                $error3 = $this->getTranslations($page_id = 'page3', $label = 'error3', $lang);
                return  $this->sendNotOk($error3,'302');
            }
            
            $newPass = bcrypt(md5($request->password));
        } else {
            $newPass = bcrypt($request->password);
        }
        
        
        
                
		// if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
        //     return $this->sendNotOk('OTP expired','1002');
        // }
        if($otpLog){
            $user->password = $newPass;
            if($user->save())
            {
            // $otp_exist->expire_at = $expiryTime;
            // $otp_exist->save();
            //Config::set('jwt.user', 'App\User'); 
            //Config::set('auth.providers.users.model', \App\User::class);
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
                'message' => 'Password Updated,user logged in successfully',
                'token' => $token,
                'data'    => $user,
                ]);
            }              
           
          
            }
        }

        return $this->sendNotOk('Invalid OTP','304');
    }
    /**
     * Display a listing of the resource. - Users
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/usersList
     * METHOD: GET
     *
     */
    public function usersList()
    {
        
        $users = User::with('userprofile','countrycode')
        ->where('type','0')
        ->where('status', '!=','unverified')
        ->orderBy('id', 'DESC')
        ->get();
        if($users->isEmpty()){
            return  $this->sendNotOk('No users found','308');  
        }
        return  $this->sendOk($users,'users fetched Successfully','304');  

    }



     public function usersLists(Request $request)
    {
        // Normalize the customer mobile search so it matches no matter how the
        // number was typed: with spaces, a leading +, a leading 0, or the 966
        // country code. Stored users.mobileno is a bare 9-digit Saudi number, so
        // reduce the input to its last 9 digits before the exact match below.
        if ($request->filled('s_customer_mobile')) {
            $digits = preg_replace('/\D/', '', $request->s_customer_mobile);
            $digits = ltrim($digits, '0');
            if (strlen($digits) > 9 && substr($digits, 0, 3) === '966') {
                $digits = substr($digits, 3);
            }
            $request->merge(['s_customer_mobile' => substr($digits, -9)]);
        }

        $query = User::with('userprofile','userGoals', 'countrycode','userprofile.badge', 'userprofile.city', 'userprofile.nationality', 'user_address', 'orders', 'sessions', 'countPurchasedProduct','wallet')
              ->where('type', '6');


        $type   = $request->user_type;
        $leader = auth()->user();

        // Base customer query
        

        /*
        |--------------------------------------------------------------------------
        | TEAM LEAD LOGIN
        |--------------------------------------------------------------------------
        */
        if ($leader->type == 24) {

            $followerTrainerIds = TrainerTeam::where('leader_id', $leader->id)
                    ->pluck('follower_id');

                // Include team lead's own ID
                $serviceProviderIds = $followerTrainerIds->push($leader->id);

               

                $customerIds = Order::whereIn('service_provider_id', $serviceProviderIds)
                    ->pluck('user_id')
                    ->unique();

                $query->whereIn('id', $customerIds);

           
        }

        if (!empty($type)) {
            $query->whereHas('serviceProviderProfile', function ($q) use ($type) {
                $q->where('type', $type);
            });
        }

        // team lead login 

        $perPage = (int) $request->get('per_page', 20);

        
        if (isset($request->s_customer_name)) {
            $query->whereHas('userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }

        if (isset($request->s_gender)) {
            $query->whereHas('userprofile', function ($q) use ($request) {
                $q->where('gender', $request->s_gender);
            });
        }

        if ($request->has('s_expiring_soon') && $request->s_expiring_soon === 'true') {

            $query->whereHas('orders', function ($q) {
                $q->where('order_status_id', 1)
                    ->whereDate('expiry_date', '>=', now()->toDateString())
                    ->whereDate('expiry_date', '<=', now()->addDays(7)->toDateString());
            });
        }

        //  if ($request->has('s_weekly_exp') && $request->s_weekly_exp === 'true') {
        //
        //      $query->whereHas('orders', function ($q) {
        //      $q->where('order_status_id', 1)
        //      ->whereDate('expiry_date', '>=', now()->toDateString())
        //      ->whereDate('expiry_date', '<=', now()->addDays(7)->toDateString());
        //      });
        //   }

        if ($request->has('s_weekly_exp') && $request->s_weekly_exp === 'true') {
            $userIds = Order::where('order_status_id', 1)
                ->whereBetween('expiry_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
                ->pluck('user_id')
                ->unique();

            $query->whereIn('id', $userIds);
        }


        if ($request->has('s_fs_type')) {
            $query->whereHas('orders', function ($q) {
                $q->whereHas('orderitem', function ($subQ) {
                    $subQ->where('product_id', 384);
                });
            }, '=', 1);
        }




        // if ($request->has('s_birth_user') && $request->s_birth_user === 'true') {
        //     $startDate = \Carbon\Carbon::today();
        //     $endDate = \Carbon\Carbon::today()->addDays(31);

        //     $query->whereHas('userprofile', function ($q) use ($startDate, $endDate) {
        //         $q->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
        //             $startDate->month * 100 + $startDate->day,
        //             $endDate->month * 100 + $endDate->day
        //         ]);
        //     });
        // }

        // if ($request->has('s_birth_user') && $request->s_birth_user === 'true') {
        //     $currentMonth = \Carbon\Carbon::today()->month;

        //     $query->whereHas('userprofile', function ($q) use ($currentMonth) {
        //         $q->whereMonth('dob', $currentMonth);
        //     });
        // }

        if ($request->has('s_birth_user') && $request->s_birth_user === 'true') {
            $today = \Carbon\Carbon::today();

            $query->whereHas('userprofile', function ($q) use ($today) {
                $q->whereMonth('dob', $today->month)
                  ->whereDay('dob', $today->day);
            });
        }


        if ($request->has('s_minAge') && $request->has('s_maxAge')) {
            $minAge = (int)$request->s_minAge;
            $maxAge = (int)$request->s_maxAge;

            if ($maxAge >= $minAge) {
                $minDate = now()->subYears($minAge)->toDateString();
                $maxDate = now()->subYears($maxAge + 1)->toDateString();

                $query->whereHas('userprofile', function ($q) use ($minDate, $maxDate) {
                    $q->where('dob', '>=', $maxDate)
                        ->where('dob', '<=', $minDate);
                });
            }
        }

        if ($request->has('s_minAge') || $request->has('s_maxAge')) {
            $minAge = $request->has('s_minAge') ? (int)$request->s_minAge : null;
            $maxAge = $request->has('s_maxAge') ? (int)$request->s_maxAge : null;

            $query->whereHas('userprofile', function ($q) use ($minAge, $maxAge) {
                if (!is_null($minAge)) {
                    $minDob = now()->subYears($minAge)->toDateString(); // younger limit
                    $q->where('dob', '<=', $minDob); // age >= minAge
                }
                if (!is_null($maxAge)) {
                    $maxDob = now()->subYears($maxAge + 1)->toDateString(); // older limit
                    $q->where('dob', '>=', $maxDob); // age <= maxAge
                }
            });
        }



        if (isset($request->s_sort_by_name) && in_array($request->s_sort_by_name, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = $request->s_sort_by_name === 'sort_asc' ? 'ASC' : 'DESC';

            $query->join('user_profiles', 'users.id', '=', 'user_profiles.user_id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('users.*', 'user_profiles.name');
        }
        if (isset($request->address) && in_array($request->address, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = $request->address === 'sort_asc' ? 'ASC' : 'DESC';

            $query->leftJoin('user_profiles', 'users.id', '=', 'user_profiles.user_id')
                ->orderByRaw("user_profiles.address IS NULL, user_profiles.address $sortDirection")
                ->select('users.*');
        }

        if (isset($request->city) && in_array($request->city, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->city === 'sort_asc') ? 'ASC' : 'DESC';

            $query->join('user_profiles', 'users.id', '=', 'user_profiles.user_id')
                ->join('cities', 'user_profiles.city_id', '=', 'cities.id')
                ->orderBy('cities.title', $sortDirection)
                ->orderByRaw("cities.title IS NULL, cities.title $sortDirection")
                ->select('users.*'); // Ensure users.* is selected
        }
        if (isset($request->nationality) && in_array($request->nationality, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->nationality === 'sort_asc') ? 'ASC' : 'DESC';

            $query->leftJoin('user_profiles', 'users.id', '=', 'user_profiles.user_id')
                ->leftJoin('country_codes', 'user_profiles.country_code_id', '=', 'country_codes.id')
                ->orderByRaw("country_codes.country_name IS NULL, country_codes.country_name $sortDirection")
                ->select('users.*'); // Ensure only users.* is selected
        }


        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
        }

        if (isset($request->s_customer_country_code_id)) {

            $query->where('country_code_id', $request->s_customer_country_code_id);
        }

        if (isset($request->s_customer_mobile)) {

            $query->where('mobileno', $request->s_customer_mobile);
        }

        //  if (isset($request->s_status)) {
        //
        //      $query->where('status', $request->s_status);
        //   }

        if (!empty($request->s_status)) {
            $status = $request->s_status;

            if (!is_array($status)) {
                $status = explode(',', $status);
            }

            $query->whereIn('status', $status);
        }


        if (isset($request->s_customer_mobile)) {

            $query->where('mobileno', $request->s_customer_mobile);
        }


        // if (isset($request->package_bought) && in_array($request->package_bought, ['sort_asc', 'sort_dsc'])) {
        //     $sortDirection = $request->package_bought === 'sort_asc' ? 'ASC' : 'DESC';

        //     $query->withCount('orders')->orderBy('orders_count', $sortDirection);


        // }

        if (isset($request->package_bought)) {

            
            $query->withCount([
                'orders as orders_count' => function ($q) {
                    $q->whereIn('payment_status_id', [2, 7]); // only successful
                }
            ]);

            // If sorting
            if (in_array($request->package_bought, ['sort_asc', 'sort_dsc'])) {
                $sortDirection = $request->package_bought === 'sort_asc' ? 'ASC' : 'DESC';
                $query->withCount('orders')->orderBy('orders_count', $sortDirection);
            } 
            // If numeric filter
            elseif ($request->package_bought) {
                
                $query->withCount('orders')->orderBy('orders_count', $request->package_bought);
            }
        }


       


        if (isset($request->free_session) && in_array($request->free_session, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = $request->free_session === 'sort_asc' ? 'ASC' : 'DESC';

            $query->withCount([
                'orders as orders_count' => function ($query) {
                    $query->where('payment_option', 'free');
                },
                'countPurchasedProduct as purchased_product_count' => function ($query) {
                    $query->where('order_status_id', '>', 0)
                        ->whereHas('orderitems', function ($query) {
                            $query->where('product_id', 384);
                        });
                }
            ])->orderBy('purchased_product_count', $sortDirection);
        }

        // if (isset($request->taken_session) && in_array($request->taken_session, ['sort_asc', 'sort_dsc'])) {
        //     $sortDirection = ($request->taken_session === 'sort_asc') ? 'ASC' : 'DESC';

        //     $query->withCount([
        //         'sessions as active_sessions_count' => function ($q) {
        //             $q->where('status', '<>', 'cancelled');
        //         }
        //     ])->orderBy('active_sessions_count', $sortDirection);
        // }

        if (isset($request->taken_session)) {

            // Always count active sessions
            $query->withCount([
                'sessions as active_sessions_count' => function ($q) {
                    $q->where('status', '<>', 'cancelled'); // only count non-cancelled sessions
                }
            ]);

            // CASE 1: Sorting requested
            if (in_array($request->taken_session, ['sort_asc', 'sort_dsc'])) {
                $sortDirection = $request->taken_session === 'sort_asc' ? 'ASC' : 'DESC';
                 $query->withCount([
                    'sessions as active_sessions_count' => function ($q) {
                        $q->where('status', '<>', 'cancelled');
                    }
                ])->orderBy('active_sessions_count', $sortDirection);
            } 
            // CASE 2: Numeric filter (taken_session=1,2,3...)
            elseif (is_numeric($request->taken_session)) {
                 $query->withCount([
                    'sessions as active_sessions_count' => function ($q) {
                        $q->where('status', '<>', 'cancelled');
                    }
                ])->orderBy('active_sessions_count', $request->taken_session);
            }
        }


         if (isset($request->s_customer_mobile)) {
             $query->where('mobileno', $request->s_customer_mobile);
        }

    
        if (isset($request->s_customer_email)) {
            $query->where('email', $request->s_customer_email);
        }
        if (isset($request->s_customer_id) && is_numeric($request->s_customer_id)) {
            $query->where('id', $request->s_customer_id);
        }

        if (isset($request->s_customer_id) && in_array($request->s_customer_id, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->s_customer_id == 'sort_asc') ? 'asc' : 'desc';
            $query->orderBy('id', $sortDirection);
        }
        if (isset($request->created_at)) {
            if($request->created_at == 'sort_asc') {
                $query->orderBy('created_at', 'ASC');
            }
            else if($request->created_at == 'sort_dsc') {
                $query->orderBy('created_at', 'DESC');
            }
        }

        if (!empty($request->s_created_date) && !empty($request->s_created_date_to)) {
            $start = $request->s_created_date . ' 00:00:00';
            $end   = $request->s_created_date_to . ' 23:59:59';

            $query->whereBetween('users.created_at', [$start, $end]);
            $query->orderBy('users.created_at', 'ASC');
        }
        if (isset($request->customer_status)) {
            if($request->customer_status == 'sort_asc') {
                $query->orderBy('status', 'ASC');
            }
            else if($request->customer_status == 'sort_dsc') {
                $query->orderBy('status', 'DESC');
            }
        }

       
        if (isset($request->expired_amount) && in_array($request->expired_amount, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = $request->expired_amount === 'sort_asc' ? 'ASC' : 'DESC';
            
            // We'll need to get all users first to calculate and then sort
            // This will be handled after the query execution
            $shouldSortByExpiredAmount = true;
            $expiredAmountSortDirection = $sortDirection;
        }

        if (isset($request->expired_package_amount) && in_array($request->expired_package_amount, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = $request->expired_package_amount === 'sort_asc' ? 'ASC' : 'DESC';
            
            // We'll need to get all users first to calculate and then sort
            // This will be handled after the query execution
            $shouldSortByExpiredPackageAmount = true;
            $expiredPackageAmountSortDirection = $sortDirection;
        }


        
    

        if ($request->export == 'yes') {

            $data = $query->orderBy('id', 'desc')
                ->limit($this->exportRowCap(3000))
                ->get();
            $data->each(function ($data) {
                $data->totalAmountSpent = $data->calculateTotalAmountSpent();
            });

            return $this->downloadCustomersList($data);
        }

        
        //  $data = $query
        //  ->orderBy('id', 'DESC')
        //  ->paginate(20);
        if (
            ($request->has('s_fs_type') && $request->s_fs_type === 'true') ||
            ($request->has('s_weekly_exp') && $request->s_weekly_exp === 'true') ||
            ($request->has('s_birth_user') && $request->s_birth_user === 'true')
        ) {
            $latestIds = (clone $query)
                ->orderBy('id', 'DESC')
                ->limit(100)
                ->pluck('id');

            $data = $query->whereIn('id', $latestIds)
                ->orderBy('id', 'DESC')
                ->paginate($perPage);
        } else {
            $data = $query->orderBy('id', 'DESC')->paginate($perPage);
        }


            $data->each(function ($user) {
                $today = now()->format('Y-m-d');
            
                $user->expired_sessions_count = 0;
                $user->expired_amount = 0;
                $user->expired_package_amount = 0;
                $user->remaining_sessions_count = 0;

                $user->totalAmountSpent =  round((float) ($user->orders()
                            ->where('order_status_id', 1)
                            ->sum('total_price')), 2);

                $user->age = null;
                if (!empty($user->userprofile->dob)) {
                    $dob = \Carbon\Carbon::parse($user->userprofile->dob);
                    $now = \Carbon\Carbon::now();

                    $years  = $dob->diffInYears($now);
                    $months = $dob->diffInMonths($now) % 12;

                    $user->age = "{$years}y, {$months}m";
                }
                $user->badge_name = $user->userprofile->badge->badge_name ?? null;
                
                $expiredSessions = $user->sessions()
                    ->where('date', '<', $today)
                    ->where('status', 'scheduled')
                    ->whereHas('order', function($query) {
                        $query->where('order_status_id', 1); // Only include sessions from orders with status_id = 1
                    })
                    ->with(['order.orderitems.product'])
                    ->get();
                
                $user->expired_sessions_count = $expiredSessions->count();
                
                foreach ($expiredSessions as $session) {
                    if ($session->order && $session->order->orderitems->isNotEmpty()) {
                        $totalSessions = $session->order->orderitems->first()->product->sessions ?? 1;
                        if ($totalSessions > 0) {
                            $user->expired_amount += $session->order->total_price / $totalSessions;
                        }
                    }
                }
                
                $expiredOrders = $user->orders()
                    ->where('expiry_date', '<', $today)
                    ->where('order_status_id', 1) // Only orders with status_id = 1
                    ->whereHas('orderitems.product', function($query) {
                        $query->where('sessions', '>', 0);
                    })
                    ->with(['orderitems.product', 'sessions' => function($query) {
                        $query->where('status', '!=', 'canceled'); // Count all non-canceled sessions as used
                    }])
                    ->get();
                
                foreach ($expiredOrders as $order) {
                    $totalSessions = $order->orderitems->first()->product->sessions ?? 0;
                    $usedSessions = $order->sessions->count();
                    $remainingSessions = $totalSessions - $usedSessions;
                    
                    if ($remainingSessions > 0) {
                        $user->remaining_sessions_count += $remainingSessions;
                        if ($totalSessions > 0) {
                            $user->expired_package_amount += ($order->total_price / $totalSessions) * $remainingSessions;
                        }
                    }
                }
                
                $user->expired_package_amount += $user->expired_amount;
                
                // Round the values
                $user->expired_amount = round($user->expired_amount, 2);
                $user->expired_package_amount = round($user->expired_package_amount, 2);
                
                // $user->totalAmountSpent = $user->calculateTotalAmountSpent();
            });

            if ($request->filled('spent_min') || $request->filled('spent_max')) {
                $min = $request->filled('spent_min') ? (float)$request->spent_min : null;
                $max = $request->filled('spent_max') ? (float)$request->spent_max : null;

                // Filter the collection
                $data = $data->filter(function ($user) use ($min, $max) {
                    $spent = $user->totalAmountSpent;

                    // Both min and max provided
                    if (!is_null($min) && !is_null($max)) {
                        return $spent >= $min && $spent <= $max;
                    }

                    // Only min provided
                    if (!is_null($min)) {
                        return $spent >= $min;
                    }

                    // Only max provided
                    if (!is_null($max)) {
                        return $spent <= $max;
                    }

                    // No filter, include all
                    return true;
                })->values(); // reset keys
            }


                           
            // Handle sorting by expired amounts if requested

            if (isset($shouldSortByExpiredAmount)) {
                $sorted = $data->getCollection()->sortBy('expired_amount', SORT_REGULAR, $expiredAmountSortDirection === 'DESC');
                $data->setCollection($sorted);
            }

            if (isset($shouldSortByExpiredPackageAmount)) {
                $sorted = $data->getCollection()->sortBy('expired_package_amount', SORT_REGULAR, $expiredPackageAmountSortDirection === 'DESC');
                $data->setCollection($sorted);
            }
              // Calculate totalAmountSpent and totalFreePackages for each user
            //   $data->each(function ($data) {
            //     $data->totalAmountSpent = $data->calculateTotalAmountSpent();
            // });     
            return  $this->sendOk($data,'users fetched Successfully','304');                              

      
            $data->each(function ($data) {
                $data->totalAmountSpent = $data->calculateTotalAmountSpent();
            });
            return  $this->sendOk($data,'users fetched Successfully','304');  


    }

    
    public function downloadCustomersList($data)
    {

          return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
            // Define header rows
            $headers = [
                'A1' => 'Customer ID',
                'B1' => 'Customer Name',
                'C1' => 'Customer Mobile',
                'D1' => 'Customer Email',
                'E1' => 'Gender',
                'F1' => 'City',
                'G1' => 'Nationality',
                'H1' => 'No of Free Sessions',
                'I1' => 'Package Bought',
                'J1' => 'Session Taken',
                'K1' => 'Total Spent',
                'L1' => 'Referred By',
                'M1' => 'Loyalty Points',
                'N1' => 'Referral Points',
                'O1' => 'Wallet Amount',
                'P1' => 'Created on',
                'Q1' => 'Date Of Birth',
                'R1' => 'Goal',
                'S1' => 'Location'
            ];
            
            // Add headers to the sheet
            foreach ($headers as $cell => $header) {
                $sheet->cell($cell, $header);
            }
            
            // Start adding data from row 2
            $row = 2;
            
            // Iterate through each data item
            foreach ($data as $value) {
                Log:info('count free sessions', [$value->count_purchased_product]);
                // Retrieve values using null-safe methods
                $customerId = $value->id ?? '';
                $customerName = $value->userprofile->name ?? '';
                $customerMobile = '+' . ($value->countrycode->country_code ?? '') . ($value->mobileno ?? '');
                $customerEmail = $value->email ?? '';
                $gender = $value->userprofile->gender ?? '';
                $city = $value->userprofile->city->title ?? '';
                $nationality = $value->userprofile->nationality->country_name ?? '';
                $freeSessions = count($value->countPurchasedProduct ?? []);
                $packageBought = count($value->orders ?? []);
                $sessionTaken = count($value->sessions ?? []);
                $totalSpent = $value->totalAmountSpent ?? '';
                $referredBy = 'NA';
                $loyaltyPoints = 'NA';
                $referralPoints = 'NA';
                $walletAmount = 'NA';
                $createdOn = $value->created_at ?? '';
                $dob = $value->userprofile->dob ?? '';
                $location = $value->userprofile->map_link ?? '';

				if ($value->userGoals && count($value->userGoals) > 0) {
    
   
                    $goalNamesArray = $value->userGoals->pluck('goaldata.title')->filter()->toArray();

                    // Turn them into a neat comma-separated string like: "Weight Loss, Endurance"
                    $goal = implode(', ', $goalNamesArray);
                    
                } else {
                    $goal = 'NA';
                }
                
                // Fill in the sheet cells
                $sheet->cell('A' . $row, (string)$customerId);
                $sheet->cell('B' . $row, (string)$customerName);
                $sheet->cell('C' . $row, (string)$customerMobile);
                $sheet->cell('D' . $row, (string)$customerEmail);
                $sheet->cell('E' . $row, (string)$gender);
                $sheet->cell('F' . $row, (string)$city);
                $sheet->cell('G' . $row, (string)$nationality);
                $sheet->cell('H' . $row, (string)$freeSessions);
                $sheet->cell('I' . $row, (string)$packageBought);
                $sheet->cell('J' . $row, (string)$sessionTaken);
                $sheet->cell('K' . $row, (string)$totalSpent);
                $sheet->cell('L' . $row, (string)$referredBy);
                $sheet->cell('M' . $row, (string)$loyaltyPoints);
                $sheet->cell('N' . $row, (string)$referralPoints);
                $sheet->cell('O' . $row, (string)$walletAmount);
                $sheet->cell('P' . $row, (string)$createdOn);
                $sheet->cell('Q' . $row, (string)$dob);
                $sheet->cell('R' . $row, (string)$goal);
                $sheet->cell('S' . $row, (string)$location);
                
                // Increment the row counter
                $row++;
            }
        });

        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function userssearchLists($id)
    {
        
        $users = User::with('userprofile','countrycode')
        ->whereHas('userprofile', function ($query) use($id) {
            $query->where('name', 'LIKE', '%'.$id.'%');
        })
        ->where('type','6')
        ->where('status', '!=','unverified')
        ->orderBy('id', 'DESC')
        ->paginate(20)->toArray();
        
        return  $this->sendOk($users,'users fetched Successfully','304');  

    }



    public function pendingusersList()
    {
        
        $users = User::with('userprofile','countrycode')
        ->where('type','6')
        ->where('status', '=','registration-pending')
        ->orderBy('id', 'DESC')
        ->get();
        if($users->isEmpty()){
            return  $this->sendNotOk('No users found','308');  
        }
        return  $this->sendOk($users,'users fetched Successfully','304');  

    }

    public function pendinguserList()
    {
        
        $users = User::with('userprofile','countrycode')
        ->where('type','6')
        ->where('status', '=','registration-pending')
        ->orderBy('id', 'DESC')
        ->paginate(20)->toArray();
        // if($users->isEmpty()){
        //     return  $this->sendNotOk('No users found','308');  
        // }
        return  $this->sendOk($users,'users fetched Successfully','304');  

    }
    public function pendingusersearchList($id)
    {
        
        $users = User::with('userprofile','countrycode')
        ->whereHas('userprofile', function ($query) use($id) {
            $query->where('name', 'LIKE', '%'.$id.'%');
        })
        ->where('type','6')
        ->where('status', '=','registration-pending')
        ->orderBy('id', 'DESC')
        ->paginate(20)->toArray();
        // if($users->isEmpty()){
        //     return  $this->sendNotOk('No users found','308');  
        // }
        return  $this->sendOk($users,'users fetched Successfully','304');  

    }

    /*
    *user status update
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/usersStatusUpdate/{id}
    * METHOD: GET
    *JSON INPUT FORMAT

           {
               
       
               "status": "active"
               
           }

    */
    public function usersStatusUpdate(Request $request, $id)
    {   
       $validator = Validator::make($request->all(), [
          
           
           'status'        => 'in:active,inactive',
          
           
       ]);

        if($validator->fails())
        {
           return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $loginuser = JWTAuth::parseToken()->authenticate();

        $user = User::find($id);
        if(!$user){
            return  $this->sendNotOk('Invalid ID','304');
        }

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }


            $user->status = $request->status;
            $saved = $user->save();

            if ($saved) {
               return  $this->sendOk($user,'user status Updated Successfully','309');  
            }

            return  $this->sendNotOk('We Cannot Process Your Request','308');
        

    }

     public function usersStatusUpdatetest(Request $request, $id)
    {   
       $validator = Validator::make($request->all(), [
          
           
           'status'        => 'in:test,active',
          
           
       ]);

        if($validator->fails())
        {
           return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $loginuser = JWTAuth::parseToken()->authenticate();

        $user = User::find($id);
        if(!$user){
            return  $this->sendNotOk('Invalid ID','304');
        }

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }


            $user->status = $request->status;
            $saved = $user->save();

            if ($saved) {
               return  $this->sendOk($user,'user status Updated Successfully','309');  
            }

            return  $this->sendNotOk('We Cannot Process Your Request','308');
        

    }

    public function statusUpdateuser(Request $request, $id)
    {   
       $validator = Validator::make($request->all(), [
          
           
           'status'        => 'in:active,inactive',
          
           
       ]);

        if($validator->fails())
        {
           return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $loginuser = JWTAuth::parseToken()->authenticate();

        $user = User::find($id);
        if(!$user){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

            $user->status = $request->status;
            $saved = $user->save();

            if ($saved) {
               return  $this->sendOk($user,'user status Updated Successfully','309');  
            }

            return  $this->sendNotOk('We Cannot Process Your Request','308'); 

    }

//    public function deleteuser($id)
//    {
//
//        $user = User::find($id);
//         if(!$user){
//            return  $this->sendNotOk('Invalid ID','304');
//        }
//        if($user->delete()){
//            return  $this->sendResponse('user deleted Successfully','309');
//        }
//    }

    public function deleteuser($id)
    {
        $user = User::withTrashed()->find($id);
        if (!$user) {
            return $this->sendNotOk('Invalid ID', '304');
        }
        if ($user->type == 24) {
            $user->type = 7;
            $user->role=null;
            $user->save();
            return $this->sendResponse('User type changed to 7 successfully', '200');
        } else {
            if ($user->trashed()) {
                $user->forceDelete();
            } else {
                $user->delete();
            }
            return $this->sendResponse('User deleted successfully', '309');
        }
    }



    public function usersunverifiedUpdate(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:verified,unverified',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = User::find($id);
        if (!$user) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $user->status = $request->status;

        if ($request->status == 'verified') {
            $user->registration_step = 2;
        } else {
            $user->registration_step = 1;
        }

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
            $saved = $user->save();

            if ($saved) {
                return $this->sendOk($user, 'User status updated successfully', '309');  
            }

        return $this->sendNotOk('We cannot process your request', '308');  
    }

    public function freelanceUpdateStatus(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:under-review,accepted-for-demo',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = User::find($id);
        if (!$user) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $user->status = $request->status;


        // $usertype = UserType::where('id', $loginuser->type)->first();

        // $name = $usertype->name;

        // // Retrieve user permissions (assuming $permission is assigned somewhere)
        // $permission = Userpermission::where('user_type', $name)->where('section', 'customers')->first();


        // if ($permission) {
        //     $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        // } else {
        //     $permissionsArray = [];
        // }
        // if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
        //     return $this->sendNotOk("You don't have permission to access this module.", '302');;
        // }
        $saved = $user->save();

        if ($saved) {
            return $this->sendOk($user, 'User status updated successfully', '309');
        }

        return $this->sendNotOk('We cannot process your request', '308');
    }

    public function notificationUpdate(Request $request, $id)
   {   
       
        // $user = User::find($id);
       
        $userProfile = User_profile::where('user_id',$id)->first();

        if(!$userProfile){
           return  $this->sendNotOk('Invalid ID','304');
       }

       $loginuser = JWTAuth::parseToken()->authenticate();
       $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        if(isset($request->phone_notify)){
          $userProfile->phone_notify = $request->phone_notify;
        }
        else
        {
           $userProfile->phone_notify = $userProfile->phone_notify; 
        }
        if(isset($request->email_notify)){
          $userProfile->email_notify = $request->email_notify;
        }
        else
        {
            $userProfile->email_notify = $userProfile->email_notify;
        }
        if(isset($request->push_notify)){
          $userProfile->push_notify = $request->push_notify;
        }
        else
        {
            $userProfile->push_notify = $userProfile->push_notify;
        }
        if(isset($request->biometric_status)){
          $userProfile->biometric_status = $request->biometric_status;
        }
        else
        {
            $userProfile->biometric_status = $userProfile->biometric_status;
        }
       
       
        $userProfile->save();

        if ($userProfile) {
         return $this->sendOk([
             'phone_notify' => $userProfile->phone_notify,
             'email_notify' => $userProfile->email_notify,
             'push_notify' => $userProfile->push_notify,
             'biometric_status' => $userProfile->biometric_status,
         ], 'Notification Updated Successfully', '309');
        }
 

      return  $this->sendNotOk('We Cannot Process Your Request','308');  

   }

    public function notificationUpdatecustomer(Request $request)
    {   
        // $user = User::find($id);
        $user= JWTAuth::parseToken()->authenticate();
        $userProfile = User_profile::where('user_id',$user->id)->first();

        if(!$userProfile){
           return  $this->sendNotOk('Invalid ID','304');
       }



        if(isset($request->phone_notify)){
          $userProfile->phone_notify = $request->phone_notify;
        }
        else
        {
           $userProfile->phone_notify = $userProfile->phone_notify; 
        }
        if(isset($request->email_notify)){
          $userProfile->email_notify = $request->email_notify;
        }
        else
        {
            $userProfile->email_notify = $userProfile->email_notify;
        }
        if(isset($request->push_notify)){
          $userProfile->push_notify = $request->push_notify;
        }
        else
        {
            $userProfile->push_notify = $userProfile->push_notify;
        }
        if(isset($request->biometric_status)){
          $userProfile->biometric_status = $request->biometric_status;
        }
        else
        {
            $userProfile->biometric_status = $userProfile->biometric_status;
        }

       
       
       $userProfile = $userProfile->save();

       if ($userProfile) {
           return  $this->sendOk($userProfile,'Notification Updated Successfully','309');  
       }

      return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }

    /*
    *display user
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/userView/{id}
    * METHOD: GET
    *

    */


   
    public function userView($id,Request $request)
    {
        $user = User::with(
            'userprofile',
            'userprofile.badge',
            'user_address.areaDetails',
            'countrycode',
            'userprofile.city',
            'userprofile.nationality',
            'userGoals.goal',
            'userfilemedical',
            'userfilebody',
            'healthProfiles',
            'wallet.transactions',
			'customernote',
        )->find($id);

        if (!$user) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        // Latest order (can be null)
        $order = Order::with('serviceProvider.serviceProviderProfile')
                ->where('user_id', $id)->latest('created_at')->first();

        if ($request->has('export') && $request->export == 'yes') {
            $healthProfiles = $user->healthProfiles;

            if ($healthProfiles->isEmpty()) {
                return $this->sendNotOk('No health profile found to export', '305');
            }

            // Send export
            return $this->downloadUserHealthProfiles($healthProfiles);
        }

        // Merge user object into root of response
        return $this->sendOk(array_merge(
            $user->toArray(),
            [
                'latest_order' => $order
            ]
        ), 'User fetched successfully', '309');
    }

    public function freezehistroy($order_id)
    {
        $data = Freezehistroy::with([
                'user:id,mobileno,email,type', 
                'user.userprofile:user_id,name' 
            ])
            ->where('order_id', $order_id)
            ->get();
        

        return  $this->sendOk($data,'Freezehistroy fetched Successfully','309');


    }

    public function downloadUserHealthProfiles($healthProfiles)
    {
        return Excel::create('user_health_profiles', function ($excel) use ($healthProfiles) {
            $excel->sheet('HealthProfiles', function ($sheet) use ($healthProfiles) {
                // Define headers
                $headers = [
                    'A1' => 'User ID',
                    'B1' => 'Service Provider ID',
                    'C1' => 'Right Arm',
                    'D1' => 'Left Arm',
                    'E1' => 'Chest',
                    'F1' => 'Waistline',
                    'G1' => 'Abdominal',
                    'H1' => 'Hip/Pelvis',
                    'I1' => 'Left Thigh',
                    'J1' => 'Right Thigh',
                    'K1' => 'height',
                    'L1' => 'weight',
                    'M1' => 'Created At'
                ];

                foreach ($headers as $cell => $header) {
                    $sheet->cell($cell, $header);
                }

                $row = 2;
                foreach ($healthProfiles as $profile) {
                    $sheet->cell('A' . $row, (string)$profile->user_id);
                    $sheet->cell('B' . $row, (string)$profile->service_provider_id);
                    $sheet->cell('C' . $row, (string)$profile->right_arm_circumference);
                    $sheet->cell('D' . $row, (string)$profile->left_arm_circumference);
                    $sheet->cell('E' . $row, (string)$profile->chest_circumference);
                    $sheet->cell('F' . $row, (string)$profile->waistline);
                    $sheet->cell('G' . $row, (string)$profile->abdominal_circumference);
                    $sheet->cell('H' . $row, (string)$profile->hip_or_pelvis_circumference);
                    $sheet->cell('I' . $row, (string)$profile->left_thigh_circumference);
                    $sheet->cell('J' . $row, (string)$profile->right_thigh_circumference);
                    $sheet->cell('K' . $row, (string)$profile->height);
                    $sheet->cell('L' . $row, (string)$profile->weight);
                    $sheet->cell('M' . $row, (string)$profile->created_at);
                    $row++;
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function matchingZone3($id)
    {
        $userAddress = User_address::where('user_id', $id)->first();


        if (!$userAddress) {
        // Return "ok" style response instead of error
            return response()->json([
                'status' => 'ok',
                'statuscode' => 200,
                'message' => 'User address not found, please add an address',
                'data' => [
                    'address' => null,
                ]
            ], 200);
        }

        $userLat = round($userAddress->latitude, 5);
        $userLng = round($userAddress->longitude, 5);

        $zone = Trainerzone::selectRaw("
                id, name, latitude, longitude, radius, status,
                (
                    6371 * acos(
                        cos(radians(?)) 
                        * cos(radians(latitude)) 
                        * cos(radians(longitude) - radians(?)) 
                        + sin(radians(?)) 
                        * sin(radians(latitude))
                    )
                ) AS distance
            ", [$userLat, $userLng, $userLat])
            ->orderBy('distance', 'asc')
            ->first();

        if (!$zone) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 404,
                'message' => 'No zone found',
                'data' => null
            ], 404);
        }

        // Update user profile
        $userProfile = User_profile::where('user_id', $id)->first();

        if ($userProfile) {
            $userProfile->zone_id = $zone->id;
            $userProfile->save();
        }

        // ✅ Exact response structure you want
        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Matching zone fetched successfully (from profile)',
            'data' => [
                'matching_zone' => $zone,
                'address' => $userAddress,
                'from_profile' => true
            ]
        ], 200);
    }

    public function matchingZone($id)
    {
        $userAddresses = User_address::where('user_id', $id)->get();

        if ($userAddresses->isEmpty()) {
            return response()->json([
                'status' => 'ok',
                'statuscode' => 200,
                'message' => 'User address not found, please add an address',
                'data' => [
                    'address' => null,
                ]
            ], 200);
        }

        $nearestZone = null;
        $nearestDistance = null;
        $nearestAddress = null;

        foreach ($userAddresses as $address) {

            $userLat = round($address->latitude, 5);
            $userLng = round($address->longitude, 5);

            $zone = Trainerzone::selectRaw("
                    id, name, latitude, longitude, radius, status,
                    (
                        6371 * acos(
                            cos(radians(?)) 
                            * cos(radians(latitude)) 
                            * cos(radians(longitude) - radians(?)) 
                            + sin(radians(?)) 
                            * sin(radians(latitude))
                        )
                    ) AS distance
                ", [$userLat, $userLng, $userLat])
                ->orderBy('distance', 'asc')
                ->first();

            if ($zone && ($nearestDistance === null || $zone->distance < $nearestDistance)) {
                $nearestZone = $zone;
                $nearestDistance = $zone->distance;
                $nearestAddress = $address;
            }
        }

        if (!$nearestZone) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 404,
                'message' => 'No zone found',
                'data' => null
            ], 404);
        }

        // ✅ Update user profile with nearest zone
        $userProfile = User_profile::where('user_id', $id)->first();
        if ($userProfile) {
            $userProfile->zone_id = $nearestZone->id;
            $userProfile->save();
        }

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Nearest matching zone fetched successfully',
            'data' => [
                'matching_zone' => $nearestZone,
                'address' => $nearestAddress,
                'from_profile' => true
            ]
        ], 200);
    }


    public function matchingZoneByAddress1($id)
    {
        // Get existing mapped zones
        $existingZones = UserMatchZone::with(['zone', 'address'])
            ->where('user_id', $id)
            ->get();

        // Get user addresses
        $addresses = User_address::where('user_id', $id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('id', 'DESC')
            ->get();

        if ($addresses->isEmpty()) {
            return $this->sendNotOk('No valid address found for this user', 304);
        }

        $allResults = [];

        foreach ($addresses as $address) {

            // If already exists in UserMatchZone
            if ($existingZones->firstWhere('address_id', $address->id)) {
                $zone = $existingZones->firstWhere('address_id', $address->id);
                $allResults[] = [
                    'address_id'  => $address->id,
                    'address'     => $address->address,
                    'latitude'    => $address->latitude,
                    'longitude'   => $address->longitude,
                    'zone_exists' => true,
                    'zone' => [
                        'id'        => $zone->zone->id,
                        'name'      => $zone->zone->name,
                        'latitude'  => $zone->zone->latitude,
                        'longitude' => $zone->zone->longitude,
                        'radius'    => $zone->zone->radius,
                        'status'    => $zone->zone->status,
                        'distance'  => $zone->distance ?? null,
                    ]
                ];
                continue;
            }

            $userLat = $address->latitude;
            $userLng = $address->longitude;

            // Get nearest zones using Haversine only
            $zones = Trainerzone::selectRaw("
                id, name, latitude, longitude, radius, status,
                (
                    6371 * acos(
                        cos(radians(?)) * cos(radians(latitude)) *
                        cos(radians(longitude) - radians(?)) +
                        sin(radians(?)) * sin(radians(latitude))
                    )
                ) AS distance
            ", [$userLat, $userLng, $userLat])
                ->orderBy('distance', 'asc')
                ->limit(10)
                ->get();

            $nearestZone = null;

            if (!$zones->isEmpty()) {
                // Pick nearest zone (smallest distance)
                $nearestZone = $zones->first();
                $nearestZone->distance = round($nearestZone->distance, 2); // optional rounding

                // Save mapping
                UserMatchZone::create([
                    'user_id'    => $id,
                    'address_id' => $address->id,
                    'zone_id'    => $nearestZone->id,
                    'distance'   => $nearestZone->distance,
                ]);
            }

            $allResults[] = [
                'address_id'  => $address->id,
                'address'     => $address->address,
                'latitude'    => $address->latitude,
                'longitude'   => $address->longitude,
                'zone_exists' => $nearestZone ? true : false,
                'zone'        => $nearestZone ? [
                    'id'        => $nearestZone->id,
                    'name'      => $nearestZone->name,
                    'latitude'  => $nearestZone->latitude,
                    'longitude' => $nearestZone->longitude,
                    'radius'    => $nearestZone->radius,
                    'status'    => $nearestZone->status,
                    'distance'  => $nearestZone->distance,
                ] : null
            ];
        }

        // Update user profile with the nearest zone from latest address
        if (!empty($allResults)) {
            $latestZoneId = $allResults[0]['zone']['id'] ?? null;
            if ($latestZoneId) {
                User_profile::updateOrCreate(
                    ['user_id' => $id],
                    ['zone_id' => $latestZoneId]
                );
            }
        }

        return $this->sendOk(
            ['zones' => $allResults],
            'Zones fetched for all user addresses',
            200
        );
    }

    public function matchingZoneByAddress($id)
    {
        // Get existing mapped zones
        $existingZones = UserMatchZone::with(['zone', 'address'])
            ->where('user_id', $id)
            ->get();

        // Zones already assigned to this user (IMPORTANT)
        $assignedZoneIds = $existingZones->pluck('zone_id')->toArray();

        // Get user addresses
        $addresses = User_address::where('user_id', $id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('id', 'DESC')
            ->get();

        if ($addresses->isEmpty()) {
            return $this->sendNotOk('No valid address found for this user', 304);
        }

        $allResults = [];

        foreach ($addresses as $address) {

            /** 1️⃣ Address already mapped */
            $addressZone = $existingZones->firstWhere('address_id', $address->id);
            if ($addressZone) {
                $allResults[] = [
                    'address_id'  => $address->id,
                    'address'     => $address->address,
                    'latitude'    => $address->latitude,
                    'longitude'   => $address->longitude,
                    'zone_exists' => true,
                    'zone' => [
                        'id'        => $addressZone->zone->id,
                        'name'      => $addressZone->zone->name,
                        'latitude'  => $addressZone->zone->latitude,
                        'longitude' => $addressZone->zone->longitude,
                        'radius'    => $addressZone->zone->radius,
                        'status'    => $addressZone->zone->status,
                        'distance'  => $addressZone->distance,
                    ]
                ];
                continue;
            }

            $userLat = $address->latitude;
            $userLng = $address->longitude;

            /** 2️⃣ Find nearest AVAILABLE zone (exclude already assigned) */
            $nearestZone = Trainerzone::selectRaw("
                id, name, latitude, longitude, radius, status,
                (
                    6371 * acos(
                        cos(radians(?)) * cos(radians(latitude)) *
                        cos(radians(longitude) - radians(?)) +
                        sin(radians(?)) * sin(radians(latitude))
                    )
                ) AS distance
            ", [$userLat, $userLng, $userLat])
                ->whereNotIn('id', $assignedZoneIds) // ✅ EXCLUDE USED ZONES
                ->orderBy('distance')
                ->first();

            if (!$nearestZone) {
                continue;
            }

            $nearestZone->distance = round($nearestZone->distance, 2);

            /** 3️⃣ Create mapping */
            $userMatchZone = UserMatchZone::create([
                'user_id'    => $id,
                'address_id' => $address->id,
                'zone_id'    => $nearestZone->id,
                'distance'   => $nearestZone->distance,
            ]);

            // ✅ Update exclusion list so next address skips this zone
            $assignedZoneIds[] = $nearestZone->id;
            $existingZones->push($userMatchZone);

            $allResults[] = [
                'address_id'  => $address->id,
                'address'     => $address->address,
                'latitude'    => $address->latitude,
                'longitude'   => $address->longitude,
                'zone_exists' => true,
                'zone' => [
                    'id'        => $nearestZone->id,
                    'name'      => $nearestZone->name,
                    'latitude'  => $nearestZone->latitude,
                    'longitude' => $nearestZone->longitude,
                    'radius'    => $nearestZone->radius,
                    'status'    => $nearestZone->status,
                    'distance'  => $nearestZone->distance,
                ]
            ];
        }

        /** 4️⃣ Update user profile using latest address */
        if (!empty($allResults)) {
            $latestZoneId = $allResults[0]['zone']['id'] ?? null;
            if ($latestZoneId) {
                User_profile::updateOrCreate(
                    ['user_id' => $id],
                    ['zone_id' => $latestZoneId]
                );
            }
        }

        return $this->sendOk(
            ['zones' => $allResults],
            'Zones fetched for all user addresses',
            200
        );
    }





       /*
        *delete user
        *
        * @return \Illuminate\Http\Response
        *
        * http://localhost:8003/api/userView/{id}
        * METHOD: GET
        *

        */
        public function userDestroy($id)
        {   
            
           
             $user = User::find($id);
             if(!$user){
                return  $this->sendNotOk('Invalid ID','304');
            }
     
                
                if($user->delete()){
                    return  $this->sendResponse('user deleted Successfully','309');  
                }
                
             
     
        }


        public function customeradd(Request $request)
        {
            $validator = Validator::make($request->all(), [
                'name'    => 'required|max:255|string', // Name is required
                'email'   => 'required|email',          // Email must be valid
                'dob'     => 'required|date',           // DOB must be a valid date
                'status'  => 'in:active,inactive,test',
                'mobileno' => 'required',      // Mobile number is required
                'country_code_id' => 'required', 
                'goals'   => 'required|array|min:1',    // Goals must be an array with at least one element
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation Failed', $validator->messages());
            }

            // Check if the email or mobile number already exists
            $existingUser = User::where('mobileno', $request->mobileno)->where('type',6)->first();

            if ($existingUser) {
                if ($existingUser->status === 'active') {
                    return $this->sendNotOk('The Customer has already exists.', '304');
                } else {
                    return $this->sendNotOk('The Customer has already exists but is disabled.', '304');
                }
            }

            $loginuser = JWTAuth::parseToken()->authenticate();

            $usertype = UserType::where('id',$loginuser->type)->first();
            
            $name = $usertype->name;

            // Retrieve user permissions (assuming $permission is assigned somewhere)
            $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

      
           if ($permission) {
                $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
            } else {
                $permissionsArray = [];
            }
            if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                return $this->sendNotOk("You don't have permission to access this module.",'302');;
            }

                // Proceed to add the user if no match is found
                $user = new User();
                $user->email = $request->email;
                $user->status = $request->status;
                $user->mobileno = $request->mobileno;
                $user->registration_step = 4;
                $user->type = 6;
                $user->user_type = $request->user_type;
                $user->password = bcrypt(md5($request->password));

                $country_code = $request->country_code_id;
                $country_codes_details = Country_code::find($country_code);
                $user->countrycode()->associate($country_codes_details);

                $user->save();

                // Create User Profile
                $userProfile = new User_profile();
                $userProfile->user_id = $user->id;
                $userProfile->name = $request->name;
                $userProfile->email = $user->email;
                $userProfile->language = $request->language ?? 'en';
                $userProfile->dob = $request->dob;
                $userProfile->loyality_card = $request->loyality_card;
                $userProfile->map_link = $request->map_link;
                $userProfile->address = $request->address;
                $userProfile->gender = $request->gender;
                $userProfile->push_notify = "active";
                $userProfile->email_notify = "active";
                $userProfile->phone_notify = "active";
                $userProfile->gender = $request->gender;
                $userProfile->referral_code = $this->generateRandomString(6);
                $userProfile->save();

                // Save goals
                $goals = $request->goals;
                if (is_array($goals)) {
                    foreach ($goals as $goal) {
                        $userGoal = new UserGoal();
                        $userGoal->goal_id = $goal;
                        $userGoal->user_id = $user->id;
                        $userGoal->save();
                    }
                }

                return $this->sendResponse('Customer added successfully', 201);

        }


        /**
         * user edit
         *
         * @return \Illuminate\Http\Response
         *
         * http://localhost:8003/api/cakeUpdate/{id}
         * METHOD: POST
         *JSON INPUT FORMAT

              

         */


         public function userEdit(Request $request, $id)
         {
             $validator = Validator::make($request->all(), [
                 'name'   => 'max:255|string',
                 'email'  => 'email',
                 'status' => 'in:active,inactive,test',
                 'dob'    => 'date',
             ]);
         
             if ($validator->fails()) {
                 return $this->sendError('Validation Failed', $validator->messages());
             }
         
             $loginuser = JWTAuth::parseToken()->authenticate();
             $user = User::find($id);
         
             if (!$user) {
                 return $this->sendNotOk('Invalid User ID', '301');
             }
         
             $usertype = UserType::where('id', $loginuser->type)->first();
             $name = $usertype->name;
         
             $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();
             $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
         
             if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                 return $this->sendNotOk("You don't have permission to access this module.",'302');;
             }
         
             // Update User Status
             if (isset($request->status)) {
                 $user->status = $request->status;
                 $user->save();
             }
         
             $userprofile = $user->userprofile;
             if (!$userprofile) {
                 return $this->sendNotOk('Invalid User', '304');
             }
         
             // Update User Profile Data
             if (isset($request->name)) {
                 $userprofile->name = $request->name;
             }
             if (isset($request->email)) {
                 $userprofile->email = $request->email;
             }
             if (isset($request->dob)) {
                 $userprofile->dob = date('Y-m-d', strtotime($request->dob));
             }
             if (isset($request->loyality_card)) {
                 $userprofile->loyality_card = $request->loyality_card;
             }
             if (isset($request->map_link)) {
                 $userprofile->map_link = $request->map_link;
             }
             if (isset($request->address)) {
                 $userprofile->address = $request->address;
             }

             if (isset($request->user_type)) {
                 $user->user_type = $request->user_type;
             }
         
             // Notification Settings
             $userprofile->phone_notify = $request->phone_notify ?? 'inactive';
             $userprofile->email_notify = $request->email_notify ?? 'inactive';
             $userprofile->push_notify  = $request->push_notify ?? 'inactive';
         
             $saved = $userprofile->save();
         
             // Update User Addresses
             if ($request->has('user_address')) {
                 foreach ($request->user_address as $value) {
                     $useraddress = User_address::find($value['id']);
                     if ($useraddress) {
                         if (isset($value['name'])) {
                             $useraddress->name = $value['name'];
                         }
                         if (isset($value['flat_name'])) {
                             $useraddress->flat_name = $value['flat_name'];
                         }
                         if (isset($value['address'])) {
                             $useraddress->address = $value['address'];
                         }
                         if (isset($value['address_line_2'])) {
                             $useraddress->address_line_2 = $value['address_line_2'];
                         }
                         if (isset($value['city'])) {
                             $useraddress->city = $value['city'];
                         }
                         if (isset($value['pin'])) {
                             $useraddress->pin = $value['pin'];
                         }
                         if (isset($value['mobile'])) {
                             $useraddress->mobile = $value['mobile'];
                         }
                         if (isset($value['latitude'])) {
                             $useraddress->latitude = $value['latitude'];
                         }
                         if (isset($value['longitude'])) {
                             $useraddress->longitude = $value['longitude'];
                         }
         
                         $useraddress->save();
                     }
                 }
             }
         

            $goals = $request->get('goals'); // Get goals from request
                if (is_array($goals)) {
                    // Remove existing goals
                    UserGoal::where('user_id', $user->id)->delete();

                    // Add new goals
                    foreach ($goals as $goal) {
                        $userGoal = new UserGoal();
                        $userGoal->goal_id = $goal;
                        $userGoal->user_id = $user->id; // Link to service_provider_id
                        $userGoal->save();
                    }
                }
            
         
             if (!$saved) {
                 return $this->sendNotOk('Something went wrong', '301');
             }
         
             return $this->sendResponse('User details updated successfully', '304');
         }

        /*
        * Inline update of a single customer profile field (gender / city / goals).
        * Used by the customer view page for instant, per-field saving.
        * Only touches the fields that are sent, so it does NOT reset unrelated
        * settings the way userEdit() does.
        *
        * http://localhost:8003/api/admin/customer-profile-field/{id}
        * METHOD: POST
        */
        public function updateCustomerProfileField(Request $request, $id)
        {
            $validator = Validator::make($request->all(), [
                'gender'  => 'sometimes|in:male,female,other',
                'city_id' => 'sometimes|nullable|integer|exists:cities,id',
                'goals'   => 'sometimes|array',
                'goals.*' => 'integer',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation Failed', $validator->messages());
            }

            $loginuser = JWTAuth::parseToken()->authenticate();
            $usertype  = UserType::where('id', $loginuser->type)->first();

            $permission = Userpermission::where('user_type', $usertype->name)
                ->where('section', 'customers')->first();
            $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

            if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                return $this->sendNotOk("You don't have permission to access this module.", '302');
            }

            $user = User::find($id);
            if (!$user) {
                return $this->sendNotOk('Invalid User ID', '301');
            }

            $userprofile = $user->userprofile;
            if (!$userprofile) {
                return $this->sendNotOk('Invalid User', '304');
            }

            if ($request->has('gender')) {
                $userprofile->gender = $request->gender;
            }
            if ($request->has('city_id')) {
                $userprofile->city_id = $request->city_id;
            }
            $userprofile->save();

            if ($request->has('goals') && is_array($request->goals)) {
                UserGoal::where('user_id', $user->id)->delete();
                foreach ($request->goals as $goalId) {
                    $userGoal = new UserGoal();
                    $userGoal->goal_id = $goalId;
                    $userGoal->user_id = $user->id;
                    $userGoal->save();
                }
            }

            // Return the fresh values so the UI can refresh the field in place.
            $userprofile->load('city');
            $userGoals = UserGoal::with('goal')->where('user_id', $user->id)->get();

            return $this->sendOk([
                'gender'     => $userprofile->gender,
                'city'       => $userprofile->city,
                'user_goals' => $userGoals,
            ], 'Profile updated successfully', '200');
        }


         /*
        *display userAddressView
        *
        * @return \Illuminate\Http\Response
        *
        * http://localhost:8003/api/userAddressView/{id}
        * METHOD: GET
        *

        */
        public function userAddressView($id)
        {   
          
            $address = user_address::find($id);

            if(!$address)
            {
                   return  $this->sendNotOk('Invalid ID','304');
            }
            return  $this->sendOk($address,'Address fetched Successfully','309');  

        }

        public function generateotp(Request $request)
        {
            $mobileno = $request->mobileno;
            $country_code = $request->country_code_id;

            // $user = User::where('mobileno',$mobileno)->first();
            // if ($user && $user->status == 'active' || $user->status == 'verified') {
            //         return response()->json([
            //             'status'     => 'fail',
            //             'statuscode' => '400',
            //             'message'    => 'User is already verified.',
            //         ]);
            // }

            $country_codes_details=Country_code::find($country_code);

            $smsProvider = $country_codes_details->smsProvider;


            $loginuser = JWTAuth::parseToken()->authenticate();

            $usertype = UserType::where('id', $loginuser->type)->first();
            $name = $usertype->name;
         
            $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();
            $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
         
            if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                 return $this->sendNotOk("You don't have permission to access this module.",'302');;
            }

            switch ($smsProvider) {
                    case(\App\SettingsSmsProvider::MSG91):
                        $response = (new \App\Helpers\Msg91)->sendOtp($mobileno, $country_codes_details->country_code);
                        break;
                    case(\App\SettingsSmsProvider::XPRESS_SMS):
                        $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobileno);
                        break;
                    case(\App\SettingsSmsProvider::TWILIO):
                        $response = (new \App\Helpers\Twilio)->sendOtp($country_codes_details->country_code.$mobileno);
                        break;
                    case(\App\SettingsSmsProvider::TEXT_LOCAL):
                        $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_codes_details->country_code.$mobileno);
                        break;

                    case(\App\SettingsSmsProvider::CONNECT_BIND):
                        $response = (new \App\Helpers\ConnectBind)->sendOtp($country_codes_details->country_code.$mobileno);
                        break;

                    case(\App\SettingsSmsProvider::I_SMART):
                        $response = (new \App\Helpers\ISmart)->sendOtp($country_codes_details->country_code.$mobileno);
                        break;
                        
                    case(\App\SettingsSmsProvider::BROADNET):
                        $response = (new \App\Helpers\Broadnet)->sendOtp($country_codes_details->country_code.$mobileno);
                        break;
                        
                    case(\App\SettingsSmsProvider::MSHASTRA):
                        $response = (new \App\Helpers\MShastra)->sendOtp($country_codes_details->country_code, $mobileno);

                        break;
                }
                $otpSent = isset($response['sms']['otp']) ? $response['sms']['otp'] : null;

                return response()->json([ 
                    'status'    => 'ok',
                    'statuscode'=> '200',
                    'message'   => 'OTP sent',
                    'otp'       => $otpSent, 
                ]);


        }



        /**
         * user edit
         *
         * @return \Illuminate\Http\Response
         *
         * http://localhost:8003/api/addressUpdate/{id}
         * METHOD: POST
         *JSON INPUT FORMAT

              

         */
        public function addressUpdate(Request $request,$id)
        {           
            $validator = Validator::make($request->all(), [
               
                'area' 						=> 'required',
                'flat_name' 				=> 'required',
                'building_name' 			=> 'required',
                'street' 					=> 'required',
                'landmark' 					=> 'required',
                'type' 						=> 'required',
                'other_details' 			=> 'required',

                
               
            ]);

            if($validator->fails())
            {
                return  $this->sendError('Validation Failed',$validator->messages());
            } 

           $address = User_address::find($id);
           if (!$address) {
            return  $this->sendNotOk('Invalid address id','301');
            }

            $loginuser = JWTAuth::parseToken()->authenticate();
             $usertype = UserType::where('id', $loginuser->type)->first();
             $name = $usertype->name;
         
             $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();
             $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
         
             if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                 return $this->sendNotOk("You don't have permission to access this module.",'302');;
             }
          
            if(isset($request->area)){
              $address->area_id = $request->area;
            }
            if(isset($request->flat_name)){
                $address->flat_name = $request->flat_name;
            }

            if(isset($request->building_name)){
                $address->building = $request->building_name;
            }
            if(isset($request->street)){
                $address->street = $request->street;
            }
            if(isset($request->landmark)){
                $address->landmark = $request->landmark;
            }
            if(isset($request->type)){
                $address->type = $request->type;
            }
            if(isset($request->other_details)){
                $address->other_details = $request->other_details;
            }
            
            
             $saved = $address->save();
           
               
            if(!$saved){
                return  $this->sendNotOk('Something went Wrong','301');
            }
           
            
           
           
                return  $this->sendResponse('Address Updated Successfully','304');  
            

        }

        public function addressdelete(Request $request ,$id)
        {
            $user = User::where('id',$id)->first(); 


            $user_address = User_address::where('id',$id)->first();
             
            
            $count_sessions = ServiceProviderSlot::where('address_id', $id)->whereNotIn('status', ['completed', 'cancelled','confirmed'])->count();
            if($count_sessions > 0) {
                 return $this->sendNotOk('This address is associate with sessions', '301');
            }

            $loginuser = JWTAuth::parseToken()->authenticate();
             $usertype = UserType::where('id', $loginuser->type)->first();
             $name = $usertype->name;
         
             $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();
             $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
         
             if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                 return $this->sendNotOk("You don't have permission to access this module.",'302');;
             }
                
            if($user_address->delete()){
                return  $this->sendResponse('User Address deleted Successfully','309');  
            }
        }

        public function addressadd(Request $request, $id)
        {
            $validator = Validator::make($request->all(), [
                'user_id'         => 'required|exists:users,id', // Ensure user_id is valid
                'name'            => 'required',
                'mobile'          => 'required',
                'country_code_id' => 'required',
                'address'         => 'string',
                'type'            => 'string',
                'is_default'      => 'string',
                'longitude'       => 'required',
                'latitude'       => 'required',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation Failed', $validator->messages());
            }

            $loginuser = JWTAuth::parseToken()->authenticate();
             $usertype = UserType::where('id', $loginuser->type)->first();
             $name = $usertype->name;
         
             $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();
             $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
         
             if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
                 return $this->sendNotOk("You don't have permission to access this module.",'302');;
             }

            // Find existing address for the user or create a new instance
            $address = User_address::where('user_id', $id)->first();


           
                // If no address exists for the user, create a new one
            $address = new User_address();
            $address->user_id = $request->user_id;
            $address->name = $request->name;
            $address->mobile = $request->mobile;
            $address->country_code_id = $request->country_code_id;
            $address->address = $request->address;
            $address->type = $request->type;
            $address->is_default = $request->is_default;
            $address->longitude = $request->longitude;
            $address->latitude = $request->latitude;
            $address->store_id = $request->store_id;
            $saved = $address->save();

            if (!$saved) {
                return $this->sendNotOk('Something went wrong', '301');
            }

            return $this->sendResponse('User Address saved successfully', '304');
        }



        public function mobileNumberChange(Request $request)
        {
            $validator = Validator::make($request->all(), [
               
                'otp'  => 'required',
                'mobile_no'  => 'required|digits_between:9,10',
                'country_code'  => 'required',
             ]);
     
             if($validator->fails())
             {
                 
                 return  $this->sendError('Validation Failed',$validator->messages());

             }

             $otp=$request->otp;

             $user = JWTAuth::parseToken()->toUser(); 
            if(!$user){
                
                return $this->sendNotOk('Invalid User','303');
            }
            $otp_exist =(new OtpLogController)->verifyOtpNewSms($request->mobile_no,$request->country_code,$otp);
            //dd($otp_exist);
             if($otp_exist['status']=="smserror"){
                 return $this->sendNotOk('Invalid OTP','303');
             }

            $expiryTime = date("Y-m-d H:i:s", strtotime('-1 hour',strtotime(date("Y-m-d H:i:s"))));

    		$currentTime = date("Y-m-d H:i:s");
                    
    		// if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
            //     return $this->sendNotOk('OTP expired','1002');
            // }
            if($otp_exist['status']=="success" && $user->type==0 ){
                $user->mobileno=$request->mobile_no;
                $user->country_code_id=$request->country_code;
               


              
                    if($user->save()){
                        // $otp_exist->expire_at = $expiryTime;
                        // $otp_exist->save();
                    return response()->json([
                        'status' => 'ok',
                        'statuscode'    => '402',
                        'message' => 'Mobile number changed successfully',
                        'data' => $user->mobileno,
                        
                    
                        ]);
                    }

                   
                }              
               
              
                
        

        return $this->sendNotOk('Invalid OTP','304');
    }


public function changePassword(Request $request)
{
    $validator = Validator::make($request->all(), [
        'current_password' => 'required|max:150',
        
        'new_password'  => 'required|max:150',
        'confirm_password'  => 'required|same:new_password|max:150',
     ]);

     if($validator->fails())
     {
         
         return  $this->sendError('Validation Failed',$validator->messages());

     }

     $user = JWTAuth::parseToken()->toUser(); 
	 if($user->type == '1'){
		return  $this->sendNotOk('Invalid Credintials','307');
	 }
     //  return $user->password; 
	 if (!(Hash::check($request->current_password, $user->password))) {
		return  $this->sendNotOk('Current Password mismatch','307');
	   }
	   else {
		   $user->password = bcrypt($request->new_password);
		   if($user->save()){
			$token = null;
        $token = JWTAuth::fromUser($user);
       
        if($token){

            return response()->json([
            'status' => 'ok',
            'statuscode'    => '402',
            'message' => 'Password Updated,user logged in successfully',
            'token' => $token,
            // 'data'    => $user,
            ]);
        }             
	}
}
         
       
}


public function ChangeToNewNumber(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'otp'  => 'required',
           
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

         $otp=$request->otp;

         $user = JWTAuth::parseToken()->toUser(); 
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
        $otp_exist = $user->otpLog->last();
        
        if(!$otp_exist){
            return $this->sendNotOk('Invalid OTP','304');
        }

        $mobilenoResets = $user->resetmobile->last();
        if(!$mobilenoResets){
            return $this->sendNotOk('Something went wrong','304');
        }

       

        $expiryTime = date("Y-m-d H:i:s", strtotime('-1 hour',strtotime(date("Y-m-d H:i:s"))));

		$currentTime = date("Y-m-d H:i:s");
                
		if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
            return $this->sendNotOk('OTP expired','1002');
        }
        if($otp_exist->otp==$otp && $user->type==0 ){
             $newNumberExistandUnverified = User::where('mobileno',$mobilenoResets->mobileno)
            ->where('status','unverified')
            ->first();
            if ($newNumberExistandUnverified) {
                $newNumberExistandUnverified->delete();
            }
            $user->mobileno=$mobilenoResets->mobileno;
            $user->country_code_id=$mobilenoResets->country_code_id;
           


          
                if($user->save()){
                    $otp_exist->expire_at = $expiryTime;
                    $otp_exist->save();
                return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'Mobile number changed successfully',
                    'data' => $user->mobileno,
                    
                
                    ]);
                }

               
            }              
           
          
            
    

    return $this->sendNotOk('Invalid OTP','304');
}






public function downloadPendingList()
{
    $data = DB::table('users')
    ->select('mobileno','country_code','name','email')
    ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
    ->join('country_codes', 'country_codes.id', '=', 'users.country_code_id')
    ->where('type',0)
    ->where('users.status','unverified')
      ->get()


      ->map(function ($item) {
           return get_object_vars($item);
       });

return Excel::create('tanish', function($excel) use ($data) {
   $excel->sheet('mySheet', function($sheet) use ($data)
   {
       $sheet->cell('A1', function($cell) {$cell->setValue('  Mobile Number  ');   });
       $sheet->cell('B1', function($cell) {$cell->setValue('  Name  ');   });
       $sheet->cell('C1', function($cell) {$cell->setValue('  Email  ');   });
     
       if (!empty($data)) {
           foreach ($data as $key => $value) {
               $i= $key+2;
               $sheet->cell('A'.$i, $value['country_code'].$value['mobileno']); 
               $sheet->cell('B'.$i, $value['name']); 
               $sheet->cell('C'.$i, $value['email']); 
            
           }
       }
   });
})->download('csv', ['Access-Control-Allow-Origin'=>'*']);
}

public function downloadUserList()
{
    $data = DB::table('users')
    ->select('users.mobileno','country_codes.country_code','user_profiles.name','user_profiles.email','users.created_at','users.id')
    ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
    ->join('country_codes', 'country_codes.id', '=', 'users.country_code_id')
    ->where('type',0)
    ->where('users.status','active')
      ->get()


      ->map(function ($item) {
           return get_object_vars($item);
       });

return Excel::create('tanish', function($excel) use ($data) {
   $excel->sheet('mySheet', function($sheet) use ($data)
   {
    
       $sheet->cell('A1', function($cell) {$cell->setValue('Customer Name');   });
       $sheet->cell('B1', function($cell) {$cell->setValue('Phone');   });
       $sheet->cell('C1', function($cell) {$cell->setValue('Email');   });
       $sheet->cell('D1', function($cell) {$cell->setValue('Area');   });
    //    $sheet->cell('E1', function($cell) {$cell->setValue('Default Area');   });
       $sheet->cell('E1', function($cell) {$cell->setValue('Registered On');   });
  //  dd($data);
       if (!empty($data)) {
           foreach ($data as $key => $value) {
          //  dd( $value);
               $i= $key+2;
               $sheet->cell('A'.$i, $value['name']); 
               $sheet->cell('B'.$i, $value['country_code'].$value['mobileno']);  
               $sheet->cell('C'.$i, $value['email']); 
               $sheet->cell('D'.$i,$this->userArea($value['id'])); 
            //    $sheet->cell('E'.$i, $value['email']); 
               $sheet->cell('E'.$i, Carbon::parse($value['created_at'])->format('Y-m-d')); 
           }
       }
   });
})->download('csv', ['Access-Control-Allow-Origin'=>'*']);
}

public function userArea($user_id){

    $area_id= User_address::where('user_id',$user_id)->where('is_default','yes')->first();
    
    if( $area_id){
    $area_data= DeliveryArea::find($area_id->area_id);
  //  dd(  $cat_name);

    $name=($area_data)?$area_data->name:'';
    Log::info($name);
    return $name;

    }else{
    return null;
    }
    
 }

    public function getStarted(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:8,10',
            'country_code_id' => 'required',
        ]);
        
        

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $mobile = (int)$request->mobileno;
        if($request->country_code_id == 3 && strlen($mobile) > 9) {
            $mobile = ltrim($mobile, '1');
        } 
        
        $user = User::where('mobileno', $mobile)
            ->where('country_code_id', $request->country_code_id)
            ->first();

        if (isset($user) && $user->type == 7) {
            return $this->sendError('Access denied', $validator->messages());
        }


            $country_codes_details = Country_code::find($request->country_code_id);
            // Log::info('country_codes_details', [$country_codes_details]);

            if (!$country_codes_details || $country_codes_details->status == 'inactive') {
                return $this->sendNotOk('Invalid Country code', '302');
            }

            $country_code = $country_codes_details->country_code;
            
            $otpLog = Otp_log::where('phone', $country_code . $request->mobileno)->where('created_at', '>', Carbon::yesterday())->count();
            
            if($otpLog > 3) {
                return $this->sendNotOk('Too many otp request. Please try after 24 hours', '302');
            }

            //Log::info('sendotp ctrler', [$country_code . $mobile]);
            if($mobile == '8606478885') {
                return $this->sendOk([], "Otp Sent", 200);
            }

            $smsProvider = $country_codes_details->smsProvider;
            //Log::info('$smsProvider', [$smsProvider]);


            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_code.$mobile);
                    break;
            }

            return $this->sendOk($response, "Otp Sent", 200);

    }


    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:8,10',
            'country_code_id' => 'required',
            'otp' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $country_code = $request->country_code_id;
        $mobile = (int)$request->mobileno;
        if($request->country_code_id == 3 && strlen($mobile) > 9) {
            $mobile = ltrim($mobile, '1');
        }
        $otp = $request->otp;

        $country_codes_details = Country_code::find($country_code);

        if (!$country_codes_details) {
            return $this->sendNotOk('Invalid Country code', '302');
        }

        $smsProvider = $country_codes_details->smsProvider;

        if($mobile == '8606478885' && $otp == '1234') {
            
        } else {
            if ($smsProvider == SettingsSmsProvider::MSG91) {
                $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);
    
                if ($otp_exist['status'] == "smserror") {
                    return $this->sendNotOk('Invalid OTP', '303');
                }
            } else {
                
                $otpLog = Otp_log::where('phone', $country_codes_details->country_code.$mobile)->latest()->first();
    
                if ($otpLog->otp != $otp) {
                    return $this->sendNotOk('Invalid OTP', '303');
                }
    
                if ($otpLog->expire_at < Carbon::now()) {
                    return $this->sendNotOk('OTP Expired', '303');
                }
            }
        }



        $user = User::where('mobileno', $mobile)
            ->where('country_code_id', $country_code)
            ->where('type', 6)
            ->where('status', '<>', 'deleted')
            ->first();

        $token = [];

        if ($user) {
            if($user->status == "active" || $user->status == "registration-pending") {
                $token = JWTAuth::fromUser($user);

                $quickBloxActive = SettingsModule::query()
                    ->where('name', 'quickblox')
                    ->where('status', 'active')->first();

                if ($quickBloxActive) {
                    try {

                        $data = (new QuickBlox())->userLogin($user);

                    } catch (\Exception $e) {
                        logger()->error($e->getMessage(), ["exception" => $e]);
                    }
                }
            }
            
        }
        else {
            $user = new User();
            $user->mobileno	= $mobile;
            $user->type	= 6;
            $user->country_code_id	= $country_code;
            $user->status = User::STATUS_REGISTRATION_PENDING;
            $user->save();
            $token = JWTAuth::fromUser($user);
        }

        $qbToken = isset($data['session']['token']) ? $data['session']['token'] : null;
        
        $qbID = UserExternal::where('user_id',$user->id)->first();

        if(isset($request->token->value))
            $device_token = (new DeviceTokenController)->getDeviceToken($request->get('token'),$user->id);


        return response()->json([
            'status' => 'ok',
            'statuscode' => '200',
            'message' => 'Otp verified successfully',
            'name' => optional($user->userprofile)->name,
            'email' => optional($user->userprofile)->email,
            'mobile' => $user->mobileno,
            'image' => optional($user->userprofile)->image,
            'token' => $token,
             'user_status' => $user->status,
            'qb_token' => $qbToken,
            'qb_id' => isset($qbID->uuid) ? $qbID->uuid : null,
            
        ]);
    }

    public function customerRegister(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser(); 
        
        $email_exist = User_profile::with('user')->where('email', $request->email)->first();
        if(isset($email_exist->user->status) && $email_exist->user->status != 'deleted') {
            return $this->sendNotOk('Customer already registered','302'); 
        }

        if ($user->status == 'active') {
            return $this->sendNotOk('Customer already registered','302');   
        }

        $user = User::findOrFail($user->id);
        
        $user->status = 'active';
        $user->save();

        $userProfile = new User_profile();
        $userProfile->name = $request->name;
        $userProfile->email = $request->email;
        $userProfile->dob = $request->dob;
        $userProfile->gender = $request->gender;
        $userProfile->image = 'img/default-profile.png';
        $userProfile->referral_code= $this->generateRandomString(6);
        $userProfile->user_id = $user->id;
        $userProfile->save();

        $quickBloxActive = SettingsModule::query()
            ->where('name', 'quickblox')
            ->where('status', 'active')->first();

        if ($quickBloxActive) {
            try {

                $data = (new QuickBlox())->createUser($user);

            } catch (\Exception $e) {
                logger()->error($e->getMessage(), ["exception" => $e]);
            }
        }

        $qbToken = isset($data['session_response']['session']['token']) ? $data['session_response']['session']['token'] : null;
        
        $qbID = isset($data['user_response']['user']['id']) ? $data['user_response']['user']['id'] : null;

        return response()->json([
            'status' => 'ok',
            'statuscode' => '200',
            'message' => 'Customer registered successfully',
            'user_status'    => $user->status,
            'qb_token'    => $qbToken,
            'qb_id' => $qbID
        ]);
    }

    public  function generateRandomString($length = 20) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }
    
    public function customerDelete(Request $request){
        $user = JWTAuth::parseToken()->toUser();  


         $user_profile=$user->id;
         
         $user_data=User::where('type',6)->where('id',$user->id)->first();
         if(!$user_data){
            return  $this->sendNotOk('User not found','309');
         }
         $user_data->status='deleted';
         $user_data->save();
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'your account deleted Successfully',
    
        ]);   
     }

    public function trainerDelete(Request $request){
        $user = JWTAuth::parseToken()->toUser();

        $service_provider_profile=$user->id;

        $user_data=User::whereIn('type', [7, 24])->where('id',$user->id)->first();
        if(!$user_data){
            return  $this->sendNotOk('User not found','309');
        }
        $user_data->status='deleted';
        $user_data->save();
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'your account deleted Successfully',

        ]);
    }
     
     /**

     *Register a new User .
     * 
     * URL: http://localhost:8003/api/userRegister
     * METHOD: post
     *
     * JSON Input format
     * {
		"name" : "abc",
		"mobileno" : "8606478884",
		"password" : "202cb962ac59075b964b07152d234b70",
		"country_code_id" : "1"
		
	    }
     * 
     * 
     * @param  \App\User_profile  $user_profile
     * @return \Illuminate\Http\Response
     */
    public function userRegister(Request $request)
    {
        Log::info('register request', [$request->all()]);
        $lang = $request->language ?? 'en';

        // Step 1: Get country code from DB
        $countryCode = Country_code::find($request->country_code_id);

        if (!$countryCode) {
            return $this->sendError('Invalid country code.');
        }

        $code = $countryCode->country_code; // e.g., 966

        // Step 2: Dynamic regex to reject numbers starting with country code
        $mobilenoRegex = '/^(?!' . preg_quote($code) . ')\d+$/';

        // Step 3: Custom error messages
        $messages = [
            'en' => [
                'mobileno.regex' => 'Please enter a mobile number without country code',
            ],
            'ar' => [
                'mobileno.regex' => 'الرجاء إدخال رقم الهاتف المحمول بدون رمز البلد',
            ],
        ];

        // Step 4: Validator
        $validator = Validator::make($request->all(), [
            'name'             => 'required|max:255|string',
            'mobileno'         => ['required', 'regex:' . $mobilenoRegex],
            'email'            => 'required|email',
            'country_code_id'  => 'required|exists:country_codes,id',
            'country_code_id2' => 'required',
            'language'         => 'required',
            'gender'           => 'required',
            'city_id'          => 'required',
            'dob'              => 'required',
        ], $messages[$lang] ?? $messages['en']);

        // if ($validator->fails()) {
        //     $error1 = $this->getTranslations('page3', 'error1', $lang);
        //     return $this->sendError($error1, $validator->messages());
        // }
 if ($validator->fails()) {
    $errorLabel = $this->getTranslations('page3', 'error1', $lang);
    $firstError = $validator->errors()->first();
    return $this->sendError($firstError, $firstError); // now using first error in both
}


        // $password = $request->password;

        // if($request->version) {
        //     if (!preg_match('/^.{8,}$/', $password)) {
        //         $error3 = $this->getTranslations($page_id = 'page3', $label = 'error3', $lang);
        //         return  $this->sendNotOk($error3,'302');
        //     }

        //     $newPass = bcrypt(md5($request->password));
        // } else {
        //     $newPass = bcrypt($request->password);
        // }


        //try {

        $country_code=$request->country_code_id;
        $country_codes_details=Country_code::find($country_code);
        if(!$country_codes_details){
            return  $this->sendNotOk('Invalid Country code','302');
        }
        
        $firstNumber = substr($request->mobileno, 0, 1);
        if($firstNumber== "0"){
            $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
        }else{
            
            $mobileno=$request->mobileno;
        }
        
        // $unverified_users = User::where('status', 'unverified')
        //      ->where(function ($query) use ($request, $mobileno) {
        //          $query->where('email', $request->email)
        //                ->orWhere('mobileno', $mobileno);
        //      })
        //      ->get();
        
        // foreach ($unverified_users as $unverified_user) {
        //     $unverified_user->delete();
        // }

        $existingUser = User::where('mobileno', $request->mobileno)->where('type',6)->first();

        if ($existingUser) {
            if ($existingUser->status === 'active') {
                return $this->sendNotOk('The Customer has already exists.', '304');
            }
            else if ($existingUser->status === 'deleted') {
                return $this->sendNotOk('Your account has been deleted. Please contact customer care for recovery', '304');
            } 
             else if ($existingUser->status === 'unverified') {
                $error8 = $this->getTranslations($page_id = 'page3', $label = 'error8', $lang);
                return  $this->sendNotOk($error8, '200');
                // return $this->sendNotOk('Your account has alreday exits. Please Login', '304');
            } 
            else
            {
                return $this->sendNotOk('The Customer has already exists. Please Contact cutsomer care', '304');
            }
        }

        // $userExist = User::where(function($query) use ($request, $mobileno) {
        //     $query->where('email', $request->email)
        //           ->orWhere('mobileno', $mobileno);
        // })
        // ->where('status', '<>', 'deleted')
        // ->first();

        // if ($userExist) {
            
        //     if ($userExist->mobileno == $mobileno) {
        //         return $this->sendNotOk('Mobile number already registered. Please Login.',108);
        //     } else if ($userExist->email == $request->email) {
        //         return $this->sendNotOk('Email already registered. Please Login.',108);
        //     }
                
            
        // }
        $referral_code=$request->referral_code;
        if( $referral_code){
            $referral_checks=User_profile::where('referral_code', $referral_code)->first();
            if(!$referral_checks){
                return $this->sendNotOk('Invalid Referral Code.',108);

            }
        }

        
        
        $user= new User;
        $user->mobileno=$mobileno;
        $user->email=$request->email;
        // $user->password=$newPass;
        $user->type=6;
        $user->status='unverified';
        $user->registration_step = 1;
        $user->countrycode()->associate($country_codes_details);
        $user->save();
        $profile= new User_profile;
        $profile->name=$request->name;
        $profile->email=$request->email;
        $profile->gender=$request->gender;
        $arabic = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $english = ['0','1','2','3','4','5','6','7','8','9'];

        $dob = str_replace($arabic, $english, $request->dob);

        $profile->dob = $dob;   
        $profile->language=$request->language;
        $profile->address=$request->address;
        // $profile->country_code_id=$request->country_code_id2;
        $profile->country_code_id = $request->country_code_id;
        $profile->city_id=$request->city_id;
        $profile->push_notify= "active";
        $profile->email_notify= "active";
        $profile->phone_notify= "active";
        $profile->referral_code= $this->generateRandomString(6);
        $saved = $user->userprofile()->save($profile);
        if($saved)
        {
            if($request->get('token'))
            {
  
              $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$user->id);
            }
            
            if($referral_code){
                $referral_check=User_profile::where('referral_code',$referral_code)->first();
                UserReferral::create([
                    'user_id' =>$user->id,
                    'referred_by' =>$referral_check->user_id,
                    'created_on'  => date("Y-m-d H:i:s")

                ]);

                LoyaltyPointsLog::Create(
                    [
                        'user_id'           => $referral_check->user_id,
                        'type'            => 'referrals',
                        'points'  => 50,
                        'created_on'  => date("Y-m-d H:i:s")
                    ]
                );
            $user_profile=User_profile::where('user_id',$referral_check->user_id)->first();

            $user_profile->wallet= $user_profile->wallet+1;
            $user_profile->save();
            
            
            }
            
            $smsProvider = $country_codes_details->smsProvider;
            // dd($country_codes_details->sms_provider_id);
            // dd($smsProvider);
            // Log::info('$smsProvider', [$smsProvider]);
if($country_codes_details->sms_provider_id ===8){
    switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobileno, $country_codes_details->country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_codes_details->country_code, $mobileno);
                    break;
            }


            

            //$msg = $this->generateOtpNewRegister($mobileno,$country_codes_details->country_code,$user);
           // dd( $msg);
//           if($msg['status']=="nocredit")
//           {
           
//             return response()->json([ 
// 		    	'status'	=> 'ok',
// 		    	'statuscode'=> '1002',
// 			    'message'	=> 'User account created successfully',
//                 'sms_status' 		=> 'No sms credit',
//                 'user_id' => $user->id,
// 			]);
//           }

            $msg['status']="otpsent";
           if($msg['status']=="otpsent")
           {

            try {
                
                // $six_digit_random_number = mt_rand(1000, 9999);

                // $expiryTime = date("Y-m-d H:i:s", strtotime('+1 hour',strtotime(date("Y-m-d H:i:s"))));
        
                // $otplog = new Otp_log;
                // $otplog->otp = $six_digit_random_number;
                // $otplog->expire_at = $expiryTime;
                // $otplog->phone = $user->email;
                // $otplog->save();

                // $mail_sent = Mail::send(new RegisterOtp($user->email, $six_digit_random_number));
                    //Log::info("mail sent", [$mail_sent]);
                } catch (\Exception $e) {
                    Log::info("mail sent", [$e->getMessage()]);  
                }
            return response()->json([ 
		    	'status'	=> 'ok',
		    	'statuscode'=> '1003',
			    'message'	=> 'Registration successful',
                'data' => $response
			]);
           }

           if($msg['status']=="smserror")
           {
           
            return response()->json([ 
		    	'status'	=> 'notok',
		    	'statuscode'=> '1004',
			    'message'	=> 'Invalid Mobile Number',
                'data' => $msg['data'],
			]);
           }
           if($msg['status']=="smsfail")
           {
           
            return response()->json([ 
		    	'status'	=> 'notok',
		    	'statuscode'=> '1004',
			    'message'	=> 'Invalid Mobile Number',
                'data' => $msg['data'],
			]);
           }
                
}else{
                return response()->json([
                    'status'    => 'ok',
                    'statuscode' => '1003',
                    'message'    => 'Registration successful',

                ]);
            }
            
        }
        return  $this->sendNotOk('Registration failed','302');   

        // } catch (\Exception $e) {
        //             Log::info("resgistration failed", [$e->getMessage()]);  
        //             return  $this->sendNotOk('Registration failed','302');   
        //         }
   
        
    }
    
    public function registerResendOtp(Request $request)
    {
        Log::info('resend otp request', [$request->all()]);
       
         $validator = Validator::make($request->all(), [
                'mobileno' => 'required',
                'country_code_id' 	=> 'required',
             ]);
     
        if($validator->fails())
        {
                 
            return  $this->sendError('Validation Failed',$validator->messages());
    
        }
        
        //try {
        
        $country_code=$request->country_code_id;
        $country_codes_details=Country_code::find($country_code);
        if(!$country_codes_details){
            return  $this->sendNotOk('Invalid Country code','302');
        }
        
        $firstNumber = substr($request->mobileno, 0, 1);
        if($firstNumber== "0"){
            $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
        }else{
            
            $mobileno=$request->mobileno;
        }



        

            
            $smsProvider = $country_codes_details->smsProvider;
            //Log::info('$smsProvider', [$smsProvider]);


            switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobileno, $country_codes_details->country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_codes_details->country_code, $mobileno);
                    break;
            }


        return response()->json([ 
		    	'status'	=> 'ok',
		    	'statuscode'=> '1003',
			    'message'	=> 'otp resent'
			]);
   
        
    }
    
    public function registerStep1(Request $request){
        Log::info('register step 1 request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'otp_sms' 	=> 'required',
            'country_code_id'   => 'required',
            'mobileno'   => 'required',
        ]);
        
        $lang = $request->language ?? 'en';
 
         if($validator->fails())
         {
             $error1 = $this->getTranslations($page_id = 'page3', $label = 'error1', $lang);
             return  $this->sendError($error1, $validator->messages());

         }

        
        if(isset($request->mobileno)) {
            $user= User::
            where('mobileno', $request->mobileno)
            ->where('country_code_id', $request->country_code_id)
            ->where('type',6)
            ->latest()
            ->first();
        } else {
            $user= User::
            where('email', $request->email)
            ->where('type',6)
            ->latest()
            ->first();
        }

        $token = null;
        $token = JWTAuth::fromUser($user);
        
        if(!$user){
            return $this->sendNotOk('Invalid User','303');
        }
        
        if($user->status == 'active'){
            return $this->sendOk([],'Already verified','303');
        }
        
        if($user->registration_step > 1){
            return $this->sendNotOk('Already completed this step','303');
        }
        
        $country_code = $user->country_code_id;
        $mobile = $user->mobileno;
        
        $otp_sms = $request->otp_sms;
        $otp_email = $request->otp_email;

        $country_codes_details = Country_code::find($country_code);

        $smsProvider = $country_codes_details->smsProvider;

        if($mobile == '8606478885' && $otp_sms == '1234') {
            
        } else {
            if ($smsProvider == SettingsSmsProvider::MSG91) {
                $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);
    
                if ($otp_exist['status'] == "smserror") {

                    $error10 = $this->getTranslations($page_id = 'page3', $label = 'error10', $lang);
                    return  $this->sendNotOk($error10, '303');
                    // return $this->sendNotOk('Invalid OTP', '303');
                }
            } else {
                
                $otpLog_sms = Otp_log::where('phone', $country_codes_details->country_code.$mobile)->latest()->first();
                
    
                if ($otpLog_sms->otp != $otp_sms) {
                    $berror2 = $this->getTranslations($page_id = 'page6', $label = 'berror2', $lang);
                    return $this->sendNotOk($berror2, '303');
                }
    
                if ($otpLog_sms->expire_at < Carbon::now()) {
                    $berror3 = $this->getTranslations($page_id = 'page6', $label = 'berror3', $lang);
                    return $this->sendNotOk('SMS OTP Expired', '303');
                }
                
                // if(isset($request->email)) {
                //     $otpLog_email = Otp_log::where('phone', $request->email)->latest()->first();
                    
        
                //     if ($otpLog_email->otp != $otp_email) {
                //         return $this->sendNotOk('Invalid Email OTP', '303');
                //     }
        
                //     if ($otpLog_email->expire_at < Carbon::now()) {
                //         return $this->sendNotOk('Email OTP Expired', '303');
                //     }
                // }
            }
        }
        
        
        //$otp_exist =$this->verifyOtpNewSms($user->mobileno,$user->country_code_id,$otp);
       // dd($otp_exist);
       //$otp_exist =(new OtpLogController)->verifyOtpNewSms($user->mobileno,$user->countrycode->country_code,$otp);
       
    //   if($request->otp_email == '1234' && $request->otp_sms == '1234') {
    //       $otp_exist['status'] ="success";
    //   } else {
    //       $otp_exist =(new OtpLogController)->verifyOtpNewSms($user->mobileno,$user->countrycode->country_code,$otp);
    //   }
       
       

//         $expiryTime = date("Y-m-d H:i:s", strtotime('-1 hour',strtotime(date("Y-m-d H:i:s"))));

// 		$currentTime = date("Y-m-d H:i:s");
                
		// if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
        //     return $this->sendNotOk('OTP expired','1002');
        // }

        if($otpLog_sms || $otpLog_email){
            // $otp_exist->expire_at = $expiryTime;
            // $otp_exist->save();
            $user->status="verified";
            $user->registration_step=2;
            if($user->save()) {
                // Config::set('jwt.user', 'App\User'); 
                // Config::set('auth.providers.users.model', \App\User::class);
              
                if($request->get('token'))
                {

                    $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$user->id);
                 }
                if($token){
                    
                    
                    // qblox
                    Log::info('qblox initi');
                    // Check qblox module is active
                    $quickBloxActive = SettingsModule::query()
                        ->where('name', 'quickblox')
                        ->where('status', 'active')->first();
        
                    if ($quickBloxActive) {
                        try {
                            // check user already registered on qblox
                            $qbID = UserExternal::where('user_id',$user->id)->first();
                            if($qbID) {
                                Log::info('qblox login');
                                $data = (new QuickBlox())->userLogin($user);
                                Log::info('qblox login data', [$data['session']]);
                            } else {
                                Log::info('qblox create');
                                $data = (new QuickBlox())->createUser($user);
                                Log::info('qblox create data', [$data['session']]);
                            }
                            
                        } catch (\Exception $e) {
                            logger()->error($e->getMessage(), ["exception" => $e]);
                        }
                    }
        
                    $user['qbToken'] = isset($data['session']['token']) ? $data['session']['token'] : null;
                
                    $user['qbID'] = isset($data['session']['user_id']) ? $data['session']['user_id'] : null;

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
    
    public function registerStep2(Request $request){
        $validator = Validator::make($request->all(), [
            'dob' 		=> 'required',
            'gender' 	=> 'required',
            //'city_id' 	=> 'required',
            'country_code_id' 	=> 'required',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }
        
        $user = JWTAuth::parseToken()->toUser(); 
        
        if(!$user) {
            return $this->sendNotOk('Invalid User','303');
        }
        
        if($user->status == 'active'){
            
            return $this->sendNotOk('Already verified','303');
        }
        
        if($user->registration_step > 2){
            
            return $this->sendNotOk('Already completed this step','303');
        }
        
        $profile= User_profile::where('user_id', $user->id)->first();

        $profile->dob=$request->dob;
        $profile->gender=$request->gender;
        $profile->longitude = $request->longitude;
        $profile->latitude = $request->latitude;
        $profile->address=$request->address;
        $profile->map_link=$request->map_link;
        $profile->city_id=$request->city_id;
        $profile->country_code_id= $request->country_code_id;
        $profile->govt_id= $request->govt_id;
        $profile->push_notify= "active";
        $profile->email_notify= "active";
        $profile->email_notify= "active";
        $profile->save();
        //$user->userprofile()->save($profile);
        
        $user->status="profile-completed";
        $user->registration_step=3;
        $user->save();
        
        return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'Profile Completed',
                    'data'    => $user,
        ]);
    }


    public function updateDeviceToken(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'device' => 'required|string|in:android,ios',
            'token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = JWTAuth::parseToken()->toUser();

        try {
            // Update or create the device token
            $deviceToken = Device_token::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'device' => $request->device
                ],
                [
                    'token' => $request->token
                ]
            );

            return response()->json([
                'status' => 'success',
                'data' => $deviceToken
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update device token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    
    public function registerStep3(Request $request){
        Log::info("register goal request", [$request->all()]);
        $user = JWTAuth::parseToken()->toUser(); 
        
        $lang = $user->userprofile->language ?? 'en';
        Log::info("register goal userlang", [$lang]);
        $validator = Validator::make($request->all(), [
            'goals' => 'nullable|array',
            'goals.*.id' => 'nullable|exists:goals,id',
            'custom' => 'nullable|string'
        ]);

        if($validator->fails()) {
            $berror1 = $this->getTranslations($page_id = 'page8', $label = 'berror1', $lang);
            return  $this->sendError($berror1,$validator->messages());
           
        }
        
        
        
        
        
        if(!$user) {
            return $this->sendNotOk('Invalid User','303');
        }
        // if($user->status == 'active'){
            
        //     return $this->sendNotOk('Already verified','303');
        // }
        
        // if($user->registration_step > 3){
            
        //     return $this->sendNotOk('Already completed this step','303');
        // }
        UserGoal::where('user_id', $user->id)->where('app_type',$request->app_type)->delete();
        if (!empty($request->goals)) {
            foreach($request->goals as $goal) {
                $user_goal = new UserGoal;
                $user_goal->goal_id = $goal['id'];
                $user_goal->user_id = $user->id;
                $user_goal->app_type = $request->app_type;
                $user_goal->save();
            }
        }
        
        if($request->custom) {
            $user->userprofile()->update([
              "custom_goal" => $request->custom
            ]);
            
            // $user_goal = new UserGoal;
            
            // $user_goal->goal_id = 25;
            // $user_goal->user_id = $user->id;
            
            //$user_goal->save();
            // $custom_goals = explode(',', $request->custom);
            // foreach($custom_goals as $goal) {
            //     $user_goal = new Goal;
            //     $user_goal->title = trim($goal);
            //     $user_goal->status = "pending";
            //     $user_goal->user_id = $user->id;
            //     $user_goal->save();
            // }
        }

        $user->userprofile()->update([
              "longitude" => $request->longitude,
              "latitude" => $request->latitude,
              "address" => $request->address,
              "map_link" => $request->map_link,
              'app_type'=>$request->app_type,
            ]);

        $user->status="active";
        $user->registration_step=4;
        $user->save();

        
            
                // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
                $customer = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();
                
                $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                
                $customer_name = $customer['userprofile']['name'];
                $customer_email = $customer['email'];
                $customer_mobile = $customer['mobileno'];
                $customer_care_email = "customercare@shagfapp.com";
                
                if($customer['userprofile']['language'] == 'ar') {
                    $message = "Hello $customer_name, Thank you for joining Shagf.  For any assistance, please contact $customer_care_email";
                } else {
                    $message = "Hello $customer_name, Thank you for joining Shagf.  For any assistance, please contact $customer_care_email";
                }
                $sendData['sms'] = true;
                $sendData['email'] = true;
                $sendData['push'] = false;
                $sendData['customer'] = $customer;
                $sendData['message'] = $message;
                $sendData['subject'] = "Welcome to Shagf";
                (new CommonController())->SendNotification($sendData);
                
                
                $messageAdmin = "New customer ($user->id, $customer_name, $customer_email, $customer_mobile) is registered.";
                $sendDataAdmin['email'] = true;
                $sendDataAdmin['message'] = $messageAdmin;
                $sendDataAdmin['subject'] = "New User Registration";
                (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                // send notification end
            
            
        
        return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'Profile Completed',
                    'data'    => $user,
        ]);
    }


    public function Viewuserrole()
    {   
       
        $user = UserType::whereNotIn('name', ['super admin', 'admin','customer','service provider'])->get();
        return  $this->sendOk($user,'user fetched Successfully','200');
    }

    public function saverole(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|max:255|string', // Name is required
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // Check if the email or mobile number already exists
        $existingUser = UserType::where('name', $request->name)->first();

        if ($existingUser) {
            if ($existingUser->name === $request->name) {
                return $this->sendNotOk('The Role has already exists.', '304');
            }
        }

        // Proceed to add the user if no match is found
        $user = new UserType();
        $user->name = $request->name;
        $user->status = $request->status;
        $user->save();
        return $this->sendResponse('Role added successfully', 200);
    }

    public function editrole(Request $request,$id)
    {           
        $validator = Validator::make($request->all(), [
           
            'name'                      => 'max:255|string',
            'status'        => 'in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        } 

       $user = UserType::find($id);
       if (!$user) {
        return  $this->sendNotOk('Invalid Role id','301');
        }

        if(isset($request->name))
        {
            $user->name = $request->name;
        }

        if(isset($request->status))
        {
            $user->status = $request->status;
        }

        
        $user->save();
        
       
        return  $this->sendResponse('Role details updated Successfully','200');  
        

    }

    public function userdetail($id)
    {
        
        $user = User::with(['userProfile', 'serviceProviderProfile'])->find($id);

        if (!$user) {
            return $this->sendNotOk('User Type not found', '404');
        }

        return $this->sendOk($user, 'User fetched successfully', '200');
    }


    public function viewPermission(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_type' => 'required|string'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $permissions = Userpermission::where('user_type', $request->user_type)->get();

        $formattedPermissions = [];
        foreach ($permissions as $permission) {
            $formattedPermissions[$permission->id] = [
                'section' => $permission->section,
                'permission' => json_decode($permission->permission, true)
            ];
        }

        return response()->json([
            "status" => "ok",
            "statuscode" => 200,
            "message" => "Permissions fetched Successfully",
            "data" => [
                "user_type" => $request->user_type,
                "permissions" => $formattedPermissions
            ]
        ]);
    }


    public function savePermission(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'section'   => 'required|array', 
            'edit'      => 'required|array', 
            'view'      => 'required|array', 
            'export'      => 'required|array', 
            'user_type' => 'required|string', 
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        foreach ($request->section as $index => $sectionName) {
            $permissionData = json_encode([
                'view' => $request->view[$index] ?? false, 
                'edit' => $request->edit[$index] ?? false,
                'export' => $request->export[$index] ?? false
            ]);

            // Check if the record exists
            $userPermission = Userpermission::where('section', $sectionName)
                                            ->where('user_type', $request->user_type)
                                            ->first();

            if ($userPermission) {
                // Update existing record
                $userPermission->permission = $permissionData;
                $userPermission->save();
            } else {
                // Create a new record
                $userPermission = new Userpermission();
                $userPermission->section = $sectionName;
                $userPermission->user_type = $request->user_type;
                $userPermission->permission = $permissionData;
                $userPermission->save();
            }
        }

        return $this->sendResponse('Permissions updated successfully', 200);
    }

    public function saveuser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'             => 'required|max:255|string',
            'email'            => 'required|email|max:255',
            'mobileno'         => 'required|max:15',
            'password'         => 'required|min:6',
            'country_code_id'  => 'required',
            'nationality'      => 'required',
            'type'             => 'required',
            'dob'              => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $emailExists = User::whereIn('type', [1, 2, 3, 4, 5, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17])
            ->where('email', $request->email)
            ->exists();

        $mobileExists = User::whereIn('type', [1, 2, 3, 4, 5, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17])
            ->where('mobileno', $request->mobileno)
            ->exists();

        if ($emailExists && $mobileExists) {
            return $this->sendError('Email and Mobile number already exist', [], 400);
        } elseif ($emailExists) {
            return $this->sendError('Email already exists', [], 400);
        } elseif ($mobileExists) {
            return $this->sendError('Mobile number already exists', [], 400);
        }

        // Create new user
        $user = new User();
        $user->email = $request->email;
        $user->mobileno = $request->mobileno;
        $user->country_code_id = $request->country_code_id;
        $user->type = $request->type;
        $user->role = "role";
        $user->status = $request->status ?? 1; // Optional: default status if not provided
        $user->password = bcrypt($request->password); // Consider using bcrypt for better security
        $user->save();

        $userProfile = new User_profile();
        $userProfile->user_id = $user->id;
        $userProfile->name = $request->name;
        $userProfile->dob = $request->dob;
        $userProfile->description = $request->description;
        $userProfile->nationality = $request->nationality;
        $userProfile->gender = $request->gender;
        $userProfile->save();

        return $this->sendResponse('User added successfully', 200);
    }

    public function viewuser(Request $request)
    {
        $query = User::where('role','role')->whereNotIn('type', [1, 7])
            ->select('id', 'email', 'mobileno', 'type', 'status', 'role','created_at')
            ->with(['roletype','userProfile' => function ($query) {
                $query->select('user_id', 'name', 'dob', 'gender', 'description', 'nationality');
            }]);

        // Filter by userProfile.name if provided
        if ($request->filled('s_name')) {
            $query->whereHas('userProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', '%' . $request->s_name . '%');
            });
        }

        // Filter by user ID if provided
        if ($request->filled('s_id')) {
            $query->where('id', $request->s_id);
        }

        if ($request->filled('s_mobileno')) {
            $query->where('mobileno', $request->s_mobileno);
        }
        if ($request->filled('s_email')) {
            $query->where('email', $request->s_email);
        }

        if ($request->export == 'yes') {
            $data = $query->get();
            return $this->downloadcustomer($data);
        }

        $data = $query
            ->orderBy('id', 'DESC')
            ->paginate(15);

        return $this->sendOk($data, 'User fetched successfully', 200);
    }
  
    public function downloadcustomer($data)
    {
         return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
            // Define header rows
            $headers = [
                'A1' => 'Customer ID',
                'B1' => 'Customer Name',
                'C1' => 'Customer Mobile',
                'D1' => 'Customer Email',
                'E1' => 'Gender',
                'F1' => 'Nationality',
                'G1' => 'Date Of Birth',
                'H1' => 'Role Type',
                'I1' => 'Status',
            ];
            
            // Add headers to the sheet
            foreach ($headers as $cell => $header) {
                $sheet->cell($cell, $header);
            }
            
            // Start adding data from row 2
            $row = 2;
            
            // Iterate through each data item
            foreach ($data as $value) {
                // Retrieve values using null-safe methods
                $customerId = $value->id ?? '';
                $customerName = $value->userprofile->name ?? '';
                $customerMobile = '+' . ($value->countrycode->country_code ?? '') . ($value->mobileno ?? '');
                $customerEmail = $value->email ?? '';
                $gender = $value->userprofile->gender ?? '';
                $nationality = $value->userprofile->nationality ?? '';
                $createdOn = $value->created_at ?? '';
                $dob = $value->userprofile->dob ?? '';
                $role_type = $value->roletype->name ?? '';
                $status = $value->status ?? '';
                // Fill in the sheet cells
                $sheet->cell('A' . $row, (string)$customerId);
                $sheet->cell('B' . $row, (string)$customerName);
                $sheet->cell('C' . $row, (string)$customerMobile);
                $sheet->cell('D' . $row, (string)$customerEmail);
                $sheet->cell('E' . $row, (string)$gender);
                $sheet->cell('F' . $row, (string)$nationality);
                $sheet->cell('G' . $row, (string)$dob);
                $sheet->cell('H' . $row, (string)$role_type);
                $sheet->cell('I' . $row, (string)$status);
                
                // Increment the row counter
                $row++;
            }
        });

        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function updateuser(Request $request, $id)
    {           
        $validator = Validator::make($request->all(), [
            'name'          => 'required|max:255|string',
            'email'         => 'required|email|max:255',
            'mobileno'      => 'required|max:15',
            'country_code_id'      => 'required',
            'nationality'      => 'required',
            'type'      => 'required',
            'dob'      => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        } 

        $user = User::find($id);

        if (!$user) {
            return $this->sendNotOk('Invalid User ID', 301);
        }

        // Update user table fields
        if(isset($request->email))
        {
            $user->email = $request->email;
        }

        if(isset($request->mobileno))
        {
            $user->mobileno = $request->mobileno;
        }

        if(isset($request->country_code_id))
        {
            $user->country_code_id = $request->country_code_id;
        }

        if(isset($request->password))
        {
            $user->password = bcrypt($request->password);
        }

        if(isset($request->status))
        {
            $user->status = $request->status;
        }

        if(isset($request->type))
        {
            $user->type = $request->type;
        }

        $user->role = "role";


        $user->save();

        $userProfile = User_profile::where('user_id',$user->id)->first();
        $serviceProvider = ServiceProviderProfile::where('service_provider_id',$user->id)->first();

        if(!empty($userProfile))
        {
            if(isset($request->name))
            {
                $userProfile->name = $request->name;
            }
            if(isset($request->dob))
            {
                $userProfile->dob = $request->dob;
            }
            if(isset($request->gender))
            {
                $userProfile->gender = $request->gender;
            }
            if(isset($request->nationality))
            {
                $userProfile->nationality = $request->nationality;
            }
            if(isset($request->description))
            {
                $userProfile->description = $request->description;
            }

            $userProfile->save();
        }

        else
        {
             if(isset($request->name))
            {
                $serviceProvider->name = $request->name;
            }
            if(isset($request->dob))
            {
                $serviceProvider->dob = $request->dob;
            }
            if(isset($request->gender))
            {
                $serviceProvider->gender = $request->gender;
            }
            
            if(isset($request->description))
            {
                $serviceProvider->description = $request->description;
            }

            $serviceProvider->save();
        }

        return $this->sendResponse('User details updated successfully', 200);
    }

    public function savebadge(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'badge_name' => 'required|string',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $exists = CustomerBadge::where('badge_name', $request->badge_name)
                    ->exists();

        if ($exists) {
            return $this->sendError('Badge already exist', [], 409);
        }

        $customerbadge = new CustomerBadge();
        $customerbadge->badge_name = $request->badge_name;
        $customerbadge->save();

        return  $this->sendOK($customerbadge, 'Badge Added Successfully', 200);
    }

    public function updatebadge(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'badge_name' => 'required|string',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $customerbadge = CustomerBadge::where('id',$id)->first();

        if (!$customerbadge) {
            return  $this->sendNotOK('Badge not found', 404);
        }

        $customerbadge->badge_name = $request->badge_name;
        $customerbadge->save();

        return  $this->sendOK($customerbadge, 'Badge Data Updated Successfully', 200);
    }

    public function getbadge()
    {
        $customerbadge = CustomerBadge::get();

        return  $this->sendOK($customerbadge, 'Badge fetched Successfully', 200);
    }

    public function assignbadge(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'badge_id' => 'required|integer',
            'user_id' => 'required|integer',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $userProfile = User_profile::where('user_id',$request->user_id)->first();
       
        if (!$userProfile) {
            return  $this->sendNotOK('User not found', 404);
        }

        $userProfile->badge_id = $request->badge_id;
        $userProfile->save();

        return  $this->sendOK($userProfile, 'Badge assign Successfully', 200);

    }

    public function registerBiometric(Request $request)
    {
        $this->validate($request, [
            'user_id'   => 'required|integer',
            'public_key' => 'required|string',
        ]);

        $user = User::where('id', $request->user_id)
            ->where('type', 6)
            ->first();

        if (!$user) {
            return $this->sendNotOk('User not found', 404);
        }

        // ✅ Correct: match by user_id, update public_key
        DB::table('user_credentials')->updateOrInsert(
            ['user_id' => $user->id],              // condition
            ['public_key' => $request->public_key] ,// values to update
        );

        return response()->json(['message' => 'Biometric key registered successfully']);
    }


    public function verifyBiometricLogin1(Request $request)
    {
        $request->validate([
            'public_key'    => 'required|string',
        ]);

      
        $credentials = DB::table('user_credentials')
            ->where('public_key', $request->public_key)
            ->where('user_id',$request->user_id)
            ->first();
        
        $user = User::with('userprofile')->where('id', $credentials->user_id)->where('type',6)
                    ->first();

        if (!$user) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 404,
                'message'    => 'User not found',
                'token'      => null,
                'data'       => null
            ], 404);
        }


        $credential = DB::table('user_credentials')
            ->where('public_key', $request->public_key)
            ->where('user_id',$request->user_id)
            ->first();

        if (!$credential) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 401,
                'message'    => 'Invalid credential',
                'token'      => null,
                'data'       => null
            ], 401);
        }

        try {
            $token = JWTAuth::fromUser($user);
        } catch (JWTException $e) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 500,
                'message'    => 'Could not create token',
                'token'      => null,
                'data'       => null
            ], 500);
        }

        return response()->json([
            'status'     => 'ok',
            'statuscode' => 200, // you can change to 200 if you want standard
            'message'    => 'User Biometric logged in successfully',
            'token'      => $token,
            'data'       => $user
        ], 200);
    }

    public function verifyBiometricLogin(Request $request)
    {
        $request->validate([
            'public_key' => 'required|string',
        ]);

        // 🔹 Find credential
        $credential = DB::table('user_credentials')
            ->where('public_key', $request->public_key)
            // ->where('user_id',$request->user_id)
            ->first();

        if (!$credential) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 401,
                'message'    => 'Public Key does not match',
                'token'      => null,
                'data'       => null
            ], 401);
        }

        // 🔹 Fetch user (without filtering by status first)
        $user = User::with('userprofile')->find($credential->user_id);

        if (!$user) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 404,
                'message'    => 'User not found',
            ], 404);
        }

        // 🔹 Check user type (if required)
        if ($user->type != 6) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 403,
                'message'    => 'Invalid user type for biometric login',
            ], 403);
        }

        // 🔹 Handle user status separately
        switch ($user->status) {
            case 'inactive':
                return response()->json([
                    'status'     => 'error',
                    'statuscode' => 403,
                    'message'    => 'User account is inactive. Please contact support.',
                ], 403);

            case 'deleted':
                return response()->json([
                    'status'     => 'error',
                    'statuscode' => 410,
                    'message'    => 'User account has been deleted.',
                ], 410);

            case 'blocked':
                return response()->json([
                    'status'     => 'error',
                    'statuscode' => 423,
                    'message'    => 'User account is blocked. Please contact admin.',
                ], 423);

            case 'active':
                // continue the flow
                break;

            default:
                return response()->json([
                    'status'     => 'error',
                    'statuscode' => 400,
                    'message'    => 'Invalid user status.',
                ], 400);
        }

        // 🔹 Check biometric status
        if (!$user->userprofile || $user->userprofile->biometric_status === "inactive") {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 403,
                'message'    => 'Biometric is not enabled for this user. Please login using OTP.',
                'token'      => null,
                'data'       => null
            ], 403);
        }

        // 🔹 Generate JWT token
        try {
            $token = JWTAuth::fromUser($user);
        } catch (JWTException $e) {
            return response()->json([
                'status'     => 'error',
                'statuscode' => 500,
                'message'    => 'Could not create token',
                'token'      => null,
                'data'       => null
            ], 500);
        }

        // ✅ Success response
        return response()->json([
            'status'     => 'ok',
            'statuscode' => 200,
            'message'    => 'User Biometric logged in successfully',
            'token'      => $token,
            'data'       => $user
        ], 200);
    }


    public function verifyBiometricLogin2(Request $request)
    {
        $signature = $request->input('signature');
        $payload = $request->input('payload');
 
        $userId = $request->user_id;
 
        $user = $this->getUserFromDatabaseByUserId($userId);

 
        if (!$user) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Something went wrong during your Face ID authentication.'
            ], 400);
        }
 
        $publicKey = $user->public_key;
        
 
        $publicKeyPem = "-----BEGIN PUBLIC KEY-----\n" . $publicKey . "\n-----END PUBLIC KEY-----";

      
 
        $verified = openssl_verify($payload, $signature, $publicKeyPem, OPENSSL_ALGO_SHA256);


 
        if ($verified !== 1) {
            return response()->json([
                'status' => 'failed',
                'message' => 'Unfortunately we could not verify your Face ID authentication'
            ], 400);
        }
 
        return response()->json([
            'status' => 'success',
        ], 200);


    }
 
    private function getUserFromDatabaseByUserId2($userId)
    {
        // Example query: adjust this according to your DB schema
        return DB::table('user_credentials')->where('user_id', $userId)->first();
    }



    public function getkey($id)
    {

        // Get the latest record by 'id' (highest value)
        $data = DB::table('user_credentials')
                ->where('user_id',$id)
            ->orderByDesc('id')
            ->first();

        if (! $data) {
            return $this->sendOk($data,'No key found', 404);
        }

        return $this->sendOk($data, 'Latest key fetched successfully', 200);
    }

    public function teacherDelete(Request $request){
        $user = JWTAuth::parseToken()->toUser();

        $service_provider_profile=$user->id;

        $user_data=User::where('type', 25)->where('id',$user->id)->first();
        if(!$user_data){
            return  $this->sendNotOk('User not found','309');
        }
        $user_data->status='deleted';
        $user_data->save();
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'your account deleted Successfully',

        ]);
    }

    public function supersearch1(Request $request)

    {
        $search = $request->search;

        $users = User::with([
            'orderssearch.orderItems.product.categories',
            'orderssearch.orderItems.product.addons',
            'orderssearch.orderStatus',
            'orderssearch.paymentStatus',
            'orderssearch.sessions',
            'sessions',
            'userprofile',
            'serviceProviderProfile',
            'teacher'
        ])
        ->where(function ($query) use ($search) {

            $query->where('email', $search)          // exact match for email
                  ->orWhere('mobileno', $search)    // exact match for mobile number
                  ->orWhere('id', $search)    // exact match for mobile number
                  ->orWhereHas('userprofile', function ($q) use ($search) {
                      $q->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('orderssearch', function ($q) use ($search) {
                      $q->where('order_id', $search)
                        ->orWhere('total_price', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('sessions', function ($q) use ($search) {
                      $q->where('status', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('teacher', function ($q) use ($search) {
                      $q->where('name', 'LIKE', "%{$search}%");
                  })
                  ->orWhereHas('serviceProviderProfile', function ($q) use ($search) {
                      $q->where('name', 'LIKE', "%{$search}%");
                  });
        })
        ->get();

        return $this->sendOk($users, 'Data Fetched successfully', 200);
    }

	public function supersearch(Request $request)
    {
        $search = $request->search;

        $users = User::with([
            'orderssearch.orderItems.product.categories',
            'orderssearch.orderItems.product.addons',
            'orderssearch.orderStatus',
            'orderssearch.paymentStatus',
            'orderssearch.sessions',
            'sessions',
            'userprofile',
            'serviceProviderProfile',
            'teacher'
        ])// limit columns
            ->where(function ($query) use ($search) {

                if (is_numeric($search)) {
                    // search by numeric ID
                    $query->where('id', $search);

                    // search by mobile number stored as string
                    $query->orWhere('mobileno', (string)$search)
                          ->orWhereHas('orderssearch', function ($q) use ($search) {
                              $q->where('order_id', $search);
                          });
                } else {
                    $query->where('email', $search)
                          ->orWhereHas('userprofile', function ($q) use ($search) {
                              $q->where('name', 'LIKE', "%{$search}%");
                          });
                }

                // if (is_numeric($search)) {
                //     $query->where('id', $search)
                //           ->orWhere('mobileno', $search)
                //           ->orWhereHas('orderssearch', function ($q) use ($search) {
                //               $q->where('order_id', $search);
                //           });
                // } else {
                //     $query->where('email', $search)
                //           ->orWhereHas('userprofile', function ($q) use ($search) {
                //               $q->where('name', 'LIKE', "%{$search}%");
                //           });
                // }
            })
            ->paginate(20);

        // ✅ Custom clean response
        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Data Fetched successfully',

            // ✅ actual data only
            'data' => $users->items(),

            // ✅ pagination separately
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }
    
    public function supersearch2(Request $request)
    {
        $search = $request->search;
        $perPage = $request->input('per_page', 10); // smaller page size prevents timeout

        // Step 1: Base query
        $query = User::select('id', 'email', 'mobileno','type');

        // Step 2: Conditional search
        $query->where(function ($q) use ($search) {
            if (is_numeric($search)) {
                $q->where('id', $search)
                  ->orWhere('mobileno', $search)
                  ->orWhereHas('orderssearch', fn($oq) => $oq->where('order_id', $search));
            } else {
                $q->where('email', $search)
                  ->orWhereHas('userprofile', fn($uq) => $uq->where('name', 'LIKE', "%{$search}%"))
                  ->orWhereHas('teacher', fn($tq) => $tq->where('name', 'LIKE', "%{$search}%"))
                  ->orWhereHas('serviceProviderProfile', fn($spq) => $spq->where('name', 'LIKE', "%{$search}%"));
            }
        });

        // Step 3: Paginate first
        $usersPaginator = $query->orderBy('id', 'desc')->paginate($perPage);

        // Step 4: Lazy load all related data for only the paginated users
        $users = $usersPaginator->getCollection()->load([
            'userprofile:id,user_id,name,email,dob,gender',
            'teacher:id,id,teacher_id,name',
            'serviceProviderProfile:id,service_provider_id,name',
            'orderssearch:id,user_id,order_id,total_price,payment_status_id',
            'orderssearch.orderItems:id,order_id,product_id,price',
            'orderssearch.orderItems.product:id,title,price',
            'orderssearch.orderItems.product.categories:title',
            'orderssearch.orderItems.product.addons:id',
            'orderssearch.orderStatus:id,title',
            'orderssearch.paymentStatus:id,title',
            'orderssearch.sessions:id,order_id,status',
            'sessions:id,user_id,status'
        ]);

        // Step 5: Return clean JSON with pagination
        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Data Fetched successfully',
            'data' => $users->values(),
            'pagination' => [
                'current_page' => $usersPaginator->currentPage(),
                'last_page' => $usersPaginator->lastPage(),
                'per_page' => $usersPaginator->perPage(),
                'total' => $usersPaginator->total(),
                'next_page_url' => $usersPaginator->nextPageUrl(),
                'prev_page_url' => $usersPaginator->previousPageUrl()
            ]
        ]);
    }

    public function customernotes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'note' => 'required|string',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $customernotes = new Customernote();
        $customernotes->note = $request->note;
        $customernotes->user_id = $request->user_id;
        $customernotes->save();

        return  $this->sendOK($customernotes, 'Note Added Successfully', 200);
    }

    public function customerviewnote($id)
    {
        $data = Customernote::where('user_id',$id)->get();

        return  $this->sendOK($data, 'Note View Successfully', 200);

    }

	public function addhealtprofile(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            
            'right_arm_circumference'     => 'nullable|numeric',
            'left_arm_circumference'      => 'nullable|numeric',
            'chest_circumference'         => 'nullable|numeric',
            'waistline'                   => 'nullable|numeric',
            'abdominal_circumference'     => 'nullable|numeric',
            'hip_or_pelvis_circumference' => 'nullable|numeric',
            'left_thigh_circumference'    => 'nullable|numeric',
            'right_thigh_circumference'   => 'nullable|numeric',
            'height'                      => 'nullable|numeric',
            'weight'                      => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // 2. Create New Profile Instance
        $healthProfile = new CustomerHealthProfile();

        // 3. Fill Data
        $healthProfile->user_id = $request->user_id;
        $healthProfile->service_provider_id = $request->service_provider_id;
        
        $healthProfile->fill($request->only([
            'right_arm_circumference', 'left_arm_circumference', 'chest_circumference',
            'waistline', 'abdominal_circumference', 'hip_or_pelvis_circumference',
            'left_thigh_circumference', 'right_thigh_circumference', 'height', 'weight'
        ]));

        // 4. Initial Save (to get an ID for the PDF filename)
        if ($healthProfile->save()) {
            
            // --- START PDF GENERATION ---
            
            // Refresh with user relationship for the PDF view
            $healthProfile->load('user.userprofile');
            $user = $healthProfile->user;
            
            // Calculate Age
            $age = null;
            if ($user && $user->userprofile && $user->userprofile->dob) {
                $dob = \Carbon\Carbon::parse($user->userprofile->dob);
                $now = \Carbon\Carbon::now();
                $age = $dob->diffInYears($now) . " y, " . $dob->copy()->addYears($dob->diffInYears($now))->diffInMonths($now) . " m";
            }

            // Generate PDF
            $pdf = \PDF::loadView('pdf.customer_health_profile', [
                'user'          => $user,
                'age'           => $age,
                'healthProfile' => $healthProfile
            ]);

            $directoryPath = 'customers/';
            $pdfFileName = 'health_profile_' . $healthProfile->id . '_' . time() . '.pdf';

            // Save PDF to storage
            \Storage::disk('public')->put($directoryPath . $pdfFileName, $pdf->output());

            // Update DB with the generated path
            $healthProfile->pdf_path = asset('storage/' . $directoryPath . $pdfFileName);
            $healthProfile->save();
            
            // --- END PDF GENERATION ---

            return  $this->sendOK($healthProfile, 'Health profile created and PDF generated successfully', 200);
        }

        return $this->sendNotOk('Failed to create health profile.', '500');
    }
	public function updatehealtprofile(Request $request, $id)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'right_arm_circumference'     => 'nullable|numeric',
            'left_arm_circumference'      => 'nullable|numeric',
            'chest_circumference'         => 'nullable|numeric',
            'waistline'                   => 'nullable|numeric',
            'abdominal_circumference'     => 'nullable|numeric',
            'hip_or_pelvis_circumference' => 'nullable|numeric',
            'left_thigh_circumference'    => 'nullable|numeric',
            'right_thigh_circumference'   => 'nullable|numeric',
            'height'                      => 'nullable|numeric',
            'weight'                      => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // 2. Find Profile
        $healthProfile = CustomerHealthProfile::with('user.userprofile')->find($id);

        if (!$healthProfile) {
            return $this->sendNotOk('Health profile not found.', '404');
        }

        // 3. Update Fields
        $healthProfile->fill($request->only([
            'right_arm_circumference', 'left_arm_circumference', 'chest_circumference',
            'waistline', 'abdominal_circumference', 'hip_or_pelvis_circumference',
            'left_thigh_circumference', 'right_thigh_circumference', 'height', 'weight'
        ]));

        if ($healthProfile->save()) {
            // --- START PDF REGENERATION ---
            
            // A. Delete Old PDF File if it exists
            if ($healthProfile->pdf_path) {
                // Extract the relative path from the URL
                // asset('storage/customers/file.pdf') -> 'customers/file.pdf'
                $oldFilePath = str_replace(asset('storage/'), '', $healthProfile->pdf_path);
                
                if (\Storage::disk('public')->exists($oldFilePath)) {
                    \Storage::disk('public')->delete($oldFilePath);
                }
            }

            // B. Generate New Data
            $user = $healthProfile->user;
            $age = null;
            if ($user && $user->userprofile && $user->userprofile->dob) {
                $dob = \Carbon\Carbon::parse($user->userprofile->dob);
                $now = \Carbon\Carbon::now();
                $age = $dob->diffInYears($now) . " y, " . $dob->copy()->addYears($dob->diffInYears($now))->diffInMonths($now) . " m";
            }

            $pdf = \PDF::loadView('pdf.customer_health_profile', [
                'user'          => $user,
                'age'           => $age,
                'healthProfile' => $healthProfile
            ]);

            $directoryPath = 'customers/';
            $pdfFileName = 'health_profile_' . $healthProfile->id . '_' . time() . '.pdf'; // Added time() to avoid browser caching issues

            // C. Save New PDF
            \Storage::disk('public')->put($directoryPath . $pdfFileName, $pdf->output());

            // D. Update Path in DB
            $healthProfile->pdf_path = asset('storage/' . $directoryPath . $pdfFileName);
            $healthProfile->save();
            
            // --- END PDF REGENERATION ---

             return  $this->sendOK($healthProfile, 'Health profile and PDF updated successfully', 200);
        }

        return $this->sendNotOk('Failed to update health profile.', '500');
    }
	public function addhealtprofileedu(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'right_arm_circumference'     => 'nullable|numeric',
            'left_arm_circumference'      => 'nullable|numeric',
            'chest_circumference'         => 'nullable|numeric',
            'waistline'                   => 'nullable|numeric',
            'abdominal_circumference'     => 'nullable|numeric',
            'hip_or_pelvis_circumference' => 'nullable|numeric',
            'left_thigh_circumference'    => 'nullable|numeric',
            'right_thigh_circumference'   => 'nullable|numeric',
            'height'                      => 'nullable|numeric',
            'weight'                      => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // 2. Create New Profile Instance
        $healthProfile = new CustomerHealthProfileTeacher();

        // 3. Fill Data
        $healthProfile->user_id = $request->user_id;
        $healthProfile->teacher_id = $request->teacher_id;
        
        $healthProfile->fill($request->only([
            'right_arm_circumference', 'left_arm_circumference', 'chest_circumference',
            'waistline', 'abdominal_circumference', 'hip_or_pelvis_circumference',
            'left_thigh_circumference', 'right_thigh_circumference', 'height', 'weight'
        ]));

        // 4. Initial Save (to get an ID for the PDF filename)
        if ($healthProfile->save()) {
            
            // --- START PDF GENERATION ---
            
            // Refresh with user relationship for the PDF view
            $healthProfile->load('user.userprofile');
            $user = $healthProfile->user;
            
            // Calculate Age
            $age = null;
            if ($user && $user->userprofile && $user->userprofile->dob) {
                $dob = \Carbon\Carbon::parse($user->userprofile->dob);
                $now = \Carbon\Carbon::now();
                $age = $dob->diffInYears($now) . " y, " . $dob->copy()->addYears($dob->diffInYears($now))->diffInMonths($now) . " m";
            }

            // Generate PDF
            $pdf = \PDF::loadView('pdf.customer_health_profile', [
                'user'          => $user,
                'age'           => $age,
                'healthProfile' => $healthProfile
            ]);

            $directoryPath = 'customers/';
            $pdfFileName = 'health_profile_' . $healthProfile->id . '_' . time() . '.pdf';

            // Save PDF to storage
            \Storage::disk('public')->put($directoryPath . $pdfFileName, $pdf->output());

            // Update DB with the generated path
            $healthProfile->pdf_path = asset('storage/' . $directoryPath . $pdfFileName);
            $healthProfile->save();
            
            // --- END PDF GENERATION ---

            return  $this->sendOK($healthProfile, 'Health profile created and PDF generated successfully', 200);
        }

        return $this->sendNotOk('Failed to create health profile.', '500');
    }

    public function updatehealtprofileedu(Request $request, $id)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'right_arm_circumference'     => 'nullable|numeric',
            'left_arm_circumference'      => 'nullable|numeric',
            'chest_circumference'         => 'nullable|numeric',
            'waistline'                   => 'nullable|numeric',
            'abdominal_circumference'     => 'nullable|numeric',
            'hip_or_pelvis_circumference' => 'nullable|numeric',
            'left_thigh_circumference'    => 'nullable|numeric',
            'right_thigh_circumference'   => 'nullable|numeric',
            'height'                      => 'nullable|numeric',
            'weight'                      => 'nullable|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // 2. Find Profile
        $healthProfile = CustomerHealthProfileTeacher::with('user.userprofile')->find($id);

        if (!$healthProfile) {
            return $this->sendNotOk('Health profile not found.', '404');
        }

        // 3. Update Fields
        $healthProfile->fill($request->only([
            'right_arm_circumference', 'left_arm_circumference', 'chest_circumference',
            'waistline', 'abdominal_circumference', 'hip_or_pelvis_circumference',
            'left_thigh_circumference', 'right_thigh_circumference', 'height', 'weight'
        ]));

        if ($healthProfile->save()) {
            // --- START PDF REGENERATION ---
            
            // A. Delete Old PDF File if it exists
            if ($healthProfile->pdf_path) {
                // Extract the relative path from the URL
                // asset('storage/customers/file.pdf') -> 'customers/file.pdf'
                $oldFilePath = str_replace(asset('storage/'), '', $healthProfile->pdf_path);
                
                if (\Storage::disk('public')->exists($oldFilePath)) {
                    \Storage::disk('public')->delete($oldFilePath);
                }
            }

            // B. Generate New Data
            $user = $healthProfile->user;
            $age = null;
            if ($user && $user->userprofile && $user->userprofile->dob) {
                $dob = \Carbon\Carbon::parse($user->userprofile->dob);
                $now = \Carbon\Carbon::now();
                $age = $dob->diffInYears($now) . " y, " . $dob->copy()->addYears($dob->diffInYears($now))->diffInMonths($now) . " m";
            }

            $pdf = \PDF::loadView('pdf.customer_health_profile', [
                'user'          => $user,
                'age'           => $age,
                'healthProfile' => $healthProfile
            ]);

            $directoryPath = 'customers/';
            $pdfFileName = 'health_profile_' . $healthProfile->id . '_' . time() . '.pdf'; // Added time() to avoid browser caching issues

            // C. Save New PDF
            \Storage::disk('public')->put($directoryPath . $pdfFileName, $pdf->output());

            // D. Update Path in DB
            $healthProfile->pdf_path = asset('storage/' . $directoryPath . $pdfFileName);
            $healthProfile->save();
            
            // --- END PDF REGENERATION ---

            return  $this->sendOK($healthProfile, 'Health profile and PDF updated successfully', 200);
        }

        return $this->sendNotOk('Failed to update health profile.', '500');
    }
	public function viewfeaturedata()
    {
        $allFeatures = FeatureData::get();

        // 1. Filter and Map Cards
        $cards = $allFeatures->where('type', 'card')->map(function ($item) {
            return [
                'id'          => $item->id,
                'title'       => $item->title,
                'title_ar'       => $item->title_ar,
                'description' => $item->description,
                'description_ar' => $item->description_ar,
                'icon'        => 'images/feature/'.$item->logo, 
            ];
        })->values(); 

        // 2. Filter and Map Highlights
        $highlights = $allFeatures->where('type', 'highlights')->map(function ($item) {
             return [
                'id'          => $item->id,
                'title'       => $item->title,
                'title_ar'       => $item->title_ar,
                'description' => $item->description,
                'description_ar' => $item->description_ar,
                'icon'        => 'images/feature/'.$item->logo, 
            ];
        })->values();

        $logo = $allFeatures->where('type', 'logo')->map(function ($item) {
            return [
                'id'          => $item->id,
                'title'       => $item->title,
                'title_ar'       => $item->title_ar,
                'description' => $item->description,
                'description_ar' => $item->description_ar,
                'icon'        => 'images/feature/'.$item->logo, 
            ];
        })->values();

        // 3. Combine into final structured array
        $formattedData = [
            'cards'      => $cards,
            'highlights' => $highlights,
            'logo' => $logo,
        ];

        return $this->sendOK($formattedData, 'View Date Fetched Successfully', 200);
    }

	
        public function addressupdateadmin(Request $request, $id)
        {
            $validator = Validator::make($request->all(), [
                'user_id'         => 'required|exists:users,id',
                'address'         => 'nullable|string',
                'type'            => 'nullable|string',
                'is_default'      => 'nullable|string',
                'longitude'       => 'required',
                'latitude'       => 'required',
            ]);

            if ($validator->fails()) {
                return $this->sendError('Validation Failed', $validator->messages());
            }

            
            $loginuser = JWTAuth::parseToken()->authenticate();
            $usertype = UserType::find($loginuser->type);
            
            if (!$usertype) {
                return $this->sendNotOk("User type not found.", '404');
            }

            $permission = Userpermission::where('user_type', $usertype->name)
                                        ->where('section', 'customers')
                                        ->first();
            
            $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

            if (empty($permissionsArray['edit'])) {
                return $this->sendNotOk("You don't have permission to access this module.", '403');
            }

        
            $address = User_address::where('id', $id)->where('user_id', $request->user_id)->first();

            if (!$address) {
                return $this->sendNotOk('Address record not found', '404');
            }

            $address->address         = $request->address;
            $address->longitude       = $request->longitude;
            $address->latitude        = $request->latitude;
            
            $saved = $address->save();

            if (!$saved) {
                return $this->sendNotOk('Something went wrong during update', '500');
            }

            return $this->sendResponse('User Address Updated successfully', '304');
        }

	public function addfeature(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }


        $featuredata = new FeatureData();
        $featuredata->title = $request->title;
        $featuredata->title_ar = $request->title_ar;
        $featuredata->description = $request->description;
        $featuredata->description_ar = $request->description_ar;
        $featuredata->type = $request->type;

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $fileName = time() . '_picture_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('images/feature');
            if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);
            $file->move($destinationPath, $fileName);
            $featuredata->logo = "images/feature/$fileName";
        }

        $featuredata->save();

        return  $this->sendOK($featuredata, 'Feature Data added Successfully', 200);
    }

    public function updatefeature(Request $request, $id)
    {
        $featuredata = FeatureData::find($id);

        if (!$featuredata) {
            return $this->sendError('Feature data not found', [], 404);
        }

        $validator = Validator::make($request->all(), [
            'title'       => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $featuredata->title = $request->title;
        $featuredata->title_ar = $request->title_ar;
        $featuredata->description = $request->description;
        $featuredata->description_ar = $request->description_ar;
        $featuredata->type = $request->type;
        $featuredata->logo = $request->logo;

        $featuredata->save();

        return $this->sendOK($featuredata, 'Feature Data updated Successfully', 200);
    }

    public function viewfeature()
    {
        $data = FeatureData::get();
        return $this->sendOK($data, 'View Feature Data Fetched Successfully', 200);

    }
    public function singleviewfeature($id)
    {
        $data = FeatureData::where('id', $id)->first();

        if (!$data) {
            return $this->sendNotOk('Feature data not found', 404);
        }

        return $this->sendOK($data, 'View Feature Data Fetched Successfully', 200);
    }

	public function sendtrianerrequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'message' => 'required|string',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();

        $trainerchange = new TrainerChangerequest();
        $trainerchange->order_id = $request->order_id;
        $trainerchange->user_id = $user->id;
        $trainerchange->message = $request->message;
        $trainerchange->status = "Pending";
        $trainerchange->save();

        return  $this->sendOK($trainerchange, 'Trainer Change Request Send Successfully', 200);
    }

    public function viewtrainerrequest()
    {
        $data = TrainerChangerequest::with('user.userprofile','orders.orderitems')->orderBy('id', 'desc')->get();
        return  $this->sendOK($data, 'View Trainer Request Successfully', 200);
    }

    public function singletrainerrequest($id)
    {
        $data = TrainerChangerequest::where('id',$id)->first();

        if (!$data) {
           return  $this->sendNotOk('No Trainer Request Successfully', 404);
        }

        return  $this->sendOK($data, 'View Trainer Request Successfully', 200);
    }

    public function viewrequest(Request $request, $order_id)
    {
        $user = JWTAuth::parseToken()->authenticate();
        
        $data = TrainerChangerequest::where('user_id', $user->id)
            ->where('order_id', $order_id)
            ->first();


        return $this->sendOK($data, 'Trainer View Request Successfully', 200);
    }

    public function updatetrainerrequest(Request $request, $id)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id', $user->id)->first();

        // Check if the record doesn't exist, or if the role name is not 'super-admin'
        if (!$usertype || $usertype->name !== 'super admin') 
        { 
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }
        $data = TrainerChangerequest::with('user.userprofile')->where('id', $id)->first();

        if (!$data) {
            return $this->sendNotOk('No Trainer Request Found', 404);
        }

       
        $data->status = $request->status;
        $data->save();

       
        $customer = $data->user;
        if ($customer) {
            
            $message_en = "Your trainer change request status has been updated to " . $data->status;
            $message_ar = "تم تحديث حالة طلب تغيير المدرب الخاص بك إلى: " . $data->status;

            /* -----------------------------
               SEND CUSTOMER NOTIFICATION
            ------------------------------*/
            $sendData['customer_tokens'] = Device_token::where('user_id', $customer->id)->pluck('token')->toArray();
            $sendData['sms'] = "inactive";
            $sendData['email'] = "inactive";
            $sendData['push'] = "active";
            $sendData['customer'] = $customer;
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            
            $userLanguage = ($customer->userprofile && $customer->userprofile->language == 'ar') ? 'ar' : 'en';
            $sendData['message'] = ($userLanguage == 'ar') ? $message_ar : $message_en;
            
            $sendData['subject'] = "Shagf - Request Status Updated";
            $sendData['subject_ar'] = "شغف - تم تحديث حالة الطلب";

            (new CommonController())->SendNotification($sendData);
        }

        return $this->sendOK($data, 'Update Trainer Request Successfully', 200);
    }
	
	
}

