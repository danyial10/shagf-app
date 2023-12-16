<?php

namespace App\Http\Controllers;

use App\Helpers\FCM;

use JWTAuth;
use JWTAuthException;
use App\Notification;
use App\Cake;
use Carbon\Carbon;
use App\Order;
use App\User;
use App\Branch;
use App\StoreUser;
use Validator;
use App\Device_token;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class NotificationController extends ApiBaseController
{
    /**
     *  *
        *  http://localhost:8003/api/NotificationList
        * METHOD: POST
        * Notification list
        *
        *
        *
     */
    public function NotificationList()
    {
        $user = JWTAuth::parseToken()->toUser();
        if(!$user){
            return  $this->sendNotOk('Invalid ID','303');
        }
        $notifications = Notification::where('user_id', $user->id)
        ->orderBy('id', 'DESC')->get();
        return  $this->sendOk($notifications,'Notifiations Fetched Successfully','301');

    }


    /**
     *  *
        *  http://localhost:8003/api/PromotionalNotificationList
        * METHOD: POST
        *  Promotional Notification list
        *
        *
        *
     */
    public function StorePromotionalNotificationList($storeId)
    {
        $branch = Branch::query()->with('city')->findOrFail($storeId);
        $countryId = $branch->city->country_id;

        // $user = JWTAuth::parseToken()->toUser();
        // if(!$user){
        //     return  $this->sendNotOk('Invalid ID','303');
        // }
        $allnotifications = Notification::select('id','title','type','description','image','status','user_id','common_id','date_of_notification')
            ->whereIn('type',['product', 'product list'])
            ->where('country_code_id', $countryId)
            ->orderBy('id','DESC')->take(15)->get();


    //     return $allnotifications;
    //     $result =array();
    //     $notification_date = Notification::select('date_of_notification')->whereIn('type',['cake', 'cakelist'])->
    //     distinct()->
    //    orderBy('date_of_notification','DESC')->take(10)->get();

    //     foreach($notification_date as $notification_date){

    //        $result[$notification_date->date_of_notification]=$notifications->where('date_of_notification',$notification_date->date_of_notification);
    //       }
        // ->where('type', 'cake')->get();
        // ->orwhere('type', 'cakelist')
        // ->orderBy('id', 'DESC')->get();
        return  $this->sendOk($allnotifications,'Notifiations Fetched Successfully','301');

    }


    /**
     *  *
        *  http://localhost:8003/api/GeneralNotificationList
        * METHOD: POST
        * General Notification list
        *
        *
        *
     */
    public function GeneralNotificationList()
    {
        $user = JWTAuth::parseToken()->toUser();
        if(!$user){
            return  $this->sendNotOk('Invalid ID','303');
        }
        $notifications = Notification::where('user_id', $user->id)
        ->where('type', 'order')

        ->orderBy('id', 'DESC')->get();


        $result =array();
        $notification_date = Notification::select('date_of_notification')
        ->where('type','order')
        ->where('user_id',$user->id)
        ->distinct()
        ->orderBy('date_of_notification','DESC')->take(10)->get();



        $notification_date_collection = Notification::
        where('type','order')
        ->where('user_id',$user->id)
        ->distinct()
        ->orderBy('date_of_notification','DESC')->take(10)->pluck('date_of_notification');



        foreach($notification_date as $notification_date1){

           $result[$notification_date1->date_of_notification]=Notification::where('date_of_notification',$notification_date1->date_of_notification)
           ->orderBy('id','DESC')
           ->where('user_id',$user->id)
           ->where('type','order')

           ->get();
          }

          $status = [
            'status'=>'ok',
            'statuscode'=>'300',
            'message'=>'fetched successfully',
            'data' => $result,
            'dates' => $notification_date_collection,
        ];
        return response()->json($status);
      //  return  $this->sendOk($result,'Notifiations Fetched Successfully','301');

    }





    public function GeneralNotificationwithoutDate()
    {
        $user = JWTAuth::parseToken()->toUser();
        if(!$user){
            return  $this->sendNotOk('Invalid ID','303');
        }
        $notifications = Notification::select('id','title','type','description','image','status','user_id','common_id','date_of_notification')
            ->where('user_id', $user->id)
        ->where('type', 'order')

        ->orderBy('id', 'DESC')->take(10)->get();


        // $result =array();
        // $notification_date = Notification::select('date_of_notification')
        // ->where('type','order')
        // ->where('user_id',$user->id)
        // ->distinct()
        // ->orderBy('date_of_notification','DESC')->take(10)->get();



        // $notification_date_collection = Notification::
        // where('type','order')
        // ->where('user_id',$user->id)
        // ->distinct()
        // ->orderBy('date_of_notification','DESC')->take(10)->pluck('date_of_notification');



        // foreach($notification_date as $notification_date1){

        //    $result[$notification_date1->date_of_notification]=Notification::where('date_of_notification',$notification_date1->date_of_notification)
        //    ->orderBy('id','DESC')
        //    ->where('user_id',$user->id)
        //    ->where('type','order')

        //    ->get();
        //   }

          $status = [
            'status'=>'ok',
            'statuscode'=>'300',
            'message'=>'fetched successfully',
            'data' => $notifications,
           // 'dates' => $notifications,
        ];
        return response()->json($status);
      //  return  $this->sendOk($result,'Notifiations Fetched Successfully','301');

    }

    /**
     * Update notifcation status
     *
     * {
     * status:"read" / unread
     * }
     *
     * @return \Illuminate\Http\Response
     */
    public function NotificationStatusUpdate(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [

            'status' 						=> 'required',

        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $notification = Notification::findOrfail($id);
        if(!$notification){
            return  $this->sendNotOk('There is no such notifcation','304');
        }
        $notification->status=$request->status;
        $saved = $notification->save();
        if($saved){
            return  $this->sendResponse('Notifiations Updated Successfully','301');
        }


    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Notification  $notification
     * @return \Illuminate\Http\Response
     */
    public function promotionsList(Request $request)
    {
        $promotions = Notification::where('type', 'product list')
        ->where('country_code_id', $request->country_id)
        ->orderBy('id', 'DESC')
        ->get();
        if(!$promotions){
            return  $this->sendNotOk('NO promotions','303');
        }

        return  $this->sendOk($promotions,'Promotions Fetched Successfully','301');

    }

    public function cakepromotionsList(Request $request)
    {
        $promotions = Notification::where('type', 'product')
        ->where('country_code_id', $request->country_id)
        ->orderBy('id', 'DESC')
        ->get();
        if(!$promotions){
            return  $this->sendNotOk('NO promotions','303');
        }

        return  $this->sendOk($promotions,'Promotions Fetched Successfully','301');

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Notification  $notification
     * @return \Illuminate\Http\Response
     */
    public function promotionsDestroy($id)
    {
        $promotions = Notification::findOrfail($id);

        if(!$promotions){
            return  $this->sendNotOk('NO promotions','303');
        }
       $promotions->delete();
        return  $this->sendResponse('Promotions Deleted Successfully','301');
    }
     /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Notification  $notification
     * @return \Illuminate\Http\Response
     */
    public function promotionsShow($id)
    {
        $promotions = Notification::findOrfail($id);

        if(!$promotions){
            return  $this->sendNotOk('NO promotions','303');
        }

        return  $this->sendOk($promotions,'Promotions Deleted Successfully','301');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Notification  $notification
     * @return \Illuminate\Http\Response
     */
    public function promotionsStore(Request $request)
    {



        $validator = Validator::make($request->all(), [

            'title' 						=> 'required',
            'type' 						=> 'required',
            'description' 						=> 'required',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i', 'nullable'],
            'status' 						=> 'required',
            'user_id' 				    		=> 'required',
            'common_id' 						=> 'required',
            'country_code_id' => 'required|exists:country_codes,id',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $data = [];

        $data['country_code_id'] = $request->country_code_id;

        if ($request->image != "")  {
            $data['image'] = "images/promotions/$request->image";
        } else {
            $data['image'] = "";
        }
        $data['user_id'] = '0';
        $data['common_id'] = $request->common_id;

        $notificationTitle = $request->title;
        $notificationMessage = $request->description;

        $fcm = new FCM;
        $result = $fcm->sendFCM($request->type, $notificationTitle, $notificationMessage, $data);

        if($result){
            return  $this->sendOk($result,'Promotions Added Successfully','301');
        }
        return  $this->sendNotOk('Something went wrong','303');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Notification  $notification
     * @return \Illuminate\Http\Response
     */
    public function cakepromotionsShow($id)
    {
        $promotions = Notification::with('notificationCake')->find($id);

        if(!$promotions){
            return  $this->sendNotOk('NO promotions','303');
        }


        return  $this->sendOk($promotions,'Promotions fetched Successfully','301');
    }




    public function activeCakeSelectList(Request $request)
    {
        $cakes = Cake::where('status', 'active')->get();

        if($cakes->isEmpty()){
            return  $this->sendNotOk('NO cakes','303');
        }


        return  $this->sendOk($cakes,'Promotions fetched Successfully','301');
    }




    public function send()
    {

        $iosTokens = Device_token::where('device','android')
                ->pluck('token');

      // return $iosTokens;

            $iosfields['registration_ids'][] = $iosTokens;



            // $iosfields['notification']['body'] =   'test';
            // $iosfields['notification']['title'] =  'test';

            $iosfields['data']['title'] =  'test';
            $iosfields['data']['message'] =  'test';
            $iosfields['data']['type'] =  'test';
            $iosfields['data']['id'] =  'test';
            $iosfields['data']['order_id'] =  'test';
            $iosfields['data']['user_id'] =  'test';

            $urlios = 'https://fcm.googleapis.com/fcm/send';

            //for android

            //building headers for the request
            $headersios = array(
                'Authorization: key ='. config('constants.ChickingAndroid.apiKey'),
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
           return $result67;
            if ($result67 === FALSE) {
                $json['fcm'] = curl_error($chios);
            }

            //Now close the connection
            curl_close($chios);

    }

    public function sendNotificationToManager($orderId,$imageName)
    {


        $dt = Carbon::now();
        $order = Order::find($orderId);
        $activeStoreManagers = array();
        $date_of_purchase = $dt->toDateString();
        $NotTitle = 'Order Placed';
        $Notmessage = 'A new Order with Order No : ' . $order->order_id . ' has been  Placed';
        $store = Branch::find($order->store_id);
        $storeManagers =  $store->managers->pluck('user_id');
        foreach ($storeManagers as $storeManager) {
            $user = User::where('id',$storeManager)->where('status','active')->first();
            if ($user) {
                $notification = new Notification;
                $notification->title = $NotTitle;
                $notification->type = 'order to manager';
                $notification->common_id = $order->id;
                $notification->description = $Notmessage;
                $notification->date_of_notification = $date_of_purchase;
                $notification->image = $imageName;

                $notification->status = 'unread';
                $notification->user_id = $user->id;
                $notification->save();
                array_push($activeStoreManagers, $user->id);
            }




        }

        if (!empty($activeStoreManagers)) {
            $androidTokens = Device_token::whereIn('user_id', $activeStoreManagers)
            ->where('device', 'android')
            ->first();

        if ($androidTokens) {
            $fields['registration_ids'][] = $androidTokens->token;
Log::info("sendNotificationToManager", [$androidTokens->token]);
            $fields['data']['title'] = $NotTitle;
            $fields['data']['message'] = $Notmessage;
            // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
            $fields['data']['type'] = 'order';
        //    $fields['data']['id'] = $notificationCreate->id;
            $fields['data']['order_id'] = $order->id;
         //   $fields['data']['user_id'] = $user->id;

            // dump($fields);

            $url = 'https://fcm.googleapis.com/fcm/send';

            //building headers for the request
            $headers = array(
                // 'Authorization: key =' . config('constants.dharmooseManagerAndroid.apiKey'),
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

        $iosTokens = Device_token::whereIn('user_id', $activeStoreManagers)
            ->where('device', 'ios')
            ->first();



        if ($iosTokens) {
            $iosfields['registration_ids'][] = $iosTokens->token;
            Log::info("sendNotificationToManager", [$iosTokens->token]);

            $iosfields['notification']['body'] = $Notmessage;
            $iosfields['notification']['title'] = $NotTitle;

            $iosfields['data']['title'] = $NotTitle;
            $iosfields['data']['message'] = $Notmessage;
            $iosfields['data']['type'] = 'order';
          //  $iosfields['data']['id'] = $notificationCreate->id;
           $iosfields['data']['order_id'] = $order->id;
         //   $iosfields['data']['user_id'] = $user->id;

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
            //   print_r($result67);
            if ($result67 === false) {
                $json['fcm'] = curl_error($chios);
            }

            //Now close the connection
            curl_close($chios);
        }
        }

      //  return $activeStoreManagers;


       // return "ok";

    }

    public function orderStatusChangeNotification($orderId)
    {


        $order = Order::find($orderId);
        $user = User::find($order->user_id);

        $NotTitle = 'Order Status';

            if ($order->order_status_id == 4) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' is in transit and will arrive shortly.';
            } else if ($order->order_status_id == 1) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been placed successfully.';
            } else if ($order->order_status_id == 2) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been Confirmed.';
            } else if ($order->order_status_id == 3) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has packed and will arrive shortly..';
            } else if ($order->order_status_id == 5) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
            } else if ($order->order_status_id == 6) {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been cancelled..';
            }

            $image1 = $order->orderitems->last()->image;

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
                Log::info("orderStatusChangeNotification", [$androidTokens->token]);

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
                Log::info("orderStatusChangeNotification", [$iosTokens->token]);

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
    }

    public function sendNotificationToDriver($orderId,$imageName,$driver_id)
    {
        $dt = Carbon::now();
        $order = Order::find($orderId);
        $date_of_purchase = $dt->toDateString();
        $NotTitle = 'Order Assigned';
        $Notmessage = 'A new Order with Order No : ' . $order->order_id . ' has been assigned to you.';

        $user = User::find($driver_id);
        if ($user) {
            $notification = new Notification;
            $notification->title = $NotTitle;
            $notification->type = 'assigned to driver';
            $notification->common_id = $order->id;
            $notification->description = $Notmessage;
            $notification->date_of_notification = $date_of_purchase;
            $notification->image = $imageName;
            $notification->status = 'unread';
            $notification->user_id = $user->id;
            $notification->save();
            // array_push($activeStoreManagers, $user->id);
        }

        $androidTokens = Device_token::where('user_id', $user->id)
            ->where('device', 'android')
            ->first();

        if ($androidTokens)
        {
            $fields['registration_ids'][] = $androidTokens->token;
            Log::info("sendNotificationToDriver", [$androidTokens->token]);

            $fields['data']['title'] = $NotTitle;
            $fields['data']['message'] = $Notmessage;
            $fields['data']['type'] = 'order';
            $fields['data']['order_id'] = $order->id;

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

        $iosTokens = Device_token::where('user_id', $user->id)
        ->where('device', 'ios')
        ->first();

        if ($iosTokens) {
            $iosfields['registration_ids'][] = $iosTokens->token;
            Log::info("sendNotificationToDriver", [$iosTokens->token]);

            $iosfields['notification']['body'] = $Notmessage;
            $iosfields['notification']['title'] = $NotTitle;

            $iosfields['data']['title'] = $NotTitle;
            $iosfields['data']['message'] = $Notmessage;
            $iosfields['data']['type'] = 'order';
            $iosfields['data']['order_id'] = $order->id;
            $urlios = 'https://fcm.googleapis.com/fcm/send';

            //for IOS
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
            //   print_r($result67);
            if ($result67 === false) {
                $json['fcm'] = curl_error($chios);
            }

            //Now close the connection
            curl_close($chios);
        }
    }

    public function PromotionalNotificationList()
    {
        // $user = JWTAuth::parseToken()->toUser();
        // if(!$user){
        //     return  $this->sendNotOk('Invalid ID','303');
        // }
        $allnotifications = Notification::select('id','title','type','description','image','status','user_id','common_id','date_of_notification')
            ->whereIn('type',['product', 'product list'])
            ->orderBy('id','DESC')->take(15)->get();


    //     return $allnotifications;
    //     $result =array();
    //     $notification_date = Notification::select('date_of_notification')->whereIn('type',['cake', 'cakelist'])->
    //     distinct()->
    //    orderBy('date_of_notification','DESC')->take(10)->get();

    //     foreach($notification_date as $notification_date){

    //        $result[$notification_date->date_of_notification]=$notifications->where('date_of_notification',$notification_date->date_of_notification);
    //       }
        // ->where('type', 'cake')->get();
        // ->orwhere('type', 'cakelist')
        // ->orderBy('id', 'DESC')->get();
        return  $this->sendOk($allnotifications,'Notifiations Fetched Successfully','301');

    }
}
