<?php

namespace App\Http\Controllers;

use App\Country_code;
use App\Customization;
use App\Device_token;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Mail\PromotionaMessagelMail;
use App\Otp_log;
use App\PromotionalMessage;
use App\SettingsSmsProvider;
use App\UserType;
use App\Userpermission;
use App\User;
use App\Order;
use App\User_files;
use App\Notificationmessages;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tymon\JWTAuth\Facades\JWTAuth;
use Validator;
use Illuminate\Support\Facades\Log;
use App\Helpers\PlaceholderHelper;
use DB;
use App\ServiceProviderSlot;

class CustomerController extends ApiBaseController
{
    public function updateName(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $request->language ?? 'en';

        if (filter_var($request->name, FILTER_VALIDATE_EMAIL)){ 
            $user->email = $request->name;
            $user->save();
            
            $bsuccess1 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess2', $lang);
            return  $this->sendResponse($bsuccess1, '200');
        }
        
        $user->userprofile()->update([
           "name" => $request->name
        ]);
        
        $bsuccess2 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess2', $lang);
        return  $this->sendResponse($bsuccess2, '200');

    }
    public function updateEmail1(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;
        $user->userprofile()->update([
           "email" => isset($request->email) ? $request->email : $request->name
        ]);
        // return  $this->sendResponse('Email updated successfully', '200');

        $bsuccess1 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess1', $lang);
        return  $this->sendResponse($bsuccess1, '200');

    }

    public function updateEmail(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
         $lang = $request->language ?? 'en';
       
        DB::beginTransaction();
        try {
                $user->email = $request->email;
                $user->save(); 
                if ($user->userprofile) {
                    $user->userprofile->update([
                        "email" => $request->email
                    ]);
                }

                DB::commit(); // Commit the transaction if all updates succeed
            $bsuccess1 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess1', $lang);
            return  $this->sendResponse($bsuccess1, '200');
        } catch (\Exception $e) {
            DB::rollBack(); // Roll back in case of any error
            return $this->sendResponse('Failed to update email', '500');
        }
    }


