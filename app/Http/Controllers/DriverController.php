<?php

namespace App\Http\Controllers;

use DB;
use Exception;
use Auth;
use Illuminate\Http\Request;
use App\Admin;
use App\Http\Requests;
use Config;
use JWTAuth;
use App\Order;
use JWTAuthException;
use App\User;
use App\Country_code;
use Validator;
use App\Order_status;
use App\Order_status_track;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\User_address;
use App\MobileNumberReset;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use App\Cake;
use File;
use Excel;
use App\OrderItemListAddon;
use App\OrderItemListAttributeValue;
use App\Settings;
use App\OrderItemListAttribute;
use App\OrderItemList;
use App\ProductItem;
use App\PaymentsDetails;
use App\Size;
use App\ProductItemAttributeValue;
use App\Customization;
use App\Base;
use App\Base_Price;
use App\Topping;
use App\Topping_Price;
use App\Order_item;
use App\PromoCode;
use App\Notification;
use App\ImageUpload;
use App\Device_token;
use App\ProductAddon;
use App\ProductItemAttribute;
use App\DriverProfile;

class DriverController extends ApiBaseController
{
    public function driverLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:10,11',
            'password'  => 'required',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        Config::set('jwt.user', 'App\User');
		Config::set('auth.providers.users.model', \App\User::class);
        // $credentials = $request->only('mobileno', 'password');

        $firstNumber = substr($request->mobileno, 0, 1);
        if($firstNumber== "0"){
            $mobileno =  ltrim($request->mobileno, $request->mobileno[0]);
        }else{

            $mobileno=$request->mobileno;
        }

        $credentials = [
            'mobileno' => $mobileno,
            'password' => $request->password,
        ];

        $mobileno= $request->mobileno;
        if($validator->fails())
        {

            return  $this->sendError('Validation Failed',$validator->messages());

        }
        $user = User::where('mobileno', $mobileno)->where('type', 5)->first();
        if(!$user){
           return  $this->sendNotOk('Invalid Credintials','309');
        }
        if($user->type != '5'){
            return  $this->sendNotOk('No permission','304');
        }

        
        if($user->status == 'inactive'){
           return  $this->sendNotOk('You can login after approving the credintials','305');
        }

