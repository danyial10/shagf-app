<?php

namespace App\Http\Controllers;

use App\User_address;
use App\Settings;
use App\Branch;
use App\ServiceProviderSlot;
use App\ServiceableLocation;

use DB;
use JWTAuth;
use Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class UserAddressController extends ApiBaseController
{
    /**
     * .
     * Display a listing of first address
     *.
     * URL: http://localhost:8003/api/viewFirstAddress
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function viewFirstAddress()
    {   
        $user = JWTAuth::parseToken()->toUser(); 
        $user_address=$user->user_address->last();
        if(!$user_address)
        {
            return  $this->sendNotOk('There is no Address added','301');
        }
        return  $this->sendOk($user_address->toArray(),'Address fetched Successfully','302');
    }


    /*
    * Display a listing of first address
    *.
    * URL: http://localhost:8003/api/viewFirstAddress
    * METHOD: GET.
    *
    * @return \Illuminate\Http\Response
    */
   public function viewAllAddress()
   {   
       $user = JWTAuth::parseToken()->toUser(); 
       $user_address=$user->user_address;
       if($user_address->isEmpty())
       {
           return  $this->sendNotOk('There is no Address added','301');
       }
       return  $this->sendOk($user_address->toArray(),'Address fetched Successfully','302');
   }

    /**
     * Show the form for creating a new resource.
     *
     * URL: http://localhost:8003/api/listAllAddress
     * METHOD: GET.
     * @return \Illuminate\Http\Response
     */
    public function listAllAddress()
    {
        $user = JWTAuth::parseToken()->toUser(); 
        if(!$user) {
            return  $this->sendNotOk('No User','301');
        }
        $user_address=User_address::with('stores')
        
        ->where('user_id',$user->id)
        ->orderBy('is_default', 'DESC')
        ->get();
      
        if($user_address->isempty())
        {
            return  $this->sendOk([],'Fetched Packages','301');
        }
        return  $this->sendOk($user_address->toArray(),'Address fetched Successfully','302');
    }

    /**
     * Store a newly added address
     * 
     * URL: http://localhost:8003/api/addAddress
     * METHOD: POST.
     * 
     * JSON format
     * {
		
		"flat_name" : "Suite 819",
		
		"address": "6770 Rollin Route Suite 841",
        "landmark": "New Sibyl",
        "other_details": "Shields Pine",
       "type":"home",
       "is_default":"yes"
		
		
	}
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    // public function addAddress(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
            
    //         'flat_name'  => 'required',
    //        // 'address'  => 'required',
    //         'type'  => 'required',
    //         'landmark'  => 'required',
    //         'building'  => 'required',
    //         'street'  => 'required',
    //         'area_id'  => 'required',
            
            
           
    //      ]);
 
    //      if($validator->fails())
    //      {
             
    //          return  $this->sendError('Validation Failed',$validator->messages());

    //      }
    //     $address = new User_address;
      
    //     $address->flat_name=$request->flat_name;
    //   //  $address->address=$request->address;
    //     $address->area_id=$request->area_id;
    //     $address->latitude=$request->latitude;
    //     $address->longitude=$request->longitude;
    //     $address->landmark = $request->landmark;
    //     $address->type = $request->type;
    //     $address->building = $request->building;
    //     $address->street = $request->street;
      
    //     if(isset($request->other_details))
    //     {
    //          $address->other_details = $request->other_details;
    //     }

    //     $allAddress = User_address::all();
    //     if ($allAddress->isEmpty() ) {
    //         $address->is_default="yes";
    //     }else{
    //         $address->is_default=$request->is_default;
    //     }
       
        
    //     $user = JWTAuth::parseToken()->toUser(); 
    //     if($request->is_default=='yes')
    //     {
    //         $default_address = User_address::where('user_id',$user->id)
    //         ->where('is_default', 'yes')
    //         ->update(['is_default' => 'no']);
           
    //     }
        
    //     if($user->user_address()->save($address))
    //     {
    //         return  $this->sendResponse('Address Created Successfully','301'); 
    //     }
    //     return  $this->sendNotOk('We cant Process Your request','301');     
        

    // }


    public function addAddress(Request $request)
    {
        Log::info("add address input", [$request->all()]);
        $validator = Validator::make($request->all(), [

            // 'name' => 'required',
            // 'mobile' => 'required',
            // 'country_code_id' => 'required',
            //'flat_name'  => 'required',
           // 'address'  => 'required',
            'type'  => 'required',
            'address'  => 'required',
            //'building'  => 'required',
            //'street'  => 'required',
            //'area_id'  => 'required',
            'store_id'  => 'required',

            
           
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
         
         $latitude=$request->latitude;
        $longitude=$request->longitude;
        
        $delivery_km = Settings::where('attribute_name','delivery_km')->first();
        
        $service_location = ServiceableLocation::select(
            'id',
            'lat',
            'long',
            'distance',
            DB::raw('( 6371 * acos( cos( radians('.$latitude.') ) * cos( radians( lat ) ) * cos( radians( `long` ) - radians('.$longitude.') ) + sin( radians('.$latitude.') ) * sin( radians( lat ) ) ) ) AS distance_in_km')
        )
        ->having('distance', '>=', DB::raw('distance_in_km'))
        ->where('status', 'active')
        ->first();

        if (!$service_location) {
            Log::info("No service area " . $latitude . "," . $longitude);
            $berror1 = $this->getTranslations($page_id = 'page21', $label = 'berror1', $lang);
            return  $this->sendOk([], $berror1,'308');
        }
        
        $user = JWTAuth::parseToken()->toUser(); 
        
        $address = new User_address;
        $address->name = $user->userprofile->name;
        $address->country_code_id = $user->country_code_id;
        $address->store_id = $request->store_id;
        $address->mobile = $user->mobileno;
        $address->flat_name='';
        $address->address=$request->address;
        $address->area_id=0;
        $address->latitude=$request->latitude;
        $address->longitude=$request->longitude;
        $address->landmark = $request->landmark;
        $address->type = $request->type;
        $address->building = "";
        $address->street = "";
      
        if(isset($request->other_details))
        {
             $address->other_details = $request->other_details;
        }

        

        //$allAddress = User_address::all();
        $allAddress =User_address::where('user_id',$user->id)
            ->get();
        if ($allAddress->isEmpty() ) {
            $address->is_default="yes";
        }else{
            $address->is_default=$request->is_default;
        }
       
        
        
        if($request->is_default=='yes')
        {
            $default_address = User_address::where('user_id',$user->id)
            ->where('is_default', 'yes')
            ->update(['is_default' => 'no']);
           
        }
        
        if($data = $user->user_address()->save($address))
        {
            return  $this->sendOk($data, 'Address Created Successfully','301'); 
        }
        return  $this->sendNotOk('We cant Process Your request','301');     
        

    }

    /**
     * Display the specified resource.
     *
     * /**
     * Store a newly added address
     * 
     * URL: http://localhost:8003/api/changeAddress
     * METHOD: POST.
     * 
     * JSON format
     *  {
		
		"flat_name" : "Suite 819",
		
		"address": "6770 Rollin Route Suite 841",
        "landmark": "New Sibyl",
        "other_details": "Shields Pine",
       "type":"home",
       "is_default":"yes"
		
		
	}
     * 
     * @param  \App\User_address  $user_address
     * @return \Illuminate\Http\Response
     */
    public function changeAddress(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'flat_name'  => 'required',
            'address'  => 'required',
            'type'  => 'required',
            'is_default'  => 'required',
            'area_id'  => 'required',
           
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
        $address = User_address::findOrfail($id);
        $user = JWTAuth::parseToken()->toUser();
        if($request->is_default=='yes')
        {
            $default_address = User_address::where('user_id',$user->id)
            ->where('is_default', 'yes')
            ->update(['is_default' => 'no']);
           
        } 
        $user_address=$user->user_address;
        if($user_address->contains($address))
        {
            $address->flat_name=$request->flat_name;
        $address->address=$request->address;
        $address->area_id=$request->area_id;
        $address->is_default=$request->is_default;
        if(isset($request->landmark))
        {
            $address->landmark = $request->landmark;
        }
        if(isset($request->type))
        {
             $address->type = $request->type;
        }
        if(isset($request->other_details))
        {
             $address->other_details = $request->other_details;
        }
               
            if($user->user_address()->save($address))
            {
                return  $this->sendResponse('Address Changed Successfully','301'); 
            }
            return  $this->sendNotOk('We cant Process Your request','301');     
        }
        return  $this->sendNotOk('You are not authorized to use','302');
    }

    /**
     * Delete a address
     * 
     * URL: http://localhost:8003/api/deleteAddress/{id}
     * METHOD: GET.
     * 
     * @param  \App\User_address  $user_address
     * @return \Illuminate\Http\Response
     */
    // public function deleteAddress($id)
    // {
    //     $user = JWTAuth::parseToken()->toUser(); 
    //     $user_address=$user->user_address;
    //     $address = User_address::find($id);
       
    //     if($user_address->contains($address))
    //     {
    //         if($address->is_default=="yes"){
    //             if( $address->delete()){
    //                 $default_address = User_address::where('user_id',$user->id)
    //                 ->orderBy('id', 'DESC')->first();
                   
    //                 if($default_address){
    //                     $default_address->is_default="yes";
    //                     $default_address->save();
    //                 }
                 
    //                 return  $this->sendResponse('Address Deleted Successfully','301'); 
    //             } 
    //         }else{

    //             if( $address->delete()){
                   
                 
    //                 return  $this->sendResponse('Address Deleted Successfully','301');
    //             }

    //         }
           
    //         return  $this->sendResponse('We cant Process Your request','301'); 
    //     }
    //     return  $this->sendNotOk('You are not autherised to delete the address','302');   
    //     }
        

       
        

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\User_address  $user_address
     * @return \Illuminate\Http\Response
     * 
     * {
     * "is_default":"yes";
     * }
     */
    public function changeDefaultAddress(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            
            'is_default'  => 'required',
           
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
         $user = JWTAuth::parseToken()->toUser();
         $user_address=$user->user_address;
        if($request->is_default=='yes')
        {
            $default_address = User_address::where('user_id',$user->id)
            ->where('is_default', 'yes')
            ->update(['is_default' => 'no']);
           
        } 
        $address = User_address::findOrfail($id);
       
        if($user_address->contains($address))
        {
            
        $address->is_default=$request->is_default;
        
               
            if($user->user_address()->save($address))
            {
                return  $this->sendResponse(' Default Address  Changed Successfully','301'); 
            }
            return  $this->sendNotOk('We cant Process Your request','301');     
        }
        return  $this->sendNotOk('You are not authorized to use','302');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\User_address  $user_address
     * @return \Illuminate\Http\Response
     */
    /**
     * .
     * Display a listing of first address
     *.
     * URL: http://localhost:8003/api/viewDefaultAddress
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function viewDefaultAddress(Request $request)
    {   
        $user = JWTAuth::parseToken()->toUser(); 
        $store_id = $request->store_id ? $request->store_id : 1;
        //$user_address=$user->user_address->last();
        // $user_address= $user->user_address->with('')
        // where('is_default','yes')->first();

        $user_address = User_address::with('stores')
        ->where('user_id',$user->id)
        ->where('store_id', $store_id)
        ->orderBy('is_default', 'ASC')
        ->first();
        if(!$user_address)
        {
            return  $this->sendOk('','301',[]);
        }
        //$user_address['store_id'] = 1;
        return  $this->sendOk($user_address->toArray(),'Address fetched Successfully','302');
    }
    
    public function deleteAddress($id)
    {   
        $user = JWTAuth::parseToken()->toUser(); 
        $lang = $user->userprofile->language;

        $user_address = User_address::where('id',$id)->where('user_id',$user->id)->first();
        if(!$user_address)
        {
            return  $this->sendNotOk('No Access','301');
        }
        
        $count_sessions = ServiceProviderSlot::where('address_id', $id)->whereNotIn('status', ['completed', 'cancelled','confirmed'])->count();
        if($count_sessions > 0) {
            $berror1 = $this->getTranslations($page_id = 'page22', $label = 'berror1', $lang);
            return  $this->sendNotOk($berror1,'301');
        }
        
        
        $user_address->delete();  
        $bsuccess1 = $this->getTranslations($page_id = 'page22', $label = 'bsuccess1', $lang);
        return  $this->sendOk($user_address, $bsuccess1,'302');
    }

    public function updateAddress(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            // 'name' => 'required',
            // 'mobile' => 'required',
            // 'country_code_id' => 'required',
            // 'flat_name' => 'required',
            'address' => 'required',
            'type' => 'required',
            'is_default' => 'required',
            // 'area_id' => 'required',
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $address = User_address::find($id);

        if (empty($address)) {
            return  $this->sendNotOk('There is no Address added','301');
        }

        // $address->name = $request->name;
        // $address->country_code_id = $request->country_code_id;
        $address->store_id = $request->store_id;
        // $address->mobile = $request->mobile;
        $address->flat_name = $request->flat_name;
        $address->area_id = $request->area_id;
        $address->latitude = $request->latitude;
        $address->longitude = $request->longitude;
        $address->landmark = $request->landmark;
        $address->type = $request->type;
        $address->building = $request->building;
        $address->street = $request->street;

        if (isset($request->other_details)) {
            $address->other_details = $request->other_details;
        }

        $user = JWTAuth::parseToken()->toUser();

        $allAddress = User_address::where('user_id',$user->id)->get();

        if ($allAddress->isEmpty() ) {
            $address->is_default = "yes";
        } else {
            $address->is_default = $request->is_default;
        }


        if ($request->is_default == 'yes') {
            $default_address = User_address::where('user_id',$user->id)
                    ->where('is_default', 'yes')
                    ->update(['is_default' => 'no']);
        }

        if ($data = $user->user_address()->save($address)) {
            return  $this->sendOk($data, 'Address Updated Successfully','301');
        }

    }

}
