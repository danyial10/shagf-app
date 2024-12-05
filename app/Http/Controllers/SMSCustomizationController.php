<?php

namespace App\Http\Controllers;

use App\SMStext;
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
            'translation_en' => 'required',
            'translation_ar' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        $data = SMStext::find($request->id);

        $data->translation_en = $request->translation_en;
        $data->translation_ar = $request->translation_ar;
        $data->key = $request->key;
        $data->save();
             
        return $this->sendOk($data, 'SMS Data is Updated','301');
    }

    
}



?>