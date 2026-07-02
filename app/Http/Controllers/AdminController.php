<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Admin;
use App\Usermanagment;
use Auth;
use Illuminate\Http\Request;
use App\Country_code;
use App\Http\Requests;

use Config;
use JWTAuth;
use JWTAuthException;
use App\User;
use App\UserType;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Support\Facades\Hash as FacadesHash;

class AdminController extends ApiBaseController
{
    public function __construct()
    {
        $this->user = new User;
        $this->admin = new Admin;
    }

    public function userLogin(Request $request){
		Config::set('jwt.user', 'App\User');
		Config::set('auth.providers.users.model', \App\User::class);
		$credentials = $request->only('mobileno', 'password');
		$token = null;
		try {
		    if (!$token = JWTAuth::attempt($credentials)) {
		        return response()->json([
		            'response' => 'error',
		            'message' => 'invalid_email_or_password',
		        ]);
		    }
		} catch (JWTAuthException $e) {
		    return response()->json([
		        'response' => 'error',
		        'message' => 'failed_to_create_token',
		    ]);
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
     *
     *
     * Login with username no and password
     *
     * URL: http://localhost:8003/api/adminLogin
     * METHOD: post
     * {
		"username" : "1165750972",
		"password" : "202cb962ac59075b964b07152d234b70",


	    }
     *
     * @return \Illuminate\Http\Response
     */


    public function adminLogin(Request $request){
		$validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            'password'  => 'required',

         ]);
			$mobileno= $request->mobileno;
			$password = $request->password;


        if($validator->fails())
        {

             return  $this->sendError('Validation Failed',$validator->messages());

		}
		$user = User::where('mobileno', $mobileno)
			->whereNotIn('type', [6, 7])
			->first();

			

		if(!$user){
			return  $this->sendNotOk('Your username and password is not match','309');
		 }
		//  dd($user);
		// dd([
		// 	'plain_password'   => $password,
		// 	'plain_password_hashed_now' => Hash::make($password),
		// 	'hashed_password_from_db' => $user->password
		// ]);
		if (!Hash::check($password, $user->password)) {

			return $this->sendNotOk('Your username and password do not match', '309');
		}
		 if($user->status == 'inactive'){
			return  $this->sendNotOk('User status is inactive','305');
		 }

		$usertype = UserType::where('id',$user->type)->first();


		

		 // if(!$user){
		// 	return  $this->sendNotOk('Invalid Credintials','309');
		 // }

		 if($user->status == 'inactive'){
			return  $this->sendNotOk('User status is inactive','305');
		 }


		$usertype = UserType::where('id',$user->type)->first();

		
		 // if($user->type == '0'){
		// 	return  $this->sendNotOk('Invalid Credintials','307');
		 // }
		 


		try {
		    $token = JWTAuth::fromUser($user);
		} catch (JWTAuthException $e) {
		    return $this->sendNotOk('Failed to create a token', '303');
		}
		
		return response()->json([

			'status' => 'ok',
			'statuscode'    => '200',
			'message' => 'user logged in successfully',
			'token' => $token,
			'data' => [
            'user' => $user,
            'user_type' => $usertype,
        ],

	]);
	}

