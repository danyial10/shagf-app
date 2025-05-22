<?php

namespace App\Http\Controllers;

use App\ServiceableLocation;
use App\Branch;
use App\User_address;
use App\Settings;
use App\UserType;
use App\Userpermission;
use Illuminate\Http\Request;
use Validator;
use DB;
use JWTAuth;
use Illuminate\Support\Facades\Log;

class ServiceableLocationController extends ApiBaseController
{
    public function getNearStore(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;
        $address_count = User_address::where('user_id', $user->id)->count();
        Log::info("address count", [$address_count]);
        $address_limit = Settings::where('attribute_name','customer_address_limit')->first();
        if ($address_count > $address_limit->attribute_value) {
            return  $this->sendNotOk('You can add ' . $address_limit->attribute_value . ' address only','308');
        }
        
        $latitude=$request->latitude;
        $longitude=$request->longitude;
        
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
        
        $branch = Branch::where('id', 15)->first();

        return  $this->sendOk($branch,'Address is deliverable','309');
    }
    
    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $serviceableLocations = ServiceableLocation::orderBy('status')->get();
        return  $this->sendOk($serviceableLocations,'data fetched Successfully','302');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'lat' => 'required',
            'long' => 'required',
            'distance' => 'required',
            'status' => 'required|in:active,inactive',
        ]);
        
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        } 


        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','service_locations')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $serviceableLocation = ServiceableLocation::create($request->all());

        return  $this->sendOk($serviceableLocation,'data fetched Successfully','302');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $serviceableLocation = ServiceableLocation::find($id);
        
        if (!$serviceableLocation) {
            return  $this->sendNotOk('error','302');
        }
        
        return  $this->sendOk($serviceableLocation,'data fetched Successfully','302');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'required',
            'lat' => 'required',
            'long' => 'required',
            'distance' => 'required',
            'status' => 'required|in:active,inactive',
        ]);

        $serviceableLocation = ServiceableLocation::find($id);

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','service_locations')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
        if (!$serviceableLocation) {
            return  $this->sendNotOk('error','302');
        }

        $serviceableLocation->update($request->all());

        return  $this->sendOk($serviceableLocation,'data updated Successfully','302');
    }
}
