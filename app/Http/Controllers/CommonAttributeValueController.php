<?php

namespace App\Http\Controllers;
use Validator;
use App\CommonAttributeValue;
use App\ProductItemAttributeValue;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class CommonAttributeValueController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function AttributeValueList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAttributeValue::with('attribute')
            ->where('country_code_id', $country_code_id)
            ->orderBy('id', 'DESC')->get();
        if($item->isEmpty())
        {
            $this->sendNotOk('No attribute value added','302');
        }
      
        return $this->sendOk($item, 'attribute value retrieved successfully.','301');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function destroyCommonAttributeValue($id)
    {
        $values = ProductItemAttributeValue::where('common_value_id',$id)->get();
        if($values->isNotEmpty())
        {
            return  $this->sendNotOk('Unable to perform the operation, this attribute is linked to product','302');
        }

        $deleted = CommonAttributeValue::findOrfail($id)->delete();
        if($deleted)
        {
         return   $this->sendResponse('Attribute Value deleted successfully','302');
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




    public function commonAttributeValueEdit(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
           'code' 						=> 'required',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $attributevalue = CommonAttributeValue::findOrfail($request->id);
        $attributevalue->title = $request->title;
        $attributevalue->code = $request->code;
        // $addon->price = $request->price;
        // $addon->status = 'active';
        $saved = $attributevalue->save();
       
        
        if ($saved) {
            return  $this->sendOk($attributevalue,'Attribute Value Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }





    public function CommonAttributeValueStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
            'code' 						=> 'required',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $attributevalue = new CommonAttributeValue;
        $attributevalue->title = $request->title;
         $attributevalue->code = $request->code;
        // $addon->status = 'active';
        $saved = $attributevalue->save();
       
        
        if ($saved) {
            return  $this->sendOk($attributevalue,'Attribute value Added Successfully','304');  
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
     * @param  \App\CommonAttributeValue  $commonAttributeValue
     * @return \Illuminate\Http\Response
     */
    public function show(CommonAttributeValue $commonAttributeValue)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\CommonAttributeValue  $commonAttributeValue
     * @return \Illuminate\Http\Response
     */
    public function edit(CommonAttributeValue $commonAttributeValue)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonAttributeValue  $commonAttributeValue
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CommonAttributeValue $commonAttributeValue)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\CommonAttributeValue  $commonAttributeValue
     * @return \Illuminate\Http\Response
     */
    public function destroy(CommonAttributeValue $commonAttributeValue)
    {
        //
    }
}
