<?php

namespace App\Http\Controllers;

use App\PromoCode;
use App\Order;
use App\CartGroup;
use App\CartNew;

use Validator;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Support\Facades\Log;
use JWTAuth;
use Carbon\Carbon;

class PromoCodeController extends ApiBaseController
{
    /**
     * 
        *  http://localhost:8003/api/checkPromocode
        * METHOD: POST
        * Check Promocode
        * 
        * 
        * {
        * code:"abc"
        * 
        * }
        *
     * @return \Illuminate\Http\Response
     */



    public function checkPromocode(Request $request)
    {
        $promocode = PromoCode::where('code',$request->code )
        ->where('status', 'active')
        ->first();
       
       
        if(!$promocode){
            return  $this->sendNotOk('Invalid promo code','303');
        }
        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today =  $dt->toDateString();
        $valid_from_result = $valid_from>$today; 
        
        if($valid_from_result){
            return  $this->sendNotOk('Invalid promo code','304');
        }
        $valid_to_result = $today>$valid_to; 
        if($valid_to_result){
            return  $this->sendNotOk('Promo code expired','305');
        }

        $no_of_times = $promocode->no_of_times;
                $user1 = JWTAuth::parseToken()->toUser();
                $used_count = Order::where('user_id',$user1->id)
                ->where('discount_code',$promocode->code )
                ->where('order_status_id','<>',0 )
                ->count();
            
                if($used_count>=$no_of_times){
                    return  $this->sendNotOk('Promo code has already been used','306');
                }
        

        
      
       
        return  $this->sendOk($promocode,'Promocode fetched Successfully','301');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'code' 						=> 'required',
            'status'        => 'in:active,inactive',
            'type'        => 'in:percentage,flat',
            
            'value' 					=> 'required|numeric',
            'valid_from' 				=> 'required|date',
            'valid_to' 				=> 'required|date',
            'no_of_times' 				=> 'required|integer',
            // 'first_time_user' => 'required'
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $code_exist = PromoCode::where('code', $request->code)->first();
        if( $code_exist){
            return  $this->sendNotOk('This Promocode Already exist, Please try another one','301');
        }

        $promocode = new PromoCode;
        $promocode->code = $request->code;
        $promocode->product_id = $request->product_id;
        $promocode->status = $request->status;
        $promocode->type = $request->type;
        $promocode->value = $request->value;
        $valid_from  = date('y-m-d', strtotime($request->valid_from));
        $valid_to  = date('y-m-d', strtotime($request->valid_to));
        $promocode->valid_from = $valid_from;
        $promocode->valid_to = $valid_to;
        $promocode->no_of_times = $request->no_of_times;
        $promocode->minimum_order_amount = $request->minimum_order_amount;
        $promocode->maximum_discount_amount = $request->maximum_discount_amount;
        $promocode->first_time_user = $request->first_time_user ? $request->first_time_user : "NO";
        $promocode->featured = $request->featured ? $request->featured : 'no';
       if($promocode->save()) {
        return  $this->sendOk($promocode,'Promocode added Successfully','304');  
       }


    }

