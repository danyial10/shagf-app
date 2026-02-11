<?php

namespace App\Http\Controllers;
use App\Branch;
use App\City;
use DB;
use Validator;
use App\UserType;
use App\Userpermission;
use JWTAuth;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class CityController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function ShowCities($id)
    {
        $cities = City::where('status','active')->where('country_id',3)->get();
        if($cities->isEmpty()){
            return  $this->sendNotOk('There is no City added','301');
        }
        
        return  $this->sendOk($cities,'city fetched Successfully','302');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function ShowBranches($id)
    
    {
        $branches = Branch::where('city_id', $id)->where('status', 'active')->get();
        if($branches->isEmpty()){
            return  $this->sendNotOk('There is no branches added','301');
        }
        
        return  $this->sendOk($branches->toArray(),'Branches fetched Successfully','302');
    }




     /**
     * Display a listing of the resource. - City
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/fullCitiesList
     * METHOD: GET
     *
     */
    public function fullCitiesList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        
        $city = City::orderBy('id', 'DESC')
            ->where('country_id', $country_code_id)
            ->get();
        return  $this->sendOk($city,'Cake Category fetched Successfully','304');  

    }


     /**
     * Display a listing of the resource. - City List
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/citySelectList
     * METHOD: GET
     *
     */
    public function citySelectList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $city = City::where('country_id', $country_code_id)->get();
        if ($city) {
            return  $this->sendOk($city,'City fetched Successfully','304');  
        }

       return  $this->sendNotOk('No cities','308');  

    }



     /**
     * Display a listing of the resource. - City
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/CitiesShow/{id}
     * METHOD: GET
     *
     */
    public function CitiesShow($id)
    {
        
        $city = City::find($id);
        if ($city) {
            return  $this->sendOk($city,'City fetched Successfully','304');  
        }

       return  $this->sendNotOk('No  City found','308');  

    }



    /**
     * Delete. - City
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cityDestroy/{id}
     * METHOD: GET
     *
     */
    public function cityDestroy($id)
    {
       $city = City::find($id);
       if(!$city)
       {
        return  $this->sendNotOk('There is no city','308');   
       }
       $deleted = $city->delete();
        if ($deleted) {
            return  $this->sendResponse('city deleted Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  

    }



    /**
     * City store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cityStore
     * METHOD: GET
     *JSON INPUT FORMAT

            {
                
                "title": local-lyf,
                
                "status": "active",
                "longitude" : "102.54545",
                 "latitude" : "102.54545"

               
            }

     */
    public function cityStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required|max:255|string',
            'longitude' =>'required',
            'latitude' =>'required',
            'status'        => 'required|in:active,inactive',
            'country_id' =>'required|integer',
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cities')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $city = new City;
        $city->title = $request->title;
        $city->title_ar = $request->title_ar;
        $city->latitude = $request->latitude;
        $city->longitude = $request->longitude;
        $city->status = $request->status;
        $city->country_id = $request->country_id;
        $saved = $city->save();

       
        
        if ($saved) {




            return  $this->sendOk($city,'City Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }




   /*
     * Cake category Update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/citiesUpdate/{id}
     * METHOD: GET
     *JSON INPUT FORMAT

            {
                
                "title": local-lyf,
                
                "status": "active",
                "image" : "sample.jpg",
            }

     */
    public function citiesUpdate(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'max:255|string',
           
            'status'        => 'in:active,inactive',
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $city = City::find($id);
        if(!$city){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cities')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        if(isset($request->title))
        {
            $city->title = $request->title;
        }
        if(isset($request->latitude))
        {
            $city->latitude = $request->latitude;
        }
        if(isset($request->status))
        {
            $city->status = $request->status;
        }
        if(isset($request->longitude))
        {
            $city->longitude = $request->longitude;
        }
        if(isset($request->country_id))
        {
            $city->country_id = $request->country_id;
        }
        if(isset($request->title_ar))
        {
            $city->title_ar = $request->title_ar;
        }
       $saved = $city->save();

        if ($saved) {
            return  $this->sendOk($city,'city Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
    




    public function CityStatusUpdate(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
           
            
            'status'        => 'in:active,inactive',
           
            
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
         $city = City::find($id);
         if(!$city){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','cities')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
 
        $city->status = $request->status;
        $saved = $city->save();
 
        if ($saved) {
            return  $this->sendOk($city,'City status Updated Successfully','309');  
        }
 
       return  $this->sendNotOk('We Cannot Process Your Request','308');  
 
    }
    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\City  $city
     * @return \Illuminate\Http\Response
     */
    public function getNearbyOutlets(Request $request)
    {
        $lat=$request->latitude;
        $long=$request->longitude;
        $city = City::all();
        $sample = Branch::select('id','title','address','mobile','longitude','latitude','image')->
    
    orderBy(DB::raw("3959 * acos( cos( radians($lat) ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians($long) ) + sin( radians($lat) ) * sin(radians(latitude)) )"), 'ASC')
    ->take(2)
    ->get();

  
    
      
        // $id =  $sample->id;
        // $city = City::find($id);

        // if(!$city){
        //     return  $this->sendNotOk('Invalid Category','301');
        // }
       // $branches = $city->branches->take(2);
        if($sample->isEmpty()){
            return  $this->sendNotOk('There is no branches added','301');
        }
        
        return  $this->sendOk($sample->toArray(),'Branches fetched Successfully','302');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\City  $city
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, City $city)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\City  $city
     * @return \Illuminate\Http\Response
     */
    public function destroy(City $city)
    {
        //
    }
}
