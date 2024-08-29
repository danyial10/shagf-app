<?php

namespace App\Http\Controllers;
use App\CommonAttributeValue;
use App\CommonItem;
use Validator;
use App\CommonAttribute;
use App\CommonAddon;
use App\ProductAddon;
use App\ProductItem;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class CommonItemController extends ApiBaseController
{
    public function commonAddonStatusUpdate(Request $request,$id)
    {   
       
        $addon = CommonAddon::findOrfail($id);
        $addon->status = $request->status;
       
        $saved = $addon->save();
       
        
        if ($saved) {
            return  $this->sendOk($addon,'Unit Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }




    public function commonAddonEdit(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
          //  'code' 						=> 'required',
          //  'price' 						=> 'required|numeric',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $addon = CommonAddon::findOrfail($request->id);
        $addon->title = $request->title;
        $addon->price = $request->price;
        $addon->code = $request->code;
        $addon->status = 'active';
        $saved = $addon->save();
       
        
        if ($saved) {
            return  $this->sendOk($addon,'Unit Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }





    public function CommonAddonStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
          //  'code' 						=> 'required',
          //  'price' 						=> 'required|numeric',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $addon = new CommonAddon;
        $addon->title = $request->title;
        $addon->price = $request->price;
        $addon->code = $request->code;
        $addon->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $addon->status = 'active';
        $saved = $addon->save();
       
        
        if ($saved) {
            return  $this->sendOk($addon,'Unit Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function commonItemList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonItem::where('country_code_id', $country_code_id)->get();
        return  $this->sendOk($item,' fetched Successfully','304');  
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function commonItemAttributeList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAttribute::where('country_code_id', $country_code_id)->get();
        return  $this->sendOk($item,' fetched Successfully','304');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function commonItemAttributeValueList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAttributeValue::where('country_code_id', $country_code_id)->get();
        return  $this->sendOk($item,' fetched Successfully','304');
    }

    public function commonItemAttributeValueListByID($id)
    {
        $item = CommonAttributeValue::where('common_attribute_id',$id)->get();
        return  $this->sendOk($item,' fetched Successfully','304');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function commonAddonList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAddon::where('country_code_id', $country_code_id)->orderBy('title', 'ASC')->get();
        return  $this->sendOk($item,' fetched Successfully','304');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function AddonList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonAddon::where('country_code_id', $country_code_id)->orderBy('id', 'DESC')->get();
        if($item->isEmpty())
        {
            $this->sendNotOk('No Addon added','302');
        }
      
        return $this->sendOk($item->toArray(), 'Addon retrieved successfully.','301');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function destroyCommonAddon($id)
    {

        $addons = ProductAddon::where('common_addon_id',$id)->get();

        if ($addons->isNotEmpty()) {
           
          return  $this->sendNotOk('Unable to perform the operation, the addon is linked to products','302');
        }
        $deleted = CommonAddon::findOrfail($id)->delete();
        if($deleted)
        {
          return  $this->sendNotOk('Addon deleted successfully','302');
        }
      
       
        
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function ListallCommonItems(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item = CommonItem::where('country_code_id', $country_code_id)->orderBy('id', 'DESC')->get();
        if($item->isEmpty())
        {
            $this->sendNotOk('No item value added','302');
        }
      
        return $this->sendOk($item->toArray(), 'item value retrieved successfully.','301');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\CommonItem  $commonItem
     * @return \Illuminate\Http\Response
     */
    public function destroyCommonItem($id)
    {

        $items = ProductItem::where('item_id',$id)->get();
        if($items->isNotEmpty())
        {
          return  $this->sendNotOk('Unable to perform the operation, this item is linked to products','302');
        }
        $deleted = CommonItem::findOrfail($id)->delete();
        if($deleted)
        {
          return  $this->sendResponse('Item  deleted successfully','302');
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




    public function commonItemEdit(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
            'code' 						=> 'required',
         //   'price' 						=> 'required|numeric',
          //'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $item = CommonItem::findOrfail($request->id);
        $item->title = $request->title;
        //$item->image = $request->image;
        $item->code = $request->code;
        // $addon->price = $request->price;
        // $addon->status = 'active';
        $saved = $item->save();
       
        
        if ($saved) {
            return  $this->sendOk($item,'Item Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }


    public function CommonItemStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required',
            'code' 						=> 'required',
          //  'price' 						=> 'required|numeric',
           // 'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $item = new Commonitem;
        $item->title = $request->title;
        $item->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $item->code = $request->code;
        // $addon->price = $request->price;
        // $addon->status = 'active';
        $saved = $item->save();
       
        
        if ($saved) {
            return  $this->sendOk($item,'Item  Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }


    public function newAttributeValueStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'attribute_id' 						=> 'required',
            'attribute_values' 						=> 'required',
        
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $attribute = CommonAttribute::find($request->attribute_id);
        if(isset($request->attribute_values)){
            foreach($request->attribute_values as $value){
                $attributeValue = new CommonAttributeValue;
                $attributeValue->title = $value['title'];
                $attributeValue->code = $value['code'];
                $attributeValue->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
              $saved =  $attribute->values()->save($attributeValue);
            }
        }
        
       
        
        if ($saved) {
            return  $this->sendOk($attributeValue,'Value  Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }



    public function viewAttributeValue($id)
    {
        
        $item = CommonAttributeValue::with('attribute')->find($id);
        if($item)
        {
            $this->sendNotOk('No Values added','302');
        }
      
        return $this->sendOk($item->toArray(), 'Item retrieved successfully.','301');
    }




    public function commonValueEditWithID(Request $request,$id)
    {   
        $validator = Validator::make($request->all(), [
           
            'attribute' 						=> 'required',
            'code' 						=> 'required',
            'title' 						=> 'required',
        
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $attribute = CommonAttributeValue::find($id);
        $attribute->title  = $request->title;
        $attribute->code  = $request->code;
        $attribute->common_attribute_id  = $request->attribute;
$saved = $attribute->save();
 
        
       
        
        if ($saved) {
            return  $this->sendOk($attribute,'Value  Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }



    
}

