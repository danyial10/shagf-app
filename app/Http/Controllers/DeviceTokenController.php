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
    public function getDeviceToken1($token,$id)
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

    public function getDeviceToken($token,$id)
    {
        //checking token prasent in the request and perform action - device_tokens
        if($token['value'])
        {
            $deviceToken = $token;
            if($deviceToken['value']) {
                if($deviceToken['device']=="ios")
                {
                   
                        // $newDevice = Device_token::create([
                        //       'user_id' => $id,      
                        //       'token'    => $deviceToken['value'],
                        //       'device'   => $deviceToken['device']
                        // ]);  
                        
                        
                        $device = new Device_token;
                        $device->user_id = $id;
                        $device->token = $deviceToken['value'];
                        $device->device = $deviceToken['device'];
                        $newDevice = $device->save();
                        //   return $newDevice;
                    

                }
                

                if($deviceToken['device']=="android")
                {
                    
                        $deviceExist->token = $deviceToken['value'];
                        $deviceExist->save();

                    
                        $newDevice = Device_token::create([
                            'user_id'   => $id,     
                            'token'     => $deviceToken['value'],
                            'device'    => $deviceToken['device']
                        ]); 
                    
                }
            }
            
        }
        //end save token to the device_tokens
    }

    public function getDeviceToken2($token, $id)
    {
        // Check if token value exists in request
        if (!isset($token['value']) || !$token['value']) {
            return; // Nothing to process
        }

        $deviceToken = $token;
        $deviceType = strtolower($deviceToken['device']);
        $tokenValue = $deviceToken['value'];

        // ✅ Check if this token already exists for the user
        $existing = Device_token::where('user_id', $id)
            ->where('device', $deviceType)
            ->where('token', $tokenValue)
            ->first();

        // ✅ If token does not exist, create a new record (don’t overwrite)
        if (!$existing) {
            Device_token::create([
                'user_id' => $id,
                'device'  => $deviceType,
                'token'   => $tokenValue,
            ]);
        }

        // If token exists, do nothing (no update — user may have multiple devices)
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
    public function updateDeviceToken1(Request $request)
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
                
                    // $newDevice = Device_token::create([
                    //       'user_id' => $id,      
                    //       'token'    => $deviceToken['value'],
                    //       'device'   => $deviceToken['device']
                    // ]);  
                    
                    
                    $device = new Device_token;
                    $device->user_id = $id;
                    $device->token = $token;
                    $device->device = $request->device;
                    $newDevice = $device->save();
                      //   return $newDevice;
                

            }
            

            if($request->device=="android")
            {
                
                
                    $newDevice = Device_token::create([
                          'user_id'     => $id,     
                          'token'       => $token,
                          'device'  => $request->device
                    ]); 
                
            }

          return $this->sendResponse('Token updated successfully',302);
        }
        //end save token to the device_tokens
    }

    public function updateDeviceToken2(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'device' => 'required|string',
            'value'  => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            return $this->sendError('Token error', ['error' => 'Unauthorized'], 401);
        }

        $userId = $user->id;
        $deviceType = strtolower($request->device);
        $tokenValue = $request->value;

        $existingToken = Device_token::where('user_id', $userId)
            ->where('device', $deviceType)
            ->where('token', $tokenValue)
            ->first();

      
        if (!$existingToken) {
            Device_token::create([
                'user_id' => $userId,
                'device'  => $deviceType,
                'token'   => $tokenValue,
            ]);
        }

        return $this->sendResponse('Device token stored successfully', 200);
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
