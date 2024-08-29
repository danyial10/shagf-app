<?php

namespace App\Http\Controllers\Manager;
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
use DB;
use Carbon\Carbon;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class ManagerController extends ApiBaseController
{
    public function __construct()
    {
        $this->user = new User;
        $this->admin = new Admin;
    }


    public function ManagerLogin(Request $request){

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
		 if($user->type != '4'){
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
			'message' => 'Manager logged in successfully',
			'token' => $token,
			'data'    => $currentUser,

	]);
	}

  public function pendingOrders()
  {
      $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
          ->whereIn('order_status_id', [1])
          ->orderBy('schedule_date', 'ASC')
          // ->paginate(20)
          ->get()
          ->toArray();
      // if (!$orders) {
      //     return  $this->sendNotOk('There is no orders','309');
      // }
      return $this->sendOk($orders, 'Pending Orders fetched Successfully', '304');
  }

  public function pendingOrdersByDate(Request $request)
  {
      // return $request->all();

      $validator = Validator::make($request->all(), [
              'date' => 'required',

           ]);
       if($validator->fails())
       {
           return  $this->sendError('Validation Failed',$validator->messages());
       }

      $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
          ->whereIn('order_status_id', [1])

          ->whereDate('schedule_date', '=', $request->date)
          // ->orderBy('id', 'DESC')
          // ->paginate(20)
          ->get()
          ->toArray();
      // if (!$orders) {
      //     return  $this->sendNotOk('There is no orders','309');
      // }
      return $this->sendOk($orders, 'Pending Orders fetched Successfully', '304');
  }

  public function scheduledOrders()
  {
      $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
          ->whereIn('order_status_id', [2, 3])
          // ->orderBy('id', 'DESC')
          // ->paginate(20)
          ->get()
          ->toArray();
      // if (!$orders) {
      //     return  $this->sendNotOk('There is no orders','309');
      // }
      return $this->sendOk($orders, 'scheduled Orders fetched Successfully', '304');
  }

  public function ongoingOrders()
  {
      $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
          ->whereIn('order_status_id', [4])
          // ->orderBy('id', 'DESC')
          // ->paginate(20)
          ->get()
          ->toArray();
      // if (!$orders) {
      //     return  $this->sendNotOk('There is no orders','309');
      // }
      return $this->sendOk($orders, 'scheduled Orders fetched Successfully', '304');
  }

  public function orderDetails($id)
  {
      $user_orders = Order::with('orderstatus', 'orderitems.order_item_addon_relation'
          , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')->find($id);
      if (!$user_orders) {
          return $this->sendNotOk('There is no such orders', '303');
      }
      return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');
  }

  public function orderStatusUpdate(Request $request, $id)
  {
      $validator = Validator::make($request->all(), [
        'status' => 'required',
      ]);

      if ($validator->fails()) {
          return $this->sendError('Validation Failed', $validator->messages());
      }
      $order = Order::with('orderitems')->find($id);

      if (!$order) {
          return $this->sendNotOk('Invalid ID', '304');
      }
      $image1 = $order->orderitems->last()->image;
      $order_status = Order_status::find($request->status);
      $order->orderstatus()->associate($order_status);
      $saved = $order->save();

      //notification
      $user = JWTAuth::parseToken()->toUser();

      if ($saved) {
          $NotTitle = 'Order Status';

          if ($order_status->title === "Intransit") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' is in transit and will arrive shortly.';
          } else if ($order_status->title === "Placed") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been placed successfully.';
          } else if ($order_status->title === "Confirmed") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been Confirmed.';
          } else if ($order_status->title === "Packed") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has packed and will arrive shortly..';
          } else if ($order_status->title === "Delivered") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
          } else if ($order_status->title === "Delivered") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
          } else if ($order_status->title === "Cancelled") {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been cancelled..';
          } else {
              $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' is ' . $order_status->title;
          }

          $notification = new Notification;
          $notification->title = $NotTitle;
          $to = Carbon::now();
          $today = $to->toDateString();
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
                  'Content-Type:  application/json',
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

              if ($result6 === false) {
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

              $iosfields['notification']['body'] = $Notmessage;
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
                  'Content-Type:  application/json',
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

              if ($result67 === false) {
                  $json['fcm'] = curl_error($chios);
              }

              //Now close the connection
              curl_close($chios);
          }

          return $this->sendOk($order, 'Order status Updated Successfully', '309');
      }

      return $this->sendNotOk('We Cannot Process Your Request', '308');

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
