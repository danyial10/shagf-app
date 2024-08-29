<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\PaymentCryptoController as PaymentCryptoController;
use \RecursiveIteratorIterator;
use \RecursiveArrayIterator;
use App\PaymentsDetails;
use App\Notification;
use App\Device_token;
use App\Order;
use App\CartGroup;
use App\Helpers\FCM;
use Illuminate\Support\Facades\Log;

class CcavResponseHandlerController extends PaymentCryptoController
{
    public function afterPayment(Request $request){

        //local
     //  $workingKey='C917817EBFE68B6AF2E87075FD91AFE8';		//Working Key should be provided here.
 
        $workingKey=env('HDFC_KEY', '');		//Working Key should be provided here.
        $encResponse=$request->encResp;			//This is the response sent by the CCAvenue Server
        $rcvdString=PaymentCryptoController::decrypt($encResponse,$workingKey);		//Crypto Decryption used as per the specified working key.
        $order_status="";
        $decryptValues=explode('&', $rcvdString);
        $dataSize=sizeof($decryptValues);

        
        for($i = 0; $i < $dataSize; $i++) 
        {
            $information[$i]=explode('=',$decryptValues[$i]);
            $rsdata[$i][$information[$i][0]] =$information[$i][1];
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($rsdata)); 
        $resultdata = iterator_to_array($iterator,true);
        // echo "<pre>";
        // print_r($resultdata);
        // echo "</pre>";

            $payemntdetails = PaymentsDetails::create([
                'order_id' => $resultdata['order_id'],
                'tracking_id' => $resultdata['tracking_id'],
                'bank_ref_no' => $resultdata['bank_ref_no'],
                'order_status' => $resultdata['order_status'],
                'failure_message' =>$resultdata['failure_message'], 
                'payment_mode' => $resultdata['payment_mode'],
                'card_name' => $resultdata['card_name'],
                'status_code' => $resultdata['status_code'],
                'status_message' => $resultdata['status_message'],
                'currency' => $resultdata['currency'],
                'amount' => $resultdata['amount'],
                'billing_name' => $resultdata['billing_name'],
                'billing_address' => $resultdata['billing_address'],
                'billing_city' => $resultdata['billing_city'],
                'billing_state' => $resultdata['billing_state'],
                'billing_zip' =>  trim($resultdata['billing_zip']),
                'billing_country' => $resultdata['billing_country'],
                'billing_tel' => $resultdata['billing_tel'],
                'billing_email' => $resultdata['billing_email'],
                'delivery_name' => $resultdata['delivery_name'],
                'delivery_address' => $resultdata['delivery_address'],
                'delivery_city' => $resultdata['delivery_city'],
                'delivery_state' => $resultdata['delivery_state'],
                'delivery_zip' => $resultdata['delivery_zip'],
                'delivery_country' => $resultdata['delivery_country'],
                'delivery_tel' => $resultdata['delivery_tel'],
                'merchant_param1' => $resultdata['merchant_param1'],
                'merchant_param2' => $resultdata['merchant_param2'],
                'merchant_param3' => $resultdata['merchant_param3'],
                'merchant_param4' => $resultdata['merchant_param4'],
                'merchant_param5' => $resultdata['merchant_param5'],
                'vault' => $resultdata['vault'],
                'offer_type' => $resultdata['offer_type'],
                'offer_code' => $resultdata['offer_code'],
                'discount_value' => $resultdata['discount_value'],
                'mer_amount' => $resultdata['mer_amount'],
                'eci_value' => $resultdata['eci_value']
            ]);
            if($payemntdetails->id){

                $order = Order::find($resultdata['order_id']);
                if($order){
                        if ($resultdata['order_status']=="Success") {
                          $order->payment_status_id="2";
                          $order->order_status_id=1;
                          
                        } else if($resultdata['order_status']=="Failure"){
                            $order->payment_status_id="3";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelled');
                            }
                        }else if($resultdata['order_status']=="Aborted"){
                            $order->payment_status_id="4";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelled');
                            }
                        
                    }else if($resultdata['order_status']=="Invalid"){
                        $order->payment_status_id="5";
                        if($order->source == 'mobile-web') {
                            return redirect()->route('CCAvenueCancelledMobile');
                        } else {
                            return redirect()->route('CCAvenueCancelled');
                        }
                    }
                        else{
                            $order->payment_status_id="6";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelled');
                            }
                        }

