<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Config;
use App\User;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Validator;
use App\Card;
use App\Settings;
use Auth;
use Carbon\Carbon;
use App\CardOrder;
use Illuminate\Support\Str;
use App\Branch;
use App\FbCardPayment;
use App\Order;
use Illuminate\Support\Facades\Redirect;
use App\OrderOnlinePayment;
use Illuminate\Support\Facades\Input;
use App\FPay\AWLMEAPI;
use App\FPay\HTTPPost;
use App\FPay\ReqMsgDTO;
use App\FPay\ResMsgDTO;
use App\FPay\VtransactSecurity;
use App\Device_token;
use App\PaymentCompanyDetail;
use Illuminate\Support\Facades\URL;
use App\Notification;
use Illuminate\Support\Facades\Log;
use App\LogValuePlusCard;

class CardOrderController extends ApiBaseController
{
    public function cardOrders(Request $request){
      
        
         $user=User::find(Auth::user()->id);
    
         if(!$user){
            return  $this->sendNotOk('user not found','302');
         }

         $cards=Card::where('user_id', Auth::user()->id)->first();
         if($cards){
            return  $this->sendNotOk('Already purchased','302');
         }

         try{
        $card_check=Card::where('status', 'not_activated')->first();
        Log::debug("card check", [$card_check]);
        // $card_present=CardOrder::where('card_id',$card_check->id)->first();
        // Log::debug("card present", [$card_present]);
        // if($card_present){
        // $card_check=Card::where('status', 'not_activated')->where('id','!=' ,$card_check->id)->first();
        //     Log::debug("card check if present", [$card_present]);
        // }

        $card_order=new CardOrder();
        $card_order->user_id=Auth::user()->id;
        $card_order->order_id=Str::random(6);
        $card_order->amount=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
        $card_order->status='payment-pending';
        $card_order->type='purchase';
        $card_order->card_id=$card_check->id;
        $card_order->save();
        $card_check->status='payment-pending';
        $card_check->save();
        $order_id['order_id']=$card_order->order_id;
          return response()->json([ 
            'status'	=> 'ok',
            'statuscode'=> '1003',
            'message'	=> 'card order created successfully',
            'data' =>   $order_id,
          ]);
         
        } catch(\Exception $e){
            Log::debug("card order error", [$e]);
            return  $this->sendNotOk('No cards available. Please contact admin', '303');
        }
          
      }


      public function addBalance(Request $request){
      
        
        $user=User::find(Auth::user()->id);
   
        if(!$user){
           return  $this->sendNotOk('user not found','302');
        }

        $cards=Card::where('user_id', Auth::user()->id)->where('status', 'activated')->first();
        if(!$cards){
           return  $this->sendNotOk('card is not activated','302');
        }
        // if((int)$cards->balance > 500){
        //     return  $this->sendNotOk('Add balance is permitted only for balance less than 500','302');
        //  }
        try{
     
       $card_order=new CardOrder();
       $card_order->user_id=Auth::user()->id;
       $card_order->order_id=Str::random(7);
       $card_order->amount=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
       $card_order->status='payment-pending';
       $card_order->type= 'add-balance';
       $card_order->card_id=$cards->id;
       $card_order->save();

       $order_id['order_id']=$card_order->order_id;
         return response()->json([ 
           'status'	=> 'ok',
           'statuscode'=> '1003',
           'message'	=> 'card order created successfully',
           'data' =>   $order_id,
         ]);
        
       } catch(\Exception $e){
           return  $this->sendNotOk('add balance failed', '303');
       }
         
     }
      
