<?php

namespace App\Http\Controllers\Driver;
use Hash;
use App\Admin;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests;
use Config;
use JWTAuth;
use JWTAuthException;
use App\User;
use Validator;
use App\Order;
use App\DriverProfile;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class CallApiController  extends ApiBaseController
{
    

    public function callCustomer(Request $request){

		$validator = Validator::make($request->all(), [
            'order_id' => 'required',

         ]);
         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

		 }
		 $order = Order::find($request->order_id);
		 if(!$order){
			return  $this->sendNotOk('order id not found','309');
		 }

		 $user_data=User::find($order->user_id);
		 if(!$user_data){
			return  $this->sendNotOk('customer not found','307');
		 }
		 try {
		 $customer_number=$user_data->mobileno;
		 $driver_data=User::find($order->assigned_to);
		 if(!$driver_data){
			return  $this->sendNotOk('driver not found','307');
		 }
		 $driver_number=$driver_data->mobileno;
		 $driver_profile=DriverProfile::where('driver_id',$order->assigned_to)->first();
		 $extension_no=$driver_profile->extension_no;
		 if($driver_number==$customer_number){
			return  $this->sendNotOk("source and destination numbers are same",'303');

		 }
		 $this->voxCustomerApiCall($driver_number,$extension_no,$customer_number);
		
		return response()->json([

			'status' => 'ok',
			'statuscode'    => '402',
			'message' => 'call initiated successfully'

	]);
	} catch (JWTAuthException $e) {
	     	Log::error('voxbay callApiError', [$e->getMessage()]);

		    return  $this->sendNotOk($e->getMessage(),'303');
		}

	}

	public function voxCustomerApiCall($driver_number,$extension_no,$customer_number){

	  $uid = env('VOX_UID');
	  $pin =env('VOX_PIN');
	  $callerid = env('VOX_CALLERID');
	  $driver_number='91'.$driver_number;
	  $customer_number='91'.$customer_number;
	  $url=env('VOX_API_URL').'?uid='.$uid.'&pin='.$pin.'&source='.$driver_number.'&destination='.$customer_number.'&ext='.$extension_no.'&callerid='.$callerid;
	  Log::info('voxbay url', [$url]);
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
	  Log::info('voxbay callApiResponse', [$data]);

	}




}
