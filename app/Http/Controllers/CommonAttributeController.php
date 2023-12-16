<?php

namespace App\Http\Controllers;
use Validator;
use App\CommonAttribute;
use App\ProductItemAttribute;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class CommonAttributeController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function AttributeList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAttribute::where('country_code_id', $country_code_id)->orderBy('id', 'DESC')->get();
        if($item->isEmpty())
        {
            $this->sendNotOk('No attribute added','302');
        }
      
        return $this->sendOk($item->toArray(), 'attribute retrieved successfully.','301');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function destroyCommonAttribute($id)
    {

        $attributes = ProductItemAttribute::where('common_attribute_id',$id)->get();
        if($attributes->isNotEmpty())
        {
          return  $this->sendNotOk('Unable to perform the operation, this attribute is linked to product','302');
        }
        $deleted = CommonAttribute::findOrfail($id)->delete();
        if($deleted)
        {
         return   $this->sendResponse('Attribute deleted successfully','302');
        }
      
       
        
    }

    // public function commonAttributeStatusUpdate(Request $request,$id)
    // {   
       
    //     $attribute = CommonAttribute::findOrfail($id);
    //     $attribute->status = $request->status;
       
    //     $saved = $attribute->save();
       
        
    //     if ($saved) {
    //         return  $this->sendOk($attribute,'Attribute Updated Successfully','304');  
    //     }

    //    return  $this->sendNotOk('We Cannot Process Your Request','308');  

    // }




    public function commonAttributeEdit(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
         //   'price' 						=> 'required|numeric',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $attribute = CommonAttribute::findOrfail($request->id);
        $attribute->title = $request->title;
        // $addon->price = $request->price;
        // $addon->status = 'active';
        $saved = $attribute->save();
       
        
        if ($saved) {
            return  $this->sendOk($attribute,'Attribute Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }





    public function CommonAttributeStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
          //  'price' 						=> 'required|numeric',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $attribute = new CommonAttribute;
        $attribute->title = $request->title;
        $attribute->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        // $addon->price = $request->price;
        // $addon->status = 'active';
        $saved = $attribute->save();
       
        
        if ($saved) {
            return  $this->sendOk($attribute,'Attribute Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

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
     * @param  \App\CommonAttribute  $commonAttribute
     * @return \Illuminate\Http\Response
     */
    public function show(CommonAttribute $commonAttribute)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\CommonAttribute  $commonAttribute
     * @return \Illuminate\Http\Response
     */
    public function edit(CommonAttribute $commonAttribute)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonAttribute  $commonAttribute
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CommonAttribute $commonAttribute)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\CommonAttribute  $commonAttribute
     * @return \Illuminate\Http\Response
     */
    public function destroy(CommonAttribute $commonAttribute)
    {
        //
    }
}
