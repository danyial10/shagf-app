<?php

namespace App\Http\Controllers;
use Validator;
use App\Size;
use App\Topping;

use App\Base;
use App\Base_Price;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Topping_Price;
class SizeController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     * Display Customize sizes.
     * URL: http://localhost:8003/api/sizeDisplay/{shape}
     * URL: http://localhost:8003/api/sizeDisplay/circle
     * URL: http://localhost:8003/api/sizeDisplay/square
     * METHOD: GET
     *
     *
     * @return \Illuminate\Http\Response
     */
    public function sizeDisplay($type)
    {
        $size = Size::where('status', 'active')
        ->where('shape', $type)
        ->get();
       
       
        if($size->isEmpty()){
            return $this->sendNotOk('No Sizes', '302');
        }
        return $this->sendOk($size, 'Sizes retrieved successfully.','301');
    }

    public function sizeList($type)
    {
        $size = Size::where('shape', $type)
        ->orderBy('id','DESC')
        ->paginate(3);
       
       
        if($size->isEmpty()){
            return $this->sendNotOk('No Sizes', '302');
        }
        return $this->sendOk($size, 'Sizes retrieved successfully.','301');
    }

    /**
     * Add customization.
     * 
     * URL: http://localhost:8003/api/addCusotmization
     * 
     * METHOD: post
     * 
     * {	"shape":"circle",

	"custom_sizes":[
	
	{
		"qty":"1",
		"unit":"kg",
		"price":"100"
	},
		{
		"qty":"2",
		"unit":"kg",
		"price":"100"
	}
	
	],
	
	"custom_toppings":[
	
	{
		"title":"abc",
		"png_image":"sample.png",
		"image":"sample.jpg",
		"toppings_price":[
	
						{
							"size":"1 Kg",
							"price":"150"
							
						},
							{
							"size":"2 Kg",
							"price":"200"
							
						}
		
	
	]
},


	{
		"title":"bcd",
		"png_image":"sample.png",
		"image":"sample.jpg",
		"toppings_price":[
	
						{
							"size":"1 Kg",
							"price":"10"
							
						},
							{
							"size":"2 Kg",
							"price":"25"
							
						}
		
	
	]
}

	],
	
	"custom_bases":[
	
	{
		"title":"base 2",
		"base_image":"sample.jpg",
		"bases_price":[
	
						{
							"size":"1 Kg",
							"price":"10"
							
						},
							{
							"size":"2 Kg",
							"price":"20"
							
						}
		
	
	]
},


	{
		"title":"base2",
	
		"base_image":"sample.jpg",
		"bases_price":[
	
						{
							"size":"2 Kg",
							"price":"10"
							
						},
							{
							"size":"1 Kg",
							"price":"10"
							
						}
		
	
	]
}

	]
}
     *
     *
     * @return \Illuminate\Http\Response
     */
    public function addCustomization(Request $request)
    {   
        $messages = [
             'custom_sizes.required' => 'The Size field is required.',
             'custom_toppings.required' => 'The Topping field is required.',
             'custom_bases.required' => 'The Base field is required.',
             'custom_toppings.*.png_image.regex'=>"Invalid Image format",
             'custom_toppings.*.image.regex'=>"Invalid Image format",
             'custom_bases.*.image.regex'=>"Invalid Image format",
             'custom_sizes.*.qty.required'=>"Qty is Required in Size",
             'custom_sizes.*.price.required'=>"Price is Required in Size",
             'custom_sizes.*.unit.required'=>"Unit is Required in Size",
             'custom_toppings.*.toppings_price.*.size.required'=>"Toppings size is required",
             'custom_toppings.*.toppings_price.*.price.required'=>"Toppings price is required",
             'custom_toppings.*.title.required'=>"Topping Title field is required",
             'custom_bases.*.title.required'=>"Base Title field is required",
             'custom_bases.*.base_price.*.size.required'=>"Base size is required",
             'custom_bases.*.base_price.*.price.required'=>"Base price is required",
        ];
        $validator = Validator::make($request->all(), [
           
            'shape' 						=> 'required|in:circle,square',
            'custom_sizes' 						=> 'required',
            'custom_sizes.*.qty'        =>  'required',
            'custom_sizes.*.price'        =>  'required',
            'custom_sizes.*.unit'        =>  'required',
            'custom_toppings.*.toppings_price.*.size'        =>  'required',
            'custom_toppings.*.toppings_price.*.price'        =>  'required',
            'custom_toppings.*.title' 						=> 'required',
            'custom_bases.*.title' 						=> 'required',
            'custom_bases.*.base_price.*.size'        =>  'required',
            'custom_bases.*.base_price.*.price'        =>  'required',
            'custom_bases' 						=> 'required',
            'custom_toppings.*.png_image'        =>  [ 'regex:/\.(png)(?:[\?\#].*)?$/i'],
            'custom_toppings.*.image'        =>  [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'custom_bases.*.image'        =>  [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           
            //  'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            // 'status'        => 'required|in:active,inactive',
           
        ],$messages);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $shape = $request->shape;
        $custom_sizes = $request->custom_sizes;
        $custom_toppings = $request->custom_toppings;
        $custom_bases = $request->custom_bases;
       foreach ($custom_sizes as $custom_size) {
            $size = new Size;
            $size->size = $custom_size['qty']." ".$custom_size['unit'];
            $size->price = $custom_size['price'];
            $size->shape = $shape;
            $size->status="active";
           $size->save();
           
       }
       foreach ($custom_toppings as $custom_topping) {
           $topping = new Topping;
    
           $topping->title = $custom_topping['title'];
           $topping->png_image = $custom_topping['png_image'];
           $topping->image = $custom_topping['image'];
           $topping->shape = $shape;
           $topping->status = "active";
           if($topping->save()){
               $custom_topping_price = $custom_topping['toppings_price'];
              foreach ($custom_topping_price as $custom_topping_price) {
                $topping_price = new Topping_Price;
                $topping_price->size = $custom_topping_price['size'];
                $topping_price->price = $custom_topping_price['price'];
                $topping->toppingprices()->save($topping_price);
              }
              
           }
       }


       foreach ($custom_bases as $custom_base) {
         $base = new Base;
         $base->title= $custom_base['title'];
         $base->image = $custom_base['base_image'];
         $base->shape = $shape;
         $base->status = "active";
         if($base->save()){
             $custom_base_prices = $custom_base['bases_price'];
             foreach ($custom_base_prices as $custom_base_price) {
                $base_price = new Base_Price;
                $base_price->size=$custom_base_price['size'];
                $base_price->price=$custom_base_price['price'];
                $base->baseprice()->save($base_price);
                }
             
            }


        }
        
        






      
         return $this->sendOk($size, 'Customization added successfully.','301');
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
     * @param  \App\Size  $size
     * @return \Illuminate\Http\Response
     */
    public function show(Size $size)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Size  $size
     * @return \Illuminate\Http\Response
     */
    public function edit(Size $size)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Size  $size
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Size $size)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Size  $size
     * @return \Illuminate\Http\Response
     */
    public function destroy(Size $size)
    {
        //
    }
}
