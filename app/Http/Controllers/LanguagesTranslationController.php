<?php

namespace App\Http\Controllers;

use App\LanguagesTranslation;
use App\UserType;
use App\Userpermission;
use JWTAuth;
use Illuminate\Http\Request;
use Validator;
use Illuminate\Support\Facades\Log;

class LanguagesTranslationController extends ApiBaseController
{
    public function getLanguages() {
        $data = [
                    [
                    "id" => 1, 
                    "title" => "English",
                    "code" => "EN",
                    "image" => "storage/images/languages/en.png",
                    "text_direction" => "LTR"
                  ],
                  [
                    "id" => 2,
                    "title" => "Arabic",
                    "code" => "AR",
                    "image" => "storage/images/languages/ar.png",
                    "text_direction" => "RTL"
                ],
            ]; 
    return $this->sendOk($data, 'Languages fetched','301');
    }
    
    public function downloadLanguages(Request $request) {
    
        $data = LanguagesTranslation::where('component', 'customer-mobile-app')->orderBy('label')->get();
        
        // Initialize an empty array to hold the formatted data
        $translations = [];
        
        // Iterate over each row of data
        foreach ($data as $row) {
            // Extract the relevant values from the row
            $pageId = $row->page_id;
            $label = $row->label;
            $en = $row->translation;
            $ar = $row->translation_ar;
            
            // Add the English translation to the array
            $translations['en'][$pageId]['translations'][$label] = $en;
            
            // Add the Arabic translation to the array
            $translations['ar'][$pageId]['translations'][$label] = $ar;
        }
        
        return $this->sendOk($translations, 'Language file fetched','301');
    
    }
    
    public function spDownloadLanguages(Request $request) {
    
        $data = LanguagesTranslation::where('component', 'trainer-mobile-app')->orderBy('label')->get();
        
        // Initialize an empty array to hold the formatted data
        $translations = [];
        
        // Iterate over each row of data
        foreach ($data as $row) {
            // Extract the relevant values from the row
            $pageId = $row->page_id;
            $label = $row->label;
            $en = $row->translation;
            $ar = $row->translation_ar;
            
            // Add the English translation to the array
            $translations['en'][$pageId]['translations'][$label] = $en;
            
            // Add the Arabic translation to the array
            $translations['ar'][$pageId]['translations'][$label] = $ar;
        }
        
        return $this->sendOk($translations, 'Language file fetched','301');
    
    }
    
    public function adminTranslationsList(Request $request) {
        $validator = Validator::make($request->all(), [
            'page_id'  => 'required',
            'language'  => 'required',
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
         
         $data = LanguagesTranslation::
             where('page_id', $request->page_id)
             ->where('language', $request->language)
             ->orderBy('label')
             ->get();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    public function adminTranslationsPages() {
        $data = LanguagesTranslation::
             groupBy('page_id')
             ->get();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    public function adminUpdateTranslationsPage(Request $request) {
        $validator = Validator::make($request->all(), [
            'id'  => 'required',
            'translation' => 'required',
            'translation_ar' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }

         $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','languages')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        $data = LanguagesTranslation::find($request->id);
        $data->translation = $request->translation;
        $data->translation_ar = $request->translation_ar;
        $data->save();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }

    public function adminAddTranslationsPage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'page_id' => 'required|string',
            'page_name' => 'required|string',
            'label' => 'required|string',
            'translation' => 'required|string',
            'translation_ar' => 'required|string'
        ]);
        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $existingRecord = LanguagesTranslation::where('page_id', $request->page_id)
            ->where('page_name', $request->page_name)
            ->where('label', $request->label)
            ->first();

        if ($existingRecord) {
            return response()->json([
                'success' => false,
                'message' => 'This Variable is Already Exists'
            ], 400);
        }
        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','languages')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $data = new LanguagesTranslation();
        $data->page_id = $request->page_id;
        $data->page_name = $request->page_name;
        $data->label = $request->label;
        $data->translation = $request->translation;
        $data->translation_ar = $request->translation_ar;
        $data->language = "en";
        $data->component = "customer-mobile-app";
        $data->save();
        return response()->json([
        'status' => "ok",
        'message' => 'Page Translations added successfully.',
    ], 200);

    }
    
    public function updateTranslations() {
    // Retrieve all English rows
        $enRows = LanguagesTranslation::where('language', 'en')->get();
    
        // Iterate over each English row
        foreach ($enRows as $enRow) {
            // Find the corresponding Arabic row using a relationship (defined in the model)
            $arRow = LanguagesTranslation::where([
                ['language', 'ar'],
                ['page_id', $enRow->page_id],
                ['label', $enRow->label]
            ])->first();
    
            // If a corresponding Arabic row is found
            if ($arRow) {
                // Update the translation_ar column of the English row
                $enRow->translation_ar = $arRow->translation;
                $enRow->save();
    
                // Delete the Arabic row
                $arRow->delete();
            }
        }
    }

    public function admindeleteTranslationsPage($id)
    {
        
        $data = LanguagesTranslation::find($id);

        if (!$data) {
            return $this->sendNotOk($data, 'Translation not found','402');
        }

        // Delete the record
        $data->delete();

        return $this->sendOk($data, 'Translations Delete successfully','200');
    }

    public function admincomponentshowpage(Request $request)
    {
        $type = $request->type;
        $data = LanguagesTranslation::where('component',$request->type)->get();
        return $this->sendOk($data, 'Data Fetched successfully','200');
        
    }
    
    
}
