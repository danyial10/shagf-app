<?php

namespace App\Http\Controllers;

use App\Order;
use Carbon\Carbon;
use App\OrderReturn;
use App\ReturnHistory;
use App\OrderReturnItem;
use App\SettingReturnReason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\ApiBaseController;

class OrderReturnController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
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
    public function store(Request $request)
    {

        // dd(request()->all());
       
      

        // return $this->sendResponse('Return Initiated successfully','301');

       $user = JWTAuth::parseToken()->toUser(); 
      
        if(!$user){
            return  $this->sendNotOk('You are not authorized to access','302');  
        }
        $order = Order::where(['user_id'=>$user->id,'order_id'=>$request->order_id])->first();
        if(!$order){
            return  $this->sendNotOk('No order found','302');  
        }
        $new_date =  Carbon::parse($order->created_at);
        
        if(!$new_date->addDay()->gte(Carbon::now())){
            return  $this->sendNotOk('Return period is over!','302'); 
        }
       
       
        if($order->user->id!=$user->id){
            return  $this->sendNotOk('You are not authorized to access','302');  
        }
        if($order){

            DB::beginTransaction();
           try {
            $orderReturn = new OrderReturn();
            $orderReturn->order_id = $order->id;
            $orderReturn->user_id = $user->id;
            $orderReturn->return_status = 'initiated';
            $orderReturn->save();

            if($orderReturn){
                $order_return_items = $request->return_items;

                foreach($order_return_items as $item){
                    $order_return_store = new OrderReturnItem();
                    $order_return_store->order_item_id = $item['product_id'];
                    $order_return_store->order_return_id = $orderReturn->id;
                    $order_return_store->order_setting_return_reason_id = $item['reason_id'];
                    $order_return_store->save();
                    

                }

                $orderHistory = new ReturnHistory();
                $orderHistory->return_id = $orderReturn->id;
                $orderHistory->return_status = $orderReturn->return_status;
                $orderHistory->save();
                DB::commit();
                return $this->sendResponse('Return Initiated successfully','301');

            }
        }
        catch (\Exception $e) {
            DB::rollback();

            return  $this->sendNotOk('Something went wrong, Please try again','302');  
           
        }
            
        }

        
       



      
    }
    public function getAllReturnReason(){
        $reason = SettingReturnReason::where('status','active')->get();
        if ($reason->isEmpty()) {
            return  $this->sendNotOk('There is no data','303');
        }
        return $this->sendOk($reason,'Data fetched Successfuly',200);

    }
    public function getReturnHistory(Request $request,$return_id){

        $user = JWTAuth::parseToken()->toUser(); 
      
        if(!$user){
            return  $this->sendNotOk('You are not authorized to access','302');  
        }
        
        $order_return = OrderReturn::with('returnHistory')->where('id',$return_id)->first();
        if(!$order_return){
            return  $this->sendNotOk('No Return Initiated!','302');
        }
        
       $return_history =  ReturnHistory::where('return_id',$order_return->id)->get();

       return $this->sendOk($return_history,'Data fetched Successfuly',200);



    }


    public function ReturnLists()
    {

        $orders = OrderReturn::with('order', 'user','user.userprofile','user.countrycode')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Order Return fetched Successfully', '304');

    }

    public function changeReturnStatus($return_id){
            // dd($return_id);
        $user = JWTAuth::parseToken()->toUser(); 
        // dd($user);
        if(!$user){
            return  $this->sendNotOk('You are not authorized to access','302');  
        }
        $return = OrderReturn::where(['id' =>$return_id ])->first();
       
        if(!$return){
            return  $this->sendNotOk('No Return Found!','302');
        }

        $return->return_status = request()->status;
        $return->save();

        ReturnHistory::create([
                'return_id' => $return->id,
                'return_status' => request()->status
        ]);

        return $this->sendResponse('Return Status Changed successfully','301');

    }


    /**
     * Display the specified resource.
     *
     * @param  \App\OrderReturn  $orderReturn
     * @return \Illuminate\Http\Response
     */
    public function show(OrderReturn $orderReturn)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\OrderReturn  $orderReturn
     * @return \Illuminate\Http\Response
     */
    public function edit(OrderReturn $orderReturn)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\OrderReturn  $orderReturn
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, OrderReturn $orderReturn)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\OrderReturn  $orderReturn
     * @return \Illuminate\Http\Response
     */
    public function destroy(OrderReturn $orderReturn)
    {
        //
    }
}
