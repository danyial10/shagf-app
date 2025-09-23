<?php

namespace App\Http\Controllers;

use App\Settings;
use App\User;
use App\DeliverySchedule;
use App\Country_code;
use App\HelpRequest;
use App\LoyaltyPointsLog;
use App\User_profile;
use App\UserType;
use App\Userpermission;
use App\LanguagesTranslation;
use JWTAuth;
use Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use App\Http\Controllers\ApiBaseController as ApiBaseController;

class SettingsController extends ApiBaseController
{
    /**
     * Display Common delivery charge.
     * URL: http://localhost:8003/api/showDeliveryCharge
     * METHOD: GET
     *t
     * @return \Illuminate\Http\Response
     */
    public function showDeliveryCharge()
    {
        $delivery_charge    =  Settings::where('attribute_name','Delivery Charge')->first();
        if(!$delivery_charge){
            return $this->sendNotOk('No Deliery Charges added', '302');
        }
        return $this->sendOk($delivery_charge, 'Delivery Charge retrieved successfully.','301');
    }


    /**
     * Display Common delivery charge.
     * URL: http://localhost:8003/api/showDesignCharge
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showDesignCharge()
    {
        $design_charge    =  Settings::where('attribute_name','design_charge')->first();
        if(!$design_charge){
            return $this->sendNotOk('No design_charge added', '302');
        }
        return $this->sendOk($design_charge, 'design_charge retrieved successfully.','301');
    }



    /**
     * Display Call us.
     * URL: http://localhost:8003/api/showCallus
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showCallus()
    {
        $details    =  Settings::where('attribute_name','Call_us')->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }


     /**
     * Display Contact us.
     * URL: http://localhost:8003/api/showContactus
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showContactus()
    {
        $details    =  Settings::where('attribute_name','Contact_us')->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

     /**
     * Display Contact us.
     * URL: http://localhost:8003/api/showAboutus
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showAboutus()
    {
        $details    =  Settings::where('attribute_name','about_us')
       ->orwhere('attribute_name','about_us_image')->get();
        if($details->isEmpty()){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    /**
     * Display Contact us.
     * URL: http://localhost:8003/api/showAndroidVersion
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showAndroidVersion()
    {
        $details    =  Settings::where('attribute_name','android app version')
       ->orwhere('attribute_name','android app version priority')->get();
        if($details->isEmpty()){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    /**
     * Display Contact us.
     * URL: http://localhost:8003/api/showIOSVersion
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showIOSVersion()
    {
        $details    =  Settings::where('attribute_name','ios app version')
       ->orwhere('attribute_name','ios app version priority')->get();
        if($details->isEmpty()){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

     /**
     * Display Contact us.
     * URL: http://localhost:8003/api/showTerms
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function showTerms(Request $request)
    {
        if($request->language == 'ar')
        {
            $details    =  LanguagesTranslation::where('label','Terms')->value('translation_ar');
        }
        else
        {
            $details    =  LanguagesTranslation::where('label','Terms')->value('translation');
        }

        
           
        
        
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }



    public function privacypolicy(Request $request)
    {
         if($request->language == 'ar')
        {
            $details    =  LanguagesTranslation::where('label','Privacy')->value('translation_ar');
        }
        else
        {
            $details    =  LanguagesTranslation::where('label','Privacy')->value('translation');
        }
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function nowyourrights(Request $request)
    {
        if($request->language == 'ar')
        {
            $details    =  LanguagesTranslation::where('label','amright')->value('translation_ar');
        }
        else
        {
            $details    =  LanguagesTranslation::where('label','amright')->value('translation');
        }
       
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function showRefundPolicy()
    {
        $details    =  Settings::where('attribute_name','Refund Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function showCancelPolicy()
    {
        $details    =  Settings::where('attribute_name','Cancel Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function showDeliveryAndShipPolicy()
    {
        $details    =  Settings::where('attribute_name','Ship and Delivery Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function DisplayDeliveryCharge()
    {
        $delivery_charge    =  Settings::where('attribute_name','Delivery Charge')->first();
        if(!$delivery_charge){
            return $this->sendNotOk('No Deliery Charges added', '302');
        }
        return $this->sendOk($delivery_charge, 'Delivery Charge retrieved successfully.','301');
    }




    public function UpdateDeliveryCharge(Request $request)
    {
        $delivery_charge    =  Settings::where('attribute_name','Delivery Charge')->first();

        if(!$delivery_charge){
            return $this->sendNotOk('No Deliery Charges added', '302');
        }
        $delivery_charge->attribute_value = $request->delivery_charge;
       $saved = $delivery_charge->save();
        if($saved){
            return $this->sendOk($delivery_charge, 'Delivery Charge Updated successfully.','301');
        }

    }

    /**
     * update design charge.
     *

     * URL: http://localhost:8003/api/toppingsDisplay
     *
     *  {

         	"design_charge":"10"
         }
     *
     *
     * METHOD: post
     */
    public function UpdateDesignCharge(Request $request)
    {
        $design_charge    =  Settings::where('attribute_name','design_charge')->first();

        if(!$design_charge){
            return $this->sendNotOk('no design_charge added', '302');
        }
        $design_charge->attribute_value = $request->design_charge;
       $saved = $design_charge->save();
        if($saved){
            return $this->sendOk($design_charge, 'design charge Updated successfully.','301');
        }

    }


