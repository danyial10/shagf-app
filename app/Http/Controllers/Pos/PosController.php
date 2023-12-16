<?php

namespace App\Http\Controllers\Pos;

use Illuminate\Http\Request;
use DB;
use Config;
use App\User;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Validator;
use App\Card;
use Illuminate\Support\Facades\Log;
use Auth;
use Carbon\Carbon;
use App\Country_code;
use App\RedeemLog;
use App\OutletPos;
use App\Settings;
use App\LogValuePlusCard;
use Illuminate\Support\Facades\Input;
class PosController extends ApiBaseController
{



   


    public function activateStart(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|digits_between:9,10',
            'card_no'  => 'required',
            'card_uuid'  => 'required',

         ]);

         if($validator->fails())
         {     
             return  $this->sendError('Validation Failed',$validator->messages());
		 }
         try{
         $card_no=$request->card_no;
         $card_uuid=$request->card_uuid;
         $mobileno=$request->mobile;
         $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();
         if(!$card_check){

            return  $this->sendNotOk('card not added','302');

         }
         $card_check_phone=Card::where('phone',$mobileno)->first();
         //dd($card_check_phone );
                  if($card_check_phone && $card_check_phone->id != $card_check->id){
         
                     return  $this->sendNotOk('mobile number is already added','302');
         
                  }
         $user=User::find(Auth::user()->id);
         $user_outlet= OutletPos::where('user_id',Auth::user()->id)->first();
         if($card_check->outlet_code!=$user_outlet->outlet_code){

            return  $this->sendNotOk('outlet code is not matching','302');

         }
        // $country_codes_details=Country_code::find($user->country_code_id);

         $card_check_status=Card::where('card_no', $card_no)->where('status','activated')->first();
         if($card_check_status){

            return response()->json([
		    
                'status' => 'notok',
                'statuscode'    => '402',
                'message' => 'already activated',
            ]);

         }



//sms


         $country_codes_details = Country_code::find($user->country_code_id);
         // Log::info('country_codes_details', [$country_codes_details]);
 
         $country_code = $country_codes_details->country_code;
         $mobile = $request->mobile;
 
         Log::info('sendotp ctrler', [$country_code . $mobile]);
         
 
         $smsProvider = $country_codes_details->smsProvider;
         Log::info('$smsProvider', [$smsProvider]);
 
 
         switch ($smsProvider) {
             case(\App\SettingsSmsProvider::MSG91):
                 $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
             break;
             case(\App\SettingsSmsProvider::XPRESS_SMS):
                 $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
             break;
             case(\App\SettingsSmsProvider::TWILIO):
                 $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
             break;
             case(\App\SettingsSmsProvider::TEXT_LOCAL):
                 $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
             break;
 
             case(\App\SettingsSmsProvider::CONNECT_BIND):
                 $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
             break;
 
             case(\App\SettingsSmsProvider::I_SMART):
                 $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
             break;
         }
       //  $msg = $this->generateOtpNewRegister($mobileno, $country_codes_details->country_code,$user);
      
      
          return response()->json([ 
              'status'	=> 'ok',
              'statuscode'=> '1003',
              'message'	=> 'OTP sent successfully',
              'sms_status' 		=> 'OTP sent successfully',
              'user_id' => $user->id,
             // 'OTP' => $msg['data'],
          ]);
       
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
          
      }

  
      public function cardActivate(Request $request){
        $validator = Validator::make($request->all(), [
            'mobile' => 'required|digits_between:9,10',
            'otp' 	=> 'required',
            'card_no' 	=> 'required',  
            'name' 	=> 'required', 
            'card_uuid' 	=> 'required',
  
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }
        try{
        $card_no=$request->card_no;
        $card_uuid=$request->card_uuid;
        $mobileno=$request->mobile;
        $otp=$request->otp;
        $name=$request->name;

        $user= User::find(Auth::user()->id);
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
        // $otp_exist = $user->otpLog->last();
        // if(!$otp_exist){
        //     return $this->sendNotOk('Invalid OTP','303');
        // }
       
        $country_codes_details = Country_code::find($user->country_code_id);
        // Log::info('country_codes_details', [$country_codes_details]);

        $country_code = $user->country_code_id;
      //  $expiryTime = date("Y-m-d H:i:s", strtotime('-1 hour',strtotime(date("Y-m-d H:i:s"))));
      
	//	$currentTime = date("Y-m-d H:i:s");
        $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();
        if(!$card_check){

            return  $this->sendNotOk('card not added','302');

         }
        $card_check_phone=Card::where('phone',$mobileno)->first();
//dd($card_check_phone );
         if($card_check_phone && $card_check_phone->id != $card_check->id){

            return  $this->sendNotOk('mobile number is already added','302');

         }
		// if(($otp_exist->otp==$otp)&&($otp_exist->expire_at < $currentTime)){
        //     return $this->sendNotOk('OTP expired','1002');
        // }
        $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobileno, $country_code ,$otp);

        if ($otp_exist['status'] == "smserror") {
            return $this->sendNotOk('Invalid OTP', '303');
        }else{
          
            $status='activated';
            $activated_on= Carbon::now();
            $expiry_start = Carbon::now()->addHour(24);
            $expiry_end = Carbon::now()->addYear(1);
            if(  $card_check) {
                $card_check->card_no=  $card_no;
                $card_check->card_uuid=$card_uuid;
                $card_check->name= $name;
                $card_check->phone= $mobileno;
                $card_check->balance=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                $card_check->pos_user_id=Auth::user()->id;
                $card_check->activated_on=$activated_on;
                $card_check->expiry_start= $expiry_start;
                $card_check->expiry_end=  $expiry_end;
                $card_check->status= $status;
                $card_check->save();

                $log_data = new LogValuePlusCard();
                $log_data->phone=$mobileno;
                $log_data->purchase_value=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
                $log_data->credit_value=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
                $log_data->from='pos';
                $log_data->type='purchase';
                $log_data->save();
                if($card_check){

                    return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'OTP verified,card is activated',
                  
                    ]);
                }              
                      
        }
        }
      
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
    }


       /**
         *verify card .
         * 
         * URL: api/pos/activate-start
         * METHOD: post
         *
         * JSON Input format
         * {
         *   "card_no" : "12345678",
         *   "card_uuid" : "E2tfs5244151##22g",
         *   "amount":100
         *  }
         * 
         * 
         * @param  \App\User_profile  $user_profile
         * @return \Illuminate\Http\Response
         */
      
     public function cardVerify(Request $request){

        $validator = Validator::make($request->all(), [
            // 'card_no'  => 'required',
            // 'card_uuid'  => 'required',
            'mobile' => 'required|digits_between:9,10',

         ]);
         $card_uuid=$request->card_uuid;
         $mobile=$request->mobile;
//dd($validator->messages());
//$error['0']=['phone number or card uuid is required'];
         if(!$mobile && !$card_uuid){
            return response()->json([
		        "status"=> "notok",
                "message"=> 'Validation Failed',
                'data' => 'phone number or card uuid is required',
            ]);
          //   return $this->sendNotOk('phone number or card number is required','1002');
         }
        //  if($validator->fails())
        //  {     
        //   return  $this->sendError('Validation Failed',$validator->messages());
		//  }
         try{
         $card_no=$request->card_no;
         $card_uuid=$request->card_uuid;
         $amount=$request->amount;
         $mobile=$request->mobile;

        //  if( $amount  <= 0){
        //     return  $this->sendNotOk('amount must be greater than zero','302');
        //   }
            if(  $card_uuid){
                $card_check=Card::where('card_uuid', $card_uuid)->first();
            }
            if($mobile){
                $card_check=Card::where('phone', $mobile)->first();
            }

         if(!$card_check){

            return  $this->sendNotOk('card not added','302');

         }
         
        //  $mobileno=$card_check->phone;
        //  $card_check_phone=Card::where('phone', $mobile)->first();
        //  if(!$card_check_phone){

        //     return  $this->sendNotOk('phone number is not available','302');

        //  }
         $user=User::find(Auth::user()->id);
         $user_outlet= OutletPos::where('user_id',Auth::user()->id)->first();
        //  if($card_check->outlet_code!=$user_outlet->outlet_code){

        //     return  $this->sendNotOk('outlet code is not matching','302');

        //  }       
           $country_codes_details=Country_code::find($user->country_code_id);
           $country_code = $country_codes_details->country_code;
           if(  $card_uuid){
            $card_check_status=Card::where('card_uuid', $card_uuid)->where('status','activated')->first();

           }
        if($mobile){
            $card_check_status=Card::where('phone', $mobile)->where('status','activated')->first();
        }
         if(!$card_check_status){

            return response()->json([
		    
                'status' => 'notok',
                'statuscode'    => '302',
                'message' => 'card not activated',
            ]);

         }
        //  if(!$card_check_status->user_id){
        //     return response()->json([
		    
        //         'status' => 'notok',
        //         'statuscode'    => '302',
        //         'message' => 'user not activated',
        //     ]);
        //  }

         $time_now_on= Carbon::now();
        //  $card_check_status=Card::where('card_no', $card_check_status->card_no)->where('status','activated')
        //  ->whereDate('expiry_start','>', $time_now_on)->first();
        //dd( $time_now_on);
         if( $card_check_status->expiry_end < $time_now_on){
            return  $this->sendNotOk('card is expired','302');
         }
         $time_now_check=date("Y-m-d H:i:s");
         //    $time_now_check=date("Y-m-d");
          //   $expi_start=date ('Y-m-d',strtotime($card_check->expiry_start));
            // dd($expi_start);
           // dd( $card_check->expiry_start);
             if(  $time_now_check > $card_check_status->expiry_start ){
             }else{
                return  $this->sendNotOk('card can be used after 24 hours on activation ','302');

             }
            

        //  $redeem_datas=RedeemLog::where('card_id',$card_check_status->id)->get();
        //  $transaction_data=array();
        //  //dd( $redeem_datas);
        // if(count($redeem_datas) >0 ){
        //         foreach($redeem_datas as $redeem_data){
        //             $transaction['invoice_no']=$redeem_data->invoice_no;
        //             $transaction['created_on']=$redeem_data->created_on;
        //             $transaction['amount']=$redeem_data->amount;
        //             $transaction['method']=$redeem_data->method;
        //              array_push($transaction_data,  $transaction);
        //         }

        // }
        //  if($card_check_status->balance< $amount){

        //     return response()->json([
		    
        //         'status' => 'ok',
        //         'statuscode'    => '402',
        //         'message' => 'your card balance is low',
        //     ]);

        //  }

        $smsProvider = $country_codes_details->smsProvider;
        Log::info('$smsProvider', [$smsProvider]);


        switch ($smsProvider) {
            case(\App\SettingsSmsProvider::MSG91):
                $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
            break;
            case(\App\SettingsSmsProvider::XPRESS_SMS):
                $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TWILIO):
                $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TEXT_LOCAL):
                $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::CONNECT_BIND):
                $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::I_SMART):
                $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
            break;
        }
        return response()->json([ 
            'status'	=> 'ok',
            'statuscode'=> '1003',
            'message'	=> 'OTP sent successfully',
            'sms_status' 		=> 'OTP sent successfully',
            'user_id' => $user->id,
            'data' => ['name'=>  $card_check->name,'card_no'=>  $card_check->card_no,
            'card_uuid'=>  $card_check->card_uuid,'mobile'=>  $card_check->phone,'card_expiry_end'=>  $card_check->expiry_end,
            'balance'=>  $card_check->balance]
          ]);
       

    //      $decode=json_encode($msg);
    //      $decode=json_decode($decode);
    //     // $decode1=json_decode($decode);
    //    //  dd($decode->original->status);
    //   if($decode->original->status=="notok")
    //     {
        
    //      return response()->json([ 
    //          'status'	=> 'ok',
    //          'statuscode'=> '1002',
    //          'message'	=>$decode->original->message,
    //          'user_id' => $user->id,
    //      ]);
    //     }
