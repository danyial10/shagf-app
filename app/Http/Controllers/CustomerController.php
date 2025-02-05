<?php

namespace App\Http\Controllers;

use App\Country_code;
use App\Customization;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Otp_log;
use App\SettingsSmsProvider;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Validator;
use Illuminate\Support\Facades\Log;
use DB;

class CustomerController extends ApiBaseController
{
    public function updateName(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;
        
        if (filter_var($request->name, FILTER_VALIDATE_EMAIL)){ 
            $user->email = $request->name;
            $user->save();
            
            $bsuccess1 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess1', $lang);
            return  $this->sendResponse($bsuccess1, '200');
        }
        
        $user->userprofile()->update([
           "name" => $request->name
        ]);
        
        $bsuccess2 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess2', $lang);
        return  $this->sendResponse($bsuccess2, '200');

    }
    public function updateEmail(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "email" => isset($request->email) ? $request->email : $request->name
        ]);

        // $emailValue = $request->email ?? $request->name;

        // // Update the User table
        // $user->email = $emailValue;
        // $user->save();

        // // Update the user_profile table
        // $userProfile = $user->userprofile;
        // if ($userProfile) {
        //     $userProfile->email = $emailValue;
        //     $userProfile->save();
        }

        return  $this->sendResponse('Email updated successfully', '200');

    }
    public function updateGender(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "gender" => $request->gender
        ]);
        return  $this->sendResponse('Gender updated successfully', '200');

    }
    public function updateDob(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "dob" => $request->dob
        ]);
        return  $this->sendResponse('DOB updated successfully', '200');

    }
    public function updateMobile(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:8,10',
            'country_code_id' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $mobile_exist = User::where('mobileno', $request->mobileno)->where('country_code_id', $request->country_code_id)->first();
        if($mobile_exist)
            return $this->sendNotOk('Mobile number is already in use', '302');

        $country_codes_details = Country_code::find($request->country_code_id);
        // Log::info('country_codes_details', [$country_codes_details]);

        if (!$country_codes_details) {
            return $this->sendNotOk('Invalid Country code', '302');
        }

        $country_code = $country_codes_details->country_code;
        $mobileno = $request->mobileno;

        $smsProvider = $country_codes_details->smsProvider;

        switch ($smsProvider) {
                case(\App\SettingsSmsProvider::MSG91):
                    $response = (new \App\Helpers\Msg91)->sendOtp($mobileno, $country_codes_details->country_code);
                    break;
                case(\App\SettingsSmsProvider::XPRESS_SMS):
                    $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TWILIO):
                    $response = (new \App\Helpers\Twilio)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                case(\App\SettingsSmsProvider::TEXT_LOCAL):
                    $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::CONNECT_BIND):
                    $response = (new \App\Helpers\ConnectBind)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;

                case(\App\SettingsSmsProvider::I_SMART):
                    $response = (new \App\Helpers\ISmart)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::BROADNET):
                    $response = (new \App\Helpers\Broadnet)->sendOtp($country_codes_details->country_code.$mobileno);
                    break;
                    
                case(\App\SettingsSmsProvider::MSHASTRA):
                    $response = (new \App\Helpers\MShastra)->sendOtp($country_codes_details->country_code, $mobileno);
                    break;
            }


        return $this->sendOk([], "Otp Sent", 200);

    }

    public function updateMobileVerify(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:9,10',
            'country_code_id' => 'required',
            'otp' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $country_code = $request->country_code_id;
        $mobile = $request->mobileno;
        $otp = $request->otp;

        $country_codes_details = Country_code::find($country_code);

        if (!$country_codes_details) {
            return $this->sendNotOk('Invalid Country code', '302');
        }

        $smsProvider = $country_codes_details->smsProvider;

        if ($smsProvider == SettingsSmsProvider::MSG91) {
            $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobile, $country_code ,$otp);

            if ($otp_exist['status'] == "smserror") {
                return $this->sendNotOk('Invalid OTP', '303');
            }
        }
        else {
            $otpLog = Otp_log::where('phone', $country_codes_details->country_code.$mobile)->latest()->first();

            if ($otpLog->otp != $otp) {
                return $this->sendNotOk('Invalid OTP', '303');
            }

            if ($otpLog->expire_at < Carbon::now()) {
                return $this->sendNotOk('OTP Expired', '303');
            }
        }

        $user = JWTAuth::parseToken()->toUser();

        $user->mobileno	= $mobile;
        $user->country_code_id	= $country_code;
        $user->save();

        return  $this->sendResponse('Mobile updated successfully', '200');
    }

    public function updatePhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image'   => 'required|mimes:jpg,jpeg,png',
        ]);

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();

        if ($request->has('image'))  {
            $image = $request->file('image');
            $fileName = "image". '-' . time() . '.' . $image->getClientOriginalExtension();
            $request->file('image')->storeAs("public/customer/photos", $fileName);
            $imageName = "storage/customer/photos/$fileName";

            $user->userprofile()->update([
                "image" => $imageName
            ]);

            return  $this->sendResponse('Image updated successfully', '200');

        }

        return $this->sendNotOk('Image not updated', '303');

    }
    
    public function updateCity(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "city_id" => $request->city_id
        ]);
        return  $this->sendResponse('City updated successfully', '200');

    }
    
    public function updateNationality(Request $request)
    {
        Log::info("update nationality", [$request->all()]);
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "country_code_id" => $request->country_code_id
        ]);
        return  $this->sendResponse('Nationality updated successfully', '200');

    }
    
    public function updateGovtID(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
           "govt_id" => $request->govt_id
        ]);
        return  $this->sendResponse('Govt ID updated successfully', '200');

    }
    
    public function setLanguage(Request $request)
    {
        
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->userprofile()->update([
          "language" => $request->language
        ]);
        return  $this->sendOK([],'Language updated successfully', '200');

    }

    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'new_password' => 'required|string|min:8',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->errors());
        }
        $user = User::find($request->customer_id);

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        $user->password = bcrypt(md5($request->new_password));
        $user->save();

        return response()->json(['message' => 'Password reset successfully']);
    }

}
