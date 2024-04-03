<?php


namespace App\Http\Controllers;

use App\Helpers\QuickBlox;
use App\Models\UserReference;
use App\SettingsModule;
use DB;
use Auth;
use Illuminate\Http\Request;
use App\Http\Requests;
use Config;
use Illuminate\Validation\Rule;
use JWTAuth;
use Hash; 
use Excel;
use JWTAuthException;
use App\User;
use App\Country_code;
use Validator;
use Illuminate\Support\Facades\Log;
use App\SettingsSmsProvider;
use App\Otp_log;
use Carbon\Carbon;
use App\Order;
use App\ServiceProviderSlot;

use App\Http\Controllers\ApiBaseController as ApiBaseController;

class ServiceProviderController extends ApiBaseController
{
    public function getStarted(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => [
                'required',
                'digits_between:8,10'
            ],
            'country_code_id' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        Log::info('$request->country_code_id', [$request->country_code_id]);

        $user = User::where('mobileno', $request->mobileno)
            ->where('country_code_id', $request->country_code_id)
            ->where('status', 'active')
            ->where('type', 7)
            ->first();
        
        if(!$user) return $this->sendNotOk('Access denied', '302');

        $country_codes_details = Country_code::find($request->country_code_id);
        // Log::info('country_codes_details', [$country_codes_details]);

        if (!$country_codes_details) {
            return $this->sendNotOk('Invalid Country code', '302');
        }

        $country_code = $country_codes_details->country_code;
        $mobile = $request->mobileno;

        Log::info('sendotp ctrler', [$country_code . $mobile]);

        $smsProvider = $country_codes_details->smsProvider;


        switch ($smsProvider) {
            case(\App\SettingsSmsProvider::MSG91):
                $response = (new \App\Helpers\Msg91)->sendOtp($mobile, $country_code);
            break;
            case(\App\SettingsSmsProvider::XPRESS_SMS):
                $response = (new \App\Helpers\XpressSms)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TWILIO):
                $response = (new \App\Helpers\Twilio)->sendOtp($country_code.$mobile);
            break;
            case(\App\SettingsSmsProvider::TEXT_LOCAL):
                $response = (new \App\Helpers\TextLocalMessaging)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::CONNECT_BIND):
                $response = (new \App\Helpers\ConnectBind)->sendOtp($country_code.$mobile);
            break;

