<?php

namespace App\Http\Controllers;
use App\Cake;

use App\ProductAddon;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class ProductAddonController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function listAllAddons($id)
    {
        $addons = ProductAddon::select('id','cake_id','common_addon_id','price')
        ->with('addon_details:id,title,price')
        ->where('cake_id', $id)->get();
        // if (!$cake) {
        //     return  $this->sendNotOk('There is no active Addons','301');
        // }
        
        
        return $addons;
        
        
        // $product_items = Cake::with('cake_attributes','item_list.item_details','item_list.item_attributes.attribute_details','item_list.item_attributes.attribute_values.attribute_value_details')->find($id);


       
        // if(!$product_items)
        // {
        //     return  $this->sendNotOk('There is no active Products','301');
        // }
        // return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');  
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
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\ProductAddon  $productAddon
     * @return \Illuminate\Http\Response
     */
    public function show(ProductAddon $productAddon)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\ProductAddon  $productAddon
     * @return \Illuminate\Http\Response
     */
    public function edit(ProductAddon $productAddon)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\ProductAddon  $productAddon
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ProductAddon $productAddon)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\ProductAddon  $productAddon
     * @return \Illuminate\Http\Response
     */
    public function destroy(ProductAddon $productAddon)
    {
        //
    }
}
