<?php


namespace App\Helpers;

use App\OnlinePayment;
use App\Order;
use App\StripePaymentLog;
use Razorpay\Api\Api;
use Session;
use Stripe;
use Config;
use Illuminate\Support\Facades\Log;
use App\ServiceBooking;
use App\User;

class StripePayment
{
    public function stripe($id)
    {
        $order = Order::find($id);

        if (!$order) {
            abort(404, 'Page Not Found');
        }

        if ($order->paymentStatus->title == "Success" || $order->paymentStatus->title == "Cash on Delivery" ) {
            abort(404, 'Page Not Found');
        }

        $api = new Api(Config::get('custom.razor_key'),Config::get('custom.razor_secret'));

        $fullAmountBefore = $order->total_price;
        $fullAmount = $order->total_price * 100;

        if ($order->payment_details->isNotEmpty()) {
            $lastAttempt = $order->payment_details->last();
            if ($lastAttempt->payment_status == "pending") {
                $payment = OnlinePayment::find($lastAttempt->id);
            } else {
                $payment = new OnlinePayment;
                $payment->order_id = $order->id;
                $payment->razor_order_id = "order_id";
                $payment->amount =   $fullAmountBefore;
                $payment->payment_status = "pending";

                $payment->currency = "INR";
                $payment->save();
            }
        } else {
            $payment = new OnlinePayment;
            $payment->order_id = $order->id;
            $payment->razor_order_id = "order_id";
            $payment->amount =   $fullAmountBefore;
            $payment->payment_status = "pending";

            $payment->currency = "INR";
            $payment->save();
        }

        $RazorOrder  = $api->order->create(array('receipt' => $payment->id, 'amount' => $fullAmount, 'currency' => $payment->currency)); // Creates order
        $payment->razor_order_id = $RazorOrder['id'];
        $payment->save();

        return $payment;
    }