	public function adminLogin1(Request $request){
		$validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            'password'  => 'required',

         ]);
			$mobileno= $request->mobileno;
			$password = $request->password;


         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

		 }
		 $user = User::where('mobileno', $mobileno)->where('password',$password)->first();


		 if(!$user){
			return  $this->sendNotOk('Invalid Credintials','309');
		 }
		 // if($user->type == '0'){
		// 	return  $this->sendNotOk('Invalid Credintials','307');
		 // }
		 if($user->status == 'inactive'){
			return  $this->sendNotOk('You can login after approving the credintials','305');
		 }


		try {
		    $token = JWTAuth::fromUser($user);
		} catch (JWTAuthException $e) {
		    return $this->sendNotOk('Failed to create a token', '303');
		}
		
		return response()->json([

			'status' => 'ok',
			'statuscode'    => '402',
			'message' => 'user logged in successfully',
			'token' => $token,
			'data'    => $user,

	]);
	}



	public function logout(Request $request)
	{
	    try {
	        // Check if the token is present in the request header
	        if (!JWTAuth::getToken()) {

	        	return response()->json([
	            'status' => true,
	            'message' => 'You have successfully logged out.'
	        ], 200);
	            
	        }

	        // Invalidate the token if found and valid
	        
	    } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
	        return response()->json([
	            'status' => false,
	            'message' => 'Invalid token. Please login again.'
	        ], 401);
	    } 
	}




	public function getAuthenticatedUser()
{
	try {

		if (! $user = JWTAuth::parseToken()->authenticate()) {
			return response()->json(['user_not_found'], 404);
		}

	} catch (Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {

		return response()->json(['token_expired'], $e->getStatusCode());

	} catch (Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {

		return response()->json(['token_invalid'], $e->getStatusCode());

	} catch (Tymon\JWTAuth\Exceptions\JWTException $e) {

		return response()->json(['token_absent'], $e->getStatusCode());

	}

	// the token is valid and we have found the user via the sub claim
	return response()->json(compact('user'));
}



public function adminDetails(Request $request) {


	$user = JWTAuth::parseToken()->toUser();
	return $user;



}

public function ChangeAdminPassword1(Request $request) {
	$validator = Validator::make($request->all(), [
		'current_password' => 'required',
		'password'  => 'required',
		'confirm_password'  => 'required|same:password',

	 ]);

	 if($validator->fails())
	 {

		 return  $this->sendError('Validation Failed',$validator->messages());

	 }
	 $user = JWTAuth::parseToken()->toUser();
	 if($user->type == '0'){
		return  $this->sendNotOk('Invalid Credintials','307');
	 }
     //  return $user->password;
	 		  $user->password = $request->password;
		  if($user->save()){
			return  $this->sendOk($user,'Password changed successfully','304');
		   }
	   // }




}

	public function ChangeAdminPassword(Request $request)
	{
	    $validator = Validator::make($request->all(), [
	        'current_password' => 'required',
	        'password' => 'required|min:6',
	        'confirm_password' => 'required|same:password',
	    ]);

	    if ($validator->fails()) {
	        return $this->sendError('Validation Failed', $validator->messages());
	    }

	    $user = JWTAuth::parseToken()->toUser();

	    if ($user->type == '0') {
	        return $this->sendNotOk('Invalid Credentials', '307');
	    }

	   

	    if (!Hash::check($request->current_password, $user->password)) {

				return $this->sendNotOk('Current password is incorrect', '309');
			}


	    $user->password = bcrypt($request->password);

	    if ($user->save()) {
	        return $this->sendOk(null, 'Password changed successfully', '304');
	    }

	    return $this->sendNotOk('Something went wrong', '500');
	}




public function posUserLogin(Request $request){

	$validator = Validator::make($request->all(), [
		'username' => 'required',
		'password'  => 'required',

	 ]);
		$username= $request->username;

	 if($validator->fails())
	 {

		 return  $this->sendError('Validation Failed',$validator->messages());

	 }
	 $user = User::where('mobileno', $username)->first();
	 if(!$user){
		return  $this->sendNotOk('Invalid Credintials','309');
	 }
	 if($user->type != '3'){
		return  $this->sendNotOk('Invalid Credintials','307');
	 }
	 if($user->status == 'inactive'){
		return  $this->sendNotOk('You can login after approving the credintials','305');
	 }

	$credentials = [
		'mobileno'=>$request->username,
		'password'=>$request->password,
	];

	//return $credentials;
	$token = null;
	try {
		if (!$token = JWTAuth::attempt($credentials)) {
			return  $this->sendNotOk('Incorrect Username or Password','302');
		}
	} catch (JWTAuthException $e) {
		return  $this->sendNotOk('Failed to create a token','303');
	}
	$currentUser = Auth::user();
	return response()->json([

		'status' => 'ok',
		'statuscode'    => '402',
		'message' => 'user logged in successfully',
		'token' => $token,
	//	'data'    => $currentUser,

]);
}


public function storeLogin(Request $request){


	// user type ==4 for store login (manager login)
	$validator = Validator::make($request->all(), [
		'mobileno' => 'required',
		'password'  => 'required',

	 ]);
		$mobileno= $request->mobileno;
	 if($validator->fails())
	 {

		 return  $this->sendError('Validation Failed',$validator->messages());

	 }
	 $user = User::select('id','mobileno','type','status')
	 ->where('mobileno', $mobileno)->where('type', 4)->first();
	 if(!$user){
		return  $this->sendNotOk('Invalid Credentials','309');
	 }
	 if($user->type != '4'){
		return  $this->sendNotOk('no permission','307');
	 }
	 if($user->status == 'inactive'){
		return  $this->sendNotOk('You can login after approving the credintials','305');
	 }

	$credentials = $request->only('mobileno', 'password');
	$credentials['type']=4;
	$token = null;
	try {
		if (!$token = JWTAuth::attempt($credentials)) {
			return  $this->sendNotOk('Incorrect Username or Password','302');
		}
	} catch (JWTAuthException $e) {
		return  $this->sendNotOk('Failed to create a token','303');
	}
	$currentUser = $user;

	if($request->get('token'))
	{

	  $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$currentUser->id);
	}

	return response()->json([

		'status' => 'ok',
		'statuscode'    => '402',
		'message' => 'user logged in successfully',
		'token' => $token,
		'data'    => $user,

  ]);
}


    /**
     * Forgot Password
     * 
     * URL: http://localhost:8003/api/store/forgotPassword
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
            'mobileno' => 'required|digits_between:9,10',
            'country_code_id'  => 'required',
            
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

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
		 ->where('type', 4)
        ->first();
         if(!$user)
         {
             return  $this->sendNotOk('Invalid user','308'); 
         }
         if($user->status=="active")
         {
            $msg = (new OtpLogController)->generateOtpNewSmsRegister($user->mobileno, $user->country_code_id,$user);
                 
            
            if($msg['status']=="success")
            {
 
                return response()->json([
                    'status' => 'ok',
                    'statuscode' => '305',
                    'user_id' => $user->id,
                    'message' => 'OTP sent successfully',
                   
                ]);
            }
            if($msg['status']=="smserror")
            {
            
             return response()->json([ 
                 'status'	=> 'notok',
                 'statuscode'=> '1004',
                 'message'	=> $msg['message'],
                 'sms_status' 		=> 'notok',
                 'user_id' => $user->id,
                // 'data' => $msg['data'],
             ]);
            }
             
         }else{
            return  $this->sendNotOk('Account Disabled','308'); 
         }

         
    
    }

    /**
     * Forgot Password Update
     * 
     * URL: http://localhost:8003/api/store/PasswordChange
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
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'otp'  => 'required',
            'password'  => 'required',
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

         $otp=$request->otp;

        $user= User::where('type',4)->find($request->user_id);
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
        $otp_exist =(new OtpLogController)->verifyOtpNewSms($user->mobileno,$user->country_code_id,$otp);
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

            $newPass = bcrypt($request->get('password'));
            $user->password = $newPass;
            $user->status="active";
            if($user->save())
            {
            // $otp_exist->expire_at = $expiryTime;
            // $otp_exist->save();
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
                'message' => 'Password Updated,user logged in successfully',
                'token' => $token,
                 'data'    => $user,
                ]);
            }              
           
          
            }
    }

    return $this->sendNotOk('Invalid OTP','304');
}



}
