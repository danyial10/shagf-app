<?php

namespace App\Http\Controllers;
use Validator;
use JWTAuth;
use App\Device_token;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class DeviceTokenController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function getDeviceToken($token,$id)
    {
        //checking token prasent in the request and perform action - device_tokens
        if($token['value'])
        {
            $deviceToken = $token;
            if($deviceToken['value']) {
                if($deviceToken['device']=="ios")
                {
                    $deviceExist = Device_token::where('user_id', $id)
                    ->where('device','ios')->first();

                    if($deviceExist)
                    {
                        $deviceExist->token = $deviceToken['value'];
                        $deviceExist->save();

                    }else{
                        // $newDevice = Device_token::create([
                        //       'user_id' => $id,		
                        //       'token'	=> $deviceToken['value'],
                        //       'device'	=> $deviceToken['device']
                        // ]);	
                        
                        
                        $device = new Device_token;
                        $device->user_id = $id;
                        $device->token = $deviceToken['value'];
                        $device->device = $deviceToken['device'];
                        $newDevice = $device->save();
                        //   return $newDevice;
                    }

                }
                

                if($deviceToken['device']=="android")
                {
                    $deviceExist = Device_token::where('user_id', $id)
                    ->where('device','android')
                    ->first();

                    if($deviceExist)
                    {
                        $deviceExist->token = $deviceToken['value'];
                        $deviceExist->save();

                    }else{
                        $newDevice = Device_token::create([
                            'user_id' 	=> $id,		
                            'token'		=> $deviceToken['value'],
                            'device'	=> $deviceToken['device']
                        ]);	
                    }
                }
            }
            
        }
        //end save token to the device_tokens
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
     public function updateDeviceToken(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device'   => 'required',
            'value'  => 'required',
          
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }
        $user = JWTAuth::parseToken()->toUser(); 
        $token = $request->value;
      
        $id = $user->id; 
        if($request->device)
        {
           

            if($request->device=="ios")
            {
                $deviceExist = Device_token::where('user_id', $id)
                ->where('device','ios')->first();

                if($deviceExist)
                {
                    $deviceExist->token = $token;
                    $deviceExist->save();

                }else{
                    // $newDevice = Device_token::create([
                    //       'user_id' => $id,		
                    //       'token'	=> $deviceToken['value'],
                    //       'device'	=> $deviceToken['device']
                    // ]);	
                   	
                    
                    $device = new Device_token;
                    $device->user_id = $id;
                    $device->token = $token;
                    $device->device = $request->device;
                    $newDevice = $device->save();
                      //   return $newDevice;
                }

            }
            

            if($request->device=="android")
            {
                $deviceExist = Device_token::where('user_id', $id)
                ->where('device','android')
                ->first();

                if($deviceExist)
                {
                    $deviceExist->token = $token;
                    $deviceExist->save();

                }else{
                    $newDevice = Device_token::create([
                          'user_id' 	=> $id,		
                          'token'		=> $token,
                          'device'	=> $request->device
                    ]);	
                }
            }

          return $this->sendResponse('Token updated successfully',302);
        }
        //end save token to the device_tokens
    }


    /**
     * Display the specified resource.
     *
     * @param  \App\Device_token  $device_token
     * @return \Illuminate\Http\Response
     */
    public function show(Device_token $device_token)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Device_token  $device_token
     * @return \Illuminate\Http\Response
     */
    public function edit(Device_token $device_token)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Device_token  $device_token
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Device_token $device_token)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Device_token  $device_token
     * @return \Illuminate\Http\Response
     */
    public function destroy(Device_token $device_token)
    {
        //
    }
}
