<?php

namespace App\Http\Controllers;
use Validator;
use JWTAuth;
use App\DeliveryArea;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class DeliveryAreaController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function viewAllDeliveryArea()
    {
        $deliveryArea = DeliveryArea::select('id','code','name','charge')
        ->where('status', 'active')
        ->orderBy('name', 'ASC')
        ->get();
       
        if ($deliveryArea->isempty()) {
            return  $this->sendNotOk('No  area found','308');  

        }
        return  $this->sendOk($deliveryArea,'area fetched Successfully','304');  

      
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function showDeliveryCharge()
    {
        $user = JWTAuth::parseToken()->toUser();
        if(!$user){
            return  $this->sendNotOk('No  user found','31254');  
        }
       $default_address = $user->user_address->where('is_default','yes')->first();
       if(!$default_address){
        return  $this->sendNotOk('No  default address found','308');
       }
       $delivery_charge = $default_address->areaDetails;
       if (!$delivery_charge) {
        return  $this->sendNotOk('Sorry ,Delivery not available to your location','3201');  

    }
       
        
        return  $this->sendOk($delivery_charge,'Charge fetched Successfully','304');  

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function DeliveryAreaList()
    {
        
        $item = DeliveryArea::orderBy('id', 'DESC')->get();
        if($item->isEmpty())
        {
            $this->sendNotOk('No item added','302');
        }
      
        return $this->sendOk($item->toArray(), ' item retrieved successfully.','301');
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\DeliveryArea  $deliveryArea
     * @return \Illuminate\Http\Response
     */
    public function deliveryAreaStatusUpdate(Request $request,$id)
    {   
       
        $area = DeliveryArea::findOrfail($id);
        $area->status = $request->status;
       
        $saved = $area->save();
       
        
        if ($saved) {
            return  $this->sendOk($area,'Area Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\DeliveryArea  $deliveryArea
     * @return \Illuminate\Http\Response
     */
    public function destroyDeliveryLocation($id)
    {
        $deleted = DeliveryArea::findOrfail($id)->delete();
        if($deleted)
        {
            $this->sendResponse('Area Value deleted successfully','302');
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\DeliveryArea  $deliveryArea
     * @return \Illuminate\Http\Response
     */
    public function DeliveryAreaEdit(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'name' 						=> 'required',
           'code' 						=> 'required',
           'charge' 						=> 'required',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $area = DeliveryArea::findOrfail($request->id);
        $area_code_exist = DeliveryArea::where('code',$request->code)
        ->where('id','!=',$request->id)->first();
        if ( $area_code_exist) {
            return  $this->sendNotOk('This code is already exist','308');  
        }
       $area->name = $request->name;
       $area->code = $request->code;
       $area->charge = $request->charge;
       
        $saved = $area->save();
       
        
        if ($saved) {
            return  $this->sendOk($area,'Area Value Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\DeliveryArea  $deliveryArea
     * @return \Illuminate\Http\Response
     */
    public function DeliveryAreaValueStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'name' 						=> 'required',
            'code' 						=> 'required',
            'charge' 						=> 'required',
         //   'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           // 'status'        => 'required|in:active,inactive',
           
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $area_code_exist = DeliveryArea::where('code',$request->code)->first();
        if ($area_code_exist) {
            return  $this->sendNotOk('This Area code Already exist','308');  

        }
        $area = new DeliveryArea;
        $area->name = $request->name;
        $area->code = $request->code;
        $area->charge = $request->charge;
        $area->status = "active";
        
        // $addon->status = 'active';
        $saved = $area->save();
       
        
        if ($saved) {
            return  $this->sendOk($area,'Delivery Area Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
}
