<?php

namespace App\Http\Controllers;
use Validator;
use App\OrderRating;
use App\OrderRatingFoodAttributes;

use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\OrderRatingDeliveryAttribute;
class OrderRatingController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     *
      {			"order_id": "3",
          "food_rating": "3",
           "delivery_rating": "4",
            "suggestions": "nice food",
            "food_attributes":[
            	"abc","bcd"
            	],
            	 "delivery_attributes":[
            	"efg","hij"
            	]
        				
 }

     */
    public function addNewOrderRating(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'food_rating' 						=> 'required',
            'delivery_rating' 						=> 'required',
            
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $orderRating = new OrderRating;
        $orderRating->food_rating = $request->food_rating;
        $orderRating->order_id = $request->order_id;
        $orderRating->delivery_rating = $request->delivery_rating;
        if(isset($request->suggestions)){
            $orderRating->suggestions = $request->suggestions;
        }
       $saved =  $orderRating->save();
        if($saved){
            if($request->food_attributes){
               foreach ($request->food_attributes as $foodAttribute) {
                   $foodRatingAttribute = new OrderRatingFoodAttributes;
                   $foodRatingAttribute->title = $foodAttribute;
                   $orderRating->rating_food_attribute()->save($foodRatingAttribute);
               }
            }


            if($request->delivery_attributes){
                foreach ($request->delivery_attributes as $deliverAttribute) {
                    $deliveryRatingAttribute = new OrderRatingDeliveryAttribute;
                    $deliveryRatingAttribute->title = $deliverAttribute;
                    $orderRating->rating_delivery_attribute()->save($deliveryRatingAttribute);
                }
             }
        if ($saved) {
                    return  $this->sendOk($orderRating,'Feedback added successfully','303');
                }
                return  $this->sendNotOk('Something Went wrong','302');



        }



     
        
        // $order_details =  Order_item::with('options')->find($id);
       
        // if (!$order_details) {
        //     return  $this->sendNotOk('There is no such orders','303');
        // }
        // return  $this->sendOk($order_details,'Order Fetched Successfully','302');
        
    }


    public function DisplayRatingbyID($id)
    {
      //  $user = JWTAuth::parseToken()->toUser(); 
        
        $rating =  OrderRating::with('rating_food_attribute','rating_delivery_attribute')->find($id);
        if (!$rating) {
            return  $this->sendNotOk('There is no such orders','303');
        }
        
        
        // if($user->id!=$user_orders->user_id)
        // {
        //     return  $this->sendNotOk('No permission','301');  
        // }
       
        return  $this->sendOk($rating,'Rating Fetched Successfully','302');
        
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function RatingList()
    {
       
        $rating = OrderRating::with('rating_food_attribute','rating_delivery_attribute','order.user.userprofile')->orderBy('id', 'DESC')->paginate(30)->toArray();
        return  $this->sendOk($rating,'Rating  fetched Successfully','304');  
        
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\OrderRating  $orderRating
     * @return \Illuminate\Http\Response
     */
    public function show(OrderRating $orderRating)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\OrderRating  $orderRating
     * @return \Illuminate\Http\Response
     */
    public function edit(OrderRating $orderRating)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\OrderRating  $orderRating
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, OrderRating $orderRating)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\OrderRating  $orderRating
     * @return \Illuminate\Http\Response
     */
    public function destroy(OrderRating $orderRating)
    {
        //
    }
}
