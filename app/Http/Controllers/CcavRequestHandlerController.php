<?php

namespace App\Http\Controllers;
use Validator;
use App\Base;
use Illuminate\Http\Request;
use App\Http\Controllers\PaymentCryptoController as PaymentCryptoController;
use Illuminate\Http\RedirectResponse;
use Ixudra\Curl\Facades\Curl;
use App\Order;
use JWTAuth;
use App\User;
use Datetime;

class CcavRequestHandlerController extends PaymentCryptoController
{
    
    public function index(){
      
    }

    /**
     * Process Payment to CCAveneue
     */
    public function processPayemnt($id){
        $orderCount = Order::where('id', $id)->count();
        if($orderCount > 1){
          abort(404, 'Page Not Found');
        }
        $order = Order::find($id);
        if(!$order){
          abort(404, 'Page Not Found');
        }
        
        //return $order;
 
        if($order->order_status_id==1 ||$order->order_status_id==7 ){
            
            abort(404, 'Page Not Found');
          }
        
        $merchant_id = env('HDFC_MID', '');
        $timeNow = new DateTime();
        
        // $userdetails = User::with(['userprofile' => function ($query) {           
        //     }, 'user_address' => function ($query) {
        //       $query->orderBy('id','DESC');         
        //     }])->where('id',$order->user_id)->get(); 
             $space = ", ";
        $fullAddress = $order->flat_name.$space.$order->address.$space.$order->landmark;

        
        //$customeridentifier = "CUSTCHK-".$order->id;
        $current_order = array(
            'tid' => $timeNow->getTimestamp(),
            'merchant_id'=>$merchant_id,
            'order_id'=>$order->id,
            'amount'=>$order->total_price,
            'currency'=>'INR',
            // local
            // 'redirect_url'=>'http://www.localhost:8004/api/afterpayment',
            // 'cancel_url'=>'http://www.localhost:8004/api/cancelpayment',

           // server
            'redirect_url'=> env('APP_URL', '') . 'ccavenue-india/after-payment',
            'cancel_url'=>env('APP_URL', '') . 'ccavenue-india/after-payment',
            'language'=>'EN',
            'billing_name'=>$order->name,
            'billing_address'=>$fullAddress,
            'billing_city'=> '',
            'billing_state'=>'',
            'billing_zip'=>'',
            'billing_country'=>'India',
            'billing_tel'=>$order->mobile,
            'billing_email'=>$order->email,
            'delivery_name'=>'',
            'delivery_address'=>$fullAddress,
            'delivery_city'=>'',
            'delivery_state'=>'',
            'delivery_zip'=>'',
            'delivery_country'=>'India',
            'delivery_tel'=>$order->mobile,
            'merchant_param1'=>'',
            'merchant_param2'=>'',
            'merchant_param3'=>'',
            'merchant_param4'=>'',
            'merchant_param5'=>'',
            'promo_code'=>'',
            'customer_identifier'=>$order->order_id
        );

        $merchant_data='';

        //Local
        // $working_key='C917817EBFE68B6AF2E87075FD91AFE8';//Shared by CCAVENUES
        // $access_code='AVJB02GC98BJ46BJJB';//Shared by CCAVENUES


        $working_key=env('HDFC_KEY', '');//Shared by CCAVENUES
        $access_code=env('HDFC_CODE', '');//Shared by CCAVENUES
        
        foreach ($current_order as $key => $value){
            $merchant_data.=$key.'='.$value.'&';
        }
        
        //return $merchant_data;

        $encrypted_data=PaymentCryptoController::encrypt($merchant_data,$working_key); // Method for encrypting the data.
        
        
        return view ('mkrequestccav', compact('encrypted_data','access_code'));
    }
    