//dd($msg);
   
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
    }


        /**
         *cardRedeem .
         * 
         * URL: api/pos/activate-start
         * METHOD: post
         *
         * JSON Input format
         * {
         *   "card_no" : "12345678",
         *   "card_uuid" : "E2tfs5244151##22g",
         *   "otp" : "1424",
         *   "amount":100
         *  }
         * 
         * 
         * @param  \App\User_profile  $user_profile
         * @return \Illuminate\Http\Response
         */

    public function cardRedeem(Request $request){
        $validator = Validator::make($request->all(), [
            'otp' 	=> 'required',
            'amount' 	=> 'required',
            'mobile' => 'required|digits_between:9,10',
            'invoice_no' 	=> 'required',

        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }
       
        $card_no=$request->card_no;
        $card_uuid=$request->card_uuid;
        $otp=$request->otp;
        $amount=$request->amount;
        $mobile=$request->mobile;
        $invoice_no=$request->invoice_no;
        $activated_on= Carbon::now();
        if( $amount  <= 0){
            return  $this->sendNotOk('amount must be greater than zero','302');
          }
       // $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();

        $user= User::find(Auth::user()->id);
        $outlet_code= OutletPos::where('user_id',Auth::user()->id)->first();
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
       
        $country_code = $user->country_code_id;

     
      //  $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();
     
		
      $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);

        if ($otp_exist['status'] == "smserror") {
            return $this->sendNotOk('Invalid OTP', '303');
        }else{

            $card_check=Card::where('phone', $mobile)->first();
            if(!$card_check){
   
               return  $this->sendNotOk('phone number is not available','302');
   
            }
            $user_outlet= OutletPos::where('user_id',Auth::user()->id)->first();
            // if($card_check->outlet_code!=$user_outlet->outlet_code){
   
            //   return  $this->sendNotOk('outlet code is not matching','302');
   
            // }
            $card_check_status=Card::where('card_no', $card_check->card_no)->where('status','activated')->first();
         //   dd(  $card_check_status);
            if(!$card_check_status){
   
               return response()->json([
               
                   'status' => 'notok',
                   'statuscode'    => '402',
                   'message' => 'card not activated',
               ]);
   
            }

            $time_now_on= Carbon::now();
            //  $card_check_status=Card::where('card_no', $card_check_status->card_no)->where('status','activated')
            //  ->whereDate('expiry_start','>', $time_now_on)->first();
           // dd($card_check_status);
             if( $card_check_status->expiry_end < $time_now_on){
                return  $this->sendNotOk('card is expired','302');
             }
             $time_now_check=date("Y-m-d H:i:s");
         //    $time_now_check=date("Y-m-d");
          //   $expi_start=date ('Y-m-d',strtotime($card_check->expiry_start));
            // dd($expi_start);
           // dd( $card_check->expiry_start);
             if(  $time_now_check > $card_check_status->expiry_start ){
             }else{
                return  $this->sendNotOk('card is not activated','302');

             }
            // if(!$card_check_status->user_id){
            //     return response()->json([
                
            //         'status' => 'notok',
            //         'statuscode'    => '302',
            //         'message' => 'user not activated',
            //     ]);
            //  }
           

        //      if($card_check->activated_on >$activated_on){
    
        //       return response()->json([
              
        //           'status' => 'ok',
        //           'statuscode'    => '402',
        //           'message' => 'card not activated',
        //       ]);
  
        //    }
          if($card_check->balance==0){
  
              return response()->json([
		      
                  'status' => 'notok',
                  'statuscode'    => '402',
                  'message' => 'your card balance is empty',
              ]);
  
           }
          

              if(  $card_check) {

                if($card_check->balance< $amount){
                   
                    $card_balance=  (float)$amount-$card_check->balance;
                    $amount= $amount-$card_balance;
                    $card_balance=0;
                }
                else{
                    $card_balance=   $card_check->balance-(float)$amount;
                }
                $card_check->balance= $card_balance;
                $card_check->save();
                $redeem_log=new RedeemLog();
                $redeem_log->card_id= $card_check->id;
                $redeem_log->amount=$amount;
                $redeem_log->user_id=$user->id;
                $redeem_log->outlet_code=($outlet_code)?$outlet_code->outlet_code:Null;
                $redeem_log->created_on=Carbon::now();
                $redeem_log->method='deduct';
                $redeem_log->type='value_plus_card';
                $redeem_log->mode='pos';
                $redeem_log->invoice_no=$invoice_no;
                $redeem_log->save();
                $log_plus_card=LogValuePlusCard::where('phone',$mobile)->latest()->first();
                $purchase_value=$credit_value="";
                if($log_plus_card){
                    $purchase_value=$log_plus_card->purchase_value;
                    $credit_value=$log_plus_card->credit_value;
                }
                if( $redeem_log){

                    return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'OTP verified,amount redeemed',
                    'data' => ['balance'=>  $card_check->balance,"redeem_key"=>$redeem_log->id,"purchase_value"=> $purchase_value,"credit_value"=>$credit_value],

                    ]);
                }              
                      
            }
            }
         return $this->sendNotOk('Invalid OTP','304');
        
    }

    public function cardBlock(Request $request){

        //   $validator = Validator::make($request->all(), [
        //     'card_no' 	=> 'required_without:mobile',
        //     'mobile' 	=> 'required_without:card_no',
     
        // ]);
    
       
        // if($validator->fails()) {
        //     return  $this->sendError('Validation Failed',$validator->messages());
           
        // }
        $card_no=$request->card_no;
        $mobile=$request->mobile;
        if(!$mobile && !$card_no){
            return $this->sendNotOk('phone number or card number is required','1002');
        }
        $card_no=$request->card_no;
        $mobile=$request->mobile;
        if(isset($mobile)){
            $card_check=Card::where('phone', $mobile)->first();
            if(!$card_check){
   
                return  $this->sendNotOk('phone number is not available','302');
    
             }
            $card_check->status= 'blocked';
            $card_check->save();
            return response()->json([
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'card blocked successfully',

                ]);
        }
        if(isset($card_no)){
            $card_check=Card::where('card_no', $card_no)->first();
            if(!$card_check){
   
                return  $this->sendNotOk('card number is not available','302');
    
             }
            $card_check->status= 'blocked';
            $card_check->save();

                return response()->json([
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'card blocked successfully',

                ]);
                     

        }

    }
    public function redeemCancel(Request $request){

          $validator = Validator::make($request->all(), [
            'redeem_key' 	=> 'required',
     
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }
             $redeem_key=$request->redeem_key;
       
            $redeem_check=RedeemLog::find( $redeem_key);
            if(!$redeem_check){
   
                return  $this->sendNotOk('redeem details  not available','302');
    
             }

             if($redeem_check->method=="cancelled"){
   
                return  $this->sendNotOk('Refund already done','302');
    
             }
             $redeem_check->method='cancelled';
             $redeem_check->save();
             $card_check=Card::find( $redeem_check->card_id);
             $card_check->balance= $card_check->balance + $redeem_check->amount;
             $card_check->save();
             $redeem_log=new RedeemLog();
             $redeem_log->card_id= $redeem_check->card_id;
             $redeem_log->amount=$redeem_check->amount;
             $redeem_log->user_id=$redeem_check->user_id;
             $redeem_log->outlet_code=$redeem_check->outlet_code;
             $redeem_log->created_on=Carbon::now();
             $redeem_log->method='refund';
             $redeem_log->type='value_plus_card';
             $redeem_log->mode='pos';
             $redeem_log->invoice_no=$redeem_check->invoice_no;
             $redeem_log->save();
             if( $redeem_log){

                return response()->json([
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'transaction cancelled successfully',
                'data' => ['balance'=>  $card_check->balance],

                ]);
            }          
         
        
        
    }

    public function cardTransaction(Request $request){
        $card_no=$request->card_no;
        $mobile=$request->mobile;

        if(!$mobile && !$card_no){
           return response()->json([
               "status"=> "notok",
               "message"=> 'Validation Failed',
               'data' => 'phone number or card number is required',
           ]);
        }
        if(  $card_no){
            $card_check=Card::where('card_no', $card_no)->first();
        }
        if($mobile){
            $card_check=Card::where('phone', $mobile)->first();
        }

         if(!$card_check){
            return  $this->sendNotOk('card not added','302');
         }

      $redeem_datas=RedeemLog::where('card_id',$card_check->id)->orderBy('id','desc')->get();
         $transaction_data=array();
         //dd( $redeem_datas);
        if(count($redeem_datas) >0 ){
                foreach($redeem_datas as $redeem_data){
                    $transaction['invoice_no']=$redeem_data->invoice_no;
                    $transaction['created_on']=$redeem_data->created_on;
                    $transaction['amount']=number_format((float)$redeem_data->amount, 2, '.', '');
                    $transaction['method']=$redeem_data->method;
                    $transaction['key']=$redeem_data->id;
                     array_push($transaction_data,  $transaction);
                }

        }

        
         return response()->json([ 
           'status'	=> 'ok',
           'statuscode'=> '1003',
           'message'	=> 'transaction details fetched successfully',
            'data' =>  $transaction_data,
         ]);

    }
        
    public function cardAddBalance(Request $request){
        $validator = Validator::make($request->all(), [
            'otp' 	=> 'required',
     
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }

        $card_uuid=$request->card_uuid;
        $mobile=$request->mobile;

        if(!$mobile && !$card_uuid){
           return response()->json([
               "status"=> "notok",
               "message"=> 'Validation Failed',
               'data' => 'phone number or card uuid is required',
           ]);
        }
        if(  $card_uuid){
            $cards=Card::where('card_uuid', $card_uuid)->first();
        }
        if($mobile){
            $cards=Card::where('phone', $mobile)->first();
        }
        $user= User::find(Auth::user()->id);
        $otp = $request->otp;
        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
       
        $country_code = $user->country_code_id;
       

        if(!$cards){
           return  $this->sendNotOk('card not found','302');
        }

      
        // if((int)$cards->balance > 500){
        //     return  $this->sendNotOk('Add balance is permitted only for balance less than 500','302');
        //  }
        try{
    
    
        
          //  $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();
         
          $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);

          if ($otp_exist['status'] == "smserror") {
              return $this->sendNotOk('Invalid OTP', '303');
          }else{
            $expiry_end = Carbon::now()->addYear(1);
            $cards->balance=$cards->balance+Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
            $cards->expiry_end=  $expiry_end;
            $cards->save();

            $log_data = new LogValuePlusCard();
            $log_data->phone=$mobile;
            $log_data->purchase_value=Settings::where('attribute_name','value_card_price')->first()->attribute_value;
            $log_data->credit_value=Settings::where('attribute_name','value_card_credit')->first()->attribute_value;
            $log_data->from='pos';
            $log_data->type='add-balance';
            $log_data->save();
         return response()->json([ 
           'status'	=> 'ok',
           'statuscode'=> '1003',
           'message'	=> 'card balance added successfully',
         ]);
        }
        return $this->sendNotOk('Invalid OTP','304');

       } catch(\Exception $e){
           return  $this->sendNotOk('add balance failed', '303');
       }
         
    }


    public function addBalanceSms(Request $request){

        $validator = Validator::make($request->all(), [
            // 'card_no'  => 'required',
            // 'card_uuid'  => 'required',
            'mobile' => 'required|digits_between:9,10',

         ]);
         $card_uuid=$request->card_uuid;
         $mobile=$request->mobile;
//dd($validator->messages());
//$error['0']=['phone number or card uuid is required'];
         if(!$mobile && !$card_uuid){
            return response()->json([
		        "status"=> "notok",
                "message"=> 'Validation Failed',
                'data' => 'phone number or card uuid is required',
            ]);
          //   return $this->sendNotOk('phone number or card number is required','1002');
         }
        //  if($validator->fails())
        //  {     
        //   return  $this->sendError('Validation Failed',$validator->messages());
		//  }
        
         $card_no=$request->card_no;
         $card_uuid=$request->card_uuid;
         $mobile=$request->mobile;

        //  if( $amount  <= 0){
        //     return  $this->sendNotOk('amount must be greater than zero','302');
        //   }
            if(  $card_uuid){
                $cards=Card::where('card_uuid', $card_uuid)->first();
            }
            if($mobile){
                
                $cards=Card::where('phone', $request->mobile)->first();
               
            }

    
         if(!$cards){
            return  $this->sendNotOk('card not found','302');
         }
       
         if(  $card_uuid){
            $cardscards=Card::where('card_uuid', $card_uuid)->where('status','activated')->first();

           }
        if($mobile){
            $cards=Card::where('phone', $mobile)->where('status','activated')->first();
        }
         if(!$cards){

            return response()->json([
		    
                'status' => 'notok',
                'statuscode'    => '302',
                'message' => 'card not activated',
            ]);

         }
         try{

         $user=User::find(Auth::user()->id);
            
         $country_codes_details = Country_code::find($user->country_code_id);
         // Log::info('country_codes_details', [$country_codes_details]);
 
         $country_code = $country_codes_details->country_code;
        $smsProvider = $country_codes_details->smsProvider;
        Log::info('$smsProvider', [$smsProvider]);
 
 
        switch ($smsProvider) {
            case(\App\SettingsSmsProvider::MSG91):
                $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
            break;
            case(\App\SettingsSmsProvider::XPRESS_SMS):
                $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TWILIO):
                $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TEXT_LOCAL):
                $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::CONNECT_BIND):
                $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::I_SMART):
                $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
            break;
        }
        return response()->json([ 
            'status'	=> 'ok',
            'statuscode'=> '1003',
            'message'	=> 'OTP sent successfully',
            'sms_status' 		=> 'OTP sent successfully',
            'user_id' => $user->id,
            'data' => ['name'=>  $cards->name,'card_no'=>  $cards->card_no,
            'card_uuid'=>  $cards->card_uuid,'mobile'=>  $cards->phone,'card_expiry_end'=>  $cards->expiry_end,
            'balance'=>  $cards->balance]
           
          ]);

  
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
    }


}