     public function orderStatus(Request $request){


        $validator = Validator::make($request->all(), [
       
            'order_id'  => 'required',
            
         ]);
            
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());
    
         }
        
        $user=User::find(Auth::user()->id);
   
        if(!$user){
           return  $this->sendNotOk('user not found','302');
        }

        $orders=CardOrder::where('user_id', Auth::user()->id)->where('order_id', $request->order_id)->first();
        if(!$orders){
           return  $this->sendNotOk('order not found','302');
        }
        if($orders->status=='payment-success'){
            return response()->json([ 
                'status'	=> 'ok',
                'statuscode'=> '1003',
                'message'	=> 'order payment completed',
              
              ]);
         }else{
            return  $this->sendNotOk('order payment is pending','302');


         }
     
    
         
     }


      public function payNowCardFPay($id)
      {
          try {
              $order = CardOrder::where('order_id',$id)->first();
              if (!$order) {
                  return redirect()->route('fcardpay-failed');
              }
              if ($order->status == "payment-success") {
                  return redirect()->route('fcardpay-failed');
              }
              if ($order->payment_details->isNotEmpty()) {
                  $lastAttempt = $order->payment_details->last();
                  if ($lastAttempt->payment_status == "pending") {
                      $payment = FbCardPayment::find($lastAttempt->id);
                  } else {
                      $payment = new FbCardPayment;
                      $payment->order_id = $order->order_id;
                      $payment->order_number = $order->id;
                      $payment->trn_amt =   $order->amount;
                      $payment->payment_status = "pending";
                      $payment->save();
                  }
              } else {
               
                  $payment = new FbCardPayment;
                  $payment->order_id = $order->order_id;
                  $payment->order_number = $order->id;
                  $payment->trn_amt =   $order->amount;
                  $payment->payment_status = "pending";
                  $payment->save();
              }
             
              
                  // session(['mid' => 'WL0000000065439']);
                  // session(['enc_key' => 'e1a1cf35429f651fc4ead3714b6203f5']);
                  // Config::set('payment.mid', 'WL0000000065439');
                  // Config::set('payment.enc_key', 'e1a1cf35429f651fc4ead3714b6203f5');
                  $mid = 'WL0000000010583';
                  $encKey = 'aa06c724d3db32480056a43e03739682';
                  // $mid = session('mid');
                  // $encKey = session('enc_key');
            
              // $mid = session('mid');
              // $encKey = session('enc_key');
              // $mid = Config::get('payment.mid');
              // $encKey = Config::get('payment.enc_key');
  
              // return response()->json(['mid' => $mid, 'enc_key' => $encKey]);
              // $mid = 'WL0000000065439';
              // $encKey = 'e1a1cf35429f651fc4ead3714b6203f5';
              // Payment Parametrs Set
              $obj = new AWLMEAPI();
  
              //create an object of Request Message
              $reqMsgDTO = new ReqMsgDTO();
  
              /* Populate the above DTO Object On the Basis Of The Received Values */
              // PG MID
              $reqMsgDTO->setMid($mid);
              // Merchant Unique order id
              $reqMsgDTO->setOrderId($order->order_id);
              //Transaction amount in paisa format
              $reqMsgDTO->setTrnAmt((int)$order->amount * 100);
              //Transaction remarks
              $reqMsgDTO->setTrnRemarks("This txn has to be done ");
              // Merchant transaction type (S/P/R)
              $reqMsgDTO->setMeTransReqType('S');
              // Merchant encryption key
              $reqMsgDTO->setEnckey($encKey);
              // Merchant transaction currency
              $reqMsgDTO->setTrnCurrency('INR');
              // Recurring period, if merchant transaction type is R
              $reqMsgDTO->setRecurrPeriod('NA');
              // Recurring day, if merchant transaction type is R
              $reqMsgDTO->setRecurrDay('NA');
              // No of recurring, if merchant transaction type is R
              $reqMsgDTO->setNoOfRecurring('NA');
              $url = URL::to('/');
              // Merchant response URl
              $reqMsgDTO->setResponseUrl($url . '/paymentCardResponseUrl');
              // Optional additional fields for merchant
              $reqMsgDTO->setAddField1($payment->id);
              $reqMsgDTO->setAddField4('NA');
              $reqMsgDTO->setAddField5('NA');
              $reqMsgDTO->setAddField6('NA');
              $reqMsgDTO->setAddField7('NA');
              $reqMsgDTO->setAddField8('NA');
  
              /* 
       * After Making Request Message Send It To Generate Request 
       * The variable `$urlParameter` contains encrypted request message
       */
              //Generate transaction request message
              $merchantRequest = "";
  
              $reqMsgDTO = $obj->generateTrnReqMsg($reqMsgDTO);
              if ($reqMsgDTO->getStatusDesc() == "Success") {
                  $merchantRequest = $reqMsgDTO->getReqMsg();
              } else {
                  Log::debug("getstatusdesc", [$reqMsgDTO->getStatusDesc()]);
                  return redirect()->route('fcardpay-failed');
              }
              return view('fpaycards.payment-redirecting', compact('merchantRequest', 'reqMsgDTO'));
          } catch (\Exception $ex) {
              Log::debug("payment failed", [$ex]);
              return redirect()->route('fcardpay-failed');
          }
      }
  
      public function processCardPayment()
      {
  
          return view('fpaycards.payment-redirecting', compact('merchantRequest', 'reqMsgDTO'));
      }
  
      public function paymentCardResponseUrl()
      {        
          
   
          try {
              $input = Input::all();
              $obj = new AWLMEAPI();
  
              /* This is the response Object */
              $resMsgDTO = new ResMsgDTO();
  
              /* This is the request Object */
              $reqMsgDTO = new ReqMsgDTO();
  
              //This is the Merchant Key that is used for decryption also
              // $enc_key = "e1a1cf35429f651fc4ead3714b6203f5";
              // $enc_key =  Config::get('payment.enc_key');
             // $paymentDetails = PaymentCompanyDetail::latest('created_at')->first();
              // return response()->json($paymentDetails);
              //$enc_key =  $paymentDetails->enc_key;
              $enc_key = 'aa06c724d3db32480056a43e03739682';
              /* Get the Response from the WorldLine */
              $responseMerchant = $input['merchantResponse'];
  
              $response = $obj->parseTrnResMsg($responseMerchant, $enc_key);
              // return response()->json(['response' => $response]);
  
              $payId = $response->getAddField1();
              $branch_id = $response->getAddField2();
              $branch_name = $response->getAddField3();
              $payment = FbCardPayment::where('id', $payId)->first();
              $payment->pg_me_trn_ref_no = $response->getPgMeTrnRefNo();
              $payment->auth_n_status = $response->getAuthNStatus();
              $payment->auth_z_status = $response->getAuthZStatus();
              $payment->capture_status = $response->getCaptureStatus();
              $payment->rrn = $response->getRrn();
              $payment->auth_z_code = $response->getAuthZCode();
              $payment->response_code = $response->getResponseCode();
              $payment->trans_req_date = $response->getTrnReqDate();
              $payment->status_code = $response->getStatusCode();
              $payment->status_desc = $response->getStatusDesc();
              $payment->pg_ref_cancel_req_id = $response->getPgRefCancelReqId();
              $payment->trn_amt = $response->getTrnAmt();
              $payment->re_fund_amt = $response->geTrefundAmt();
              $status = $response->getStatusCode();
              Log::debug("payment status", [$status]);
              
              
  
              if ($status == "S") {
                  $payment->payment_status = 'success';
                  $payment->save();
                  $order = CardOrder::where('order_id',$payment->order_id)->first();
                  $order->status = "payment-success";
                  $order->response = $payId;

                  if ($order->save()) {
                    if( $order->type=='purchase'){
                        $card_check=Card::where('id',$order->card_id)->first();
                        $activated_on= Carbon::now();
                        $expiry_start = Carbon::now()->addHour(24);
                        $expiry_end = Carbon::now()->addYear(1);
                        $card_check->name= $order->user->userprofile->name;
                        $card_check->phone= $order->user->mobileno;
                        $card_check->balance=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                        $card_check->user_id= $order->user_id;
                        $card_check->activated_on=$activated_on;
                        $card_check->expiry_start= $expiry_start;
                        $card_check->expiry_end=  $expiry_end;
                        $card_check->status= 'activated';
                        $card_check->save();
                        $log_data = new LogValuePlusCard();
                        $log_data->phone=$order->user->mobileno;
                        $log_data->purchase_value=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
                        $log_data->credit_value=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                        $log_data->from='app';
                        $log_data->type='purchase';
                        $log_data->save();
                    }else{
                        $expiry_end = Carbon::now()->addYear(1);
                        $card_check=Card::where('id',$order->card_id)->first();
                        $card_check->balance=$card_check->balance+Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                        $card_check->expiry_end=  $expiry_end;
                        $card_check->save();
                        $log_data = new LogValuePlusCard();
                        $log_data->phone=$order->user->mobileno;
                        $log_data->purchase_value=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
                        $log_data->credit_value=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                        $log_data->from='app';
                        $log_data->type='add-balance';
                        $log_data->save();
            
                    }   
                      //$xmlgenerate = (new CommonController)->xmlGenerate($order->order_id);
                      //$imageName =  $order->orderitems->last()->image;
                      $xmlgenerate = (new CommonController)->xmlcardOrderGenerate($order->id);

                      //notification
                      $NotTitle = 'Order Status';
                      $Notmessage =  'You have purchased value plus card';
  
                      $notification = new Notification;
                      $notification->title = $NotTitle;
                      $notification->type = 'card';
                      $notification->common_id = $order->id;
                      $notification->description = $Notmessage;
                      $notification->date_of_notification = $order->created_at;
                      $notification->image = "NA";
  
                      $notification->status = 'unread';
                      $notification->user_id = $order->user_id;
                      $notificationCreate = $notification->save();
  
  
                      $androidTokens = Device_token::where('user_id', $order->user_id)
                          ->where('device', 'android')
                          ->first();
  
  
                      if ($androidTokens) {
                          $fields['registration_ids'][] = $androidTokens->token;
  
                          $fields['data']['title'] = $NotTitle;
                          $fields['data']['message'] = $Notmessage;
                          // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                          $fields['data']['type'] = 'value-plus-card';
                          $fields['data']['id'] = $notification->id;
                          $fields['data']['order_id'] = $order->order_id;
                          $fields['data']['user_id'] = $order->user_id;
  
  
                          // dump($fields);
  
                          $url = 'https://fcm.googleapis.com/fcm/send';
  
                          //building headers for the request
                          $headers = array(
                              'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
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
                          ->where('device', 'ios')
                          ->first();
  
                      if ($iosTokens) {
                          $iosfields['registration_ids'][] = $iosTokens->token;
  
  
  
                          $iosfields['notification']['body'] =   $Notmessage;
                          $iosfields['notification']['title'] = $NotTitle;
  
                          $iosfields['data']['title'] = $NotTitle;
                          $iosfields['data']['message'] = $Notmessage;
                          $iosfields['data']['type'] = 'value-plus-card';
                          $iosfields['data']['id'] = $notification->id;
                          $iosfields['data']['order_id'] = $order->order_id;
                          $iosfields['data']['user_id'] = $order->user_id;
  
                          $urlios = 'https://fcm.googleapis.com/fcm/send';
  
                          //for android
  
                          //building headers for the request
                          $headersios = array(
                              'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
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
                  return redirect()->route('fcardpay-success');
              } else {
                  Log::debug("payment status not s", [$status]);
                  $payment->payment_status = 'failed';
                  $payment->save();
                  return redirect()->route('fcardpay-failed');
              }
          } catch (\Exception $ex) {
              Log::debug("payment failed", [$ex]);
              return redirect()->route('fcardpay-failed');
          }
      }
      public function meTrnStatusReq()
      {
          return view('fpaycards.meTrnStatusReq');
      }
      public function meTrnStausSuccess(Request $request)
      { 
          Log::debug("payment success view page redirect start", [$request]);
          $obj = new AWLMEAPI();
  
          $orderId = $request->hdnOrderID;
          $pgMeTrnRefNo = $request->trnRefNo;
  
          //This is the Unique Merchant Id
          $mId = $request->mid;
  
          //This is the Merchant Key that is used for decryption also
          $enc_key = $request->encKey;
  
          //create a request for generate transaction status
          $resMsgDTO = $obj->getTransactionStatus($mId, $orderId, $pgMeTrnRefNo, $enc_key);
          Log::debug("payment success view page redirect", [$resMsgDTO]);
          return view('fpaycards.meTrnStausSuccess', compact('resMsgDTO'));
      }
}    