       $credentials = $request->only('mobileno', 'password');
       $credentials['type']=5;

    
       $token = null;
       try {
           if (!$token = JWTAuth::attempt($credentials)) {
               return  $this->sendNotOk('Incorrect Username or Password','302');
           }
       } catch (JWTAuthException $e) {
           return  $this->sendNotOk('Failed to create a token','303');
       }
       $currentUser = $user;
//////////////////////////////
       if($currentUser->status=="unverified"){
                 
       return  $this->sendOk($currentUser,'Mobile number is not verified','304');  
       }
        if($token)
        {
            $currentUser = $user;
            if($request->get('token'))
            {

              $result = (new DeviceTokenController)->getDeviceToken($request->get('token'),$currentUser->id);
            }
            $user = User::select('id','mobileno','country_code_id','status')->find($currentUser->id);
            return response()->json([
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'user logged in successfully',
                'token' => $token,
                'data'    => $user,
            ]);
        }
    }

    public function driverAssignedOrders()
    {
        $user = JWTAuth::parseToken()->toUser();
        $data = Order::with('orderitems:id,item_name,image,qty,price,order_id,description,code,product_id','orderstatus')
                    ->where([
                        ['assigned_to',$user->id],
                        ['order_status_id', 4]
                    ])->paginate(20);

        if(!$data->isEmpty())
        {
            return  $this->sendOk($data,'placed orders fetched successfully','200');
        }
        return  $this->sendNotOk('Nothing assigned','201');
    }

    public function driverPastOrders()
    {
        $user = JWTAuth::parseToken()->toUser();
        $data = Order::with('orderitems:id,item_name,image,qty,price,order_id,description,code,product_id','orderstatus')
                ->where('assigned_to',$user->id)
                ->whereIn('order_status_id', [5,6,7])
                ->paginate(20);

        if(!$data->isEmpty())
        {
            return  $this->sendOk($data,'placed orders fetched successfully','200');
        }
        return  $this->sendNotOk('Nothing in list','201');
    }

    public function driverStatusesList()
    {
        $satuses = Order_status::select('id','title')->whereIn('id',[5,6])->get();
        if(!$satuses->isEmpty())
        {
            return  $this->sendOk($satuses,'fetched successfully','200');
        }
        return  $this->sendNotOk('Nothing to fetch','201');
    }

    public function driverViewsOrder($id)
    {
        // $orders =  Order::with('orderstatus:id,title',
        //             'orderitems:id,item_name,image,qty,price,order_id,customized,description,code','orderitems.options',
        //             'user:id,mobileno,type,status,country_code_id','user.userprofile:id,name,email,dob,loyality_card,user_id')
        //             ->select("id","user_id","order_status_id", "total_price","payment_option","date_of_purchase",
        //             "name","address","mobile","invoice","order_id","discount_code","discount_price","delivery_charge",
        //             "address_type","is_favorite","remarks","flat_name","landmark","address_other_details",
        //             "area_code","area_name","payment_status_id","actual_total","building","street","transaction_type",
        //             "outlet_code","pick_up_time","source","takeaway_status","assigned_to","latlng")
        //             ->find($id);

        $orders =  Order::with('orderstatus:id,title',
                    'orderitems:id,item_name,image,qty,price,order_id,customized,description,code','orderitems.options',
                    'orderitems.order_item_addon_relation:id,order_item_id,title,qty,price,code',
                    'user:id,mobileno,type,status,country_code_id','user.userprofile:id,name,email,dob,loyality_card,user_id')
                    ->select("id","user_id","order_status_id", "total_price","payment_option","date_of_purchase",
                    "name","address","mobile","invoice","order_id","discount_code","discount_price","delivery_charge",
                    "address_type","is_favorite","remarks","flat_name","landmark","address_other_details",
                    "area_code","area_name","payment_status_id","actual_total","building","street","transaction_type",
                    "pick_up_time","source","takeaway_status","assigned_to","latlng",'schedule_date','schedule_from','schedule_to')
                    ->find($id);

        if (!$orders) {
            return  $this->sendNotOk('There is no such orders', '303');
        }
        return  $this->sendOk($orders, 'Order Fetched Successfully', '302');
    }

    public function driverOrderStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }
        $order = Order::with('orderitems')->find($id);

        if (!$order) {
            return  $this->sendNotOk('Invalid ID', '304');
        }
        $image1 =  $order->orderitems->last()->image;
        $order_status = Order_status::find($request->status);
        $order->orderstatus()->associate($order_status);
        $saved = $order->save();

        //notification
        $user = JWTAuth::parseToken()->toUser();

        $update_status_arr = [
            'status'=>0,
        ];
        $update_status = Order_status_track::where('order_id', $id)->update($update_status_arr);

        $track = new Order_status_track;
        $track->order_id = $id;
        $track->order_status_id = $request->status;
        $track->updated_user_id = $user->id;
        $save_track = $track->save();

        if ($saved) {
            $NotTitle = 'Order Status';

            if ($order_status->title === "Intransit") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' is in transit and will arrive shortly.';
            } else if ($order_status->title === "Placed") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has been placed successfully.';
            } else if ($order_status->title === "Confirmed") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has been Confirmed.';
            } else if ($order_status->title === "Packed") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has packed and will arrive shortly..';
            } else if ($order_status->title === "Delivered") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
            } else if ($order_status->title === "Delivered") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
            } else if ($order_status->title === "Cancelled") {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' has been cancelled..';
            } else {
                $Notmessage =  'Your Order with Order No : ' . $order->order_id . ' is ' . $order_status->title;
            }

            $notification = new Notification;
            $notification->title = $NotTitle;
            $to = Carbon::now();
            $today =  $to->toDateString();
            $notification->date_of_notification = $today;
            $notification->type = 'order';
            $notification->common_id = $order->id;
            $notification->description = $Notmessage;
            $notification->image = $image1;
            $notification->status = 'unread';
            $notificationCreate = $user->notifications()->save($notification);


            $androidTokens = Device_token::where('user_id', $order->user_id)
                ->where('device', 'android')
                ->first();


            if ($androidTokens) {
                $fields['registration_ids'][] = $androidTokens->token;

                $fields['data']['title'] = $NotTitle;
                $fields['data']['message'] = $Notmessage;
                // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                $fields['data']['type'] = 'order';
                $fields['data']['id'] = $notificationCreate->id;
                $fields['data']['order_id'] = $order->id;
                $fields['data']['user_id'] = $order->user_id;


                // dd($fields);

                $url = 'https://fcm.googleapis.com/fcm/send';

                //building headers for the request
                $headers = array(
                    'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
                    'Content-Type:  application/json'
                );

                //Initializing curl to open a connection
                $ch = curl_init();

                //Setting the curl url
                curl_setopt($ch, CURLOPT_URL, $url);

                //setting the method as post
                curl_setopt($ch, CURLOPT_POST, true);

                //adding headers
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                //disabling ssl support
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                //adding the fields in json format
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

                //finally executing the curl request
                $result6 = curl_exec($ch);

                // print_r($result6);

                if ($result6 === FALSE) {
                    $json['fcm'] = curl_error($ch);
                }

                //Now close the connection
                curl_close($ch);
            }


            $iosTokens = Device_token::where('user_id', $order->user_id)
                ->where('device', 'ios')
                ->first();

            if ($iosTokens) {
                $iosfields['registration_ids'][] = $iosTokens->token;

                $iosfields['notification']['body'] =   $Notmessage;
                $iosfields['notification']['title'] = $NotTitle;

                $iosfields['data']['title'] = $NotTitle;
                $iosfields['data']['message'] = $Notmessage;
                $iosfields['data']['type'] = 'order';
                $iosfields['data']['id'] = $notificationCreate->id;
                $iosfields['data']['order_id'] = $order->id;
                $iosfields['data']['user_id'] = $order->user_id;

                $urlios = 'https://fcm.googleapis.com/fcm/send';

                //for android

                //building headers for the request
                $headersios = array(
                    'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
                    'Content-Type:  application/json'
                );

                //Initializing curl to open a connection
                $chios = curl_init();

                //Setting the curl url
                curl_setopt($chios, CURLOPT_URL, $urlios);

                //setting the method as post
                curl_setopt($chios, CURLOPT_POST, true);

                //adding headers
                curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
                curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

                //disabling ssl support
                curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

                //adding the fields in json format
                curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

                //finally executing the curl request
                $result67 = curl_exec($chios);

                if ($result67 === FALSE) {
                    $json['fcm'] = curl_error($chios);
                }

                //Now close the connection
                curl_close($chios);
            }

            return  $this->sendOk($order, 'Order status Updated Successfully', '309');
        }

        return  $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    public function addDriver(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'mobileno' => 'required|digits_between:10,11',
            'password'  => 'required',
		    'confirm_password'  => 'required|same:password',
            'image'=> 'required',
            'temperature'=> 'nullable',
            'vaccinated'=> 'nullable'

        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        //checking number already exists for drivers
        $mobile_exists = User::where([['mobileno',$request->mobileno],['type',5]])->count();
        if($mobile_exists > 0)
        {
            return  $this->sendNotOk('Mobile number is already taken', '203');
        }

        DB::beginTransaction();
        try{
            //creating new Driver
            $driver = new User;
            $driver->country_code_id = $request->country_code_id;
            $driver->mobileno = $request->mobileno;
            $driver->password = bcrypt($request->confirm_password);
            $driver->status = 'active';
            $driver->type = 5;
            $driver->save();

            //creating driver profile
            $profile = new DriverProfile;
            $profile->driver_id = $driver->id;
            $profile->name = $request->name;
            $profile->photo = $request->image;
            $profile->temperature = $request->temperature;
            $profile->vaccinated = $request->vaccinated;//yes or no
            $profile->extension_no = $request->extension_no;
            $profile->save();

            DB::commit();
            return  $this->sendResponse('Added successfully', '200');
        }
        catch(Exception $e)
        {
            DB::rollback();
            return  $this->sendNotOk('Driver add failed', '201');
        }
    }

    public function viewDriverByID($id)
    {
        $driver = User::with('countrycode:id,country_code','driverProfile')->where('type',5)->find($id);
        if($driver)
        {
            return  $this->sendOk($driver,'fetched successfully', '200');
        }
        return  $this->sendNotOk('Driver not found', '202');
    }

    public function driverDestory($id)
    {
        $driver = User::where('type',5)->find($id);
        $profile = DriverProfile::where('driver_id',$id)->first();
        if($driver->delete() && $profile->delete())
        {
            return  $this->sendResponse('Deleted successfully', '200');
        }
        return  $this->sendNotOk('Driver not found', '202');
    }

    public function driverStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status'        => 'in:active,inactive',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $driver = User::where('type',5)->find($id);
         if(!$driver){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $driver->status = $request->status;

        if ($driver->save()) {
            return  $this->sendOk($driver,'status Updated Successfully','309');
        }
       return  $this->sendNotOk('We Cannot Process Your Request','308');
    }

    public function managerDriversLists(Request $request, User $driver)
    {
        $driver = $driver->newQuery();
        if(isset($request->name))
        {
            $driver->whereHas('driverProfile', function ($query) use ($request) {
                $query->where('driver_profiles.name', 'like', $request->name . '%');
            });
        }

        $drivers = $driver->with('countrycode:id,country_code','driverProfile')->where('type',5)
                    // ->select('id','mobileno','type','country_code_id','created_at','atus')
                    ->paginate(15);

        if(!$drivers->isEmpty())
        {
            return  $this->sendOk($drivers,'fetched successfully', '200');
        }
        return  $this->sendNotOk('No drivers found', '202');
    }

    public function driverShow($id)
    {
        $driver=User::join('driver_profiles','driver_profiles.driver_id','users.id')
        ->select('users.id','users.mobileno','driver_profiles.driver_id','driver_profiles.name','driver_profiles.photo','driver_profiles.temperature','driver_profiles.vaccinated','driver_profiles.extension_no')
        ->where('users.id',$id)
        ->first();
        return  $this->sendOk($driver,'fetched successfully', '200');

    }
    public function updateDriver(Request $request,$id)
    {
        $driver=User::find($id);

        if($driver)
        {
            $driver=User::where('id',$id)->Update(['mobileno'=>$request->mobileno]);
            $profile=DriverProfile::where('driver_id',$id)->Update(
                [
                    'name'=>$request->name,
                    'photo'=>$request->image,
                    'temperature'=>$request->temperature,
                    'vaccinated'=>$request->vaccinated,
                    'extension_no'=>$request->extension_no,
                ]);
            return  $this->sendOk($profile,'Updated successfully', '200');
        }
    }

        /**
     * Forgot Password
     * 
     * URL: http://localhost:8003/api/driver/forgotPassword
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
		 ->where('type', 5)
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
     * URL: http://localhost:8003/api/driver/PasswordChange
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

        $user= User::where('type',5)->find($request->user_id);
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