    public function uploadfile(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            // Validate request parameters
            $validator = \Validator::make($request->all(), [
                'files' => 'required|array|min:1|max:4',
                'files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:5120' // Max file size 5MB
            ]);

            $lang = $user->userprofile->language;

            if ($validator->fails()) {
                // return $this->sendNotOk('File extension not allow', "404");

                $file_extension = $this->getTranslations($page_id = 'page43', $label = 'File_extension', $lang);
                return  $this->sendNotOk($file_extension, '200');
            }


           
            $userType = $request->image_type;

            // Count how many files are already uploaded for this user type
            $uploadedForType = User_files::where('user_id', $user->id)
                ->where('image_type', $userType)
                ->count();

            if ($uploadedForType >= 4) {


                $bsuccess20 = $this->getTranslations($page_id = 'page43', $label = 'bsuccess20', $lang);
                return  $this->sendNotOk($bsuccess20, '204');
            }

            // Check remaining slots for this user type
            $remainingUploads = 4 - $uploadedForType;
            $filesToUpload = count($request->file('files'));

            if ($filesToUpload > $remainingUploads) {

                $bsuccess19 = $this->getTranslations($page_id = 'page43', $label = 'bsuccess19', $lang);
           
                $bsuccess19 = str_replace(['{remaining}', '{type}'], [$remainingUploads, $userType], $bsuccess19);

                return $this->sendResponse($bsuccess19, 200);

            }

            \DB::beginTransaction();
            $uploadedFiles = [];

            foreach ($request->file('files') as $file) {
                $filename = time() . '_' . preg_replace('/\s+/', '_', $file->getClientOriginalName());

                if (!file_exists(public_path('uploads'))) {
                    mkdir(public_path('uploads'), 0777, true);
                }

                if (!$file->move(public_path('uploads'), $filename)) {
                    throw new \Exception('Failed to move file.');
                }

                $filePath = 'uploads/' . $filename;

                // Save file record in database
                $newFile = new User_files();
                $newFile->user_id = $user->id;
                $newFile->file = $filePath;
                $newFile->image_type = $userType; // Store user type with file
                $newFile->type = $file->getClientOriginalExtension(); 
                $newFile->save();

                $uploadedFiles[] = $filePath;
            }

            \DB::commit();

            return $this->sendResponse('File Upload successful', 200);

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('File upload error: ' . $e->getMessage());
            return response()->json(['error' => 'File upload failed: ' . $e->getMessage()], 500);
        }
    }

    public function removefile(Request $request, $id)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            // Find the file record
            $userFile = User_files::where('user_id', $user->id)->findOrFail($id);

            // Get the file path
            $filePath = public_path($userFile->file);

            // Check if the file exists and delete it from the directory
            if (file_exists($filePath)) {
                if (!unlink($filePath)) {
                    throw new \Exception('Failed to delete file from directory.');
                }
            }

            // Remove the record from the database
            $userFile->delete();

            return $this->sendResponse('File Remove successful', 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->sendResponse('File Not Found', 404);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to remove file: ' . $e->getMessage()], 500);
        }
    }



    public function updateGender(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();

        // $lang = $user->userprofile->language;

        $lang = $request->language ?? 'en';
        $user->userprofile()->update([
           "gender" => $request->gender
        ]);

        $bsuccess6 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess6', $lang);
        return  $this->sendResponse($bsuccess6, '200');
        // return  $this->sendResponse('Gender updated successfully', '200');

    }
    public function updateDob(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
         $lang = $request->language ?? 'en';
        $user->userprofile()->update([
           "dob" => $request->dob
        ]);
        $bsuccess5 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess5', $lang);
        return  $this->sendResponse($bsuccess5, '200');
        // return  $this->sendResponse('DOB updated successfully', '200');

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
        $user = JWTAuth::parseToken()->toUser();
        $lang = $request->language ?? 'en';
        $mobile_exist = User::where('mobileno', $request->mobileno)->where('country_code_id', $request->country_code_id)->first();
        if($mobile_exist)
        {
            $error9 = $this->getTranslations($page_id = 'page3', $label = 'error9', $lang);
            return  $this->sendNotOk($error9, '302');
            // return $this->sendNotOk('Mobile number is already in use', '302');
        }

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

    public function updateMobile1(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
        $user->update([
           "mobileno" => $request->mobileno,
           "country_code_id" => $request->country_code_id
        ]);
        return  $this->sendResponse('MobileNumber updated successfully', '200');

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
        $lang = $request->language ?? 'en';
        $user->userprofile()->update([
           "city_id" => $request->city_id
        ]);
        $bsuccess4 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess4', $lang);
        return  $this->sendResponse($bsuccess4, '200');
        // return  $this->sendResponse('City updated successfully', '200');

    }
    
    public function updateNationality(Request $request)
    {
        Log::info("update nationality", [$request->all()]);
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
         $lang = $request->language ?? 'en';
        $user->userprofile()->update([
           "country_code_id" => $request->country_code_id
        ]);

        $bsuccess8 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess8', $lang);
        return  $this->sendResponse($bsuccess8, '200');
        // return  $this->sendResponse('Nationality updated successfully', '200');

    }
    
    public function updateGovtID(Request $request)
    {
        /** @var User $user */
        $user = JWTAuth::parseToken()->toUser();
         $lang = $request->language ?? 'en';
        $user->userprofile()->update([
           "govt_id" => $request->govt_id
        ]);
        $bsuccess7 = $this->getTranslations($page_id = 'page20', $label = 'bsuccess7', $lang);
        return  $this->sendResponse($bsuccess7, '200');
        // return  $this->sendResponse('Govt ID updated successfully', '200');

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


    public function promotionalMessage(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'type' => 'required|string|in:customer,service provider,all',
            'filter' => 'required|string|in:all,selected,except_selected',
            'customer_ids' => 'array', // Optional, required only for "selected" and "except_selected"
            'customer_ids.*' => 'integer|exists:users,id',
            'notification_types' => 'required|array|min:1', // At least one notification type required
            'notification_types.*' => 'string|in:push,sms,email' // Valid notification types
        ]);

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','promotional_messages')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $type = $validated['type'];
        $description = $validated['description'];
        $title = $validated['title'];
        $filter = $validated['filter'];
        $customerIds = $validated['customer_ids'] ?? [];
        $notificationTypes = $validated['notification_types'];
        $update_id = $request->input('id'); 

        if ($type === 'all') {
            if ($filter === 'all') {
                $users = User::whereHas('userType', function ($query) {
                    $query->whereIn('type', [6, 7]);
                })->limit(10)->get();
            } elseif ($filter === 'selected') {
                $users = User::whereHas('userType', function ($query) {
                    $query->whereIn('type', [6, 7]);
                })->whereIn('id', $customerIds)->get();
            } elseif ($filter === 'except_selected') {
                $users = User::whereHas('userType', function ($query) {
                    $query->whereIn('type', [6, 7]);
                })->whereNotIn('id', $customerIds)->get();
            } else {
                return response()->json(['message' => 'Invalid filter'], 400);
            }

        } elseif ($type === 'customer') {
            if ($filter === 'all') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->whereIn('type', [6]);
                })->get();
            } elseif ($filter === 'selected') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->where('name', $type);
                })->whereIn('id', $customerIds)->get();
            } elseif ($filter === 'except_selected') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->where('name', $type);
                })->whereNotIn('id', $customerIds)->get();
            } else {
                return response()->json(['message' => 'Invalid filter'], 400);
            }
        }
        elseif ($type === 'service provider') {
            if ($filter === 'all') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->whereIn('type', [7]);
                })->get();
            } elseif ($filter === 'selected') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->where('name', $type);
                })->whereIn('id', $customerIds)->get();
            } elseif ($filter === 'except_selected') {
                $users = User::whereHas('userType', function ($query) use ($type) {
                    $query->where('name', $type);
                })->whereNotIn('id', $customerIds)->get();
            } else {
                return response()->json(['message' => 'Invalid filter'], 400);
            }
        }
        else {
            return response()->json(['message' => 'Invalid type'], 400);
        }

        // Logic for sending push notification
        foreach ($users as $user) {
            $customerVariables = [
                '{name}' => $user->type == "6"
                        ? (string) (optional($user->userprofile)->name ?? '')
                       : (string) (optional($user->serviceProviderProfile)->name ?? ''),
                '{phone_number}' => (optional($user->countrycode)->country_code ?? '') . (optional($user)->mobileno ?? ''),

                '{dob}' => $user->type == "6"
                      ? (string) (optional($user->userprofile)->dob ?? '')
                      : (string) (optional($user->serviceProviderProfile)->dob ?? ''),
              '{package_name}' => $user->type == "6" 
                ? (string) (optional(optional($user->orders->first())->orderitems)->first()->item_name ?? '') 
                : "",
              '{package_expiry_date}' => $user->type == "6"
                    ? (string) (optional($user->orders->first())->expiry_date ?? '')
                     : "",
              '{package_start_date}' => $user->type == "6"
                    ? (string) (optional($user->orders->first())->created_at ?? '')
                     : "",

            '{session_schedule_date}' => (string) (optional($user->sessions->first())->date ?? ''),
           '{session_delivery_date}' => optional($user->sessions->first())->status === 'completed' 
             ? (string) (optional($user->sessions->first())->date ?? '') 
             : '',


                '{customer_care_email}' => 'customercare@shagfapp.com',
                '{customer_care_phone}' => '+966 55 130 9323',
            ];
            // $trainerVariables = [
            //     '{name}' => $user->type == "7"
            //         ? (string) (optional($user->serviceProviderProfile)->name ?? '')
            //         : (string) (optional($user->userprofile)->name ?? ''),
            //     '{phone_number}' => (optional($user->countrycode)->country_code ?? '') . (optional($user)->mobileno ?? ''),
            //     '{dob}' => $user->type == "7"
            //             ? (string) (optional($user->serviceProviderProfile)->dob ?? '')
            //             : (string) (optional($user->userprofile)->dob ?? ''),
            //     '{customer_care_email}' => 'customercare@shagfapp.com',
            //     '{customer_care_phone}' => '+966 55 130 9323',
            // ];

            $customizeTitle = [
                '{name}' => $user->type == "6"
                        ? (string) (optional($user->userprofile)->name ?? '')
                       : (string) (optional($user->serviceProviderProfile)->name ?? ''),
                '{phone_number}' => (optional($user->countrycode)->country_code ?? '') . (optional($user)->mobileno ?? ''),

                '{dob}' => $user->type == "6"
                      ? (string) (optional($user->userprofile)->dob ?? '')
                      : (string) (optional($user->serviceProviderProfile)->dob ?? ''),
               '{package_name}' => $user->type == "6" 
                ? (string) (optional(optional($user->orders->first())->orderitems)->first()->item_name ?? '') 
                : "",

               '{package_expiry_date}' => $user->type == "6"
                    ? (string) (optional($user->orders->first())->expiry_date ?? '')
                     : "",
               '{package_start_date}' => $user->type == "6"
                    ? (string) (optional($user->orders->first())->created_at ?? '')
                     : "",

            '{session_schedule_date}' => (string) (optional($user->sessions->first())->date ?? ''),
           '{session_delivery_date}' => optional($user->sessions->first())->status === 'completed' 
             ? (string) (optional($user->sessions->first())->date ?? '') 
             : '',


                '{customer_care_email}' => 'customercare@shagfapp.com',
                '{customer_care_phone}' => '+966 55 130 9323',
            ];
            $customerCustomizeMessage = PlaceholderHelper::replacePlaceholders($description, $customerVariables);
            $customizeTitleMessage = PlaceholderHelper::replacePlaceholders($title, $customizeTitle);

            $customerProfile = $user->userprofile;

            // $trainerCustomizeMessage = PlaceholderHelper::replacePlaceholders($description, $trainerVariables);

            log::info("customize message",[$customerCustomizeMessage]);
            log::info("customize title",[$customizeTitleMessage]);
            // log::info("trainer message",[$trainerCustomizeMessage]);
            if (in_array('push', $notificationTypes)) {
                switch ($user->type) {
                    case 7:
                        $sendData['trainer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                        $sendData['sms'] = "";
                        $sendData['email'] = "";
                        $sendData['push'] = true;
                        $sendData['mobile']=$user->mobileno;
                        $sendData['customer'] = $user;
                        $sendData['message'] = $customerCustomizeMessage;
                        $sendData['subject'] = $customizeTitleMessage;
                        (new CommonController())->SendTrainerNotification($sendData);
                        break;
                    case 6:
                        $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                        $sendData['sms'] = "";
                        $sendData['email'] = "";
                        $sendData['push'] = $customerProfile->push_notify;
                        $sendData['customer'] = $user;
                        $sendData['message'] = $customerCustomizeMessage;
                        $sendData['subject'] = $customizeTitleMessage;
                        (new CommonController())->SendPromotionalNotification($sendData);
                        break;
                    default:
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Invalid User Type',
                        ], 409);
                }
            }

            if (in_array('sms', $notificationTypes)) {
                switch ($user->type) {
                    case 7: // Trainer
                        $countryCode = optional($user->countrycode)->country_code ?? '';
                        $mobile = $user->mobileno ?? '';
                        $message = $customerCustomizeMessage;
                        $mshastra = new \App\Helpers\MShastra();
                        // Send the SMS
                        $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $message, 0);
                        // Log response
                        if (isset($smsResponse['sms']['err']) && empty($smsResponse['sms']['err'])) {
                            Log::info("SMS sent successfully to {$mobile}", $smsResponse);
                        } else {
                            Log::error("Failed to send SMS to {$mobile}", $smsResponse);
                        }
                        break;

                    case 6: // Customer
                        $countryCode = optional($user->countrycode)->country_code ?? '';
                        $mobile = $user->mobileno ?? '';
                        $customerName = optional($user->userprofile)->name ?? 'Customer';
                        $message =$customerCustomizeMessage;
                        $mshastra = new \App\Helpers\MShastra();
                        // Send the SMS
                        $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $message, 0);
                        // Log response
                        if (isset($smsResponse['sms']['err']) && empty($smsResponse['sms']['err'])) {
                            Log::info("SMS sent successfully to {$mobile}", $smsResponse);
                        } else {
                            Log::error("Failed to send SMS to {$mobile}", $smsResponse);
                        }
                        break;

                    default:
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Invalid User Type',
                        ], 409);
                }
            }

            if (in_array('email', $notificationTypes)) {
                $trainerData = optional($user->serviceProviderProfile)?? 'Trainer';
                switch ($user->type) {
                    case 7:
                        $email =$trainerData->email;
                        $message = $customerCustomizeMessage;
                        if (!$email) {
                            return;
                        }
                        // Send email
                        Mail::to($email)->send(new PromotionaMessagelMail($message,$email));
                        break;
                    case 6:
                        $email = $user->email;
                        $message = $customerCustomizeMessage;
                        if (!$email) {
                            return;
                        }
                        // Send email
                        Mail::to($email)->send(new PromotionaMessagelMail($message,$email));
                        break;
                    default:
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Invalid User Type',
                        ], 409);
                }

            }
        }
        
    
        if ($update_id) {
            $existingMessageUpdate = PromotionalMessage::find($update_id);
    
            if (!$existingMessageUpdate) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Promotional message not found.'
                ], 404);
            }
    
            // Update the record
            $existingMessageUpdate->update([
                'title' => $title,
                'description' => $description
            ]);
    
            return response()->json([
                'status' => 'success',
                'message' => 'message sent successfully',
                'data' => $existingMessageUpdate
            ], 200);
        }
    
        // Check if title & description already exist
        $existingMessage = PromotionalMessage::where('title', $title)
            ->where('description', $description)
            ->first();
    
            if ($existingMessage) {
                // Update the existing record
                $existingMessage->updated_at = now(); // Update timestamp or other fields if needed
                $existingMessage->save();
            
                return response()->json([
                    'status' => 'success',
                    'message' => 'message sent successfully.',
                    'data' => $existingMessage
                ], 200);
            }
            
            // If no existing record, create a new one
            $promotionalMessage = new PromotionalMessage();
            $promotionalMessage->title = $title;
            $promotionalMessage->description = $description;
            $promotionalMessage->save();

        return response()->json([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'users' => $users,
            'notification_types' => $notificationTypes,
        ], 200);
    }

    public function getPromotionalMessages()
    {

        $messages = PromotionalMessage::select('title', 'description','id')->get();

        // Return response as JSON
        return response()->json([
            'status' => 'success',
            'data' => $messages
        ], 200);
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

        $loginuser = JWTAuth::parseToken()->authenticate();
        $user = User::find($request->customer_id);


        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        

            $user->password = bcrypt(md5($request->new_password));
            $user->save();
             return  $this->sendResponse('Password reset successfully','200');

            // return response()->json(['message' => 'Password reset successfully']);


    }

    public function viewnotification()
    {
        $user = JWTAuth::parseToken()->toUser();
        $notifications = Notificationmessages::where('user_id', $user->id)
                        ->whereDate('created_at', Carbon::today())
                        ->orderBy('id', 'DESC')
                        ->paginate(10);

        $end = !$notifications->hasMorePages(); // true if no more data

        return $this->sendOK(
            [
                'data' => $notifications->items(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'end' => $end
            ],
            'Notification fetched successfully',
            '200'
        );

    }

    public function updateNotificationStatus(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $ids = $request->input('id');
        $markRead = $request->input('mark_read');

        if (empty($ids)) {
            return $this->sendNotOk('No notification IDs provided', 400);
        }

        $ids = is_array($ids) ? $ids : explode(',', $ids);

        $notifications = Notificationmessages::whereIn('id', $ids)
            ->where('user_id', $user->id)
            ->get();

        if ($notifications->isEmpty()) {
            return $this->sendError('No matching notifications found.', 404);
        }

        $updated = [];
        $alreadyStatus = [];

        foreach ($notifications as $notification) {
            if ($notification->mark_read == $markRead) {
                $alreadyStatus[] = $notification->id;
            } else {
                $notification->mark_read = $markRead;
                $notification->save();
                $updated[] = $notification->id;
            }
        }

        $messageParts = [];
        if (!empty($updated)) {
            $messageParts[] = 'Notification(s) marked as ' . ($markRead ? 'read' : 'unread') . ' successfully: ' ;
        }

        if (!empty($alreadyStatus)) {
            $messageParts[] = 'Notification(s) already ' . ($markRead ? 'read' : 'unread');
        }

        $finalMessage = implode(' ', $messageParts);

        return $this->sendOK(['updated' => $updated, 'already' => $alreadyStatus], $finalMessage, 200);
    }



    public function notificationdestroy(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $ids = $request->input('id');

        if (empty($ids)) {
            return $this->sendNotOk('No notification IDs provided', '400');
        }

        $ids = is_array($ids) ? $ids : explode(',', $ids);

        $notifications = Notificationmessages::whereIn('id', $ids)
            ->where('user_id', $user->id)
            ->get();

        if ($notifications->isEmpty()) {
            return $this->sendNotOk('No matching notifications found', '404');
        }

        $deleted = Notificationmessages::whereIn('id', $notifications->pluck('id'))
            ->delete();

        if ($deleted) {
            return $this->sendResponse('Notification(s) deleted successfully', '200');
        }

        return $this->sendNotOk('We cannot process your request', '309');
    }



    public function singlenotificationview($id)
    {
        $user = JWTAuth::parseToken()->toUser();

        $notification = Notificationmessages::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        return $this->sendOK($notification, 'Notification view successfully.', 200); 

    }

    public function newnotification()
    {
        $user = JWTAuth::parseToken()->toUser();
        $notifications = Notificationmessages::where('user_id', $user->id)
                        ->whereDate('created_at', Carbon::today())
                        ->orderBy('id', 'DESC')
                        ->where('mark_read',0)
                        ->paginate(10);

        $end = !$notifications->hasMorePages(); // true if no more data

        return $this->sendOK(
            [
                'data' => $notifications->items(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'end' => $end
            ],
            'Notification fetched successfully',
            '200'
        );
    }

public function freezeAccountSessionWise1(Request $request)
{
    $user = JWTAuth::parseToken()->toUser();
    $today = Carbon::today();

    log::info("new freeze code",[$user]);
    $lang = $user->userprofile->language;
    $orders = Order::with(['orderitems.product'])
        ->where('user_id', $user->id)
        ->where('expiry_date', '>=', $today)
        ->get();

    if ($orders->isEmpty()) {
       $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noOrderFound', $lang);
       return  $this->sendNotOk($noOrderFoundMessage, 204);
    }

    $responses = [];

    foreach ($orders as $order) {
        if ($order->orderitems->isNotEmpty()) {
            $product = $order->orderitems[0]->product;
            if ($product && isset($product->sessions)) {
                $freezeDuration = $product->sessions; // Number of sessions = freeze days
                $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($freezeDuration);
                $order->expiry_date = $newExpiryDate;
                $freezeEndDate = $today->copy()->addDays($freezeDuration);
                $order->freeze_end_date = $freezeEndDate;
                $order->save();

                $data = [
                    'order_id' => $order->id,
                    'newExpiryDate' =>$order->expiry_date,
                    'freezeEndDate' =>$order->freeze_end_date,
                    'freezeDuration' =>$freezeDuration,
                ];
                  $FrozeSuccMessage = $this->getTranslations($page_id = 'page46', $label = 'FrozeSucc', $lang);
                 return $this->sendOk($data, $FrozeSuccMessage, 200); 
            } else {
                // $responses[] = [
                //     'order_id' => $order->id,
                //     'status' => 'error',
                //     'message' => "No valid product or sessions found this order ID {$order->id}."
                // ];
                $noProductMessage = $this->getTranslations($page_id = 'page46', $label = 'noValidProduct', $lang);
                return  $this->sendNotOk($noProductMessage, 204);
            }
        } else {
          $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noOrderFound', $lang);
          return  $this->sendNotOk($noOrderFoundMessage, 204);
        }
    }

    // return response()->json([
    //     'status' => 'ok',
    //     'data' => $responses
    // ]);
}
public function freezeAccountSessionWisev1(Request $request)
{
    $user = JWTAuth::parseToken()->toUser();
    $today = Carbon::today();

    Log::info("new freeze code", [$user]);
    $lang = $user->userprofile->language;

    $orders = Order::with(['orderitems.product'])
        ->where('user_id', $user->id)
        ->where('expiry_date', '>=', $today)
        ->get();

    if ($orders->isEmpty()) {
        $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noOrderFound', $lang);
        return $this->sendNotOk($noOrderFoundMessage, 204);
    }

    $responses = [];

    foreach ($orders as $order) {
        if ($order->orderitems->isNotEmpty()) {
            $product = $order->orderitems[0]->product;
            if ($product && isset($product->sessions)) {
                $freezeDuration = $product->sessions; // Number of sessions = freeze days
                $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($freezeDuration);
                $order->expiry_date = $newExpiryDate;
                $freezeEndDate = $today->copy()->addDays($freezeDuration);
                $order->freeze_end_date = $freezeEndDate;
                $order->save();

                // Prepare response data for this order
                $data = [
                    'order_id' => $order->id,
                    'newExpiryDate' => $order->expiry_date->toDateString(),
                    'freezeEndDate' => $order->freeze_end_date->toDateString(),
                    'freezeDuration' => $freezeDuration,
                ];

                // Get dynamic success message
                $frozeSuccMessage = $this->getTranslations($page_id = 'page46', $label = 'FrozeSucc', $lang);
                $frozeSuccMessage = str_replace(
                    ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}'],
                    [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $freezeDuration],
                    $frozeSuccMessage
                );

                $responses[] = [
                    'order_id' => $order->id,
                    'status' => 'ok',
                    'message' => $frozeSuccMessage,
                    'data' => $data
                ];
            } else {
                $noProductMessage = $this->getTranslations($page_id = 'page46', $label = 'noValidProduct', $lang);
                $noProductMessage = str_replace('{order_id}', $order->id, $noProductMessage);
                $responses[] = [
                    'order_id' => $order->id,
                    'status' => 'notok',
                    'message' => $noProductMessage
                ];
            }
        } else {
            $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noValidProduct', $lang);
            $noOrderFoundMessage = str_replace('{order_id}', $order->id, $noOrderFoundMessage);
            $responses[] = [
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noOrderFoundMessage
            ];
        }
    }
    $accountFrozenMessage = $this->getTranslations($page_id = 'page46', $label = 'FrozeSucc', $lang);
    return $this->sendOk($responses, $accountFrozenMessage, 200);
}
public function freezeAccountSessionWisev2(Request $request)
{
    $user = JWTAuth::parseToken()->toUser();
    $today = Carbon::today();

    Log::info("new freeze code for order", [$user, $request->order_id]);
    $lang = $user->userprofile->language;

    // Validate the order_id from the payload
    $request->validate([
        'order_id' => 'required|integer|exists:orders,id'
    ]);

    // Fetch the specific order
    $order = Order::with(['orderitems.product'])
        ->where('user_id', $user->id)
        ->where('id', $request->order_id)
        ->where('expiry_date', '>=', $today)
        ->first();

    // Check if order exists and is valid
    if (!$order) {
        $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noOrderFound', $lang);
        return $this->sendNotOk($noOrderFoundMessage, 204);
    }

    // Process the order
    if ($order->orderitems->isNotEmpty()) {
        $product = $order->orderitems[0]->product;
        if ($product && isset($product->sessions)) {
            $freezeDuration = $product->sessions; // Number of sessions = freeze days
            $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($freezeDuration);
            $order->expiry_date = $newExpiryDate;
            $freezeEndDate = $today->copy()->addDays($freezeDuration);
            $order->freeze_end_date = $freezeEndDate;
            $order->save();

            // Prepare response data
            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $freezeDuration,
            ];

            // Get dynamic success message
            $frozeSuccMessage = $this->getTranslations($page_id = 'page46', $label = 'FrozeSucc', $lang);
            $frozeSuccMessage = str_replace(
                ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}'],
                [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $freezeDuration],
                $frozeSuccMessage
            );

            return $this->sendOk([
                'order_id' => $order->id,
                'status' => 'ok',
                'message' => $frozeSuccMessage,
                'data' => $data
            ], $frozeSuccMessage, 200);
        } else {
            $noProductMessage = $this->getTranslations($page_id = 'page46', $label = 'noValidProduct', $lang);
            $noProductMessage = str_replace('{order_id}', $order->id, $noProductMessage);
            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noProductMessage
            ], 400);
        }
    } else {
        $noOrderFoundMessage = $this->getTranslations($page_id = 'page46', $label = 'noValidProduct', $lang);
        $noOrderFoundMessage = str_replace('{order_id}', $order->id, $noOrderFoundMessage);
        return $this->sendNotOk([
            'order_id' => $order->id,
            'status' => 'notok',
            'message' => $noOrderFoundMessage
        ], 400);
    }
}
public function freezeAccountSessionWise(Request $request)
{
    log::info("start freezing");
    $user = JWTAuth::parseToken()->toUser();
    $today = Carbon::today();
    $lang = $user->userprofile->language;
    
    $request->validate([
        'order_id' => 'required|integer|exists:orders,id',
        'action' => 'required|in:freeze,unfreeze'
    ]);

    // Fetch the specific order with order items and product
    $order = Order::with(['orderitems.product'])
        ->where('user_id', $user->id)
        ->where('id', $request->order_id)
        ->where('expiry_date', '>=', $today)
        ->first();

    // Check if order exists and is valid
    if (!$order) {
        $noOrderFoundMessage = $this->getTranslations('page63', 'noOrderFound', $lang);
        return $this->sendNotOk($noOrderFoundMessage, 204);
    }

    // Check if order has order items and a valid product
    if ($order->orderitems->isEmpty() || !$order->orderitems[0]->product || !isset($order->orderitems[0]->product->sessions)) {
        $noProductMessage = $this->getTranslations('page63', 'noValidProduct', $lang);
        $noProductMessage = str_replace('{order_id}', $order->id, $noProductMessage);
        return $this->sendNotOk([
            'order_id' => $order->id,
            'status' => 'notok',
            'message' => $noProductMessage
        ], 400);
    }

    $product = $order->orderitems[0]->product;
    $totalFreezeDays = $product->sessions; // Total freeze days based on sessions (8, 12, or 16)
    $usedFreezeDays = $order->freeze_used_days ?? 0; // Track used freeze days
    $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays; // Calculate remaining freeze days

    log::info("totalFreezeDays",[$totalFreezeDays]);
    log::info("usedFreezeDays",[$usedFreezeDays]);
    log::info("remainingFreezeDays",[$remainingFreezeDays]);

      // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
            ->exists();
        if ($pendingSessions) {
            $needToCompletePendingSessionMessage = $this->getTranslations($page_id = 'page63', $label = 'needToCompletePendingSessionWiseFreeze', $lang);
            return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        }

         // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['completed'])
            ->exists();
        if($completeSessions) {
            $needToConfirmOrRejectSessionMessage = $this->getTranslations($page_id = 'page63', $label = 'needToConfirmOrRejectSessionWiseFreeze', $lang);
            return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
        }

    if ($request->action === 'freeze') {
        log::info("frreze condi start",[$remainingFreezeDays]);
           // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {
                $alreadyInFreezeMessage = $this->getTranslations('page63', 'alreadyInFreezeSession', $lang);
                return $this->sendNotOk([
                     $alreadyInFreezeMessage,
                ], 400);
            }
        // Check if there are remaining freeze days
        if ($remainingFreezeDays <= 0) {
             log::info("frreze condi inside");
            $noFreezeDaysMessage = $this->getTranslations('page63', 'noFreezeSession', $lang);
            $noFreezeDaysMessage = str_replace('{order_id}', $order->id, $noFreezeDaysMessage);
            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noFreezeDaysMessage,
            ], 400);
        }

        // Check if order is already frozen
        if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
            $alreadyFrozenMessage = $this->getTranslations('page63', 'alreadyFrozen', $lang);
            $alreadyFrozenMessage = str_replace('{order_id}', $order->id, $alreadyFrozenMessage);
            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $alreadyFrozenMessage,
            ], 400);
        }

        // Check if order was previously frozen and auto-unfreeze is needed
        if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lt($today)) {
            $order->freeze_session_status = 'unfreeze';
            $order->freeze_end_date = 'NULL';
            $order->save();
        }
        // Update expiry date and freeze end date
        $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($remainingFreezeDays);
        $freezeEndDate = $today->copy()->addDays($remainingFreezeDays);
        $order->expiry_date = $newExpiryDate;
        $order->freeze_end_date = $freezeEndDate;
        $order->freeze_used_days = $usedFreezeDays + $remainingFreezeDays;
        $order->freeze_session_status = 'freeze';
        $order->save();

        // Prepare response data
        $data = [
            'order_id' => $order->id,
            'newExpiryDate' => $order->expiry_date->toDateString(),
            'freezeEndDate' => $order->freeze_end_date->toDateString(),
            'freezeDuration' => $remainingFreezeDays,
            'remainingFreezeDays' => 0
        ];

        // Get dynamic success message
        $frozeSuccMessage = $this->getTranslations('page63', 'FrozeSucc', $lang);
        $frozeSuccMessage = str_replace(
            ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}', '{remaining_freeze_days}'],
            [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $remainingFreezeDays, 0],
            $frozeSuccMessage
        );

        return $this->sendOk([
            'order_id' => $order->id,
            'status' => 'ok',
            'message' => "frozeSuccMessage",
            'data' => $data
        ], "frozeSuccMessage", 200);
    } elseif ($request->action === 'unfreeze') {
          // Check if order is already in unfreeze status
            if ($order->freeze_session_status === 'unfreeze' || is_null($order->freeze_session_status)) {
                $alreadyInUnfreezeMessage = $this->getTranslations('page63', 'alreadyInUnfreezeSession', $lang);
                return $this->sendNotOk([$alreadyInUnfreezeMessage,
                ], 400);
            }
    // Check if order is currently frozen
    if (!$order->freeze_end_date || Carbon::parse($order->freeze_end_date)->lt($today)) {
        $notFrozenMessage = $this->getTranslations('page63', 'notFrozenAlreadyReached', $lang);
        $notFrozenMessage = str_replace('{order_id}', $order->id, $notFrozenMessage);
        return $this->sendNotOk([
            'order_id' => $order->id,
            'status' => 'notok',
            'message' => $notFrozenMessage,
        ], 400);
    }

    // Calculate days used in current freeze
    $freezeStartDate = Carbon::parse($order->freeze_end_date)->subDays($remainingFreezeDays);
    $daysUsed = $today->diffInDays($freezeStartDate);

    // Adjust expiry date and reset freeze-related fields
    $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($daysUsed); // Subtract only the used days
    $order->expiry_date = $newExpiryDate;
    $order->freeze_end_date = "NULL";
    $order->freeze_used_days = $usedFreezeDays - $daysUsed; // Update used freeze days
    $order->freeze_session_status = 'unfreeze'; 
    $order->save();

    // Prepare response data
    $data = [
        'order_id' => $order->id,
        'newExpiryDate' => $order->expiry_date->toDateString(),
        'freezeEndDate' => null,
        'daysUsed' => $daysUsed,
        'remainingFreezeDays' => $totalFreezeDays - $order->freeze_used_days,
        'freezeCyclesUsed' => $order->freeze_cycles ?? 0
    ];

    // Log unfreeze action
    Log::info("Unfreezing order", [
        'order_id' => $order->id,
        'user_id' => $user->id,
        'days_used' => $daysUsed,
        'remaining_freeze_days' => $data['remainingFreezeDays']
    ]);

    // Get dynamic success message for unfreeze
    $unfreezeSuccMessage = $this->getTranslations('page63', 'UnfreezeSucc', $lang);
    $unfreezeSuccMessage = str_replace(
        ['{order_id}', '{expiry_date}', '{days_used}', '{remaining_freeze_days}', '{freeze_cycles}'],
        [$order->id, $data['newExpiryDate'], $daysUsed, $data['remainingFreezeDays'], $data['freezeCyclesUsed']],
        $unfreezeSuccMessage
    );

    return $this->sendOk([
        'order_id' => $order->id,
        'status' => 'ok',
        'message' => $unfreezeSuccMessage,
        'data' => $data
    ], "unfreezeSuccMessage", 200);
}
}


}
