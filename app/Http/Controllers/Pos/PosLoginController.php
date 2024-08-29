<?php


namespace App\Http\Controllers\Pos;

use DB;
use Auth;
use Illuminate\Http\Request;
use App\Admin;
use App\Http\Requests;
use Config;
use JWTAuth;
use Hash; 
use JWTAuthException;
use App\User;
use Validator;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Support\Facades\Log;

class PosLoginController extends ApiBaseController
{
    


    public function __construct()
    {
        $this->user = new User;
    }




    public function posLogin(Request $request){
       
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
		 if($user->type != '3' ){
            return  $this->sendNotOk('Permission denied','304');  
        }
		 if($user->status == 'inactive'){
			return  $this->sendNotOk('You can login after approving the credintials','305');
		 }
	//	$request->mobileno=$username;
        $request->merge(["mobileno"=>$username]);

       // dd( $request);
		$credentials = $request->only('mobileno', 'password');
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
			'data'    => $currentUser,
	   
	]);
         
        
		
    }

}


