<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Stripe\Exception\CardException;
use Stripe\StripeClient;
use Session;
use Stripe;
use App\OnlinePayment;
use App\Order;
use App\CartGroup;
use App\StripePaymentLog;
use App\Helpers\StripePayment;
use Config;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Razorpay;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\ServiceBooking;

class PaymentController extends ApiBaseController
{
    private $stripe;
    public function __construct()
    {
       //$this->stripe = new StripeClient(config('stripe.api_keys.secret_key'));
    }

    // public function index1(Request $request)
    // {
        

 

    //     return view('payments');
    // }

    // public function paymentCheck(Request $request)
    // {
    //     Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
    //     Stripe\Charge::create ([
    //             "amount" => 100 * 150,
    //             "currency" => "inr",
    //             "source" => $request->stripeToken,
    //             "description" => "Making test payment." 
    //     ]);
  
    //     Session::flash('success', 'Payment has been successfully processed.');
          
    //     return back();

    // }



    // private function createToken($cardData)
    // {
    //     $token = null;
    //     try {
            
    //         $token = $this->stripe->tokens->create([
    //             'card' => [
    //                 'number' => $cardData['cardNumber'],
    //                 'exp_month' => $cardData['month'],
    //                 'exp_year' => $cardData['year'],
    //                 'cvc' => $cardData['cvv']
    //             ]
    //         ]);
    //     } catch (CardException $e) {
    //         $token['error'] = $e->getError()->message;
    //     } catch (Exception $e) {
    //         $token['error'] = $e->getMessage();
    //     }
    //     return $token;
    // }

    // private function createCharge($tokenId, $amount)
    // {
    //     $charge = null;
    //     try {
    //         $charge = $this->stripe->charges->create([
    //             'amount' => $amount,
    //             'currency' => 'usd',
    //             'source' => $tokenId,
    //             'description' => 'My first payment'
    //         ]);
    //     } catch (Exception $e) {
    //         $charge['error'] = $e->getMessage();
    //     }
    //     return $charge;
    // }

    public function stripeWebHook(Request $request)
    {
    
        \Log::info("entered stripeWebHook");
        // This is your Stripe CLI webhook secret for testing your endpoint locally.
     // $endpoint_secret = 'whsec_ArDleymEOryhu1IPMLj5KuTxpD4FsWXb';
     $endpoint_secret =Config::get('stripe.api_keys.web_hook_key');
     $payload = @file_get_contents('php://input');
      $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
      $event = null;
      
      try {
        $event = \Stripe\Webhook::constructEvent(
          $payload, $sig_header, $endpoint_secret
        );
      } catch(\UnexpectedValueException $e) {
        // Invalid payload
        http_response_code(400);
        exit();
      } catch(\Stripe\Exception\SignatureVerificationException $e) {
        // Invalid signature
        http_response_code(400);
        exit();
      }
      
      // Handle the event
      switch ($event->type) {
        case 'payment_intent.succeeded':
          \Log::info("entered succeeded");
    
          $payment_success = $event->data->object;
        //  $bill_log=BillPaymentLog::where('reference_id','pi_3KeCXyKywnJlSu0O2iZew6U6')->latest()->first();
        $bill_log=StripePaymentLog::where('reference_id',$payment_success->id)->latest()->first();
    
    
        //  Log::info( $card_type);
          if( $bill_log->payment_status=='FAILED'){
            $bill_logs=new StripePaymentLog();
            $bill_logs->bill_payment_id = $bill_log->bill_payment_id;
            $bill_logs->reference_id = $payment_success->id;
            $bill_logs->payment_status =  'COMPLETED';
            $bill_logs->response =    str_replace('Stripe\PaymentIntent JSON:', '', $payment_success) ;
            $bill_logs->payment_gateway = "stripe";
            $bill_logs->total =  $payment_success->amount;
            // $bill_logs->card_type =  $card_type;
            // $bill_logs->card_four_digit =   $card_four_digit;
            // $bill_logs->card_expiry =  $card_expiry;
    
            $bill_logs->save();
            $id_check= $bill_logs->id;
          }else{
            $bill_log->response =  str_replace('Stripe\PaymentIntent JSON:', '', $payment_success) ;
    
            $bill_log->payment_gateway = "stripe";
            $bill_log->total =  $payment_success->amount;
            $bill_log->payment_status =  'COMPLETED';
            $bill_log->save();
            $id_check= $bill_log->id;
    
          }
        //  $bill_log=BillPaymentLog::where('bill_payment_id',1)->first();
        $bill_log_cal=StripePaymentLog::where('id',$id_check)->first();
        if($bill_log_cal->type == 'booking') {
            $serviceBooking = ServiceBooking::find($bill_log_cal->order_id);
            $serviceBooking->status = "confirmed";
            $serviceBooking->save();
        } else {
            $order = Order::find($bill_log_cal->order_id);
            $order->payment_status_id="2";
            $order->order_status_id=1;
            $order->save();
        }
        
  
    ///////////////////////////////////////////////
          break;
          case 'payment_intent.payment_failed':
            $payment_failed = $event->data->object;
            //Log::info($payment_failed);
    
            $bill_log=StripePaymentLog::where('reference_id',$payment_failed->id)->first(); 
            //$bill_log=BillPaymentLog::where('bill_payment_id',1)->first();
            $bill_log->response =    $payment_failed ;
            $bill_log->payment_gateway = "stripe";
            $bill_log->payment_status =  'FAILED';
            $bill_log->save();
    
            break;
        // ... handle other event types
        default:
          echo 'Received unknown event type ' . $event->type;
      }
      
      http_response_code(200);
           
     }
    
