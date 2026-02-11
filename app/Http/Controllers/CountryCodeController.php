<?php

namespace App\Http\Controllers;

use App\Country_code;
use App\UserType;
use App\Userpermission;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Stevebauman\Location\Facades\Location;
use Illuminate\Support\Facades\Log;
use Validator;
use DB;
use Tymon\JWTAuth\Facades\JWTAuth;

class CountryCodeController extends ApiBaseController
{
    /**
     *  Display a listing of first address
     *.
     * URL: http://localhost:8003/api/listAllCountryCodes
     * METHOD: GET.
     *
     *
     * @return \Illuminate\Http\Response
     */
    public function listAllCountryCodes()
    {
        $country_codes = Country_code::orderBy('deliverable', 'DESC')
        ->get();

        //$country_codes = $country_codes->map->only(['id', 'country_name', 'country_code', 'sms_provider', 'payment_gateway']);

        if ($country_codes->isEmpty()) {
            return  $this->sendNotOk('There is no Active Country codes','303');
        }

        return  $this->sendOk($country_codes,'Country codes fetched successfully','303');
    }


    public function showcountry($id)
    {
        $country_codes = Country_code::where('id', $id)->first();

        return  $this->sendOk($country_codes,'Country codes fetched successfully','200');
    }
   
    public function updatecountry(Request $request, $id)
    {
        $countryCode = Country_code::findOrFail($id);

        // Check if country already exists (excluding current record)
        $exists = Country_code::where(function ($q) use ($request) {
                $q->where('country_name', $request->country_name)
                  ->orWhere('country_name_arabic', $request->country_name_arabic);
            })
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Country name already exists'
            ], 422);
        }

        // Update if not exists
        $countryCode->update([
            'country_name' => $request->country_name,
            'country_name_arabic' => $request->country_name_arabic,
        ]);

        return response()->json([
            'status'=>'200',
            'message' => 'Country code updated successfully',
            'data' => $countryCode
        ]);
    }


    public function countries() {        
        $country_codes['countries'] = Country_code::
        orderBy('deliverable', 'DESC')
        ->get();
        $ip = \Request::ip();
        $position = Location::get($ip);
        //Log::info('country', [$position]);
        
        if(isset($position->countryCode)) {
            $country_codes['default_country_code'] = $position->countryCode;
            $country = Country_code::where('short_code', $position->countryCode)->first();
            $country_codes['default_country_code_id'] = 3;
        }
        

        if (empty($country_codes)) {
            return  $this->sendNotOk('There is no Active Country codes','303');
        }

        return  $this->sendOk($country_codes,'Country codes fetched successfully','303');
    }

    public function deliverableCountries()
    {
        $country_codes = Country_code::where('deliverable', Country_code::DELIVERABLE_YES)
                        ->where('status', 'active')
                        ->get();

        // $country_codes = $country_codes->map->only(['id', 'country_code', 'sms_provider', 'payment_gateway']);

        if ($country_codes->isEmpty()) {
            return  $this->sendNotOk('There is no Active Country codes','200');
        }

        return  $this->sendOk($country_codes,'Deliverable country codes fetched successfully','200');

    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Country_code  $country_code
     * @return \Illuminate\Http\Response
     */
    public function show(Country_code $country_code)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Country_code  $country_code
     * @return \Illuminate\Http\Response
     */
    public function edit(Country_code $country_code)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Country_code  $country_code
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Country_code $country_code)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Country_code  $country_code
     * @return \Illuminate\Http\Response
     */
    public function destroy(Country_code $country_code)
    {
        //
    }
    
    public function bulkUpdateCountries(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' 	=> 'required'
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
           
        }

        $file = $request->file('csv_file');

        $importCsv = new CommonController;
        $data = $importCsv->importCSV($file);

        if($data) 
        {
            $j = 0;
            foreach ($data as $importData) {
                $j++;
                try {
                    DB::beginTransaction();
                    Country_code::updateOrCreate(
                        [
                            'short_code' => $importData[3]
                        ],
                        [
                            'country_code' => $importData[0],
                            'status' => $importData[1],
                            'country_name' => $importData[2],
                            'currency' => $importData[4],
                            'sms_provider_id' => 3,
                            'deliverable' => 'no'
                        ]
                    );
                    DB::commit();
                    
                } catch (\Exception $e) {
                    throw $e;
                    Log::info("error", [$e]);
                    DB::rollBack();
                    
                }
            }
            return $this->sendOk([], 'update done', 404);
        } else {
            return $this->sendNotOk('update failed', 404);
        }
        
    }
    
    public function adminCountriesList()
    {
        $data = Country_code::where('status', 'active')->paginate(50);

        if ($data->isEmpty()) {
            return  $this->sendNotOk('There is no Active Country codes','303');
        }

        return  $this->sendOk($data,'Countries fetched successfully','303');
    }
    
    public function CountryStatusUpdate(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
           
            
            'status'        => 'in:active,inactive',
           
            
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
         $data = Country_code::find($id);
         if(!$data){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','countries')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
 
        $data->status = $request->status;
        $saved = $data->save();
 
        if ($saved) {
            return  $this->sendOk($data,'Country status Updated Successfully','309');  
        }
 
       return  $this->sendNotOk('We Cannot Process Your Request','308');  
 
    }
}
