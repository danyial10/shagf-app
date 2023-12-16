<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use Razorpay\Api\Api;
use Session;
use Redirect;
use Razorpay\Api\Errors\SignatureVerificationError;
use App\Order;
use App\OnlinePayment;
use App\Device_token;
use App\Notification;
use App\PaymentLog;
use App\User_profile;
use App\LoyaltyPointsLog;
use Config;
use Illuminate\Support\Facades\Log;
use App\CartGroup;
use App\ProductAddon;

class RazorpayController extends Controller
{
    public function payWithRazorpay()
    {
        $api = new Api(config('custom.razor_key'), config('custom.razor_secret'));
        $order  = $api->order->create(array('receipt' => '123', 'amount' => 1 * 100, 'currency' => 'INR')); // Creates order
        // dump($order);
        $orderId = $order['id']; // Get the created Order ID


        return view('pages.razor-test', compact('orderId'));
    }

    // public function createRazorpayOrder()
    // {
    //     $api = new Api(config('custom.razor_key'), config('custom.razor_secret'));
    //     $order  = $api->order->create(array('receipt' => '123', 'amount' => 1 * 100, 'currency' => 'INR')); // Creates order
    //     dump($order);
    //     $orderId = $order['id']; // Get the created Order ID


    //     return view('pages.razor-test', compact('orderId'));
    // }



    public function payment()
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
                        $product=CartGroup::where('user_id',$order->user_id)->where('deleted_at',null)->get();
                        if(!$product->isEmpty())
                        {
                            CartGroup::where('user_id',$order->user_id)->delete();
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



    public function processPayment($id)
    {

         $order = Order::find($id);
        if(!$order){
          abort(404, 'Page Not Found');
        }

        if($order->paymentStatus->title=="Success" ||$order->paymentStatus->title=="Cash on Delivery" ){
            
            abort(404, 'Page Not Found');
          }


        //  return $order->user->countrycode->country_code;


      


        $api = new Api(Config::get('custom.razor_key'),Config::get('custom.razor_secret'));


        //Amount in integer with percentage
        // $percentage = (2 / 100) * $package->booking_amount;
        // $fullAmountBefore = ($percentage+$package->booking_amount);
        // $fullAmount = ($percentage+$package->booking_amount) * 100;


         //Amount in integer without percentage
       // $percentage = (2 / 100) * $package->booking_amount;
        $fullAmountBefore = $order->total_price;
        $fullAmount = $order->total_price * 100;


      //  return $fullAmount;

     
        //  dump($package->payments->isEmpty());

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

        

        //  dump($order);
        $orderId = $RazorOrder['id'];


       

      //  return view('payment.payment');



      
        return view('payment.payment', compact('orderId', 'order', 'fullAmount', 'payment'));
    }



    public function paymentSuccess()
    {
        return view('pages.payment-success');
    }

    public function paymentFailed()
    {
        return view('pages.payment-failed');
    }


    public function cancelpayment(Request $request)
    {
        $order = Order::find($request->cancel_id);
        $order->payment_status_id = 4;
        $order->save();


        return redirect()->route('PaymentCancelled');
    }

}