                        $order->save();
                        
                }

                if($resultdata['order_status']=="Success"){
                    CartGroup::where('user_id', $order->user_id)->delete();
                    $xmlgenerate = (new CommonController)->xmlGenerate($resultdata['order_id']);
                    
                    if($xmlgenerate){
                        $notificationTitle = "Order Placed";
                        $notificationMessage = "Thank you for choosing Chicking! Order placed successfully.";
                        $fcm = new FCM;
                        $fcm->sendFCM('order', $notificationTitle, $notificationMessage, $order);
                        
                    }
                        
                } else {
                    if($order->source == 'mobile-web') {
                        return redirect()->route('CCAvenueCancelledMobile');
                    } else {
                        return redirect()->route('CCAvenueCancelled');
                    }
                }
               
                if($order->source == 'mobile-web') {
                    return redirect()->route('CCAvenueSuccessMobile');
                } else {
                    return redirect()->route('CCAvenueSuccess');
                }
            }
            abort(404, 'Page Not Found');
    }
    
    public function paymentStatus($order_id) {
        $order = Order::find($order_id);
        $paymentDetails = PaymentsDetails::with('order')->where('order_id', $order_id)->first();
        if($paymentDetails) {
            $working_key = env('HDFC_KEY', ''); //Shared by CCAVENUES
            $access_code = env('HDFC_CODE', '');
            
            $merchant_json_data =
            array(
            	'order_no' => $paymentDetails->order_id,
            	'reference_no' =>$paymentDetails->tracking_id
            );
            
            $merchant_data = json_encode($merchant_json_data);
            $encrypted_data = PaymentCryptoController::encrypt($merchant_data, $working_key);
            $final_data = 'enc_request='.$encrypted_data.'&access_code='.$access_code.'&command=orderStatusTracker&request_type=JSON&response_type=JSON';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.ccavenue.com/apis/servlet/DoWebTrans?" . $final_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_VERBOSE, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER,array('Content-Type: application/json')) ;
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $final_data);
            // Get server response ...
            $result = curl_exec($ch);
            if (curl_errno($ch)) {
                //return $error_msg = curl_error($ch);
            }
            curl_close($ch);
            
            //return $result;
            $status = '';
            $information = explode('&', $result);
            
            $dataSize = sizeof($information);
            for ($i = 0; $i < $dataSize; $i++) {
            	$info_value = explode('=', $information[$i]);
            	if ($info_value[0] == 'enc_response') {
            		$status = PaymentCryptoController::decrypt(trim($info_value[1]), $working_key);
            		
            	}
            }
            
            //return $status;
            
            if(json_decode($status)->Order_Status_Result->order_status == "Shipped"){
                $order->payment_status_id="2";
                $order->order_status_id=1;
                $order->save();
                
                $data['order_id'] = $order->id;
                $data['amount'] = $order->total_price;
                return $this->sendOk($data, 'Payment Status Fetched', '301');
            } else {
                return $this->sendNotOk('Payment Failed', '500');
            }
        } else {
            return $this->sendNotOk('Payment Canceled', '500');
        }
        
        
    }
    
    public function successWeb() {
        return redirect()->away(env('WEB_URL', '') . 'cart/success');
        //return view('payment.success');
    }
    
    public function cancelWeb() {
        return redirect()->away(env('WEB_URL', '') . 'cart/failure');
        //return view('payment.cancelled');
    }

    public function successMobileWeb() {
        return redirect()->away(env('MOBILE_WEB_URL', '') . 'cart/success');
        //return view('payment.success');
    }
    
    public function cancelMobileWeb() {
        return redirect()->away(env('MOBILE_WEB_URL', '') . 'cart/failure');
        //return view('payment.cancelled');
    }
    
    public function afterPaymentUae(Request $request){

        //local
     //  $workingKey='C917817EBFE68B6AF2E87075FD91AFE8';		//Working Key should be provided here.
 
        $workingKey=config('constants.ccavenue_uae.CCAVENUE_UAE_KEY');		//Working Key should be provided here.
        $encResponse=$request->encResp;			//This is the response sent by the CCAvenue Server
        $rcvdString=PaymentCryptoController::decrypt($encResponse,$workingKey);		//Crypto Decryption used as per the specified working key.
        $order_status="";
        $decryptValues=explode('&', $rcvdString);
        $dataSize=sizeof($decryptValues);

        
        for($i = 0; $i < $dataSize; $i++) 
        {
            $information[$i]=explode('=',$decryptValues[$i]);
            $rsdata[$i][$information[$i][0]] =$information[$i][1];
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveArrayIterator($rsdata)); 
        $resultdata = iterator_to_array($iterator,true);
        // echo "<pre>";
        // print_r($resultdata);
        // echo "</pre>";

            $payemntdetails = PaymentsDetails::create([
                'order_id' => $resultdata['order_id'],
                'tracking_id' => $resultdata['tracking_id'],
                'bank_ref_no' => $resultdata['bank_ref_no'],
                'order_status' => $resultdata['order_status'],
                'failure_message' =>$resultdata['failure_message'], 
                'payment_mode' => $resultdata['payment_mode'],
                'card_name' => $resultdata['card_name'],
                'status_code' => $resultdata['status_code'],
                'status_message' => $resultdata['status_message'],
                'currency' => $resultdata['currency'],
                'amount' => $resultdata['amount'],
                'billing_name' => $resultdata['billing_name'],
                'billing_address' => $resultdata['billing_address'],
                'billing_city' => $resultdata['billing_city'],
                'billing_state' => $resultdata['billing_state'],
                'billing_zip' =>  trim($resultdata['billing_zip']),
                'billing_country' => $resultdata['billing_country'],
                'billing_tel' => $resultdata['billing_tel'],
                'billing_email' => $resultdata['billing_email'],
                'delivery_name' => $resultdata['delivery_name'],
                'delivery_address' => $resultdata['delivery_address'],
                'delivery_city' => $resultdata['delivery_city'],
                'delivery_state' => $resultdata['delivery_state'],
                'delivery_zip' => $resultdata['delivery_zip'],
                'delivery_country' => $resultdata['delivery_country'],
                'delivery_tel' => $resultdata['delivery_tel'],
                'merchant_param1' => $resultdata['merchant_param1'],
                'merchant_param2' => $resultdata['merchant_param2'],
                'merchant_param3' => $resultdata['merchant_param3'],
                'merchant_param4' => $resultdata['merchant_param4'],
                'merchant_param5' => $resultdata['merchant_param5'],
                'vault' => $resultdata['vault'],
                'offer_type' => $resultdata['offer_type'],
                'offer_code' => $resultdata['offer_code'],
                'discount_value' => $resultdata['discount_value'],
                'mer_amount' => $resultdata['mer_amount'],
                'eci_value' => $resultdata['eci_value']
            ]);
            if($payemntdetails->id){

                $order = Order::find($resultdata['order_id']);
                if($order){
                        if ($resultdata['order_status']=="Success") {
                          $order->payment_status_id="2";
                          $order->order_status_id=1;
                          
                        } else if($resultdata['order_status']=="Failure"){
                            $order->payment_status_id="3";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledUaeMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelledUae');
                            }
                            
                        }else if($resultdata['order_status']=="Aborted"){
                            $order->payment_status_id="4";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledUaeMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelledUae');
                            }
                        
                    }else if($resultdata['order_status']=="Invalid"){
                        $order->payment_status_id="5";
                        if($order->source == 'mobile-web') {
                            return redirect()->route('CCAvenueCancelledUaeMobile');
                        } else {
                            return redirect()->route('CCAvenueCancelledUae');
                        }
                    }
                        else{
                            $order->payment_status_id="6";
                            if($order->source == 'mobile-web') {
                                return redirect()->route('CCAvenueCancelledUaeMobile');
                            } else {
                                return redirect()->route('CCAvenueCancelledUae');
                            }
                        }

                        $order->save();
                        
                }

                if($resultdata['order_status']=="Success"){
                    CartGroup::where('user_id', $order->user_id)->delete();
                    $xmlgenerate = (new CommonController)->xmlGenerate($resultdata['order_id']);
                    
                    if($xmlgenerate){
                        $notificationTitle = "Order Placed";
                        $notificationMessage = "Thank you for choosing Chicking! Order placed successfully.";
                        $fcm = new FCM;
                        $fcm->sendFCM('order', $notificationTitle, $notificationMessage, $order);
                    }                        
                }
               
                if($order->source == 'mobile-web') {
                    return redirect()->route('CCAvenueSuccessUaeMobile');
                } else {
                    return redirect()->route('CCAvenueSuccessUae');
                }
            }
            abort(404, 'Page Not Found');
    }
    
    public function successWebUae() {
        return redirect()->away(env('WEB_URL', '') . 'cart/success');
        //return view('payment.success');
    }
    
    public function cancelWebUae(Request $request) {
        $order = Order::find($request->order_id);
        if(isset($order->source) && $order->source == 'mobile-web') {
            return redirect()->away(env('MOBILE_WEB_URL', '') . 'cart/failure');
        } else {
            return redirect()->away(env('WEB_URL', '') . 'cart/failure');
        }
        //return view('payment.cancelled');
    }

    public function successMobileWebUae() {
        return redirect()->away(env('MOBILE_WEB_URL', '') . 'cart/success');
        //return view('payment.success');
    }
    
    public function cancelMobileWebUae() {
        return redirect()->away(env('MOBILE_WEB_URL', '') . 'cart/failure');
        //return view('payment.cancelled');
    }
    
    public function paymentStatusUae($order_id) {
        $order = Order::find($order_id);
        $paymentDetails = PaymentsDetails::with('order')->where('order_id', $order_id)->first();
        if($paymentDetails) {
            $working_key = config('constants.ccavenue_uae.CCAVENUE_UAE_KEY'); //Shared by CCAVENUES
            $access_code = config('constants.ccavenue_uae.CCAVENUE_UAE_CODE');
            
            $merchant_json_data =
            array(
            	'order_no' => $paymentDetails->order_id,
            	'reference_no' =>$paymentDetails->tracking_id
            );
            
            $merchant_data = json_encode($merchant_json_data);
            $encrypted_data = PaymentCryptoController::encrypt($merchant_data, $working_key);
            $final_data = 'enc_request='.$encrypted_data.'&access_code='.$access_code.'&command=orderStatusTracker&request_type=JSON&response_type=JSON';
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, "https://api.ccavenue.ae/apis/servlet/DoWebTrans?" . $final_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_VERBOSE, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER,array('Content-Type: application/json')) ;
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $final_data);
            // Get server response ...
            $result = curl_exec($ch);
            if (curl_errno($ch)) {
                //return $error_msg = curl_error($ch);
            }
            curl_close($ch);
            
            //return $result;
            $status = '';
            $information = explode('&', $result);
            
            $dataSize = sizeof($information);
            for ($i = 0; $i < $dataSize; $i++) {
            	$info_value = explode('=', $information[$i]);
            	if ($info_value[0] == 'enc_response') {
            		$status = PaymentCryptoController::decrypt(trim($info_value[1]), $working_key);
            		
            	}
            }
            
            //return $status;
            
            if(json_decode($status)->Order_Status_Result->order_status == "Shipped"){
                $order->payment_status_id="2";
                $order->order_status_id=1;
                $order->save();
                
                $data['order_id'] = $order->id;
                $data['amount'] = $order->total_price;
                return $this->sendOk($data, 'Payment Status Fetched', '301');
            } else {
                return $this->sendNotOk('Payment Failed', '500');
            }
        } else {
            return $this->sendNotOk('Payment Cancelled', '500');
        }
        
        
        
    }
    
    public function uaeWebhook(request $request) {
        //Log::info('UAE Webhook', [$request->all()]);
        $resultdata = $request->all();
        $order = Order::find($resultdata['order_id']);
        if (!$order) {
            Log::error('UAE Webhook No Order', [$resultdata['order_id']]);
            if($order->source == "mobile-web") {
                return 4;
            } else {
                return 3;
            }
        }
    
        if ($order->total_price != $resultdata['amount']) {
            Log::error('UAE Webhook amount mismatch', [$order->total_price, $resultdata['amount']]);
            if($order->source == "mobile-web") {
                return 4;
            } else {
                return 3;
            }
        }
    
        $payemntdetails = PaymentsDetails::create([
            'order_id' => $resultdata['order_id'],
            'tracking_id' => $resultdata['tracking_id'],
            'bank_ref_no' => $resultdata['bank_ref_no'],
            'order_status' => $resultdata['order_status'],
            'failure_message' => $resultdata['failure_message'] ? $resultdata['failure_message'] : 'NA',
            'payment_mode' => $resultdata['payment_mode'],
            'card_name' => $resultdata['card_name'],
            'status_code' => $resultdata['status_code'],
            'status_message' => $resultdata['status_message'],
            'currency' => $resultdata['currency'],
            'amount' => $resultdata['amount'],
            'billing_name' => $resultdata['billing_name'],
            'billing_address' => $resultdata['billing_address'],
            'billing_city' => $resultdata['billing_city'],
            'billing_state' => $resultdata['billing_state'] ? $resultdata['billing_state'] : 'NA',
            'billing_zip' =>  trim($resultdata['billing_zip']),
            'billing_country' => $resultdata['billing_country'],
            'billing_tel' => $resultdata['billing_tel'],
            'billing_email' => $resultdata['billing_email'],
            'delivery_name' => $resultdata['delivery_name'] ?  $resultdata['delivery_name'] : 'NA',
            'delivery_address' => $resultdata['billing_address'],
            'delivery_city' => $resultdata['billing_city'],
            'delivery_state' => $resultdata['billing_state'] ? $resultdata['billing_state'] : 'NA',
            'delivery_zip' => $resultdata['delivery_zip'],
            'delivery_country' => $resultdata['delivery_country'],
            'delivery_tel' => $resultdata['delivery_tel'],
            'merchant_param1' => $resultdata['merchant_param1'],
            'merchant_param2' => $resultdata['merchant_param2'],
            'merchant_param3' => $resultdata['merchant_param3'],
            'merchant_param4' => $resultdata['merchant_param4'],
            'merchant_param5' => $resultdata['merchant_param5'],
            'vault' => $resultdata['vault'],
            'offer_type' => $resultdata['offer_type'],
            'offer_code' => $resultdata['offer_code'],
            'discount_value' => $resultdata['discount_value'],
            'mer_amount' => $resultdata['mer_amount'],
            'eci_value' => $resultdata['eci_value']
        ]);
    
        if ($payemntdetails->id) {
            if ($resultdata['order_status'] == "Success") {
                $order->payment_status_id = "2";
                $order->order_status_id = 1;
            } else if ($resultdata['order_status'] == "Failure") {
                $order->payment_status_id = "3";
            } else if ($resultdata['order_status'] == "Aborted") {
                $order->payment_status_id = "4";
            } else if ($resultdata['order_status'] == "Invalid") {
                $order->payment_status_id = "5";
            } else {
                $order->payment_status_id = "6";
            }
    
            $order->save();
            CartGroup::where('user_id', $order->user_id)->delete();
    
            if($resultdata['order_status']=="Success"){
                $xmlgenerate = (new CommonController)->xmlGenerate($resultdata['order_id']);
    
                if($xmlgenerate){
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
                }
            } else {
                if($order->source == "mobile-web") {
                    return 4;
                } else {
                    return 3;
                }
            }
        }
        if($order->source == "mobile-web") {
            return 2;
        } else {
            return 1;
        }
        
    }
}
