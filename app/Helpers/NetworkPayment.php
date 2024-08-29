<?php


namespace App\Helpers;



use App\OnlinePayment;
use App\Order;
use App\StripePaymentLog;
use Razorpay\Api\Api;
use Session;
use Config;
use Illuminate\Support\Facades\Log;
use stdClass;

class NetworkPayment
{
   





    public static function networkPaymentIntent($order_id,$user1,$source)
      {

       if($source==  'desktop-web' || $source=='mobile-web'){
         $data=NetworkPayment::networkPaymentIntentWeb($order_id,$user1,$source);
         return $data;
       }else{//ios and android
        $data= NetworkPayment::networkPaymentIntentApp($order_id,$user1);
         return $data;
       }
        
      }
      ///IOS AND ANDROID
    public static function networkPaymentIntentApp($order_id,$user1)
    {
        $order=Order::find($order_id);
        $total_price=$order->total_price*100;
        $api_key=env('NETWORK_PAYMENT_API_KEY');
        $outlet_id=env('NETWORK_PAYMENT_OUTLET_ID');
      
        try {

           ///access token 
                     $ch = curl_init(); 
           curl_setopt($ch, CURLOPT_URL, "https://api-gateway.sandbox.ngenius-payments.com/identity/auth/access-token"); 
           curl_setopt($ch, CURLOPT_HTTPHEADER, array(
               "accept: application/vnd.ni-identity.v1+json",
               "authorization: Basic ".$api_key,
               "content-type: application/vnd.ni-identity.v1+json")
             ); 
           curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);   
           curl_setopt($ch, CURLOPT_POST, 1); 
           curl_setopt($ch, CURLOPT_POSTFIELDS,  "{\"realmName\":\"ni\"}"); 
           $output = json_decode(curl_exec($ch)); 
           $access_token = $output->access_token;
            
            $new_total=$order->total_price *100;
            $postData = new StdClass();
            $postData->action = "SALE";
            $postData->amount = new StdClass();
            $postData->amount->currencyCode = "AED";
            $postData->amount->value = $new_total;
            $postData->merchantDefinedData= new StdClass();
            $postData->merchantDefinedData->order_id=$order_id;
            $json = json_encode($postData);
            $ch = curl_init();
            
            curl_setopt($ch, CURLOPT_URL, "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/".$outlet_id."/orders");
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer ".$access_token, 
            "Content-Type: application/vnd.ni-payment.v2+json",
            "Accept: application/vnd.ni-payment.v2+json"));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            
            $output = json_decode(curl_exec($ch));
           
            $order_reference = $output->reference;
            $order_paypage_url = $output->_links->payment->href;
            
            curl_close ($ch);
            $bill_log=new StripePaymentLog();
            $bill_log->order_id = $order_id;
            $bill_log->reference_id = $order_reference;
            $bill_log->total =  $total_price;
            $bill_log->payment_gateway =  'network_payment';
            $bill_log->payment_status =  'PROCESSING';
  
            $bill_log->save();
          return response()->json([
            'status' => 'ok',
            'statuscode'    => '1001',
            'message' => 'data fetched successfully',
            'order_reference_id'    =>   $output,
            'order_id'    =>   $order_id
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
        ///WEB and MOBILE WEB
        public  static function networkPaymentIntentWeb($order_id,$user1,$source)
        {
            $order=Order::find($order_id);
            $total_price=$order->total_price*100;
            $apikey=env('NETWORK_PAYMENT_API_KEY');
            $outletRef=env('NETWORK_PAYMENT_OUTLET_ID');
            if( $source=='mobile-web'){
              $base_url=env('MOBILE_WEB_URL');
            }else{
              $base_url=env('WEB_URL');
            }

            try {
        // Test URLS 
        $idServiceURL  = "https://identity.sandbox.ngenius-payments.com/auth/realms/ni/protocol/openid-connect/token";           // set the identity service URL (example only)
        $txnServiceURL = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/".$outletRef."/orders"; 

        // LIVE URLS 
        //$idServiceURL  = "https://identity.ngenius-payments.com/auth/realms/NetworkInternational/protocol/openid-connect/token";           // set the identity service URL (example only)
        //$txnServiceURL = "https://api-gateway.ngenius-payments.com/transactions/outlets/".$outletRef."/orders"; 

        $tokenHeaders  = array("Authorization: Basic ".$apikey, "Content-Type: application/x-www-form-urlencoded");
        $tokenResponse =NetworkPayment::invokeCurlRequest("POST", $idServiceURL, $tokenHeaders, http_build_query(array('grant_type' => 'client_credentials')));
        $tokenResponse = json_decode($tokenResponse);


        $access_token  = $tokenResponse->access_token;


        $order = array();	

        $order['action'] 				 	  = "SALE";                                        // Transaction mode ("AUTH" = authorize only, no automatic settle/capture, "SALE" = authorize + automatic settle/capture)
        $order['amount']['currencyCode'] 	  = "AED";                           // Payment currency ('AED' only for now)
        $order['amount']['value'] 		 	  =  $total_price;                                   // Minor units (1000 = 10.00 AED)

                                          
        $order['merchantOrderReference'] = time();
        $order['merchantAttributes']['redirectUrl'] = $base_url.'cart/success';
        $order['merchantAttributes']['skipConfirmationPage'] = true;
        $order['merchantAttributes']['cancelUrl']   = $base_url.'cart/failure';
        $order['merchantAttributes']['cancelText']  = 'Cancel';
     
        $order = json_encode($order);  
        $orderCreateHeaders  = array("Authorization: Bearer ".$access_token, "Content-Type: application/vnd.ni-payment.v2+json", "Accept: application/vnd.ni-payment.v2+json");
        //$orderCreateResponse = invokeCurlRequest("POST", $txnServiceURL, $orderCreateHeaders, $payment);
        $orderCreateResponse = NetworkPayment::invokeCurlRequest("POST", $txnServiceURL, $orderCreateHeaders, $order);

        $orderCreateResponse = json_decode($orderCreateResponse);


        $paymentLink 		   = $orderCreateResponse->_links->payment->href; 
        $order_reference = $orderCreateResponse->reference;
        $bill_log=new StripePaymentLog();
        $bill_log->order_id = $order_id;
        $bill_log->reference_id = $order_reference;
        $bill_log->total =  $total_price;
        $bill_log->payment_gateway =  'network_payment';
        $bill_log->payment_status =  'PROCESSING';

        $bill_log->save();
        return response()->json([
          'status' => 'ok',
          'statuscode'    => '1001',
          'message' => 'data fetched successfully',

          'data'    =>  ['payment_link'=>$paymentLink ,'order_reference_id'=> $order_reference,'order_id'    =>   $order_id],	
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
     public static function invokeCurlRequest($type, $url, $headers, $post) {
            
            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);		

            if ($type == "POST") {
            
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            
            }

            $server_output = curl_exec ($ch);
            curl_close ($ch);
            
            return $server_output;
            
          }	
}