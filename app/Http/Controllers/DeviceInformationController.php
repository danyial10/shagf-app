<?php

namespace App\Http\Controllers;
use Validator;
use App\DeviceInformation;
use JWTAuth;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class DeviceInformationController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function addDeviceInfo(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'type' 						=> 'required|in:ios,android',
               
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

     //   return $request;
     $user = JWTAuth::parseToken()->toUser();  
        $device = new DeviceInformation;
        $device->type  = $request->type;
        $device->model_name  = $request->modelName;
        $device->model_number  = $request->modelNumber;
        $device->os_version  = $request->osVersion;
        $device->app_version  = $request->appVersion;
        $device->user_id  = $user->id;
        if ($device->save()) {
           return $this->sendOk($device, 'Device information saved successfully',55 );
        }


    }


    public function deviceInfo($id)
    {
        $device=DeviceInformation::where('user_id', $id)->get();
      
        
        // if($cake->isEmpty())
        // {
        //     return  $this->sendNotOk('Unable to fetch the data','301');
        // }
        return  $this->sendOk($device,'device fetched Successfully','302');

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
     * @param  \App\DeviceInformation  $deviceInformation
     * @return \Illuminate\Http\Response
     */
    public function show(DeviceInformation $deviceInformation)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\DeviceInformation  $deviceInformation
     * @return \Illuminate\Http\Response
     */
    public function edit(DeviceInformation $deviceInformation)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\DeviceInformation  $deviceInformation
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, DeviceInformation $deviceInformation)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\DeviceInformation  $deviceInformation
     * @return \Illuminate\Http\Response
     */
    public function destroy(DeviceInformation $deviceInformation)
    {
        //
    }
}