    public static function stripeIntent($order_id,$user1,$addess_id)
    {
        $order=Order::find($order_id);
        $total_price=$order->total_price*100;
        $api_key=Config::get('stripe.api_keys.secret_key');
        $default_address = $user1->user_address->find($addess_id);
        $name = ($user1->userprofile)?$user1->userprofile->name:"name";
        $email = ($user1->userprofile)?$user1->userprofile->email:"";
        if($default_address){
            $city=$default_address->city;
            $country=($user1->countrycode)?$user1->countrycode->country_name:'India';
            $address=$default_address->address_line_1;
            $zipCode=$default_address->pin;
            $state="";
        }else{

            $city="default";
            $country=($user1->countrycode)?$user1->countrycode->country_name:'India';
            $address="address_line_1";
            $zipCode="pin";
            $state="";
        }

        try {

           $stripe =   \Stripe\Stripe::setApiKey(  $api_key);        
           $customer = \Stripe\Customer::create(array( 
            'description' => 'Buy product online',        
            'name' => $name,
            'email' => $email,
            "address" => ["city" => $city, "country" => $country, "line1" => $address, "line2" => "", "postal_code" => $zipCode, "state" => $state],
   
    ));
          $intent = \Stripe\PaymentIntent::create([
            'currency' => $user1->countrycode->currency,
            'amount' =>(int) $total_price,   
            'customer' => $customer->id, 
            'description'=>"Buy product online",      
            'metadata' => [
              'order_id' => $order_id,

            ],
          ]);    
          $bill_log=new StripePaymentLog();
          $bill_log->order_id = $order_id;
          $bill_log->reference_id = $intent->id;
          $bill_log->payment_gateway =  'stripe';
          $bill_log->payment_status =  'PROCESSING';

          $bill_log->save();
          return response()->json([
            'status' => 'ok',
            'statuscode'    => '1001',
            'message' => 'data fetched successfully',
            'data'    =>  ['client_secret' => $intent->client_secret,'order_id'=>$order_id],
     ]);
          
    }   catch (\Exception $e){
        //Log::debug($e->getMessage());
        return response()->json([
            'status' => 'notok',
            'statuscode'    => '1002',
            'message' => $e->getMessage(),
         
     ]);

   
    }
}

public static function stripeIntentBooking($service_booking_id,$uid)
    {
        $booking=ServiceBooking::find($service_booking_id);
        $user1= User::with(['userprofile', 'user_address', 'countrycode'])->where('id', $uid)->first();
        $total_price=$booking->price*100;
        $api_key=Config::get('stripe.api_keys.secret_key');
        $currency=Config::get('stripe.api_keys.currency');
        $default_address = $user1->user_address->where('user_id', $user1->id)->first();
        $name = ($user1->userprofile)?$user1->userprofile->name:"name";
        $email = ($user1->userprofile)?$user1->userprofile->email:"";
        if($default_address){
            $city=$default_address->city ? $default_address->city : 'default';
            $country=($user1->countrycode)?$user1->countrycode->country_name:'India';
            $address=$default_address->flat_name . ', ' . $default_address->building . ', ' . $default_address->street;
            $zipCode=$default_address->pin;
            $state="";
        }else{

            $city="default";
            $country=($user1->countrycode)?$user1->countrycode->country_name:'India';
            $address="address_line_1";
            $zipCode="pin";
            $state="";
        }

        try {

           $stripe =   \Stripe\Stripe::setApiKey(  $api_key);        
           $customer = \Stripe\Customer::create(array( 
            'description' => 'Buy product online',        
            'name' => $name,
            'email' => $email,
            "address" => ["city" => $city, "country" => $country, "line1" => $address, "line2" => "", "postal_code" => $zipCode, "state" => $state],
   
    ));
          $intent = \Stripe\PaymentIntent::create([
            'currency' => $user1->countrycode->currency,
            'amount' =>(int) $total_price,   
            'customer' => $customer->id, 
            'description'=>"Book doctor online",      
            'metadata' => [
                'order_id' => $service_booking_id,
                'type' => 'booking'
            ],
          ]);    
          $bill_log=new StripePaymentLog();
          $bill_log->order_id = $service_booking_id;
          $bill_log->type = 'booking';
          $bill_log->reference_id = $intent->id;
          $bill_log->payment_gateway =  'stripe';
          $bill_log->payment_status =  'PROCESSING';

          $bill_log->save();
          return response()->json([
            'status' => 'ok',
            'statuscode'    => '1001',
            'message' => 'data fetched successfully',
            'data'    =>  ['client_secret' => $intent->client_secret,'service_booking_id'=>$service_booking_id],
     ]);
          
    }   catch (\Exception $e){
        //Log::debug($e->getMessage());
        return response()->json([
            'status' => 'notok',
            'statuscode'    => '1002',
            'message' => $e->getMessage(),
         
     ]);

   
    }
}



public function stripeWebhoo1k()
     {
    //Input items of form
    $input = Input::all();
    Log::info('input : ', [$input]);
    //get API Configuration 
    if(!isset($input['razorpay_order_id'])) {
        Log::info('payment failed after redirect : ', [$input]);
        return redirect()->route('PaymentFailed');
    }
    $payment = OnlinePayment::where('razor_order_id', $input['razorpay_order_id'])->first();
    Log::info('online payment db table data : ', [$payment]);
    $api = new Api(config('custom.razor_key'), config('custom.razor_secret'));

   Log::info('RP keys : ', [$api]);

    $error = "Payment Failed";
   
    if (empty($input['razorpay_payment_id']) === false) {
        $success = true;

        try {
            // Please note that the razorpay order ID must
            // come from a trusted source (session here, but
            // could be database or something else)

            $attributes = array(
                'razorpay_order_id' => $payment->razor_order_id,
                'razorpay_payment_id' => $input['razorpay_payment_id'],
                'razorpay_signature' => $input['razorpay_signature']
            );
            Log::info('attributes : ', [$attributes]);

            $api->utility->verifyPaymentSignature($attributes);
        } catch (SignatureVerificationError $e) {
            $success = false;
            $error = 'Razorpay Error : ' . $e->getMessage();
            Log::info('payment failed after signature verification : ', [$error]);
            return redirect()->route('PaymentFailed');
        }

        if ($success == true) {
            $paymentDetails = $api->payment->fetch($input['razorpay_payment_id']);
            Log::info('payment details : ', [print_r($paymentDetails, true)]);
            Log::info('payment details amount : ', [$paymentDetails['amount']]);

            if (count($input)  && !empty($input['razorpay_payment_id'])) {
                try {
                    Log::info('initiating capture : ');
                    // $response = $api->payment->fetch($input['razorpay_payment_id'])->capture(array('amount' => $paymentDetails['amount']));
                    $response = $api->payment->fetch($input['razorpay_payment_id']);
                    Log::info('initiating capture : ', [$response]);
                    
                } catch (\Exception $e) {
                    
                   Log::info('payment failed after capture : ', [$e->getMessage()]);
                   return redirect()->route('PaymentFailed');
                }
             //   dump($response);
                if ($response['status'] == "captured") {
                    $payment->razor_payment_id = $response['id'];
                    $payment->razor_signature = $input['razorpay_signature'];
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
            }
                 ///////////
                    $product=Cart::where('user_id',$order->user_id)->where('deleted_at',null)->get();
                    if(!$product->isEmpty())
                    {
                        Cart::where('user_id',$order->user_id)->delete();
                    }

                    if ( $order->save()) {
                        $imageName =  $order->orderitems->last()->image;
                        $fullMobNo = +918606478885;
                        $mesg = "New order  ".$order->order_id ." is placed";
                        $result = (new CommonController)->sendOrderSMS($fullMobNo, $mesg);

                        $result1 = (new CommonController)->sendOrderSMS(+919744536000, $mesg);
                        $result2 = (new CommonController)->sendOrderSMS(+919744537000, $mesg);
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
        






                        return redirect()->route('PaymentCompleted');
    
                    }


                   // return redirect()->route('PaymentCompleted');
                }
               
            }
        }else{
            $order->payment_status_id = 4;
            $order->save();
            
            return redirect()->route('PaymentCancelled');
        }
       



        // \Session::put('success', 'Payment successful, your order will be despatched in the next 48 hours.');
        // return redirect()->back();



    }else{
        $order->payment_status_id = 4;
        $order->save();
        Log::info('payment cancelled');
        return redirect()->route('PaymentCancelled');
    }

  
}

}