<?php

namespace App\Http\Controllers;

use App\Topping;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class ToppingController extends ApiBaseController
{
     /**
     * Display a listing of the resource.
     * Display Customize sizes.
     * URL: http://localhost:8003/api/toppingsDisplay
     * 
     *  {
         	"size": "1 Kg",
         	"shape":"square" //circle
         }
     * 
     * 
     * METHOD: post
     *
     *
     * @return \Illuminate\Http\Response
     */
    public function toppingsDisplay(Request $request)
    {
        // $toppings = Topping::with('toppingprices')->where('status', 'active')
        // ->where('shape', $type)
        // ->get();
        $size = $request->size;
        $type = $request->shape;
        
        $toppings = Topping::with(['toppingprices' => function ($query)use ($size) {
            $query->where('size',$size); // fields from product table
            
              // fields from images table, 
            
            }])->where('status', 'active')
            ->where('shape', $type)
            ->get(); // fields from Product_category table
            
           
        if($toppings->isEmpty()){
            return $this->sendNotOk('No toppings', '302');
        }
        return $this->sendOk($toppings, 'toppings retrieved successfully.','301');
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function toppingList($type)
    {
        $topping = Topping::with('toppingprices')
        ->orderBy('id', 'DESC')
        ->where('shape', $type)
        ->paginate(3);
       
       
        if($topping->isEmpty()){
            return $this->sendNotOk('No topping', '302');
        }
        return $this->sendOk($topping, 'topping retrieved successfully.','301');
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
     * @param  \App\Topping  $topping
     * @return \Illuminate\Http\Response
     */
    public function show(Topping $topping)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Topping  $topping
     * @return \Illuminate\Http\Response
     */
    public function edit(Topping $topping)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Topping  $topping
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Topping $topping)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Topping  $topping
     * @return \Illuminate\Http\Response
     */
    public function destroy(Topping $topping)
    {
        //
    }
}
