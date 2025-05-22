<?php

namespace App\Http\Controllers;

use App\SettingReturnReason;
use App\UserType;
use App\Userpermission;
use JWTAuth;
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

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cancellation_reasons')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $goal->name = $request->title;
        $goal->name_ar = $request->title_ar;
        $goal->status = $request->status;
        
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
        
        $goal = SettingReturnReason::find($goal_id);
        if(!$goal){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cancellation_reasons')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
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

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cancellation_reasons')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        $goal = new SettingReturnReason;
        $goal->name = $request->name;
        $goal->name_ar = $request->name_ar;
        $goal->status = $request->status;
        $saved = $goal->save();

       
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
}