   /* {
        "about_us":"abc ",
        "image":"abc.jpg "
    }

*/

public function updateAndroidVersion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'priority'  => 'required',
            'version'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }


        if($request->version){
            $version    =  Settings::where('attribute_name','android app version')
            ->update(['attribute_value' => $request->version]);
            if(!$version){
                return $this->sendNotOk('no version added', '302');
            }


        }

        if($request->priority){
            $priority    =  Settings::where('attribute_name','android app version priority')
            ->update(['attribute_value' => $request->priority]);
            if(!$priority){
                return $this->sendNotOk('no priority added', '303');
            }


        }
        return $this->sendOk($version, 'Updated successfully.','301');
    }

    public function updateIOSVersion(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'priority'  => 'required',
            'version'  => 'required',
         ]);

         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }

        if($request->version){
            $version    =  Settings::where('attribute_name','ios app version')
            ->update(['attribute_value' => $request->version]);
            if(!$version){
                return $this->sendNotOk('no version added', '302');
            }
        }

        if($request->priority){
            $priority    =  Settings::where('attribute_name','ios app version priority')
            ->update(['attribute_value' => $request->priority]);
            if(!$priority){
                return $this->sendNotOk('no priority added', '303');
            }
        }
        return $this->sendOk($version, 'Updated successfully.','301');
    }

    public function updateAboutUs(Request $request)
    {
        $validator = Validator::make($request->all(), [
            //'image'  => 'required',
            'about_us'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }


        if($request->about_us){
            $about    =  Settings::where('attribute_name','about_us')
            ->update(['attribute_value' => $request->about_us]);
            if(!$about){
                return $this->sendNotOk('no about_us added', '302');
            }


        }

        if($request->image){
            $about_image    =  Settings::where('attribute_name','about_us_image')
            ->update(['attribute_value' => $request->image]);
            if(!$about_image){
                return $this->sendNotOk('no about_us_image added', '302');
            }


        }
        return $this->sendOk($about, 'about us Updated successfully.','301');
    }
    /**
     * Display the specified resource.
     *
     * @param  \App\Settings  $settings
     * @return \Illuminate\Http\Response
     */
    public function updateContactUs(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'contact'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->contact){
            $contact = Settings::where('attribute_name', 'Contact_us')
            ->update(['attribute_value' => $request->contact]);
        if($contact){
            return $this->sendResponse('Contact Us Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Settings  $settings
     * @return \Illuminate\Http\Response
     */
    public function updateCallUs(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'contact'  => 'required',

         ]);

         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

         }
        if($request->contact){
            $contact = Settings::where('attribute_name', 'Call_us')
            ->update(['attribute_value' => $request->contact]);
        if($contact){
            return $this->sendResponse('Call Us Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }

/*
    {
        "terms":"abc dfdfdf ffds dad   "

    }
*/
    public function updateTerms(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'terms'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->terms){
            $contact = Settings::where('attribute_name', 'Terms')
            ->update(['attribute_value' => $request->terms]);
        if($contact){
            return $this->sendResponse('Terms Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Settings  $settings
     * @return \Illuminate\Http\Response
     */
    public function displayCancelPolicy()
    {
        $details    =  Settings::where('attribute_name','Cancel Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }


    public function displayRefundPolicy()
    {
        $details    =  Settings::where('attribute_name','Refund Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function displayDeliveryPolicy()
    {
        $details    =  Settings::where('attribute_name','Ship and Delivery Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }

    public function displayPrivacyPolicy()
    {
        $details    =  Settings::where('attribute_name','Privacy Policy')
       ->first();
        if(!$details){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }



    public function updateCancelPolicy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'policy'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->policy){
            $policyupdated = Settings::where('attribute_name', 'Cancel Policy')
            ->update(['attribute_value' => $request->policy]);
        if($policyupdated){
            return $this->sendResponse('Policy Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }



    public function updateRefundPolicy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'policy'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->policy){
            $policyupdated = Settings::where('attribute_name', 'Refund Policy')
            ->update(['attribute_value' => $request->policy]);
        if($policyupdated){
            return $this->sendResponse('Policy Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }

    public function updateDeliveryPolicy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'policy'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->policy){
            $policyupdated = Settings::where('attribute_name', 'Ship and Delivery Policy')
            ->update(['attribute_value' => $request->policy]);
        if($policyupdated){
            return $this->sendResponse('Policy Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Settings  $settings
     * @return \Illuminate\Http\Response
     */
    public function updatePrivacyPolicy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'policy'  => 'required',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        if($request->policy){
            $policyupdated = Settings::where('attribute_name', 'Privacy Policy')
            ->update(['attribute_value' => $request->policy]);
        if($policyupdated){
            return $this->sendResponse('Policy Updated successfully.','301');
        }
        }

        return $this->sendNotOk('Something went wrong', '302');
    }



    // public function ContactUsMessage(Request $request)
    // {
    //     if($request->terms){
    //         $contact = Settings::where('attribute_name', 'Terms')
    //         ->update(['attribute_value' => $request->terms]);
    //     if($contact){
    //         return $this->sendResponse('Terms Updated successfully.','301');
    //     }
    //     }

    //     return $this->sendNotOk('Something went wrong', '302');
    // }



    public function DisplayTiming()
    {
        $timing = Settings::where('attribute_name', 'opening_time')
        ->orWhere('attribute_name','opening_time_section')
        ->orWhere('attribute_name','closing_time')
        ->orWhere('attribute_name','closing_time_section')
        ->get();

        if($timing->isEmpty())
        {

            return  $this->sendNotOk('There is no Timing','301');
        }
        return $this->sendOk($timing, 'details retrieved successfully.','301');
    }


    public function updateTiming(Request $request)
    {

        $validator = Validator::make($request->all(), [

            'opening_time'  => 'required',
            'opening_time_section'  => 'required',
            'closing_time'  => 'required',
            'closing_time_section'  => 'required',

         ]);

         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

         }

         $openingTime = Settings::where('attribute_name','opening_time')->first();
         if(!$openingTime){
            return $this->sendNotOk('Opening_time not exists', '302');
         }
         $openingTime->attribute_value = $request->opening_time;
         $openingTimeSaved = $openingTime->save();

         $openingTimeSection = Settings::where('attribute_name','opening_time_section')->first();
         if(!$openingTimeSection){
            return $this->sendNotOk('Opening_time Section not exists', '302');
         }
         $openingTimeSection->attribute_value = $request->opening_time_section;
         $openingTimeSectionSaved = $openingTimeSection->save();


         $closingTime = Settings::where('attribute_name','closing_time')->first();
         if(!$closingTime){
            return $this->sendNotOk('Closing_time not exists', '302');
         }
         $closingTime->attribute_value = $request->closing_time;
         $closingTimeSaved = $closingTime->save();

         $closingTimeSection = Settings::where('attribute_name','closing_time_section')->first();
         if(!$closingTimeSection){
            return $this->sendNotOk('closing Time Section Section not exists', '302');
         }
         $closingTimeSection->attribute_value = $request->closing_time_section;
         $closingTimeSectionSaved = $closingTimeSection->save();





        if($openingTimeSaved && $closingTimeSaved && $openingTimeSectionSaved && $closingTimeSectionSaved){
            return $this->sendResponse('Timing Changed successfully.','301');
        }


        return $this->sendNotOk('Something went wrong', '302');
    }




    //update min order amount
    public function UpdateMinOrderAmount(Request $request)
    {

        $validator = Validator::make($request->all(), [

            'minimum_order_amount'  => 'required',


         ]);

         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

         }
        $orderMin    =  Settings::where('attribute_name','minimum_order_amount')->first();

        if(!$orderMin){
            return $this->sendNotOk('no minimum_order_amount added', '302');
        }
        $orderMin->attribute_value = $request->minimum_order_amount;
       $saved = $orderMin->save();
        if($saved){
            return $this->sendOk($orderMin, 'Minimum order amount  Updated successfully.','301');
        }

    }

    //update min order amount
    public function UpdateInstantDeliveryCharge(Request $request)
    {

        $validator = Validator::make($request->all(), [

            'instant_delivery_charge'  => 'required',


         ]);

         if($validator->fails())
         {

             return  $this->sendError('Validation Failed',$validator->messages());

         }
        $instant_delivery_charge    =  Settings::where('attribute_name','instant_delivery_charge')->first();

        if(!$instant_delivery_charge){
            return $this->sendNotOk('no instant_delivery_charge added', '302');
        }
        $instant_delivery_charge->attribute_value = $request->instant_delivery_charge;
       $saved = $instant_delivery_charge->save();
        if($saved){
            return $this->sendOk($instant_delivery_charge, 'Instant delivery charge  Updated successfully.','301');
        }

    }


     //update min order amount
     public function UpdatePlastoreLink(Request $request)
     {

         $validator = Validator::make($request->all(), [

             'play_store_link'  => 'required',


          ]);

          if($validator->fails())
          {

              return  $this->sendError('Validation Failed',$validator->messages());

          }
         $appStoreGoogle    =  Settings::where('attribute_name','play_store_link')->first();

         if(!$appStoreGoogle){
             return $this->sendNotOk('no play_store_link added', '302');
         }
         $appStoreGoogle->attribute_value = $request->play_store_link;
        $saved = $appStoreGoogle->save();
         if($saved){
             return $this->sendOk($appStoreGoogle, 'Google play store link Updated successfully.','301');
         }

     }


      //update min order amount
      public function UpdateAppstoreLink(Request $request)
      {

          $validator = Validator::make($request->all(), [

              'app_store_link'  => 'required',


           ]);

           if($validator->fails())
           {

               return  $this->sendError('Validation Failed',$validator->messages());

           }
          $appStoreIOS    =  Settings::where('attribute_name','app_store_link')->first();

          if(!$appStoreIOS){
              return $this->sendNotOk('no app_store_link added', '302');
          }
          $appStoreIOS->attribute_value = $request->app_store_link;
         $saved = $appStoreIOS->save();
          if($saved){
              return $this->sendOk($appStoreIOS, 'Apple App store link Updated successfully.','301');
          }

      }




      public function displayAppstoreLink()
      {
          $details    =  Settings::where('attribute_name','app_store_link')
         ->first();
          if(!$details){
              return $this->sendNotOk('No Details added', '302');
          }
          return $this->sendOk($details, 'details retrieved successfully.','301');
      }

      public function displayMinOrderAmount()
      {
          $details    =  Settings::where('attribute_name','minimum_order_amount')
         ->first();
          if(!$details){
              return $this->sendNotOk('No Details added', '302');
          }
          return $this->sendOk($details, 'details retrieved successfully.','301');
      }

      public function displayInstantDeliveryCharge()
      {
          $details    =  Settings::where('attribute_name','instant_delivery_charge')
         ->first();
          if(!$details){
              return $this->sendNotOk('No Details added', '302');
          }
          return $this->sendOk($details, 'details retrieved successfully.','301');
      }

      public function displayPlastoreLink()
      {
          $details    =  Settings::where('attribute_name','play_store_link')
         ->first();
          if(!$details){
              return $this->sendNotOk('No Details added', '302');
          }
          return $this->sendOk($details, 'details retrieved successfully.','301');
      }

      public function updateDeliveySchedule(Request $request)
      {
        $validator = Validator::make($request->all(), [
            'from_time' => 'required',
            'from_time_section'  => 'required',
            'to_time' => 'required',
            'to_time_section'  => 'required',
            
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
          $schedule=new DeliverySchedule();
          $schedule->from=$request->from_time.' '.$request->from_time_section;
          $schedule->to=$request->to_time.' '.$request->to_time_section;
         
          if( $schedule->save())
          {
            return $this->sendOk($schedule, 'Added successfully.','301');

          }
        
       
      }
      public function DeliveryScheduleList()
      {
          $schedule=DeliverySchedule::where('deleted_at',null)->get();
          if($schedule!=null)
          {
            return $this->sendOk($schedule, 'Added successfully.','301');
          }
          else
          {
            return $this->sendNotOk('No Time', '302');

          }
         

      }
      public function destroyDeliverySchedule($id)
      {
        $schedule=DeliverySchedule::where('deleted_at',null)->where('id',$id)->first();
        
        if($schedule)
        {
            DeliverySchedule::where('deleted_at',null)->where('id',$id)->delete();
          return $this->sendOk($schedule, 'Added successfully.','301');
        }
        else
        {
          return $this->sendNotOk('Not found', '302');

        } 
      }

      public function getTerms(){
        $terms = \App\Settings::where('attribute_name','Terms')->first();
        if(request()->source=='app'){
            return $terms->attribute_value;
        }
        else{
         return view('pages.terms')->with('terms',$terms);
        }
      }
      
      
      // Common settings Api to mobile

    public function commonSettings()
    {
        // $timing = Settings::where('attribute_name', 'opening_time')
        // ->orWhere('attribute_name','opening_time_section')
        // ->orWhere('attribute_name','closing_time')
        // ->orWhere('attribute_name','closing_time_section')
        // ->get();
        try{
        $user = JWTAuth::parseToken();
       
        if(  $user ){
            $loyal_log_check=LoyaltyPointsLog::where('type','visit')->where('user_id',$user->toUser()->id)->whereDate('created_on', Carbon::today())->first();
            if(!$loyal_log_check){
              
                LoyaltyPointsLog::Create(
                    [
                        'user_id'           => $user->toUser()->id,
                        'type'            => 'visit',
                        'points'  => 1,
                        'created_on'  => date("Y-m-d H:i:s")
                    ]
                //    ['user_id'           => $user->toUser()->id]
    
                );
                $user_profile=User_profile::where('user_id',$user->toUser()->id)->first();

                $user_profile->wallet= $user_profile->wallet+1;
                $user_profile->save();
            }
            
          
        }
        } catch(\Exception $e){
            $e->getMessage();
        }
   
        $fromTime = Settings::where('attribute_name','opening_time')->first();
        if(!$fromTime)
        {

            return  $this->sendNotOk('There is no Timing','301');
        }
        $toTime = Settings::where('attribute_name','closing_time')->first();
        if(!$toTime)
        {

            return  $this->sendNotOk('There is no Timing','302');
        }
        $fromTimeSection = Settings::where('attribute_name','opening_time_section')->first();
        if(!$fromTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','303');
        }
        $toTimeSection = Settings::where('attribute_name','closing_time_section')->first();
        if(!$toTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','304');
        }
        $orderMin = Settings::where('attribute_name','minimum_order_amount')->first();
        if(!$orderMin)
        {

            return  $this->sendNotOk('There is no Minimum Order Amount','304');
        }
        $appStoreGoogle = Settings::where('attribute_name','play_store_link')->first();
        if(!$appStoreGoogle)
        {

            return  $this->sendNotOk('There is no appStoreGoogle link','304');
        }

        $appStoreIOS  = Settings::where('attribute_name','app_store_link')->first();
        if(!$appStoreIOS )
        {

            return  $this->sendNotOk('There is no appStoreIOS  link','304');
        }
        
        $customerCare    =  Settings::where('attribute_name','Call_us')->first();
        if(!$customerCare){
            return $this->sendNotOk('No Details added', '302');
        }
        
        $shareBanner    =  Settings::where('attribute_name','share_banner')->first();
        if(!$shareBanner){
            return $this->sendNotOk('No Details added', '302');
        }
        
        $delivery_notes   =  Settings::where('attribute_name','delivery_notes')->first();
        
        $up_status   =  Settings::where('attribute_name','up_status')->first();
        $up_notes   =  Settings::where('attribute_name','up_notes')->first();
        $up_banner   =  Settings::where('attribute_name','up_banner')->first();


        $data = [
            // 'storeOpen' => $fromTime->attribute_value.' '.$fromTimeSection->attribute_value,
            // 'storeClose' => $toTime->attribute_value.' '.$toTimeSection->attribute_value,
            // 'orderMin' => $orderMin->attribute_value,
            'appStoreGoogle' => $appStoreGoogle->attribute_value,
            'appstoreIOS' => $appStoreIOS->attribute_value,
            'customerCare' => $customerCare->attribute_value,
            'shareBanner' => $shareBanner->attribute_value,
            'share_link' => 'https://api.chickingdelivery.com/api/share/',
            'qr' => 'img/qrcode_Chicking_APP_WEB_UAE-1.png',
            'value_plus_card' => 'no',
            'referrals' => 'no',
            'loyalty_points' => 'no',
            'wallet' => 'no',
            'delivery_notes' => $delivery_notes->attribute_value,
            'maintenance_banner' => $up_banner->attribute_value,
            'maintenance_text' => $up_notes->attribute_value,
            'mobile_screenshot' =>  'img/mobile-app.png',
            'language_changed' => 'yes',
            'store_id' => 15,
            'enable_customer_care_chat' => 'no',
            'enable_customer_care_whatsapp' => 'yes',
            'customerCareWhatsapp' => 'https://wa.me/message/IIONO2A52IABE1',
            'currency' => 'SAR',
            'currency_ar' => 'ريال',
            'footer' => 'no'
        ];
        
        if($up_status->attribute_value == 1) {
            $up = true;
        } else {
            $up = false;
        }

        if($up) {
            return  $this->sendOk($data,'Common Settings fetched Successfully','302');
        } else {
            return $this->sendNotOkWithData($data, 'Under Maintenance','301');
        }
        
    }
    
    public function getLatestAppVersion(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'app' 						=> 'required|in:ios,android',


        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }


        $appVersion = null;
        $priority = null;

        if ($request->app=="android") {
            $appVersion1 = Settings::where('attribute_name','android app version')->first();
            if ($appVersion1) {
                $appVersion = $appVersion1->attribute_value;
            }
            $priority1 = Settings::where('attribute_name','android app version priority')->first();
            if ($priority1) {
                $priority = $priority1->attribute_value;
             }

        }else if ($request->app=="ios") {
            $appVersion1 = Settings::where('attribute_name','ios app version')->first();
            if ($appVersion1) {
                $appVersion = $appVersion1->attribute_value;
            }
            $priority1 = Settings::where('attribute_name','ios app version priority')->first();
            if ($priority1) {
               $priority = $priority1->attribute_value;
            }
        }

        else{

        }







        $appDetails = [
            'appVersion' => $appVersion,
            'priority' => $priority,


        ];


        return  $this->sendOk($appDetails,'App Details fetched Successfully','302');
    }
    
    public function globalOrderPage()
    {
        $details    =  Settings::where('attribute_name','global_order_page')
       ->orwhere('attribute_name','global_order_image')->get();
        if($details->isEmpty()){
            return $this->sendNotOk('No Details added', '302');
        }
        return $this->sendOk($details, 'details retrieved successfully.','301');
    }
    
    
    
    
    
    public function getHelp(Request $request)
    {
        //Log:info("get help request", [$request->all()]);
        $validator = Validator::make($request->all(), [
            'country_code_id' => 'required|integer',
            'mobile' => 'required'
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $firstNumber = substr($request->mobile, 0, 1);
            if($firstNumber== "0"){
                $mobileno =  ltrim($request->mobile, $request->mobile[0]); 
            }else{
                
                $mobileno=$request->mobile;
            }
            
        $help = new HelpRequest();
        $help->country_code_id = $request->country_code_id;
        $help->mobile = (int)$mobileno;
        $help->save();
        
        $customer = User::with('userprofile', 'countrycode')
            ->where('mobileno', $mobileno)
            ->where('country_code_id', $request->country_code_id)
            ->where('status', 'active')
            ->first();
            
        $country_code = Country_code::where('id', $request->country_code_id)->first();
        if(!$customer) {
            $customer['countrycode'] = $country_code;
            $customer['mobileno'] = $mobileno;
        }
        // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $customer_name = isset($customer['userprofile']['name']) ? $customer['userprofile']['name'] : 'Customer';
            
            if($request->language == 'ar') {
                $message = "مرحبًا " . $customer_name . "، شكرًا لتقديم استفسارك إلينا. يُرجى السماح لنا بمراجعته والرد عليك خلال يومي عمل.";

            } else {
                $message = "Hello $customer_name, Thank you for submitting your query to us. Kindly, allow us two working days to review and get back to you.";
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = false;
            $sendData['push'] = false;
            $sendData['customer'] = $customer;
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            // send notification end
        
         

        return  $this->sendOk([],$message,'302');
    }
    
    public function settings() {
        $data    =  Settings::get();
        if(!$data){
            return $this->sendNotOk('No settings found', '302');
        }
        
        foreach ($data as $item) {
            if ($item['attribute_name'] === 'customer_address_limit') {
                $settings['customer_address_limit'] = $item['attribute_value'];
            }
            if ($item['attribute_name'] === 'contact_trainer_restriction') {
                $settings['contact_trainer_restriction'] = $item['attribute_value'];
                break;
            }
        }
        return $this->sendOk($settings, 'settings fetched successfully.','301');
    }
    
    public function updateSettings(Request $request) {

        $validator = Validator::make($request->all(), [
            'customer_address_limit'  => 'required',
            'contact_trainer_restriction' => 'required',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','settings')->first();
        
  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
        if($request->customer_address_limit) {
            $data = Settings::where('attribute_name','customer_address_limit')->first();
            
            $data->attribute_value = $request->customer_address_limit;
            $saved = $data->save();
            
            if($saved){
                return $this->sendOk($saved, 'Updated successfully.','301');
            }
        }
        
        if($request->contact_trainer_restriction) {
            $data = Settings::where('attribute_name','contact_trainer_restriction')->first();
            
            $data->attribute_value = $request->contact_trainer_restriction;
            $saved = $data->save();
            
            if($saved){
                return $this->sendOk($saved, 'Updated successfully.','301');
            }
        }
        
        

     }

    

}
