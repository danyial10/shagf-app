<?php

namespace App\Http\Controllers;

use App\LanguagesTranslation;

use Illuminate\Http\Request;
use Validator;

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
        
    //     $data1 =  
    //     [
    //         "en" => [
    //           "page1" => [
    //               "id" => 1, 
    //               "title" => "Language Selection Page", 
    //               "translations" => [
    //                  "title" => "Choose Language", 
    //                  "text1" => "You can change this settings from Account - Language" 
    //               ] 
    //           ], 
    //           "page2" => [
    //                     "id" => 2, 
    //                     "title" => "Login Page", 
    //                     "translations" => [
    //                       "label1" => "Mobile", 
    //                       "placeholder1" => "Enter Your Mobile Number", 
    //                       "label2" => "Password", 
    //                       "placeholder2" => "Enter Your Password", 
    //                       "button1" => "Login", 
    //                       "button2" => "Register", 
    //                       "text1" => "Login with Mobile Number?", 
    //                       "text2" => "Forgot Password?", 
    //                       "text3" => "New to our app?", 
    //                       "text4" => "Need Help?", 
    //                       "text5" => "Contact Us" 
    //                     ] 
    //                  ] 
    //         ], 
    //         "ar" => [
    //                           "page1" => [
    //                              "id" => 1, 
    //                              "title" => "Language Selection Page", 
    //                              "translations" => [
    //                                 "title" => "Choose Language", 
    //                                 "text1" => "You can change this settings from Account - Language" 
    //                              ] 
    //                           ], 
    //                           "page2" => [
    //                                   "id" => 2, 
    //                                   "title" => "Login Page", 
    //                                   "translations" => [
    //                                       "label1" => "Mobile", 
    //                                       "placeholder1" => "Enter Your Mobile Number", 
    //                                       "label2" => "Password", 
    //                                       "placeholder2" => "Enter Your Password", 
    //                                       "button1" => "تسجيل الدخول", 
    //                                       "button2" => "Register", 
    //                                       "text1" => "Login with Mobile Number?", 
    //                                       "text2" => "Forgot Password?", 
    //                                       "text3" => "New to our app?", 
    //                                       "text4" => "Need Help?", 
    //                                       "text5" => "Contact Us" 
    //                                   ] 
    //                                 ] 
    //                       ] 
      
    // ]; 
    
    
        $data = LanguagesTranslation::orderBy('label')->get();
        
        $output = array();
        foreach($data as $item) {
            $translations[$item['language']][$item['page_id']]['title'] = $item['page_name'];
            $translations[$item['language']][$item['page_id']]['translations'][$item['label']] = $item['translation'];
        };
        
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
            'translation' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        $data = LanguagesTranslation::find($request->id);
        $data->translation = $request->translation;
        $data->save();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    
}
