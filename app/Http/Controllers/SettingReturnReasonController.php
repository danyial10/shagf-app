<?php

namespace App\Http\Controllers;

use App\SettingReturnReason;

use Illuminate\Http\Request;
use Validator;

class SettingReturnReasonController extends ApiBaseController
{
    public function adminCancelReasonsList() {
        $data = SettingReturnReason::get();
        
        return  $this->sendOk($data,'Cancel Reasons fetched Successfully', '200');
    }
    
    public function adminCancelReason($goal_id) {
        $goal = SettingReturnReason::where('id', $goal_id)->first();
        
        return  $this->sendOk($goal,'Goals fetched Successfully', '200');
    }
    
    public function adminUpdateCancelReason(Request $request, $goal_id) {
        $validator = Validator::make($request->all(), [
            'title' => 'max:255|string',
            'title_ar' => 'max:255|string'
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $goal = SettingReturnReason::find($goal_id);
        if(!$goal){
            return  $this->sendNotOk('Invalid ID','304');
        }
        $goal->name = $request->title;
        $goal->name_ar = $request->title_ar;
        
        $saved = $goal->save();
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Updated Successfully','304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request','308');
    }
    
    public function adminCancelReasonStatusUpdate(Request $request, $goal_id)
    {   
        $validator = Validator::make($request->all(), [
            'status'        => 'in:active,inactive',
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        
        $goal = Goal::find($goal_id);
        if(!$goal){
            return  $this->sendNotOk('Invalid ID','304');
        }
        $goal->status = $request->status;
        $saved = $goal->save();
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Updated Successfully','304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request','308'); 
 
    }
    
    public function adminAddCancelReason(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           'name' => 'required|max:255|string',
           'name_ar' => 'required|max:255|string',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $goal = new SettingReturnReason;
        $goal->name = $request->name;
        $goal->name_ar = $request->name_ar;
        $saved = $goal->save();

       
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
}