            case(\App\SettingsSmsProvider::I_SMART):
                $response = (new \App\Helpers\ISmart)->sendOtp($country_code.$mobile);
            break;
        }

        return $this->sendOk($response, "Otp Sent", 200);
    }


    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => [
                'required',
                'digits_between:8,10'
            ],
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



        $user = User::where('mobileno', $mobile)
            ->where('country_code_id', $country_code)
            ->where('status', 'active')
            ->where('type', 7)
            ->first();

        $token = [];

        if ($user) {
            $token = JWTAuth::fromUser($user);

            $quickBloxActive = SettingsModule::query()
                ->where('name', 'quickblox')
                ->where('status', 'active')->first();

            if ($quickBloxActive) {
                try {
                    Log::info('qblox login');
                    $data = (new QuickBlox())->userLogin($user);
                    Log::info('qblox login data', [$data]);
                } catch (\Exception $e) {
                    Log::info('qblox login error', [$e]);
                }
            }
        }
        else {
            return $this->sendNotOk('No User found', '303');
        }

        $qbToken = isset($data['session']['token']) ? $data['session']['token'] : null;

        return response()->json([
            'status' => 'ok',
            'statuscode' => '200',
            'message' => 'Otp verified successfully',
            'token' => $token,
             'user_status' => $user->status,
            'qb_token' => $qbToken
        ]);
        

        
    }
    
    public function adminServiceProviders(Request $request)
    {
        $query = User::with('serviceProviderProfile')
            ->where('type', 7);
            
        if (isset($request->s_trainer_name)) {
            $query->whereHas('serviceProviderProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
        }
        if (isset($request->s_trainer_country_code_id) && isset($request->s_trainer_mobile)) {
            $query->where('country_code_id', $request->s_trainer_country_code_id);
            $query->where('mobileno', $request->s_trainer_mobile);
        }
        
        if (isset($request->s_trainer_email)) {
            $query->where('email', 'LIKE', "%{$request->s_trainer_email}%");
        }
        if (isset($request->s_trainer_id)) {
            $query->where('id', $request->s_trainer_id);
        }
            
        $data = $query
            ->latest()
            ->paginate(10);

        return  $this->sendOk($data, 'Service Providers fetched successfully', '304');
    }
    
    public function adminServiceProvidersActive(Request $request)
    {
        $data = User::with('serviceProviderProfile')
            ->where('type', 7)
            ->where('status', 'active')
            ->latest()
            ->get();

        return  $this->sendOk($data, 'Service Providers fetched successfully', '304');
    }

    public function adminAddServiceProvider(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'name_ar' => 'required',
            'email' => [
                'required',
                Rule::unique("service_provider_profiles", 'email')
            ],
            'mobileno' => [
                'required',
                'digits_between:8,10',
                Rule::unique("users", 'mobileno')
            ],
            'country_code_id' => 'required',
            'type' => 'required',
            'category' => 'required',
            'nationality_id' => 'required',
            'image' => 'required',
            'gender' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $service_provider = new User();
        $service_provider->mobileno = $request->get('mobileno');
        $service_provider->email = $request->get('email');
        $service_provider->country_code_id = $request->get('country_code_id');
        $service_provider->type = 7;
        $service_provider->status = 'active';
        $service_provider->save();

        $service_provider->serviceProviderProfile()->create([
           'name' => $request->get('name'),
           'name_ar' => $request->get('name_ar'),
           'email' => $request->get('email'),
           'designation' => '',
           'description' => $request->get('description'),
           'type' => $request->get('type'),
           'gender' => $request->get('gender'),
           'photo' => $request->get('image'),
           'govt_id' => $request->get('govt_id'),
           'dob' => $request->get('dob'),
           'country_code_id' => $request->get('nationality_id'),
           'address' => $request->get('address'),
           'category' => $request->get('category'),
        ]);

        $quickBloxActive = SettingsModule::query()
            ->where('name', 'quickblox')
            ->where('status', 'active')->first();

        if ($quickBloxActive) {
            try {

                $data = (new QuickBlox())->createUser($service_provider);

                $qbloxId = $data['user_response']['user']['id'] ?? null;

                $service_provider->userExternals()->create([
                   "uuid" => $qbloxId,
                   "vendor" => "qblox",
                ]);

            } catch (\Exception $e) {
                Log::info("quickblox error" . $e->getMessage(), [$e]);
                logger()->error($e->getMessage(), ["exception" => $e]);
            }
        }

        if (!$service_provider) {
            return  $this->sendNotOk('Service Provider not stored','305');
        }
        return  $this->sendOk($service_provider,'Service Provider stored successfully','304');

    }

    public function adminViewServiceProvider($id)
    {
        $service_provider = User::with('serviceProviderProfile', 'serviceProviderProfile.nationality', 'countrycode')->findOrFail($id);
        return  $this->sendOk($service_provider,'service provider fetched successfully', 200);
    }

    public function adminUpdateServiceProvider($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'name_ar' => 'required',
            'email' => [
                'required'
            ],
            'mobileno' => [
                'required',
                'digits_between:8,10'
            ],
            'country_code_id' => 'required',
            'type' => 'required',
            'category' => 'required',
            'nationality_id' => 'required',
            'image' => 'required',
            'gender' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        if($request->status == 'inactive') {
            $session_count = ServiceProviderSlot::where('service_provider_id', $id)->count();
            $sales_count = Order::where('service_provider_id', $id)->count();
            
            if($session_count > 0 || $sales_count > 0)
                return  $this->sendNotOk('Trainer have assigned slots','305');
        }

        $service_provider = User::findOrFail($id);
        $service_provider->mobileno = $request->get('mobileno');
        $service_provider->email = $request->get('email');
        $service_provider->country_code_id = $request->get('country_code_id');
        $service_provider->type = 7;
        $service_provider->status = $request->status;
        $service_provider->save();

        $service_provider->serviceProviderProfile()->update([
            'name' => $request->get('name'),
            'name_ar' => $request->get('name_ar'),
            'email' => $request->get('email'),
           'designation' => '',
           'description' => $request->get('description'),
           'type' => $request->get('type'),
           'gender' => $request->get('gender'),
           'photo' => $request->get('image'),
           'govt_id' => $request->get('govt_id'),
           'dob' => $request->get('dob'),
           'country_code_id' => $request->get('nationality_id'),
           'address' => $request->get('address'),
           'category' => $request->get('category'),
        ]);

        if (!$service_provider) {
            return  $this->sendNotOk('Service provider not updated','305');
        }
        return  $this->sendOk($service_provider,'service provider updated successfully','304');

    }

    public function adminDeleteServiceProvider($id)
    {
        $doctor = User::findOrFail($id);
        $doctor->userprofile()->delete();
        $doctor->doctorProfile()->delete();
        $doctor->userExternals()->delete();
        $doctor->delete();

        if (!$doctor) {
            return  $this->sendNotOk('Doctor not deleted','305');
        }
        return  $this->sendOk(null,'Doctor deleted successfully','304');

    }
}