    /**
     * Display the specified resource.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeShow(PromoCode $promoCode)
    {
        $promocodes = PromoCode::orderBy('id', 'DESC')->paginate(30)->toArray();
        return  $this->sendOk($promocodes,'promocodes fetched Successfully','304'); 
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeDestroy($id)
    {
        
       $promo = PromoCode::find($id);
       if(!$promo)
       {
        return  $this->sendNotOk('Invalid id','308');   
       }
       $deleted = $promo->delete();
        if ($deleted) {
            return  $this->sendResponse('Promocode Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeStatusUpdate(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
          
           
            'status'        => 'in:active,inactive',
           
            
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
         $promo = PromoCode::find($id);
         if(!$promo){
            return  $this->sendNotOk('Invalid ID','304');
        }
 
        $promo->status = $request->status;
        $saved = $promo->save();
 
        if ($saved) {
            return  $this->sendOk($promo,'promocode status Updated Successfully','309');  
        }
 
       return  $this->sendNotOk('We Cannot Process Your Request','308');  
 
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromocodeView($id)
    {
        $promo = PromoCode::find($id);
        if ($promo) {
            return  $this->sendOk($promo,'promocode fetched Successfully','304');  
        }

       return  $this->sendNotOk('No  promo  found','308');  

    }


    public function promoCodeEdit(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
           
            
            'status'        => 'in:active,inactive',
            'type'        => 'in:percentage,flat',
           
            'value' 					=> 'numeric',
            'valid_from' 				=> 'date',
            'valid_to' 				=> 'date',
            'no_of_times' 				=> 'integer',
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $promocode=PromoCode::find($id);
        if(!$promocode){
            return  $this->sendNotOk('Invalid ID','309');
        }
        if(isset($request->code)){
            $code_exist = PromoCode::where('code', $request->code)
            ->where('id' ,'!=', $id)
            ->first();
            if( $code_exist){
            return  $this->sendNotOk('This Promocode Already exist, Please try another one','301');
        }
        
        

       if(isset($request->code)){
        $promocode->code = $request->code;
       }
       if(isset($request->code)){
        $promocode->product_id = $request->product_id;
       }
       if(isset($request->status)){
        $promocode->status = $request->status;
       }
       if(isset($request->type)){
        $promocode->type = $request->type;
       }
       if(isset($request->value)){
        $promocode->value = $request->value;
       }
       if(isset($request->valid_from)){
        $promocode->valid_from = date('y-m-d', strtotime($request->valid_from));
       }
       if(isset($request->valid_to)){
        $promocode->valid_to = date('y-m-d', strtotime($request->valid_to));
       }
       if(isset($request->no_of_times)){
        $promocode->no_of_times = $request->no_of_times;
       }

       if (isset($request->minimum_order_amount)) {
            $promocode->minimum_order_amount = $request->minimum_order_amount;
       }

       if (isset($request->maximum_discount_amount)) {
            $promocode->maximum_discount_amount = $request->maximum_discount_amount;
        }
        
        $promocode->featured = $request->featured ? $request->featured : 'no';
       
       if($promocode->save()) {
        return  $this->sendOk($promocode,'Promocode Updated Successfully','304');  
       }


    }
    }
    
    public function customerPromocode(PromoCode $promoCode)
    {
        $currentDate = Carbon::now();
        
        $promocodes = PromoCode::orderBy('id', 'DESC')
        ->where('featured', 'yes')
        ->where('status', 'active')
        ->where('valid_from', '<=', $currentDate) // Check if the start date is before or equal to the current date
        ->where('valid_to', '>=', $currentDate) // Check if the expiry date is after or equal to the current date
        ->paginate(5)
        ->toArray();
        return  $this->sendOk($promocodes,'promocodes fetched Successfully','304'); 
    }
    
    public function applyPromocode(Request $request)
    {
        Log::info('promo code', $request->all());
        $validator = Validator::make($request->all(), [
            'promo_code' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();
        
        $promocode = PromoCode::where('code',$request->promo_code )
            ->where('status', 'active')
            ->first();
        
        if(!$promocode){
            return  $this->sendNotOk('Invalid promo code','303');
        }
        
        if($promocode->product_id) {
            $searchCakeId = $promocode->product_id;
            $cakeIdFound = false;
            $cart_product_ids = CartNew::select('cake_id')->where('user_id', $user->id)->get();
            
            foreach ($cart_product_ids as $item) {
                if ($item['cake_id'] == $searchCakeId) {
                    $cakeIdFound = true;
                    break; // Exit the loop since we found the cake_id
                }
            }
            
            if (!$cakeIdFound) {
                return  $this->sendNotOk('Invalid promo code','304');
            }
        }
        
        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today =  $dt->toDateString();
        $valid_from_result = $valid_from>$today; 
        
        if($valid_from_result){
            return  $this->sendNotOk('Invalid promo code','304');
        }
        $valid_to_result = $today>$valid_to; 
        if($valid_to_result){
            return  $this->sendNotOk('Promo code expired','305');
        }

        $no_of_times = $promocode->no_of_times;
        
        $used_count = Order::where('user_id',$user->id)
            ->where('discount_code',$promocode->code )
            ->where('order_status_id','<>',0 )
            ->where('order_status_id','<>',6 )
            ->count();
            
        if($used_count>=$no_of_times){
            return  $this->sendNotOk('Promo code has already been used','306');
        }
        
        $cartGroup = CartGroup::where('user_id', $user->id)->first();
        if($cartGroup) {
            $cartGroup->promo_code_id = $promocode->id;
            $cartGroup->save();
        }
        return  $this->sendOk([],'Promocode applied Successfully','200'); 
    }
    
    public function removePromocode()
    {
        $user = JWTAuth::parseToken()->toUser();
        $cartGroup = CartGroup::where('user_id', $user->id)->first();
        if($cartGroup) {
            $cartGroup->promo_code_id = null;
            $cartGroup->save();
            
            return  $this->sendOk([],'Promocode removed Successfully','200'); 
        }
        
        return  $this->sendNotOk('No cart found','306');
    }
}
