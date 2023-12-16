<?php

namespace App\Console\Commands;
use App\Order;
use App\OnlinePayment;
use App\Device_token;
use App\Notification;
use App\PaymentLog;
use App\User_profile;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Razorpay\Api\Api;
use App\LoyaltyPointsLog;
use Config;
use App\CartGroup;
use App\ProductAddon;
use Illuminate\Console\Command;
class PaymentStatusChange extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'paymentstatus:change';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status of payment';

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
        $this->info("Checking razorpay payment statuses...");
        Log::info('Entered payment cron');
        //get API Configuration 
        $newDateTime = Carbon::now()->subMinute(10);
      
        $payments= OnlinePayment::where('payment_status', 'pending')->where('created_at','<=',$newDateTime)->limit(50)->get();
        //Log::info('$payments : ', [$payments]);
        //return;
        foreach( $payments as  $payment){
            Log::info('cron online order id : ', [$payment->razor_order_id]);
            $api = new Api(config('custom.razor_key'), config('custom.razor_secret'));
            $orderId=  $payment->razor_order_id;
            $data=$api->order->fetch($orderId)->payments();
        
          //  $paymentDetails = $api->payment->fetch('pay_JvBttdogh5imX5');

            if(count($data['items']) >0){
                $pay_id=$data['items'][0]['id'];
                Log::info('cron online payment id : ', [$pay_id]);

                $response = $api->payment->fetch( $pay_id);
                Log::info('cron online payment status : ', [$response['status']]);

                if ($response['status'] == "captured") {
                    
                    $payment->razor_payment_id = $response['id'];
                   // $payment->razor_signature = $input['razorpay_signature'];
                    $payment->status = $response['status'];

                    $payment->entity = $response['entity'];
                    $payment->status = $response['status'];
                    $payment->invoice_id = $response['invoice_id'];
                    $payment->international = $response['international'];
                    $payment->method = $response['method'];
                    $payment->amount = $response['amount']/100;
                    $payment->amount_refunded = $response['amount_refunded'];
                    $payment->refund_status = $response['refund_status'];
                    $payment->captured = $response['captured'];
                    $payment->description = $response['description'];
                    $payment->card_id = $response['card_id'];
                    $payment->bank = $response['bank'];
                    $payment->wallet = $response['wallet'];
                    $payment->vpa = $response['vpa'];
                    $payment->email = $response['email'];
                    $payment->contact = $response['contact'];
                    $payment->fee = $response['fee']/100;
                    $payment->tax = $response['tax']/100;
                    $payment->error_code = $response['error_code'];
                    $payment->error_description = $response['error_description'];
                    $payment->razor_created_at = $response['created_at'];
                    $payment->payment_status = "done";

                    $payment->save();


                    $order = Order::find($payment->order_id);
                    $order->payment_status_id="2";
                    $order->order_status_id=1;
                    $order->save();
                    if($order->wallet=="YES"){
                        $user_profile_wallet=User_profile::where('user_id',$order->user_id)->first();
                        $point_log_amount=$user_profile_wallet->wallet;
                        LoyaltyPointsLog::Create(
                            [
                                'user_id'           => $order->user_id,
                                'type'            => 'redeem',
                                'order_id'            => $order->id,
                                'points'  => "-".$point_log_amount,
                                'created_on'  => date("Y-m-d H:i:s")
                            ]
                        );   
                        
                        $user_profile_wallet->wallet= 0;
                        $user_profile_wallet->save();
                    }
                    $add_on_points=0;
                    
                    if(count($order->orderitems) > 0){
                    foreach($order->orderitems as $order_items_s){
                    
                        $product_add=ProductAddon::where('cake_id',$order_items_s->product_id)->get();
                        foreach($product_add as $product_p){
                            Log::info( $product_p->points);
                            $add_on_points+=$product_p->points;
                        }
                      
                    
                }
                //////
                LoyaltyPointsLog::Create(
                    [
                        'user_id'           => $order->user_id,
                        'type'            => 'purchase',
                        'order_id'            => $order->id,
                        'points'  => $add_on_points,
                        'created_on'  => date("Y-m-d H:i:s")
                    ]
                );
                $user_profile=User_profile::where('user_id',$order->user_id)->first();

               $user_profile->wallet= $user_profile->wallet+$add_on_points;
               $user_profile->save();
               ///firebase
               $this->firebase($order);
            }
        }else{
            $payment->payment_status =$response['status'] ;
            $payment->status = $response['status'];

            $payment->save();
        }

                
        }else{
            $data1= $api->order->fetch($orderId);
            Log::info('online payment without payment id status : ', [$data1['status']]);
            $payment->status = $data1['status'];
            $payment->payment_status =$data1['status'] ;
            $payment->save();
        }

        }


    }
       

   
    public function firebase($order){
              
        $imageName =  $order->orderitems->last()->image;
        //notification
        $NotTitle = 'Order Status';
        $Notmessage =  'Your Order with Order No : '. $order->order_id . ' has been  Placed';
        
        $notification = new Notification;
        $notification->title = $NotTitle;
        $notification->type = 'order';
        $notification->common_id = $order->id;
        $notification->description = $Notmessage;
        $notification->date_of_notification = $order->date_of_purchase;
        $notification->image = $imageName;
        
        $notification->status = 'unread';
        $notification->user_id = $order->user_id;
       $notificationCreate = $notification->save();
       
       Log::info("cron notification user_id",[$order->user_id]);
        $androidTokens = Device_token::where('user_id', $order->user_id)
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
                $fields['data']['order_id'] = $order->id;
                $fields['data']['user_id'] = $order->user_id;


               // dump($fields);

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


            $iosTokens = Device_token::where('user_id', $order->user_id)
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
                $iosfields['data']['order_id'] = $order->id;
                $iosfields['data']['user_id'] = $order->user_id;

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
              //   print_r($result67);
                if ($result67 === FALSE) {
                    $json['fcm'] = curl_error($chios);
                }

                //Now close the connection
                curl_close($chios);
            }


}

}
