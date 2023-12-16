<?php

namespace App\Console\Commands;
use App\Order;
use App\Notification;
use App\Device_token;
use Carbon\Carbon;
use Illuminate\Console\Command;

class OrderStatusChange extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orderstatus:change';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status of order';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
       


            $placedOrders = Order::with('orderstatus','orderitems')
            ->where('order_status_id',1)
            ->where('created_at','<', Carbon::now()->subMinutes(15)->toDateTimeString())
            ->get(); 
            if($placedOrders->isNotEmpty()){
              foreach($placedOrders as $placedOrder){
                  $NotTitle = 'Order Status';
                  $Notmessage =  'Your Order with Order No : '. $placedOrder->order_id . ' is in transit and will arrive shortly.';
             
            
  
            
                  $image1 =  $placedOrder->orderitems->last()->image;
              $notification = new Notification;
              $notification->title = $NotTitle;
              $to = Carbon::now();
              $today =  $to->toDateString(); 
              $notification->date_of_notification = $today;
              $notification->type = 'order';
              $notification->common_id = $placedOrder->id;
              $notification->description = $Notmessage;
              $notification->image = $image1;
              $notification->status = 'unread';
              $notification->user_id = $placedOrder->user_id;
             $notificationCreate = $notification->save();
  
             
             
  
              $androidTokens = Device_token::where('user_id', $placedOrder->user_id)
              ->where('device','android')
              ->first();
             
  
                  if($androidTokens)
                  {
                      $fields['registration_ids'][] = $androidTokens->token;
  
                      $fields['data']['title'] = $NotTitle;
                      $fields['data']['message'] = $Notmessage;
                      // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                      $fields['data']['type'] = 'order';
                      $fields['data']['id'] = $notification->id;
                      $fields['data']['order_id'] = $placedOrder->id;
                      $fields['data']['user_id'] = $placedOrder->user_id;
  
  
                      // dd($fields);
  
                      $url = 'https://fcm.googleapis.com/fcm/send';
               
                      //building headers for the request
                      $headers = array(
                          'Authorization: key ='. config('constants.ChickingAndroid.apiKey'),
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
  
  
                  $iosTokens = Device_token::where('user_id', $placedOrder->user_id)
                   ->where('device','ios')
                  ->first();
  
                  if($iosTokens)
                  {
                      $iosfields['registration_ids'][] = $iosTokens->token;
  
                     
  
                      $iosfields['notification']['body'] =   $Notmessage;
                      $iosfields['notification']['title'] = $NotTitle;
  
                      $iosfields['data']['title'] = $NotTitle;
                      $iosfields['data']['message'] = $Notmessage;
                      $iosfields['data']['type'] = 'order';
                      $iosfields['data']['id'] = $notification->id;
                      $iosfields['data']['order_id'] = $placedOrder->id;
                      $iosfields['data']['user_id'] = $placedOrder->user_id;
  
                      $urlios = 'https://fcm.googleapis.com/fcm/send';
                  
                      //for android
  
                      //building headers for the request
                      $headersios = array(
                          'Authorization: key ='. config('constants.ChickingIOS.apiKey'),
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
  
              }
            }

            $orders = Order::with(['orderstatus' => function ($query) {
                $query->where('title','Placed'); 
                }])
            // ->whereBetween('created_at',[ Carbon::now()->subMinutes(17)->toDateTimeString(), Carbon::now()->subMinutes(13)->toDateTimeString()])
            ->where('created_at','<', Carbon::now()->subMinutes(15)->toDateTimeString())
            ->where('order_status_id','1')
             
                ->update(['order_status_id' => 4]); 



    

          


          $transitOrders = Order::with('orderstatus','orderitems')
            ->where('order_status_id',4)
            ->where('created_at','<', Carbon::now()->subMinutes(90)->toDateTimeString())
            ->get(); 
            if($transitOrders->isNotEmpty()){
              foreach($transitOrders as $transitOrder){
                  $NotTitle = 'Order Status';
                
                  $Notmessage =  'Your Order with Order No : '. $transitOrder->order_id . ' has been delivered successfully..';
            
  
                  $image2 =  $transitOrder->orderitems->last()->image;
              
              $notification = new Notification;
              $notification->title = $NotTitle;
              $to = Carbon::now();
              $today =  $to->toDateString(); 
              $notification->date_of_notification = $today;
              $notification->type = 'order';
              $notification->common_id = $transitOrder->id;
              $notification->description = $Notmessage;
              $notification->image = $image2;
              $notification->status = 'unread';
              $notification->user_id = $transitOrder->user_id;
             $notificationCreate = $notification->save();
  
             
             
  
              $androidTokens = Device_token::where('user_id', $transitOrder->user_id)
              ->where('device','android')
              ->first();
             
  
                  if($androidTokens)
                  {
                      $fields['registration_ids'][] = $androidTokens->token;
  
                      $fields['data']['title'] = $NotTitle;
                      $fields['data']['message'] = $Notmessage;
                      // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                      $fields['data']['type'] = 'order';
                      $fields['data']['id'] = $notification->id;
                      $fields['data']['order_id'] = $transitOrder->id;
                      $fields['data']['user_id'] = $transitOrder->user_id;
  
  
                      // dd($fields);
  
                      $url = 'https://fcm.googleapis.com/fcm/send';
               
                      //building headers for the request
                      $headers = array(
                          'Authorization: key ='. config('constants.ChickingAndroid.apiKey'),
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
  
  
                  $iosTokens = Device_token::where('user_id', $transitOrder->user_id)
                   ->where('device','ios')
                  ->first();
  
                  if($iosTokens)
                  {
                      $iosfields['registration_ids'][] = $iosTokens->token;
  
                     
  
                      $iosfields['notification']['body'] =   $Notmessage;
                      $iosfields['notification']['title'] = $NotTitle;
  
                      $iosfields['data']['title'] = $NotTitle;
                      $iosfields['data']['message'] = $Notmessage;
                      $iosfields['data']['type'] = 'order';
                      $iosfields['data']['id'] = $notification->id;
                      $iosfields['data']['order_id'] = $transitOrder->id;
                      $iosfields['data']['user_id'] = $transitOrder->user_id;
  
                      $urlios = 'https://fcm.googleapis.com/fcm/send';
                  
                      //for android
  
                      //building headers for the request
                      $headersios = array(
                          'Authorization: key ='. config('constants.ChickingIOS.apiKey'),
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
  
              }
            }

            $orders1 = Order::with(['orderstatus' => function ($query) {
                $query->where('title','Intransit'); 
                }])
            // ->whereBetween('created_at',[ Carbon::now()->subMinutes(17)->toDateTimeString(), Carbon::now()->subMinutes(13)->toDateTimeString()])
            ->where('created_at','<', Carbon::now()->subMinutes(90)->toDateTimeString())
            ->where('order_status_id','4')
             
                ->update(['order_status_id' => 5]); 
          //  return "ok";
    }
}