    public function processPayemntUae($id){
        $orderCount = Order::where('id', $id)->count();
        if($orderCount > 1){
          abort(404, 'Page Not Found');
        }
        $order = Order::find($id);
        if(!$order){
          abort(404, 'Page Not Found');
        }
        
        //return $order;
 
        if($order->order_status_id==1 ||$order->order_status_id==7 ){
            
            abort(404, 'Page Not Found');
          }
        
        $merchant_id = config('constants.ccavenue_uae.CCAVENUE_UAE_MID');
        $timeNow = new DateTime();
        
        // $userdetails = User::with(['userprofile' => function ($query) {           
        //     }, 'user_address' => function ($query) {
        //       $query->orderBy('id','DESC');         
        //     }])->where('id',$order->user_id)->get(); 
             $space = ", ";
        $fullAddress = $order->flat_name.$space.$order->address.$space.$order->landmark;

        
        //$customeridentifier = "CUSTCHK-".$order->id;
        $current_order = array(
            'tid' => $timeNow->getTimestamp(),
            'merchant_id'=>$merchant_id,
            'order_id'=>$order->id,
            'amount'=>$order->total_price,
            'currency'=>'AED',
            // local
            // 'redirect_url'=>'http://www.localhost:8004/api/afterpayment',
            // 'cancel_url'=>'http://www.localhost:8004/api/cancelpayment',

           // server
            'redirect_url'=> env('APP_URL', '') . 'ccavenue-uae/after-payment',
            'cancel_url'=>env('APP_URL', '') . 'ccavenue-uae/after-payment',
            'language'=>'EN',
            'billing_name'=>$order->name,
            'billing_address'=>$fullAddress,
            'billing_city'=> '',
            'billing_state'=>'',
            'billing_zip'=>'',
            'billing_country'=>'United Arab Emirates',
            'billing_tel'=>$order->mobile,
            'billing_email'=>$order->email,
            'delivery_name'=>'',
            'delivery_address'=>$fullAddress,
            'delivery_city'=>'',
            'delivery_state'=>'',
            'delivery_zip'=>'',
            'delivery_country'=>'United Arab Emirates',
            'delivery_tel'=>$order->mobile,
            'merchant_param1'=>'',
            'merchant_param2'=>'',
            'merchant_param3'=>'',
            'merchant_param4'=>'',
            'merchant_param5'=>'',
            'promo_code'=>'',
            'customer_identifier'=>$order->order_id
        );

        $merchant_data='';

        //Local
        // $working_key='C917817EBFE68B6AF2E87075FD91AFE8';//Shared by CCAVENUES
        // $access_code='AVJB02GC98BJ46BJJB';//Shared by CCAVENUES


        $working_key=config('constants.ccavenue_uae.CCAVENUE_UAE_KEY');//Shared by CCAVENUES
        $access_code=config('constants.ccavenue_uae.CCAVENUE_UAE_CODE');//Shared by CCAVENUES
        
        foreach ($current_order as $key => $value){
            $merchant_data.=$key.'='.$value.'&';
        }
        
        //return $merchant_data;

        $encrypted_data=PaymentCryptoController::encrypt($merchant_data,$working_key); // Method for encrypting the data.
        
        // $encrypted_data = "445c56df829744f0049ed0b7a174f2c34ce4d826dbc869f90f67685eadeadf6186cf44e8b347e2bd636d299b03f49ed1c382cae4c240789850d46cb7fcc79909b6bf8122a8667a36b60bc99431fbc6d366d61ff7ecb7bd4fa3ccaf12a9fa9ec852b7ac370a289c6176a8258f066ac1577a487946ff193002291a148c71bdd3230984e3d570754dfc06391961a27a4a2d543e7071187de7bd6809a2be3162514663d7fe62cb2c2284fb8c4361d29093425fff9705eb5af03bea1528997b13c7b895dec0330272bb70c97d448cea08f6010e363951e42d35430e6c89ef97c35eec2c05b1d636d3310720194c7e29847ff62b46ac0f1b0d61bd2995400cbf4adddfd0f426b71095b94243626883d738695667b10120ee18c2924dafb85fe61cf4053b4538637a75202161432e5815ac1f3bd1f6570873bb9ded619fc985d3216d8dac2211af5b5cb0a17893a33b03dbeec228b5291a50a8eddcc435416b3a5b2a8a4626ad9e086cbf5b88e8f2faf2ded74ccad0620f2530bfa74ba9486444f01da62eab1940d4fdba5a00fd1f1545ff255124688dcdfc4d94d4c12ea8c81b09983b31f1aab8f2eec06f98081f59393d1eb2a17deccad10212cf5228c9e0cc59c3b056bdee9603352bb46c8808980a55a26f237cc99a96ac6cff65fe071a74b2bd428f6b210648d2aa746459469bf8974823714b298e1ea4d2ce0379b445e34517f2d6bbbbe3a1e2e1347a2737f58f4c14efec6247220f21174ddd7650d862e5866870b645688a93716865647aec734eb391ddc996f22486f300a445e3f418d467934dcc380e8388d2e03d3faa385418722010e888ee763bc7be8c0eb90188e6746c9bdfafedb31ec9a5403c452c05c8b562542fe088f838153b1251b9c6e7bc7c55e2f9fae403c7b26eeb0c68cd31cc4197b9a5442e58c3a759256d6600a0f7220c72cab0d87f0627aba14bb7bf46c9dcd4c4b8a2b799d6685cf8b298b32db6b452";
        
        
        return view ('mkrequestccavUae', compact('encrypted_data','access_code'));
    }
}
