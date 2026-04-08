<?php

namespace App\Http\Controllers;

use App\SMStext;
use App\NotificationCampaign;
use App\UserType;
use App\Userpermission;
use JWTAuth;
use Illuminate\Http\Request;
use Validator;

class SMSCustomizationController extends ApiBaseController
{

    public function adminsmsList(Request $request) {
        $validator = Validator::make($request->all(), [
            'page_id'  => 'required',
            // 'language'  => 'required',
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }

         $data = SMStext::
             where('page_name', $request->page_id)
             ->get();
             
        return $this->sendOk($data, 'SMS fetched','301');
    }
    
    public function adminsms() {
        $data = SMStext::select('page_name')->distinct()->get();
             
        return $this->sendOk($data, 'SMS fetched','301');
    }
    
    public function adminUpdatesmsPage(Request $request) {
        $validator = Validator::make($request->all(), [
            'id'  => 'required',
            'translation' => 'required',
            'translation_ar' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        $data = SMStext::find($request->id);

        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','sms_notifications')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $data->translation = $request->translation;
        $data->translation_ar = $request->translation_ar;
        $data->key = $request->key;
        $data->save();
             
        return $this->sendOk($data, 'SMS Data is Updated','301');
    }


    public function adminUpdatecustomsms(Request $request) {
        $validator = Validator::make($request->all(), [
            'id'  => 'required',
            'message_en' => 'required',
            'message_ar' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        $data = NotificationCampaign::find($request->id);

        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','sms_notifications')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $data->message_en = $request->message_en;
        $data->message_en = $request->message_en;
        $data->title = $request->title;
        $data->start_date = $request->start_date;
        $data->end_date = $request->end_date;
        $data->is_active = 1;
        $data->save();
             
        return $this->sendOk($data, 'Custom Message Updated','301');
    }

    public function admincustomsmsList() {
        $data = NotificationCampaign::get();
             
        return $this->sendOk($data, 'Custom Message fetched successfully','301');
    }

    
}



?>