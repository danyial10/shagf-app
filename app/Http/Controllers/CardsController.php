<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Config;
use App\User;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Validator;
use App\Card;
use Auth;
use Carbon\Carbon;
use App\Country_code;
use App\RedeemLog;
use App\OutletPos;
use Illuminate\Support\Facades\Log;
class CardsController extends ApiBaseController
{
    public function cardDetails(Request $request){
      
        
        
     
         $user=User::find(Auth::user()->id);
         $card_check=Card::where('user_id', Auth::user()->id)->first();

        //  $user_outlet= OutletPos::where('user_id',Auth::user()->id)->first();
         if(!$card_check){

            return  $this->sendNotOk('user is not linked with card','302');

         }
         $time_now_check=date("Y-m-d H:i:s");
        if(  $time_now_check < $card_check->expiry_start ){
            return  $this->sendNotOk('Card can be used after 24 hours of activation','302');
        }
         try{
         $redeem_datas=RedeemLog::where('card_id',$card_check->id)->orderBy('id','desc')->get();
         $transaction_data=array();
         //dd( $redeem_datas);
        if(count($redeem_datas) >0 ){
                foreach($redeem_datas as $redeem_data){
                    $transaction['invoice_no']=$redeem_data->invoice_no;
                    $transaction['created_on']=$redeem_data->created_on;
                    $transaction['amount']= number_format((float)$redeem_data->amount, 2, '.', '');
                    $transaction['method']=$redeem_data->method;

                     array_push($transaction_data,  $transaction);
                }

        }
         $card_data['card_no']=$card_check->card_no;
         $card_data['balance']=number_format((float)$card_check->balance, 2, '.', '');
         $card_data['activated_on']=$card_check->activated_on;
         $card_data['expiry_start']=$card_check->expiry_start;
         $card_data['expiry_end']=$card_check->expiry_end;
         $card_data['transaction_data']= $transaction_data;

         
          return response()->json([ 
            'status'	=> 'ok',
            'statuscode'=> '1003',
            'message'	=> 'card details fetched successfully',
              'data' =>  $card_data,
          ]);
         
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
          
      }


      public function cardLinkStart(Request $request){
        // $validator = Validator::make($request->all(), [
        //     'mobile' => 'required|digits_between:9,10',
        //     'card_no'  => 'required',

        //  ]);

        //  if($validator->fails())
        //  {     
        //      return  $this->sendError('Validation Failed',$validator->messages());
		//  }
         try{
        // $card_no=$request->card_no;
        
         $user=User::find(Auth::user()->id);
         $mobile=$user->mobileno;
         $country_codes_details=Country_code::find($user->country_code_id);
         $country_code = $country_codes_details->country_code;

         $card_check=Card::where('phone', $mobile)->first();
             if(!$card_check){
    
                return  $this->sendNotOk('card not added','302');
    
             }
         
         $card_check_status=Card::where('phone',$mobile)->whereNull('user_id')->where('status','activated')->first();
        
         if($card_check_status){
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
                 // 'OTP' => $msg['data'],
              ]);
           
             
           
         } else {
             return  $this->sendNotOk('card not activated','302');
         }
        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
      }

    /**
     *Activate card .
     * 
     * URL: api/pos/activate-start
     * METHOD: post
     *
     * JSON Input format
     * {
      *"mobile" : "8129527289",
      *"card_no" : "12345678",
      *"card_uuid" : "E2tfs5244151##22g",
      *"name" : "akhil",
      *"otp" : "1964"
      * }
     * 
     * 
     * @param  
     * @return \Illuminate\Http\Response
     */

      public function cardLink(Request $request){
        $validator = Validator::make($request->all(), [

            'otp' 	=> 'required'
        
  
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
           
        }
        try{
        // $card_no=$request->card_no;
        // $card_uuid=$request->card_uuid;
        // $mobileno=$request->mobile;
        $otp=$request->otp;
       // $name=$request->name;
     
        $user= User::find(Auth::user()->id);
        $mobileno=$user->mobileno;

        if(!$user){
            
            return $this->sendNotOk('Invalid User','303');
        }
       
        $card_check=Card::where('phone',$mobileno)->whereNull('user_id')->where('status','activated')->first();
        $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobileno,$user->country_code_id ,$otp);

        if ($otp_exist['status'] == "smserror") {
            return $this->sendNotOk('Invalid OTP', '303');
        }else{
        
      
        if(  $card_check) {
                $card_check->user_id=Auth::user()->id;
                $card_check->save();
                if($card_check){

                    return response()->json([
                    'status' => 'ok',
                    'statuscode'    => '402',
                    'message' => 'OTP verified,card is activated',
                  
                    ]);
                }              
                      
        } else {
            return  $this->sendNotOk('card already linked to user','302');
        }
    }
    return $this->sendNotOk('Invalid OTP','304');

        } catch(\Exception $e){
            return  $this->sendNotOk($e->getMessage(), '303');
        }
    }


    public function redeemStart(Request $request){

        try{
            $user=User::find(Auth::user()->id);
            $card_check=Card::where('user_id',$user->id)->where('status','activated')->first();
            if(!$card_check){
       
                return  $this->sendNotOk('card not added','302');
    
             }
            $mobile=$card_check->phone;
            $country_codes_details=Country_code::find($user->country_code_id);
            $time_now_on= Carbon::now();
            //  $card_check_status=Card::where('card_no', $card_check_status->card_no)->where('status','activated')
            //  ->whereDate('expiry_start','>', $time_now_on)->first();
           // dd($card_check->expiry_start );
             if( $card_check->expiry_end < $time_now_on){
                return  $this->sendNotOk('card is expired','302');
             }
             $time_now_check=date("Y-m-d H:i:s");
         //    $time_now_check=date("Y-m-d");
          //   $expi_start=date ('Y-m-d',strtotime($card_check->expiry_start));
            // dd($expi_start);
           // dd( $card_check->expiry_start);
             if(  $time_now_check > $card_check->expiry_start ){
             }else{
                return  $this->sendNotOk('card is not activated','302');

             }
             $country_codes_details=Country_code::find($user->country_code_id);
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
                    // 'OTP' => $msg['data'],
                 ]);
              
           } catch(\Exception $e){
               return  $this->sendNotOk($e->getMessage(), '303');
           }
    }

    public function cardCheck(Request $request){
        $user= User::find(Auth::user()->id);
        
        if(!$user) {
            return $this->sendNotOk('Invalid User', '1001');
        }
        
        $mobileno = $user->mobileno;
        $card_check = Card::where('phone', $mobileno)->first();
    
        if(!$card_check){
            return response()->json([ 
                'status'	=> 'ok',
                'statuscode'=> '1002',
                'message'	=> 'card is not activated',
            ]);
        }
        
        if($card_check->user_id == NULL) {
            return response()->json([ 
                'status'	=> 'ok',
                'statuscode'=> '1003',
                'message'	=> 'card is not linked',
            ]);
        }
        
        $time_now_check=date("Y-m-d H:i:s");
        if(  $time_now_check > $card_check->expiry_start ){
            return response()->json([ 
                'status'	=> 'ok',
                'statuscode'=> '1000',
                'message'	=> 'card is valid',
            ]);
            
        } else{
            return  $this->sendNotOk('card can be used after 24 hours on activation ','1004');
        }
        
        
        
      
  }

}    
