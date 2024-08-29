<?php

namespace App\Http\Controllers\Driver;
use Hash;
use App\Admin;
use Auth;
use Illuminate\Http\Request;

use App\Http\Requests;
use Config;
use JWTAuth;
use JWTAuthException;
use App\User;
use Validator;
use App\Base;
use App\Base_Price;
use App\Cake;
use App\Customization;
use App\Device_token;
use App\ImageUpload;
use App\Notification;
use App\OnlinePayment;
use App\Order;
use App\OrderItemList;
use App\OrderItemListAddon;
use App\OrderItemListAttribute;
use App\OrderItemListAttributeValue;
use App\Order_item;
use App\Order_status;
use App\ProductAddon;
use App\ProductItem;
use App\ProductItemAttribute;
use App\ProductItemAttributeValue;
use App\PromoCode;
use App\Settings;
use App\Size;
use App\Topping;
use App\Topping_Price;
use App\User_address;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class DriverController extends ApiBaseController
{
    public function __construct()
    {
        $this->user = new User;
        $this->admin = new Admin;
    }


    public function DriverLogin(Request $request){

		$validator = Validator::make($request->all(), [
            'mobileno' => 'required',
            'password'  => 'required',

         ]);
			$mobileno= $request->mobileno;
         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

		 }
		 $user = User::where('mobileno', $mobileno)->first();
		 if(!$user){
			return  $this->sendNotOk('Invalid Credintials','309');
		 }
		 if($user->type != '5'){
			return  $this->sendNotOk('Invalid Credintials','307');
		 }
		 if($user->status == 'inactive'){
			return  $this->sendNotOk('You can login after approving the credintials','305');
		 }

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
			'message' => 'Driver logged in successfully',
			'token' => $token,
			'data'    => $currentUser,

	]);
	}



	public function logout(Request $request) {

        try {
            $token=JWTAuth::getToken();

			JWTAuth::invalidate($token);
            return response()->json(['status' => 'ok', 'message'=> "You have successfully logged out."]);
        } catch (JWTException $e) {
            // something went wrong whilst attempting to encode the token
            return response()->json(['success' => false, 'error' => 'Failed to logout, please try again.'], 500);
		}
	}


}
