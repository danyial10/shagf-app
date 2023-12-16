<?php


namespace App\Helpers;



use App\OnlinePayment;
use App\Order;
use App\StripePaymentLog;
use Razorpay\Api\Api;
use Session;
use Config;
use Illuminate\Support\Facades\Log;
class RazorpaySdk
{
   
    public static function razorpayIntent($order_id,$user1)
    {
        $order=Order::find($order_id);
        $total_price=$order->total_price*100;
        $api_key=Config::get('stripe.api_keys.secret_key');
       
        try {

            $key_id=env('RAZORPAY_KEY');
            $secret=env('RAZORPAY_SECRET');
            $api = new Api($key_id, $secret);
            $new_total=$order->total_price *100;
        
            $order_data= $api->order->create(array('amount' =>  (int)$new_total, 'currency' => strtoupper($user1->countrycode->currency), 'notes'=> array('order_id'=> $order_id)));
            Log::info('intent notes created',[$order_data] );

            $data['razorpay_order_id']=$order_data->id;

          return response()->json([
            'status' => 'ok',
            'statuscode'    => '1001',
            'message' => 'data fetched successfully',
            'razorpay_order_id'    =>  $order_data->id,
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


}