     public function razorpayWebHook(Request $request)
    {

    //  $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
      $api_key=env('RAZORPAY_KEY');
      $webhookSecret=env('RAZORPAY_WEBHOOK_SECRET');
      $api = new Api( $api_key, $webhookSecret);
      $webhookBody = file_get_contents('php://input');
      $webhookSignature=$_SERVER['HTTP_X_RAZORPAY_SIGNATURE'];
      $api->utility->verifyWebhookSignature($webhookBody, $webhookSignature, $webhookSecret);


       $data = json_decode($webhookBody, true);
       Log::info('razorpayApiResponse', [$data ]);

       $payments_id=$data['payload']['payment']['entity']['id'];
    
       $order_id=1;

       $amount=$data['payload']['payment']['entity']['amount']/100;
 
       Log::info('amount',  [$amount]);
       Log::info('order_id', [$order_id] );

       $payment_logs=StripePaymentLog::firstOrNew(array('reference_id' =>$payments_id));
       $payment_logs->reference_id=$payments_id;
       $payment_logs->payment_gateway= 'Razorpay';
       $payment_logs->response= json_encode($data);
       $payment_logs->payment_status= 'PENDING';
       $payment_logs->order_id = $order_id;
       $payment_logs->save();
          switch ($data['event'])
          {
              case 'payment.authorized':
                $payment_logs=StripePaymentLog::firstOrNew(array('reference_id' =>$payments_id));
                $payment_logs->reference_id=$payments_id;
                $payment_logs->payment_gateway= 'Razorpay';
                $payment_logs->response= json_encode($data);
                $payment_logs->payment_status= 'COMPLETED';
                $payment_logs->order_id = $order_id;
                $payment_logs->save();
              
                 break;  
              case 'payment.failed':
                $payment_check=StripePaymentLog::where('reference_id', $payments_id)->first();
                $payment_check->payment_status= 'FAILED';
                $payment_check->order_id = $order_id;
                $payment_check->save();
                break;  
              default:
                  return;
          }

    }

    public function ngeniusWebHook(Request $request){
\Log::info($request);
    }

    public function checkPaymentStatus(Request $request){
      $validator = Validator::make($request->all(), [

        'order_id' => 'nullable',
       

    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Failed', $validator->messages());
    }
    $user = JWTAuth::parseToken()->toUser();
    CartGroup::where('user_id', $user->id)->delete();
      $payment=StripePaymentLog::where('reference_id',$request->order_reference_id)->latest()->first();
      if($payment){

        if($payment->payment_gateway ==  'network_payment'){
          $api_key=env('NETWORK_PAYMENT_API_KEY');
          $outlet_id=env('NETWORK_PAYMENT_OUTLET_ID');
        
          
  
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
            

             ///order status fetch

             
           $ch = curl_init();
            
           curl_setopt($ch, CURLOPT_URL, 'https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/'.$outlet_id.'/orders/'.$payment->reference_id);
           curl_setopt($ch, CURLOPT_HTTPHEADER, array(
           "Authorization: Bearer ".$access_token, 
           "Content-Type: application/vnd.ni-payment.v2+json",
           "Accept: application/vnd.ni-payment.v2+json"));
           curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
           
           $output = json_decode(curl_exec($ch));
          
        
           
           curl_close ($ch);
           
           $payment->response= json_encode($output);
           $payment->save();
          
          if($output->_embedded){

       
              if($output->_embedded->payment[0]->state=='FAILED'){
           
               $payment->payment_status= 'FAILED';
               $payment->save();
               return $this->sendNotOk('Payment not completed', '500');

              }else{
               $payment->payment_status= 'COMPLETED';
               $payment->save();
               return $this->sendOk($request->order_id, 'Payment is completed', '301');

              }
      }


        }
      }else{

        return $this->sendNotOk('Payment not completed', '500');

      }
      


    }



    //stripe and other payment status check
    public function checkPaymentOtherStatus(Request $request){
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:stripe_payment_logs,order_id'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $type = ($request->type == 'booking') ? $request->type : 'purchase';
       
        $payment=StripePaymentLog::where('order_id',$request->order_id)->where('payment_status','COMPLETED')->where('type', $type)->first();

        if($payment){
            CartGroup::where('user_id', $user->id)->delete();
       
            return $this->sendOk($request->order_id, 'Payment is completed', '301');

        } else {
            return $this->sendNotOk('Payment not completed', '500');
        }  

    }
}
