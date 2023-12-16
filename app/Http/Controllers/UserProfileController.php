<?php

namespace App\Http\Controllers;

use App\User_profile;
use App\UserPrescription;
use http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use JWTAuth;
use Auth;
use App\User;
use App\Country_code;
use App\UserReferral;
use App\LoyaltyPointsLog;
use Validator;
use JWTAuthException;
use App\Mail\RegisterOtp;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\OtpLogController as OtpLogController;
class UserProfileController extends OtpLogController
{
    /**
     * Display User Profile.
     * URL: http://localhost:8003/api/userdetails
     * METHOD: GET
	 *
		
     * 
     *
     * @return \Illuminate\Http\Response
     */
    public function getProfileDetails()
    {
        try {

            if (! $user= JWTAuth::parseToken()->authenticate()) {
                return $this->sendNotOk('user_not_found', '302'); 
            }
    
        } catch (Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return $this->sendNotOk('token_expired', '302'); 
            
    
        } catch (Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            return $this->sendNotOk('token_invalid', '302'); 
            
    
        } catch (Tymon\JWTAuth\Exceptions\JWTException $e) {
            return $this->sendNotOk('token_absent', '302'); 
            
    
        }
    
        
         $userid=$user->id;
        // $userdetails = $user->with('userprofile','user_address')
        // ->where('id', $userid)
        // ->get();


        $userdetails = User::select('id','mobileno','country_code_id')->with(['userprofile' => function ($query) {
             $query->select(['id', 'user_id', 'name','email','dob', 'gender','image']); // fields from product table
            
            }, 'user_address' => function ($query) {
              $query->orderBy('id','DESC'); // fields from images table, 
            
            }])->where('id',$userid)
            ->where('status', 'active')
            ->get(); // fields from Product_category table
            
        
        if($userdetails->isEmpty())
        {
            return $this->sendNotOk('Please logout and login again', '302'); 
        }

        return $this->sendOk($userdetails->toArray(), 'User profile retrieved successfully.','301');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    // public function create()
    // {
    //     //
    // }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    // public function store(Request $request)
    // {
    //     //
    // }

    /**
     * Display the specified resource.
     *
     * @param  \App\User_profile  $user_profile
     * @return \Illuminate\Http\Response
     */
    // public function show(User_profile $user_profile)
    // {
    //     //
    // }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\User_profile  $user_profile
     * @return \Illuminate\Http\Response
     */
    // public function edit(User_profile $user_profile)
    // {
    //     //
    // }

    /**
     * Update the User profile.
     * 
     * URL: http://localhost:8003/api/userProfileUpdate/{id}
     * METHOD: post
     *
     * JSON Input format
     * {
		"name": "jhon",
		"email":"abc@host.com",
		"dob" : "2017-12-12",
		"loyality_card": "102030540"
	}
     * 
     * 
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\User_profile  $user_profile
     * @return \Illuminate\Http\Response
     */
    public function userProfileUpdate(Request $request,$id)
    {   
        $validator = Validator::make($request->all(), [
            'name'   => 'required|max:255|string',
            'email'  => 'email|required',
            'dob'  => 'date',
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

            $user = JWTAuth::parseToken()->toUser();  
            $user_profile=$user->userprofile;
            $profile = User_profile::findOrfail($id);

            if($user_profile==$profile)
            {
                if(isset($request->name))
                {
                $profile->name = $request->name;
                }
                if(isset($request->email))
                {
                $profile->email = $request->email;
                }
                if(isset($request->dob))
                {
                $profile->dob = $request->dob;
                }
                if(isset($request->loyality_card))
                {
                $profile->loyality_card = $request->loyality_card;
                }
    
                $update_profile=$user->userprofile()
                ->save($profile);
                
    
            if($update_profile)
            {
             
              return $this->sendResponse('Profile Updated successfully','301');
            }
            return  $this->sendNotOk('Unable to update Profile','302');   
            }
            return  $this->sendNotOk('You are not authorized to access','302');  

            
    }

    /**

     *Register a new User .
     * 
     * URL: http://localhost:8003/api/userRegister
     * METHOD: post
     *
     * JSON Input format
     * {
		"name" : "abc",
		"mobileno" : "8606478884",
		"password" : "202cb962ac59075b964b07152d234b70",
		"country_code_id" : "1"
		
	    }
     * 
     * 
     * @param  \App\User_profile  $user_profile
     * @return \Illuminate\Http\Response
     */
    public function userRegister(Request $request)
    {
        
       
         $validator = Validator::make($request->all(), [
                'name'   => 'required|max:255|string',
                'mobileno' => 'required|digits_between:7,11',
                'password'  => 'required',
                'email'  => 'required|email',
                'country_code_id' 	=> 'required',
             ]);
     
        if($validator->fails())
        {
                 
            return  $this->sendError('Validation Failed',$validator->messages());
    
        }


        $emailExist = User_profile::where('email',$request->email)->latest()->first();

        if ($emailExist) {
            $email_check = User::where('id', $emailExist->user_id)->first();
            if($email_check){
                if($email_check->status!='deleted')
                return $this->sendNotOk('The email has already been taken.',108);
                
            }
            
        }
        $referral_code=$request->referral_code;
        if( $referral_code){
            $referral_checks=User_profile::where('referral_code', $referral_code)->first();
            if(!$referral_checks){
                return $this->sendNotOk('The referral code not found.',108);

            }
        }

        $firstNumber = substr($request->mobileno, 0, 1);
        if($firstNumber== "0"){
            $mobileno =  ltrim($request->mobileno, $request->mobileno[0]); 
        }else{
            
            $mobileno=$request->mobileno;
        }

        $country_code=$request->country_code_id;

       

       
        $country_codes_details=Country_code::find($country_code);
        if(!$country_codes_details){
            return  $this->sendNotOk('Invalid Country code','302');
        }
        else
         {
            $numbers_exist = $country_codes_details->mobile;
            if($numbers_exist)
            {
            foreach ($numbers_exist as $numbers_exist) {
                if(($numbers_exist->mobileno==$mobileno)&&($numbers_exist->status=="unverified") && ($numbers_exist->status !="deleted"))
                {
                    return response()->json([
		    
                        'status' => 'ok',
                        'statuscode'    => '402',
                        'message' => 'Mobile number already exists but not verified',
                        'data'    => $numbers_exist->id,
                   
                ]);
               
                }
                if($numbers_exist->mobileno==$mobileno && ($numbers_exist->status !="deleted"))
                {
                return  $this->sendNotOk('Mobile number already exists','302'); 
                }
            }
        
        }
        
        }
     
        $user= new User;
        $user->mobileno=$mobileno;
        $user->password=bcrypt($request->password);
        $user->type='0';
        $user->status='unverified';
        $user->countrycode()->associate($country_codes_details);
        $user->save();
        $profile= new User_profile;
        $profile->name=$request->name;
        $profile->email=$request->email;
        $profile->referral_code= $this->generateRandomString(6);
        // $user->userprofile()->save($profile);
        if($user->userprofile()->save($profile))
        {
        //   return("vyshnav-Testing ".$country_codes_details->country_code);
            // return  $this->sendOk($user->id,'User account created successfully','301');
            // if($country_codes_details->country_code=='+971') {
            //     return "ok";
            // }
            if($referral_code){
                $referral_check=User_profile::where('referral_code',$referral_code)->first();
                UserReferral::create([
                    'user_id' =>$user->id,
                    'referred_by' =>$referral_check->user_id,
                    'created_on'  => date("Y-m-d H:i:s")

                ]);

                LoyaltyPointsLog::Create(
                    [
                        'user_id'           => $referral_check->user_id,
                        'type'            => 'referrals',
                        'points'  => 50,
                        'created_on'  => date("Y-m-d H:i:s")
                    ]
                );
            $user_profile=User_profile::where('user_id',$referral_check->user_id)->first();

            $user_profile->wallet= $user_profile->wallet+1;
            $user_profile->save();
            }

            $msg = $this->generateOtpNewRegister($mobileno,$country_codes_details->country_code,$user);
           // dd( $msg);
           if($msg['status']=="nocredit")
           {
           
            return response()->json([ 
		    	'status'	=> 'ok',
		    	'statuscode'=> '1002',
			    'message'	=> 'User account created successfully',
                'sms_status' 		=> 'No sms credit',
                'user_id' => $user->id,
			]);
           }

           if($msg['status']=="otpsent")
           {

            // try {

            //     Mail::send(new RegisterOtp( $user->id, $msg['number']));
            //     //   Log::info( $test)   ;
            //       } catch (\Exception $e) {
                        
            //      $e->getMessage();
            //      Log::info( $e->getMessage());  
            //       }
            return response()->json([ 
		    	'status'	=> 'ok',
		    	'statuscode'=> '1003',
			    'message'	=> 'User account created successfully',
                'sms_status' 		=> 'OTP sent Successfully',
                'user_id' => $user->id,
               // 'OTP' => $msg['data'],
			]);
           }

           if($msg['status']=="smserror")
           {
           
            return response()->json([ 
		    	'status'	=> 'notok',
		    	'statuscode'=> '1004',
			    'message'	=> 'Invalid Mobile Number',
                'sms_status' 		=> 'notok',
                'user_id' => $user->id,
                'data' => $msg['data'],
			]);
           }
           if($msg['status']=="smsfail")
           {
           
            return response()->json([ 
		    	'status'	=> 'notok',
		    	'statuscode'=> '1004',
			    'message'	=> 'Invalid Mobile Number',
                'sms_status' 		=> 'notok',
                'user_id' => $user->id,
                'data' => $msg['data'],
			]);
           }

        
            
        }
        return  $this->sendNotOk('Unable to create User','302');   

        
   
        
    }


    public function ProfileUpdate(Request $request,$id)
    {   
        $validator = Validator::make($request->all(), [
            'name'   => 'max:255|string',
            'email'  => 'email',
          //  'dob'  => 'date',
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

            $user = JWTAuth::parseToken()->toUser();  


            $user_profile=$user->userprofile;
            $profile = User_profile::findOrfail($id);

            if($user_profile==$profile)
            {
                if(isset($request->name))
                {
                $profile->name = $request->name;
                }
                if(isset($request->email))
                {

                    $emailExist = User_profile::where('email',$request->email)
                    ->where('user_id','!=',$user->id)->first();
                    if ($emailExist) {
                        return $this->sendNotOk('The email has already been taken.',108);
                    }
                $profile->email = $request->email;
                }
                // if(isset($request->dob))
                // {
                // $profile->dob = $request->dob;
                // }
                // if(isset($request->loyality_card))
                // {
                // $profile->loyality_card = $request->loyality_card;
                // }
    
                // $update_profile=$user->userprofile()
                // ->save($profile);
                
    
            if( $profile->save())
            {
             
              return $this->sendResponse('Profile Updated successfully','301');
            }
            return  $this->sendNotOk('Unable to update Profile','302');   
            }
            return  $this->sendNotOk('You are not authorized to access','302');  

            
    }


    public  function generateRandomString($length = 20) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }


    public  function updateUserStatus(Request $request) {
      
         $user = JWTAuth::parseToken()->toUser();  


         $user_profile=$user->id;
         
         $user_data=User::where('type',0)->where('id',$user->id)->first();
         if(!$user_data){
            return  $this->sendNotOk('User not found','309');
         }
         $user_data->status='deleted';
         $user_data->save();
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'user status updated Successfully',
    
        ]);   
    }

    public function uploadPrescription(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();  
        $validator = Validator::make($request->all(), [
            'prescription'   => 'required|mimes:jpg,jpeg,png,pdf',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $prescription =  new UserPrescription();
        $prescription->user_id = $user->id;

        if ($request->has('prescription'))  {
            $prescriptionFile = $request->file('prescription');
            $prescriptionFileName = $prescription->user_id. '-' . time() . '.' . $prescriptionFile->getClientOriginalExtension();
            $request->file('prescription')->storeAs("public/customer/prescription/$prescription->user_id", $prescriptionFileName);
            $prescription->file = "customer/prescription/$prescription->user_id/$prescriptionFileName";
        }

        $prescription->save();

        return response()->json([
            'status' => 'ok',
            'statuscode'    => '200',
            'message' => 'User prescription added Successfully',

        ]);
    }

    public function prescriptionsIndex()
    {
        $user = JWTAuth::parseToken()->toUser();
        $prescriptions = UserPrescription::where('user_id', $user->id)->get();

        if (is_null($prescriptions)) {
            return  $this->sendNotOk('There is no prescriptions','200');
        }

        return  $this->sendOk($prescriptions->toArray(),'Prescriptions fetched Successfully', '200');
    }

    public function prescriptionsDownload($id)
    {
        $prescription = UserPrescription::where('id', $id)->first();

        if (is_null($prescription)) {
            return  $this->sendNotOk('There is no prescriptions','200');
        }

        $file = $prescription->file;
        
        return Storage::download("public/$file");
    }


}
