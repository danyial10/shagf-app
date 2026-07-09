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
use App\User_profile;
use App\Notificationmessages;
use App\ClickEvent;
use App\Freezehistroy;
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
use App\TeacherSlot;
use App\Order_item;
use App\PromotionalMessageFile;
use App\Ticket;
use Illuminate\Support\Facades\Hash;

class CustomerController extends ApiBaseController
{
    // Maximum number of separate freeze cycles allowed per package.
    const MAX_FREEZE_CYCLES = 3;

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
         $arabic = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
        $english = ['0','1','2','3','4','5','6','7','8','9'];

        $dob = str_replace($arabic, $english, $request->dob);
        $user->userprofile()->update([
           "dob" => $dob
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
            'gender' => 'nullable|string|in:male,female,all',
            'expiring_soon' => 'nullable|boolean',
            'free_session' => 'nullable|boolean',
            'age_range' => [
             'nullable',
             'array',
             'size:2',
             function ($attribute, $value, $fail) {
                 if ($value[1] < $value[0]) {
                     $fail('The maximum age must be greater than or equal to the minimum age.');
                 }
             },
         ],
         'age_range.*' => 'integer|min:0', // Each element must be a non-negative integer
         'birthday_range' => 'nullable|boolean',
         'active_user_not_take_free_session' => 'nullable|boolean',
             'notification_types' => 'required|array|min:1', // At least one notification type required
             'notification_types.*' => 'string|in:push,sms,email' // Valid notification types
         ]);

        $loginuser = JWTAuth::parseToken()->authenticate();
          log::info("userrr",[$loginuser]);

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
        $gender = $validated['gender'] ?? null;
        $expiringSoon = $validated['expiring_soon'] ?? null;
        $freeSession = $validated['free_session'] ?? null;
        $ageRange = $validated['age_range'] ?? null;
        $birthdayRange = $validated['birthday_range'] ?? null;
        $active_user_not_take_free_session = $validated['active_user_not_take_free_session'] ?? null; 

        

         // Base query for users
        $userQuery = User::whereHas('userType', function ($query) use ($type) {
            if ($type === 'all') {
                $query->whereIn('type', [6, 7]);
            } elseif ($type === 'customer') {
                $query->where('type', 6);
            } elseif ($type === 'service provider') {
                $query->where('type', 7);
            }
        });

        // Apply gender filter only if provided
        if ($gender !== null) {
            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($gender) {
                    $query->where('gender', $gender);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($gender) {
                    $query->where('gender', $gender);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($gender) {
                    $query->whereHas('userprofile', function ($subQuery) use ($gender) {
                        $subQuery->where('gender', $gender);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($gender) {
                        $subQuery->where('gender', $gender);
                    });
                });
            }
        }

       // Apply paid_active_orders filter only if true
        if ($active_user_not_take_free_session === true) {
            $userQuery->whereHas('orders', function ($query) {
                $query->where('order_status_id', 1)
                      ->where('payment_option', '!=', 'Free');
            });
        }

      // Apply expiring_soon filter only if true
        if ($expiringSoon === true) {
            $userQuery->whereHas('orders', function ($query) {
                $query->where('order_status_id', 1)
                      ->where('expiry_date', '<=', now()->addDays(7))
                      ->where('expiry_date', '>=', now());
            });
        }

    
        // Apply free_session filter only if true
            if ($freeSession === true) {
                $userQuery->whereHas('orders', function ($query) {
                    $query->where('payment_option', 'Free');
                })->whereDoesntHave('orders', function ($query) {
                    $query->whereIn('payment_option', ['online_payment','Tamara','Bank Transfer','Tabby','By Cash','Manual MyFatoora','Commission Promoter','Generate Payment Link']);
                });
            }

        // Apply age_range filter only if provided
        if ($ageRange !== null) {
            $minAge = $ageRange[0];
            $maxAge = $ageRange[1];
            $minDate = now()->subYears($minAge)->toDateString();
            $maxDate = now()->subYears($maxAge + 1)->toDateString();

            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($minDate, $maxDate) {
                    $query->where('dob', '>=', $maxDate)
                          ->where('dob', '<=', $minDate);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($minDate, $maxDate) {
                    $query->where('dob', '>=', $maxDate)
                          ->where('dob', '<=', $minDate);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($minDate, $maxDate) {
                    $query->whereHas('userprofile', function ($subQuery) use ($minDate, $maxDate) {
                        $subQuery->where('dob', '>=', $maxDate)
                                 ->where('dob', '<=', $minDate);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($minDate, $maxDate) {
                        $subQuery->where('dob', '>=', $maxDate)
                                 ->where('dob', '<=', $minDate);
                    });
                });
            }
        }

        // Apply birthday_range filter only if true
        if ($birthdayRange === true) {
            $startDate = \Carbon\Carbon::today();
            $endDate = \Carbon\Carbon::today()->addDays(31);

            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($startDate, $endDate) {
                    $query->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                        $startDate->month * 100 + $startDate->day,
                        $endDate->month * 100 + $endDate->day
                    ]);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($startDate, $endDate) {
                    $query->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                        $startDate->month * 100 + $startDate->day,
                        $endDate->month * 100 + $endDate->day
                    ]);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($startDate, $endDate) {
                    $query->whereHas('userprofile', function ($subQuery) use ($startDate, $endDate) {
                        $subQuery->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                            $startDate->month * 100 + $startDate->day,
                            $endDate->month * 100 + $endDate->day
                        ]);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($startDate, $endDate) {
                        $subQuery->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                            $startDate->month * 100 + $startDate->day,
                            $endDate->month * 100 + $endDate->day
                        ]);
                    });
                });
            }
        }

        // Apply filter for selected/except_selected
        if ($filter === 'all') {
            $users = $userQuery->get();
            // $users = $userQuery->limit(10)->get();
        } elseif ($filter === 'selected') {
            $users = $userQuery->whereIn('id', $customerIds)->get();
        } elseif ($filter === 'except_selected') {
            $users = $userQuery->whereNotIn('id', $customerIds)->get();
        } else {
            return response()->json(['message' => 'Invalid filter'], 400);
        }

        if ($users->isEmpty()) {
            return response()->json(['message' => 'No users found matching the criteria'], 404);
        }

        // Logic for sending push notification
        // log::info("usermmm",[$users]);
        // log::info("usermmm count",[$users->count()]);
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
                        $sendData['push'] = "active";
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
                        $sendData['push'] =  "active";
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

    public function sendMessagesOnCsvNumbers(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
            'title' => 'required|string',
            'description' => 'required|string',
            'notification_types' => 'required|array|min:1', // At least one notification type required
            'notification_types.*' => 'string|in:push,sms,email' // Valid notification types
        ]);

        $file = $request->file('file');
        $numbers = [];

        if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
            // Read header row
            // Read header row
            $header = fgetcsv($handle);

            if (!$header) {
                return response()->json([
                    'status' => false,
                    'message' => 'CSV file is empty or invalid.'
                ]);
            }

            // Normalize headers: lowercase + trim spaces
            $normalizedHeader = array_map(function ($col) {
                return strtolower(trim($col));
            }, $header);

            // Find the index of the phone number column
            $phoneIndex = array_search('phone number', $normalizedHeader);

            if ($phoneIndex === false) {
                return response()->json([
                    'status' => false,
                    'message' => 'CSV does not contain a \"phone number\" column.'
                ]);
            }


            // Read each row and extract phone number
            while (($data = fgetcsv($handle)) !== false) {
                $line = trim($data[$phoneIndex] ?? '');
                $cleanNumber = preg_replace('/\D/', '', $line); // remove non-digits

                if (strlen($cleanNumber) > 9) {
                    $cleanNumber = substr($cleanNumber, -9); // keep last 9 digits
                }

                if (!empty($cleanNumber)) {
                    $numbers[] = $cleanNumber;
                }
            }

            fclose($handle);
        }

        // Fetch only type 6 users whose phone exists
        $users = User::whereIn('mobileno', $numbers)
            ->where('type', 6)
            ->get();

        if ($users->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'No matching users found.'
            ]);
        }

        foreach ($users as $user) {

            // ---- Variables for placeholder replacement ----
            $customerVariables = [
                '{name}' => optional($user->userprofile)->name ?? '',
                '{phone_number}' => (optional($user->countrycode)->country_code ?? '') . ($user->mobileno ?? ''),
                '{dob}' => optional($user->userprofile)->dob ?? '',
                '{package_name}' => optional(optional($user->orders->first())->orderitems)->first()->item_name ?? '',
                '{package_expiry_date}' => optional($user->orders->first())->expiry_date ?? '',
                '{package_start_date}' => optional($user->orders->first())->created_at ?? '',
                '{session_schedule_date}' => optional($user->sessions->first())->date ?? '',
                '{session_delivery_date}' => optional($user->sessions->first())->status === 'completed'
                    ? optional($user->sessions->first())->date ?? ''
                    : '',
                '{customer_care_email}' => 'customercare@shagfapp.com',
                '{customer_care_phone}' => '+966 55 130 9323',
            ];

            $finalMessage = PlaceholderHelper::replacePlaceholders($request->description, $customerVariables);
            $finalTitle   = PlaceholderHelper::replacePlaceholders($request->title, $customerVariables);

            /** --------------------------------------------
             *  🔹 Send PUSH Notification
             * ---------------------------------------------*/
            if (in_array('push', $request->notification_types)) {
                $tokens = Device_token::where('user_id', $user->id)->pluck('token')->toArray();

                $sendData = [
                    'customer_tokens' => $tokens,
                    'push' => "active",
                    'sms' => "",
                    'email' => "",
                    'customer' => $user,
                    'message' => $finalMessage,
                    'subject' => $finalTitle
                ];

                (new CommonController())->SendPromotionalNotification($sendData);
            }

            /** --------------------------------------------
             *  🔹 Send SMS
             * ---------------------------------------------*/
            if (in_array('sms', $request->notification_types)) {
                $countryCode = optional($user->countrycode)->country_code ?? '';
                $mobile = $user->mobileno ?? '';

                $mshastra = new \App\Helpers\MShastra();
                $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $finalMessage, 0);

                if (isset($smsResponse['sms']['err']) && empty($smsResponse['sms']['err'])) {
                    Log::info("SMS sent successfully to {$mobile}", $smsResponse);
                } else {
                    Log::error("Failed to send SMS to {$mobile}", $smsResponse);
                }
            }

            /** --------------------------------------------
             *  🔹 Send Email
             * ---------------------------------------------*/
            if (in_array('email', $request->notification_types)) {
                $email = $user->email;

                if ($email) {
                    Mail::to($email)->send(new PromotionaMessagelMail($finalMessage, $email));
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'Notifications sent successfully'
        ]);
    }

    public function uploadPromotionalMessage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'file' => 'required|file|mimes:csv,txt|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $file = $request->file('file');

            // Save file first
            $filePath = $file->store('promotional_messages_files', 'public');
            $fileRecord = PromotionalMessageFile::create([
                'file_name' => $file->getClientOriginalName(),
                'file_path' => $filePath,
            ]);

            $fileData = array_map('str_getcsv', file($file->getRealPath()));
            $header = array_map(fn($h) => strtolower(trim($h)), $fileData[0]);
            unset($fileData[0]);

            if (!in_array('title', $header) || !in_array('description', $header)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'CSV must include "title" and "description" columns.',
                    'found_headers' => $header,
                ], 422);
            }

            $imported = 0;
            $errors = [];

            foreach ($fileData as $index => $row) {
                if (empty(array_filter($row))) continue;

                $rowData = @array_combine($header, $row);
                if (!$rowData) {
                    $errors[] = "Row " . ($index + 2) . " column mismatch.";
                    continue;
                }

                $title = trim($rowData['title'] ?? '');
                $description = trim($rowData['description'] ?? '');

                if (!$title || !$description) {
                    $errors[] = "Row " . ($index + 2) . " missing title or description.";
                    continue;
                }

                // Check if message already exists
                $exists = PromotionalMessage::where('title', $title)
                    ->where('description', $description)
                    ->exists();

                if ($exists) continue;

                // Save message with file ID
                PromotionalMessage::create([
                    'title' => $title,
                    'description' => $description,
                    'file_id' => $fileRecord->id, // assuming file_id column exists
                ]);

                $imported++;
            }

            return response()->json([
                'status' => 'ok',
                'message' => "{$imported} messages imported and sent successfully.",
                'errors' => $errors,
                'statuscode' => 200,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Upload promotional message failed', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process CSV: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getPromotionlMessageFiles(Request $request)
    {
        $files = PromotionalMessageFile::withCount('promotionalMessages')->get();

        $files = $files->map(function ($file) {
            return [
                'id' => $file->id,
                'file_name' => $file->file_name,
                'file_path' => $file->file_path,
                'file_url' => asset('storage/' . $file->file_path), // public URL
                'promotional_messages_count' => $file->promotional_messages_count,
            ];
        });

        return response()->json([
            'status' => 'ok',
            'data' => $files,
        ], 200);
    }

    public function downloadPromotionalFile($id)
    {
        $file = PromotionalMessageFile::findOrFail($id);

        $fullPath = storage_path('app/public/' . $file->file_path);

        if (!file_exists($fullPath)) {
            return response()->json([
                'status' => false,
                'message' => 'File not found: ' . $file->file_path
            ], 404);
        }

        $downloadName = pathinfo($file->file_name, PATHINFO_FILENAME) . '.csv';

        return response()->make(file_get_contents($fullPath), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $downloadName . '"',
            'Content-Length' => filesize($fullPath)
        ]);
    }






    public function deletePromotionalMessageFile(Request $request, $id)
    {
        // Find file record
        $file = PromotionalMessageFile::find($id);

        if (! $file) {
            return response()->json([
                'status' => false,
                'message' => 'File not found'
            ], 404);
        }

        // Delete file from storage
        if (\Storage::exists($file->file_path)) {
            \Storage::delete($file->file_path);
        }

        // Delete all promotional messages that reference this file_id
        PromotionalMessage::where('file_id', $id)->delete();

        // Delete the file record
        $file->delete();

        return response()->json([
            'status' => true,
            'message' => 'File and all promotional messages referencing it deleted successfully'
        ]);
    }


    public function deletePromotionalMessage(Request $request, $id)
    {
        try {
            $message = PromotionalMessage::find($id);

            if (!$message) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Promotional message not found.',
                ], 404);
            }

            $message->delete();

            return response()->json([
                'status' => 'ok',
                'message' => 'Promotional message deleted successfully.',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Delete promotional message failed', ['error' => $e->getMessage()]);
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete promotional message: ' . $e->getMessage(),
            ], 500);
        }
    }
    public function promotionalMessagedriectly(Request $request)
    {

        $validated = $request->validate([
            'title' => 'required|string',
            'description' => 'required|string',
            'type' => 'required|string|in:customer,service provider,all',
            'filter' => 'required|string|in:all,selected,except_selected',
           
            'gender' => 'nullable|string|in:male,female,all',
            'expiring_soon' => 'nullable|boolean',
            'free_session' => 'nullable|boolean',
            'age_range' => [
             'nullable',
             'array',
             'size:2',
             function ($attribute, $value, $fail) {
                 if ($value[1] < $value[0]) {
                     $fail('The maximum age must be greater than or equal to the minimum age.');
                 }
             },
         ],
         'age_range.*' => 'integer|min:0', // Each element must be a non-negative integer
         'birthday_range' => 'nullable|boolean',
         'active_user_not_take_free_session' => 'nullable|boolean',
             'notification_types' => 'required|array|min:1', // At least one notification type required
             'notification_types.*' => 'string|in:push,sms,email' // Valid notification types
         ]);


        $loginuser = JWTAuth::parseToken()->authenticate();
          log::info("userrr",[$loginuser]);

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
        $gender = $validated['gender'] ?? null;
        $expiringSoon = $validated['expiring_soon'] ?? null;
        $freeSession = $validated['free_session'] ?? null;
        $ageRange = $validated['age_range'] ?? null;
        $birthdayRange = $validated['birthday_range'] ?? null;
        $active_user_not_take_free_session = $validated['active_user_not_take_free_session'] ?? null; 

        
            

         // Base query for users
        $userQuery = User::whereHas('userType', function ($query) use ($type) {
            if ($type === 'all') {
                $query->whereIn('type', [6, 7]);
            } elseif ($type === 'customer') {
                $query->where('type', 6);
            } elseif ($type === 'service provider') {
                $query->where('type', 7);
            }
        });

        // Apply gender filter only if provided
        if ($gender !== null) {
            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($gender) {
                    $query->where('gender', $gender);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($gender) {
                    $query->where('gender', $gender);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($gender) {
                    $query->whereHas('userprofile', function ($subQuery) use ($gender) {
                        $subQuery->where('gender', $gender);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($gender) {
                        $subQuery->where('gender', $gender);
                    });
                });
            }
        }

       // Apply paid_active_orders filter only if true
        if ($active_user_not_take_free_session === true) {
            $userQuery->whereHas('orders', function ($query) {
                $query->where('order_status_id', 1)
                      ->where('payment_option', '!=', 'Free');
            });
        }

      // Apply expiring_soon filter only if true
        if ($expiringSoon === true) {
            $userQuery->whereHas('orders', function ($query) {
                $query->where('order_status_id', 1)
                      ->where('expiry_date', '<=', now()->addDays(7))
                      ->where('expiry_date', '>=', now());
            });
        }

    
        // Apply free_session filter only if true
            if ($freeSession === true) {
                $userQuery->whereHas('orders', function ($query) {
                    $query->where('payment_option', 'Free');
                })->whereDoesntHave('orders', function ($query) {
                    $query->whereIn('payment_option', ['online_payment','Tamara','Bank Transfer','Tabby','By Cash','Manual MyFatoora','Commission Promoter','Generate Payment Link']);
                });
            }

        // Apply age_range filter only if provided
        if ($ageRange !== null) {
            $minAge = $ageRange[0];
            $maxAge = $ageRange[1];
            $minDate = now()->subYears($minAge)->toDateString();
            $maxDate = now()->subYears($maxAge + 1)->toDateString();

            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($minDate, $maxDate) {
                    $query->where('dob', '>=', $maxDate)
                          ->where('dob', '<=', $minDate);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($minDate, $maxDate) {
                    $query->where('dob', '>=', $maxDate)
                          ->where('dob', '<=', $minDate);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($minDate, $maxDate) {
                    $query->whereHas('userprofile', function ($subQuery) use ($minDate, $maxDate) {
                        $subQuery->where('dob', '>=', $maxDate)
                                 ->where('dob', '<=', $minDate);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($minDate, $maxDate) {
                        $subQuery->where('dob', '>=', $maxDate)
                                 ->where('dob', '<=', $minDate);
                    });
                });
            }
        }

        // Apply birthday_range filter only if true
        if ($birthdayRange === true) {
            $startDate = \Carbon\Carbon::today();
            $endDate = \Carbon\Carbon::today()->addDays(31);

            if ($type === 'customer') {
                $userQuery->whereHas('userprofile', function ($query) use ($startDate, $endDate) {
                    $query->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                        $startDate->month * 100 + $startDate->day,
                        $endDate->month * 100 + $endDate->day
                    ]);
                });
            } elseif ($type === 'service provider') {
                $userQuery->whereHas('serviceProviderProfile', function ($query) use ($startDate, $endDate) {
                    $query->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                        $startDate->month * 100 + $startDate->day,
                        $endDate->month * 100 + $endDate->day
                    ]);
                });
            } elseif ($type === 'all') {
                $userQuery->where(function ($query) use ($startDate, $endDate) {
                    $query->whereHas('userprofile', function ($subQuery) use ($startDate, $endDate) {
                        $subQuery->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                            $startDate->month * 100 + $startDate->day,
                            $endDate->month * 100 + $endDate->day
                        ]);
                    })->orWhereHas('serviceProviderProfile', function ($subQuery) use ($startDate, $endDate) {
                        $subQuery->whereRaw('MONTH(dob) * 100 + DAY(dob) BETWEEN ? AND ?', [
                            $startDate->month * 100 + $startDate->day,
                            $endDate->month * 100 + $endDate->day
                        ]);
                    });
                });
            }
        }

        // Apply filter for selected/except_selected
        if ($filter === 'all') {
            $users = $userQuery->get();
            // $users = $userQuery->limit(10)->get();
        } elseif ($filter === 'selected') {
            $users = $userQuery->whereIn('id', $customerIds)->get();
        } elseif ($filter === 'except_selected') {
            $users = $userQuery->whereNotIn('id', $customerIds)->get();
        } else {
            return response()->json(['message' => 'Invalid filter'], 400);
        }

        if ($users->isEmpty()) {
            return response()->json(['message' => 'No users found matching the criteria'], 404);
        }

        // Logic for sending push notification
        // log::info("usermmm",[$users]);
        // log::info("usermmm count",[$users->count()]);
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
                        $sendData['push'] = "active";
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
                        $sendData['push'] =  "active";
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

        $messages = PromotionalMessage::select('id', 'title', 'description')
            ->orderBy('id', 'desc')
            ->get();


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
        

            // $user->password = bcrypt(md5($request->new_password));
            $user->password = Hash::make($request->new_password);
            $user->save();
             return  $this->sendResponse('Password reset successfully','200');

            // return response()->json(['message' => 'Password reset successfully']);


    }

    public function viewnotification1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $lang = $request->language ?? 'en';
        $type = $request->input('type');

        if(isset($type))

        {
            $notifications = Notificationmessages::where('user_id', $user->id)
                        ->whereDate('created_at', Carbon::today())
                        ->where('type', $type)
                        ->orderBy('id', 'DESC')
                        ->paginate(10);
        }
        else
        {
            $notifications = Notificationmessages::where('user_id', $user->id)
                        ->whereDate('created_at', Carbon::today())
                        ->orderBy('id', 'DESC')
                        ->paginate(10);
        }
        

        // Determine if it's the last page
        $end = !$notifications->hasMorePages();

        return $this->sendOK(
            [
                'data' => $notifications->items(),
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'end' => $end
            ], ' notifications fetched successfully',
            200
        );
    }

    public function viewnotification(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $lang = $user->userprofile->language;

        $type = $request->input('type');

        // Base query
        $query = Notificationmessages::where('user_id', $user->id)
            ->whereDate('created_at', Carbon::today())
            ->orderBy('id', 'DESC');

        if ($type) {
            $query->where('type', $type);
        }

        $notifications = $query->paginate(10);

        // Map only language-specific fields into their original variables
        $data = collect($notifications->items())->map(function ($item) use ($lang) {
            return [
                'id'         => $item->id,
                'type'       => $item->type,
                'title_en'   => $lang === 'en' ? $item->title_en : null,
                'title_ar'   => $lang === 'ar' ? $item->title_ar : null,
                'message' => $lang === 'en' ? $item->message : null,
                'message_ar' => $lang === 'ar' ? $item->message_ar : null,
                'mark_read'    => (int)$item->mark_read,
            ];
        });

        // Determine if it's the last page
        $end = !$notifications->hasMorePages();

        return $this->sendOK(
            [
                'data'         => $data,
                'current_page' => $notifications->currentPage(),
                'last_page'    => $notifications->lastPage(),
                'end'          => $end,
            ],
            'Notifications fetched successfully',
            200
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
            if ((bool)$notification->mark_read === (bool)$markRead) {
                $alreadyStatus[] = $notification;
            } else {
                $notification->mark_read = $markRead;
                $notification->save();
                $updated[] = $notification;
            }
        }

        $message = '';
        $data = [];

        if (count($updated) === 1) {
            $data = $updated[0];
            $message = 'Notification(s) marked as ' . ($markRead ? 'read' : 'unread') . '.';
        } elseif (count($alreadyStatus) === 1 && empty($updated)) {
            $data = $alreadyStatus[0];
            $message = 'Notification(s) already ' . ($markRead ? 'read' : 'unread') . '.';
        } else {
            $data['updated'] = $updated;
            $data['already'] = $alreadyStatus;
            $message = 'Multiple notifications processed.';
        }

        return $this->sendOK($data, $message, 200);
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
        $lang = $user->userprofile->language;

        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'action' => 'required|in:freeze,unfreeze',
            'freeze_session_end_date' => 'required_if:action,freeze|date',
            'cancel_pending_sessions' => 'nullable|boolean',
        ], [
            'freeze_session_end_date.required_if' => $lang === 'ar'
                ? 'يرجى تحديد تاريخ نهاية التجميد.'
                : 'The freeze end date is required.',
        ]);

// Manual validation for date after today
        if ($request->action === 'freeze') {
            $freezeDate = \Carbon\Carbon::parse($request->freeze_session_end_date);
            if (!$freezeDate->gt($today)) {
                $message = $lang === 'ar'
                    ? 'يجب أن يكون تاريخ نهاية التجميد بعد تاريخ اليوم.'
                    : 'The freeze end date must be after today.';
                return $this->sendNotOk($message, 302);
            }
        }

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

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date) {
            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $order->freeze_days_count = $freezeEndDate->gte($today) ? $today->diffInDays($freezeEndDate) : 0; // NEW: Set freeze_days_count based on remaining days
            $order->save();
        }

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lte($today)) {
            $order->freeze_session_status = 'unfreeze';
            $order->freeze_days_count = 0;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->save();
        }

        // Check if order has order items and a valid product
        if ($order->orderitems->isEmpty() || !$order->orderitems[0]->product || !isset($order->orderitems[0]->product->sessions)) {
            $noProductMessage = $this->getTranslations('page63', 'noValidProduct', $lang);
            $noProductMessage = str_replace('{order_id}', $order->id, $noProductMessage);
            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noProductMessage
            ], 302);
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $order->id)->first();
        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotFreezeSessionWiseMessage = $this->getTranslations($page_id = 'page63', $label = 'freePackageNotFreezeSessionWise', $lang);
            return $this->sendNotOk($freePackageNotFreezeSessionWiseMessage, '302');
        }

        $product = $order->orderitems[0]->product;
        $totalFreezeDays = $product->sessions; // Total freeze days based on sessions (8, 12, or 16)
        $usedFreezeDays = $order->freeze_used_days ?? 0; // Track used freeze days
        // $freezeUsedCount = $order->freeze_used_count ?? 0; // Track used freeze days
        $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays; // Calculate remaining freeze days

        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['arrived', 'enroute'])
            ->exists();
        if ($pendingSessions) {
            $needToCompletePendingSessionMessage = $this->getTranslations($page_id = 'page63', $label = 'needToCompletePendingSessionWiseFreeze', $lang);
            return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        }
//        $pendingSessionsQuery = ServiceProviderSlot::where('order_id', $request->order_id)
//            ->whereIn('status', ['scheduled']);
        $freezeEndDate = Carbon::parse($request->freeze_session_end_date);

        $pendingSessionsQuery = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['scheduled'])
            ->whereDate('date', '<=', $freezeEndDate);

        $pendingSessionsExist = $pendingSessionsQuery->exists();
        $pendingSessionsMessage = null;

        if ($pendingSessionsExist) {
            $pendingSessionsMessage = $lang === 'ar'
                ? 'لديك جلسات معلقة. هل تريد إلغاء جميع الجلسات المعلقة والمتابعة؟'
                : 'You have pending sessions. Do you want to cancel all pending sessions and continue freezing?';

            $pendingSessionsQuery->update([
                'status' => 'free',
                'updated_at' => now()
            ]);
        }

//        $cancelPending = filter_var(
//            $request->get('cancel_pending_sessions', false),
//            FILTER_VALIDATE_BOOLEAN
//        );
//
//        if ($pendingSessionsExist) {
//
//            if (!$cancelPending) {
//                $message = $lang === 'ar'
//                    ? 'لديك جلسات معلقة. هل تريد إلغاء جميع الجلسات المعلقة والمتابعة؟'
//                    : 'You have pending sessions. Do you want to cancel all pending sessions and continue freezing?';
//
//                return response()->json([
//                    'status' => 'confirmation_required',
//                    'message' => $message,
//                    'pending_sessions_count' => $pendingSessionsQuery->count(),
//                    'confirmation_key' => 'cancel_pending_sessions'
//                ], 409);
//            }
//
//            $pendingSessionsQuery->update([
//                'status' => 'free',
//                'updated_at' => now()
//            ]);
//        }



        // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['completed'])
            ->exists();
        if($completeSessions) {
            $needToConfirmOrRejectSessionMessage = $this->getTranslations($page_id = 'page63', $label = 'needToConfirmOrRejectSessionWiseFreeze', $lang);
            return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
        }

        if ($request->action === 'freeze') {
            $requestedFreezeDays = Carbon::parse($request->freeze_session_end_date)->diffInDays($today);
            if (!empty($order->starting_date)) {
                $startingDate = Carbon::parse($order->starting_date);
              if ($startingDate->gt($today)) {
                   $cannotFreezeBeforeStartMessage = $this->getTranslations('page63', 'cannotFreezeBeforeStartDate', $lang);
                   return $this->sendNotOk($cannotFreezeBeforeStartMessage, 302);
              }
            }

            $dayUntilExpiry = $today->diffInDays(Carbon::parse($order->expiry_date));
            if ($dayUntilExpiry <= 3) {
                $cannotFreezeWithinThreeDaysMessage = $this->getTranslations('page63', 'cannotFreezeWithinThreeDays', $lang);
                return $this->sendNotOk($cannotFreezeWithinThreeDaysMessage, '302');
            }
            // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {
                $alreadyInFreezeMessage = $this->getTranslations('page63', 'alreadyInFreezeSession', $lang);
                return $this->sendNotOk($alreadyInFreezeMessage, '302');
            }

            // Check if trying to freeze within 24 hours of last unfreeze
//        if ($order->last_freeze_unfreeze_action && $order->freeze_session_status === 'unfreeze' && Carbon::parse($order->last_freeze_unfreeze_action)->diffInHours($today) < 24) {
//            $cannotFreezeWithin24HoursMessage = $this->getTranslations('page63', 'cannotFreezeWithin24Hours', $lang);
//            return $this->sendNotOk($cannotFreezeWithin24HoursMessage, '302');
//        }

            if ($requestedFreezeDays > $remainingFreezeDays) {
                $maxAllowedDate = $today->copy()->addDays($remainingFreezeDays)->toDateString();
                if ($lang == 'ar') {
                    $dynamicMessage = "يمكنك تجميد الحزمة الخاصة بك حتى:
                    $maxAllowedDate";
                } else {
                    $dynamicMessage = "You can  freeze your package until: $maxAllowedDate";
                }
                return $this->sendNotOk($dynamicMessage, '302');
            }

//         if ($requestedFreezeDays > $remainingFreezeDays) {
//
//            $exceedsRemainingFreezeDaysMessage = $this->getTranslations('page63', 'exceedsRemainingFreezeDays', $lang);
//                return $this->sendNotOk($exceedsRemainingFreezeDaysMessage, '302');
//        }

            $daysUntilExpiry = $today->diffInDays(Carbon::parse($order->expiry_date));
//        $requestedFreezeDays = $request->days;
            if ($daysUntilExpiry < $requestedFreezeDays) {
                $insufficientDaysMessage = $this->getTranslations('page63', 'insufficientDaysToFreeze', $lang);
                return $this->sendNotOk($insufficientDaysMessage, '302');
            }
            // Check if there are remaining freeze days
            if ($remainingFreezeDays <= 0) {
                $noFreezeDaysMessage = $this->getTranslations('page63', 'noFreezeSession', $lang);
                $noFreezeDaysMessage = str_replace('{order_id}', $order->id, $noFreezeDaysMessage);
                return $this->sendNotOk($noFreezeDaysMessage, '302');
            }

            // Check if order is already frozen
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
                $alreadyFrozenMessage = $this->getTranslations('page63', 'alreadyFrozen', $lang);
                $alreadyFrozenMessage = str_replace('{order_id}', $order->id, $alreadyFrozenMessage);
                return $this->sendNotOk($alreadyFrozenMessage, '302');
            }

            // Check if order was previously frozen and auto-unfreeze is needed
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lt($today)) {
                $order->freeze_session_status = 'unfreeze';
                $order->freeze_end_date = null;
                $order->freeze_start_date = null;
                $order->save();
            }

            // Update expiry date and freeze end date
            $extendDays = $requestedFreezeDays;
            $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($extendDays);
//        $freezeEndDate = $today->copy()->addDays($requestedFreezeDays);
            $freezeEndDate = Carbon::parse($request->freeze_session_end_date);
            $order->expiry_date = $newExpiryDate;
            $order->freeze_end_date = $freezeEndDate;
            $order->freeze_used_days = $usedFreezeDays + $requestedFreezeDays;
            // $order->freeze_used_count = $freezeUsedCount + $requestedFreezeDays;
            $order->freeze_session_status = 'freeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = $requestedFreezeDays;
            $order->save();

            // Prepare response data
            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $requestedFreezeDays,
                'remainingFreezeDays' => 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            // Get dynamic success message
            $frozeSuccMessage = $this->getTranslations('page63', 'FrozeSucc', $lang);
            // $frozeSuccMessage = str_replace(
            //     ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}', '{remaining_freeze_days}'],
            //     [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $remainingFreezeDays, 0],
            //     $frozeSuccMessage
            // );

//            return $this->sendOk($frozeSuccMessage,"frozeSuccMessage", 200);
            $pendingHandled = false;

            if (!empty($pendingSessionsMessage)) {
                $pendingHandled = true;
            }

            return response()->json([
                'status' => 'ok',
                'message' => $frozeSuccMessage,

                // 🔥 NEW FIELDS (STRUCTURED)
                'pending_sessions_handled' => $pendingHandled,
                'pending_sessions_message' => $pendingSessionsMessage,

                // optional but useful
                'data' => [
                    'order_id' => $order->id,
                    'newExpiryDate' => $order->expiry_date->toDateString(),
                    'freezeEndDate' => $order->freeze_end_date->toDateString(),
                    'freezeDuration' => $requestedFreezeDays,
                    'remainingFreezeDays' => 0,
                    'freezeDaysCount' => $order->freeze_days_count
                ]
            ], 200);
        } elseif ($request->action === 'unfreeze') {
            // Check if order is already in unfreeze status
            if ($order->freeze_session_status === 'unfreeze' || is_null($order->freeze_session_status)) {
                $alreadyInUnfreezeMessage = $this->getTranslations('page63', 'alreadyInUnfreezeSession', $lang);
                return $this->sendNotOk([$alreadyInUnfreezeMessage,
                ], 302);
            }
            // Check if order is currently frozen
            if (!$order->freeze_end_date || Carbon::parse($order->freeze_end_date)->lt($today)) {
                $notFrozenMessage = $this->getTranslations('page63', 'notFrozenAlreadyReached', $lang);
                $notFrozenMessage = str_replace('{order_id}', $order->id, $notFrozenMessage);
                return $this->sendNotOk($notFrozenMessage, '302');
            }

            // Check if trying to unfreeze within 24 hours of last freeze
//        if ($order->last_freeze_unfreeze_action && $order->freeze_session_status === 'freeze' && Carbon::parse($order->last_freeze_unfreeze_action)->diffInHours($today) < 24) {
//            log::info("witin 24 ");
//            $cannotUnfreezeWithin24HoursMessage = $this->getTranslations('page63', 'cannotUnfreezeWithin24Hours', $lang);
//            return $this->sendNotOk($cannotUnfreezeWithin24HoursMessage, '302');
//        }

            $sameDayUnfreeze = $order->last_freeze_unfreeze_action && $order->freeze_session_status === 'freeze' && Carbon::parse($order->last_freeze_unfreeze_action)->isSameDay($today);
            $additionalDays = $sameDayUnfreeze ? 1 : 0;
            $additionalUsedDays = $sameDayUnfreeze ? 1 : 0;

            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $unusedFreezeDays = $freezeEndDate->diffInDays($today);

            $freezeStartDate = Carbon::parse($order->last_freeze_unfreeze_action);
            $daysUsed = $freezeStartDate->diffInDays($today);

            $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays + $additionalUsedDays;

//        $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays;
            // $order->freeze_used_count = $usedFreezeDays - $unusedFreezeDays;

//        $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays);
            $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays)->addDays($additionalDays);
            $order->expiry_date = $newExpiryDate;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->freeze_session_status = 'unfreeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = 0;
            $order->save();

            // Prepare response data
            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => null,
                'daysUsed' => $daysUsed + $additionalUsedDays,
                'remainingFreezeDays' => $totalFreezeDays - $order->freeze_used_days,
                'freezeCyclesUsed' => $order->freeze_cycles ?? 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            // Get dynamic success message for unfreeze
            $unfreezeSuccMessage = $this->getTranslations('page63', 'UnfreezeSucc', $lang);
            $unfreezeSuccMessage = str_replace(
                ['{order_id}', '{expiry_date}', '{days_used}', '{remaining_freeze_days}', '{freeze_cycles}'],
                [$order->id, $data['newExpiryDate'], $daysUsed, $data['remainingFreezeDays'], $data['freezeCyclesUsed']],
                $unfreezeSuccMessage
            );
            return $this->sendOk($unfreezeSuccMessage, "unfreezeSuccMessage", 200);
        }
    }

    function freezeAccountSessionWise(Request $request)
    {
        log::info("freeze start");

        $user = JWTAuth::parseToken()->toUser();
        $today = Carbon::today();
        $lang = $user->userprofile->language;

        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'action' => 'required|in:freeze,unfreeze',

            /// NEW CHANGE START
            'freeze_session_start_date' => 'nullable|date',
            'freeze_session_end_date' => 'required_if:action,freeze|date|after_or_equal:freeze_session_start_date',
            /// NEW CHANGE END

            'cancel_pending_sessions' => 'nullable|boolean',
        ], [
            'freeze_session_end_date.required_if' => $lang === 'ar'
                ? 'يرجى تحديد تاريخ نهاية التجميد.'
                : 'The freeze end date is required.',
        ]);

        /// NEW CHANGE START

        // if start date not selected then use today
        $freezeStartDate = $request->filled('freeze_session_start_date')
            ? Carbon::parse($request->freeze_session_start_date)
            : $today;

        // Manual validation for date after today
        if ($request->action === 'freeze') {

            $freezeDate = Carbon::parse($request->freeze_session_end_date);

            // start date cannot be before today
            if ($freezeStartDate->lt($today)) {

                $message = $lang === 'ar'
                    ? 'يجب أن يكون تاريخ بداية التجميد اليوم أو بعده.'
                    : 'Freeze start date must be today or future date.';

                return $this->sendNotOk($message, 302);
            }

            // end date must be same or after start date
            if ($freezeDate->lt($freezeStartDate)) {

                $message = $lang === 'ar'
                    ? 'يجب أن يكون تاريخ نهاية التجميد مساويًا أو بعد تاريخ البداية.'
                    : 'Freeze end date must be same or after freeze start date.';

                return $this->sendNotOk($message, 302);
            }
        }

        /// NEW CHANGE END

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

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date) {
            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $order->freeze_days_count = $freezeEndDate->gte($today)
                ? $today->diffInDays($freezeEndDate)
                : 0;

            $order->save();
        }

        if (
            $order->freeze_session_status === 'freeze' &&
            $order->freeze_end_date &&
            Carbon::parse($order->freeze_end_date)->lte($today)
        ) {

            $order->freeze_session_status = 'unfreeze';
            $order->freeze_days_count = 0;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->save();
        }

        // Check if order has order items and a valid product
        if (
            $order->orderitems->isEmpty() ||
            !$order->orderitems[0]->product ||
            !isset($order->orderitems[0]->product->sessions)
        ) {

            $noProductMessage = $this->getTranslations('page63', 'noValidProduct', $lang);

            $noProductMessage = str_replace(
                '{order_id}',
                $order->id,
                $noProductMessage
            );

            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noProductMessage
            ], 302);
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $order->id)->first();

        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {

            $freePackageNotFreezeSessionWiseMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'freePackageNotFreezeSessionWise',
                $lang
            );

            return $this->sendNotOk(
                $freePackageNotFreezeSessionWiseMessage,
                '302'
            );
        }

        $product = $order->orderitems[0]->product;

        $totalFreezeDays = $product->sessions;
        $usedFreezeDays = $order->freeze_used_days ?? 0;
        $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays;

        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['arrived', 'enroute'])
            ->exists();

        if ($pendingSessions) {

            $needToCompletePendingSessionMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'needToCompletePendingSessionWiseFreeze',
                $lang
            );

            return $this->sendNotOk(
                $needToCompletePendingSessionMessage,
                '302'
            );
        }

        // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['completed'])
            ->exists();

        if ($completeSessions) {

            $needToConfirmOrRejectSessionMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'needToConfirmOrRejectSessionWiseFreeze',
                $lang
            );

            return $this->sendNotOk(
                $needToConfirmOrRejectSessionMessage,
                '302'
            );
        }

        if ($request->action === 'freeze') {

            /// NEW CHANGE START

            $requestedFreezeDays = $freezeStartDate->diffInDays($freezeDate) + 1;


            /// NEW CHANGE END

            if (!empty($order->starting_date)) {

                $startingDate = Carbon::parse($order->starting_date);

                if ($startingDate->gt($today)) {

                    $cannotFreezeBeforeStartMessage = $this->getTranslations(
                        'page63',
                        'cannotFreezeBeforeStartDate',
                        $lang
                    );

                    return $this->sendNotOk(
                        $cannotFreezeBeforeStartMessage,
                        302
                    );
                }
            }

            $dayUntilExpiry = $today->diffInDays(
                Carbon::parse($order->expiry_date)
            );

            if ($dayUntilExpiry <= 3) {

                $cannotFreezeWithinThreeDaysMessage = $this->getTranslations(
                    'page63',
                    'cannotFreezeWithinThreeDays',
                    $lang
                );

                return $this->sendNotOk(
                    $cannotFreezeWithinThreeDaysMessage,
                    '302'
                );
            }

            // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {

                $alreadyInFreezeMessage = $this->getTranslations(
                    'page63',
                    'alreadyInFreezeSession',
                    $lang
                );

                return $this->sendNotOk(
                    $alreadyInFreezeMessage,
                    '302'
                );
            }

            if ($requestedFreezeDays > $remainingFreezeDays) {

                $maxAllowedDate = $today->copy()
                    ->addDays($remainingFreezeDays)
                    ->toDateString();

                if ($lang == 'ar') {

                    $dynamicMessage = "يمكنك تجميد الحزمة الخاصة بك حتى:
                $maxAllowedDate";

                } else {

                    $dynamicMessage = "You can freeze your package until: $maxAllowedDate";
                }

                return $this->sendNotOk($dynamicMessage, '302');
            }

            // Enforce the maximum number of freeze times per package (max 3 cycles).
            if (($order->freeze_cycles ?? 0) >= self::MAX_FREEZE_CYCLES) {
                return $this->sendNotOk("You have reached the maximum number of freeze times (" . self::MAX_FREEZE_CYCLES . ") for this package", '302');
            }

            $daysUntilExpiry = $today->diffInDays(
                Carbon::parse($order->expiry_date)
            );

            if ($daysUntilExpiry < $requestedFreezeDays) {

                $insufficientDaysMessage = $this->getTranslations(
                    'page63',
                    'insufficientDaysToFreeze',
                    $lang
                );

                return $this->sendNotOk(
                    $insufficientDaysMessage,
                    '302'
                );
            }

            // Check if there are remaining freeze days
            if ($remainingFreezeDays <= 0) {

                $noFreezeDaysMessage = $this->getTranslations(
                    'page63',
                    'noFreezeSession',
                    $lang
                );

                $noFreezeDaysMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $noFreezeDaysMessage
                );

                return $this->sendNotOk($noFreezeDaysMessage, '302');
            }

            // Check if order is already frozen
            if (
                $order->freeze_end_date &&
                Carbon::parse($order->freeze_end_date)->gte($today)
            ) {

                $alreadyFrozenMessage = $this->getTranslations(
                    'page63',
                    'alreadyFrozen',
                    $lang
                );

                $alreadyFrozenMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $alreadyFrozenMessage
                );

                return $this->sendNotOk($alreadyFrozenMessage, '302');
            }

            /// NEW CHANGE START

            $freezeEndDate = Carbon::parse($request->freeze_session_end_date);

            $pendingSessionsQuery = ServiceProviderSlot::where('order_id', $request->order_id)
                ->whereIn('status', ['scheduled'])
                ->whereDate('date', '>=', $freezeStartDate)
                ->whereDate('date', '<=', $freezeEndDate);

            /// NEW CHANGE END

            $pendingSessionsExist = $pendingSessionsQuery->exists();
            $pendingSessionsMessage = null;

            $cancelPending = filter_var(
                $request->get('cancel_pending_sessions', false),
                FILTER_VALIDATE_BOOLEAN
            );

            if ($pendingSessionsExist) {

                /// NEW CHANGE START

                $pendingSessionsCount = $pendingSessionsQuery->count();

                /// NEW CHANGE END

                if (!$cancelPending) {

                    /// NEW CHANGE START

                    $message = $lang === 'ar'
                        ? "لديك {$pendingSessionsCount} جلسات معلقة. هل تريد إلغاء جميع الجلسات المعلقة والمتابعة؟"
                        : "You have {$pendingSessionsCount} pending sessions. Do you want to cancel all pending sessions and continue freezing?";

                    return response()->json([
                        'status' => 'confirmation_required',
                        'message' => $message,
                        'pending_sessions_count' => $pendingSessionsCount,
                        'confirmation_key' => 'cancel_pending_sessions'
                    ], 409);

                    /// NEW CHANGE END
                }

                $pendingSessionsQuery->update([
                    'status' => 'free',
                    'updated_at' => now()
                ]);
            }
            // Check if order was previously frozen and auto-unfreeze is needed
            if (
                $order->freeze_end_date &&
                Carbon::parse($order->freeze_end_date)->lt($today)
            ) {

                $order->freeze_session_status = 'unfreeze';
                $order->freeze_end_date = null;
                $order->freeze_start_date = null;
                $order->save();
            }

            // Update expiry date and freeze end date
            $extendDays = $requestedFreezeDays;

            $newExpiryDate = Carbon::parse($order->expiry_date)
                ->addDays($extendDays);

            $freezeEndDate = Carbon::parse(
                $request->freeze_session_end_date
            );

            $order->expiry_date = $newExpiryDate;

            /// NEW CHANGE START
            $order->freeze_start_date = $freezeStartDate;
            /// NEW CHANGE END

            $order->freeze_end_date = $freezeEndDate;

            $order->freeze_used_days =
                $usedFreezeDays + $requestedFreezeDays;

            $order->freeze_session_status = 'freeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = $requestedFreezeDays;
            $order->freeze_cycles = ($order->freeze_cycles ?? 0) + 1; // count this freeze toward the 3-cycle limit

            $order->save();

            // Prepare response data
            $data = [
                'order_id' => $order->id,

                /// NEW CHANGE START
                'freezeStartDate' => $freezeStartDate->toDateString(),
                /// NEW CHANGE END

                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $requestedFreezeDays,
                'remainingFreezeDays' => 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            $frozeSuccMessage = $this->getTranslations(
                'page63',
                'FrozeSucc',
                $lang
            );

            $pendingHandled = false;

            if (!empty($pendingSessionsMessage)) {
                $pendingHandled = true;
            }

            return response()->json([
                'status' => 'ok',
                'message' => $frozeSuccMessage,

                'pending_sessions_handled' => $pendingHandled,
                'pending_sessions_message' => $pendingSessionsMessage,

                'data' => [
                    'order_id' => $order->id,

                    /// NEW CHANGE START
                    'freezeStartDate' => $freezeStartDate->toDateString(),
                    /// NEW CHANGE END

                    'newExpiryDate' => $order->expiry_date->toDateString(),
                    'freezeEndDate' => $order->freeze_end_date->toDateString(),
                    'freezeDuration' => $requestedFreezeDays,
                    'remainingFreezeDays' => 0,
                    'freezeDaysCount' => $order->freeze_days_count
                ]
            ], 200);

        } 
        elseif ($request->action === 'unfreeze') {

            // Check if already unfrozen
            if (
                $order->freeze_session_status === 'unfreeze' ||
                is_null($order->freeze_session_status)
            ) {

                $alreadyInUnfreezeMessage = $this->getTranslations(
                    'page63',
                    'UnfreezeSucc',
                    $lang
                );

                return $this->sendOk(
                    $alreadyInUnfreezeMessage,
                    "unfreezeSuccMessage",
                    200
                );
            }

            // Check if order is currently frozen
            if (
                !$order->freeze_end_date ||
                Carbon::parse($order->freeze_end_date)->lt($today)
            ) {

                $notFrozenMessage = $this->getTranslations(
                    'page63',
                    'notFrozenAlreadyReached',
                    $lang
                );

                $notFrozenMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $notFrozenMessage
                );

                return $this->sendNotOk(
                    $notFrozenMessage,
                    302
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Parse freeze dates
            |--------------------------------------------------------------------------
            */

            $freezeStartDate = Carbon::parse($order->freeze_start_date);
            $freezeEndDate   = Carbon::parse($order->freeze_end_date);

            // Total freeze days requested
            $requestedFreezeDays =
                $freezeStartDate->diffInDays($freezeEndDate) + 1;

            /*
            |--------------------------------------------------------------------------
            | Calculate used and unused freeze days
            |--------------------------------------------------------------------------
            */

            if (
                $freezeStartDate->isSameDay($today) ||
                $freezeStartDate->gt($today)
            ) {

                // Same day unfreeze counts as 1 day
                $daysUsed = 1;

                $unusedFreezeDays =
                    $requestedFreezeDays - $daysUsed;

            } else {

                // Include both start and today
                $daysUsed =
                    $freezeStartDate->diffInDays($today) + 1;

                $unusedFreezeDays =
                    $requestedFreezeDays - $daysUsed;
            }

            /*
            |--------------------------------------------------------------------------
            | Update used freeze days
            |--------------------------------------------------------------------------
            */

            $order->freeze_used_days =
                $usedFreezeDays - $unusedFreezeDays;

            /*
            |--------------------------------------------------------------------------
            | Restore expiry date
            |--------------------------------------------------------------------------
            */

            $newExpiryDate = Carbon::parse($order->expiry_date)
                ->subDays($unusedFreezeDays);

            $order->expiry_date = $newExpiryDate;

            /*
            |--------------------------------------------------------------------------
            | Update freeze status
            |--------------------------------------------------------------------------
            */

            $order->freeze_session_status = 'unfreeze';

            $order->last_freeze_unfreeze_action = $today;

            // Save actual used freeze days
            $order->freeze_days_count = $daysUsed;

            // Clear freeze dates
            $order->freeze_start_date = null;
            $order->freeze_end_date = null;

            // Reset requested freeze days
            $order->last_requested_freeze_days = null;

            // Freeze cancelled before it started → refund the cycle (don't count it toward the 3-cycle limit).
            if ($freezeStartDate->gt($today)) {
                $order->freeze_cycles = max(($order->freeze_cycles ?? 0) - 1, 0);
            }

            $order->save();

            /*
            |--------------------------------------------------------------------------
            | Response data
            |--------------------------------------------------------------------------
            */

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => null,
                'daysUsed' => $daysUsed,
                'remainingFreezeDays' =>
                    $totalFreezeDays - $order->freeze_used_days,
                'freezeCyclesUsed' =>
                    $order->freeze_cycles ?? 0,
                'freezeDaysCount' =>
                    $order->freeze_days_count
            ];

            /*
            |--------------------------------------------------------------------------
            | Success message
            |--------------------------------------------------------------------------
            */

            $unfreezeSuccMessage = $this->getTranslations(
                'page63',
                'UnfreezeSucc',
                $lang
            );

            $unfreezeSuccMessage = str_replace(
                [
                    '{order_id}',
                    '{expiry_date}',
                    '{days_used}',
                    '{remaining_freeze_days}',
                    '{freeze_cycles}'
                ],
                [
                    $order->id,
                    $data['newExpiryDate'],
                    $daysUsed,
                    $data['remainingFreezeDays'],
                    $data['freezeCyclesUsed']
                ],
                $unfreezeSuccMessage
            );

            return $this->sendOk(
                $unfreezeSuccMessage,
                "unfreezeSuccMessage",
                200
            );
        }
    }

    function freezeAccountSessionWiseteacher(Request $request)
    {
        log::info("freeze start");

        $user = JWTAuth::parseToken()->toUser();
        $today = Carbon::today();
        $lang = $user->userprofile->language;

        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'action' => 'required|in:freeze,unfreeze',

            /// NEW CHANGE START
            'freeze_session_start_date' => 'nullable|date',
            'freeze_session_end_date' => 'required_if:action,freeze|date|after_or_equal:freeze_session_start_date',
            /// NEW CHANGE END

            'cancel_pending_sessions' => 'nullable|boolean',
        ], [
            'freeze_session_end_date.required_if' => $lang === 'ar'
                ? 'يرجى تحديد تاريخ نهاية التجميد.'
                : 'The freeze end date is required.',
        ]);

        /// NEW CHANGE START

        // if start date not selected then use today
        $freezeStartDate = $request->filled('freeze_session_start_date')
            ? Carbon::parse($request->freeze_session_start_date)
            : $today;

        // Manual validation for date after today
        if ($request->action === 'freeze') {

            $freezeDate = Carbon::parse($request->freeze_session_end_date);

            // start date cannot be before today
            if ($freezeStartDate->lt($today)) {

                $message = $lang === 'ar'
                    ? 'يجب أن يكون تاريخ بداية التجميد اليوم أو بعده.'
                    : 'Freeze start date must be today or future date.';

                return $this->sendNotOk($message, 302);
            }

            // end date must be same or after start date
            if ($freezeDate->lt($freezeStartDate)) {

                $message = $lang === 'ar'
                    ? 'يجب أن يكون تاريخ نهاية التجميد مساويًا أو بعد تاريخ البداية.'
                    : 'Freeze end date must be same or after freeze start date.';

                return $this->sendNotOk($message, 302);
            }
        }

        /// NEW CHANGE END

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

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date) {
            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $order->freeze_days_count = $freezeEndDate->gte($today)
                ? $today->diffInDays($freezeEndDate)
                : 0;

            $order->save();
        }

        if (
            $order->freeze_session_status === 'freeze' &&
            $order->freeze_end_date &&
            Carbon::parse($order->freeze_end_date)->lte($today)
        ) {

            $order->freeze_session_status = 'unfreeze';
            $order->freeze_days_count = 0;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->save();
        }

        // Check if order has order items and a valid product
        if (
            $order->orderitems->isEmpty() ||
            !$order->orderitems[0]->product ||
            !isset($order->orderitems[0]->product->sessions)
        ) {

            $noProductMessage = $this->getTranslations('page63', 'noValidProduct', $lang);

            $noProductMessage = str_replace(
                '{order_id}',
                $order->id,
                $noProductMessage
            );

            return $this->sendNotOk([
                'order_id' => $order->id,
                'status' => 'notok',
                'message' => $noProductMessage
            ], 302);
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $order->id)->first();

        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {

            $freePackageNotFreezeSessionWiseMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'freePackageNotFreezeSessionWise',
                $lang
            );

            return $this->sendNotOk(
                $freePackageNotFreezeSessionWiseMessage,
                '302'
            );
        }

        $product = $order->orderitems[0]->product;

        $totalFreezeDays = $product->sessions;
        $usedFreezeDays = $order->freeze_used_days ?? 0;
        $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays;

        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = TeacherSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['arrived', 'enroute'])
            ->exists();

        if ($pendingSessions) {

            $needToCompletePendingSessionMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'needToCompletePendingSessionWiseFreeze',
                $lang
            );

            return $this->sendNotOk(
                $needToCompletePendingSessionMessage,
                '302'
            );
        }

        // Check for complete sessions
        $completeSessions = TeacherSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['completed'])
            ->exists();

        if ($completeSessions) {

            $needToConfirmOrRejectSessionMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'needToConfirmOrRejectSessionWiseFreeze',
                $lang
            );

            return $this->sendNotOk(
                $needToConfirmOrRejectSessionMessage,
                '302'
            );
        }

        if ($request->action === 'freeze') {

            /// NEW CHANGE START

            $requestedFreezeDays = $freezeStartDate->diffInDays($freezeDate) + 1;

            /// NEW CHANGE END

            if (!empty($order->starting_date)) {

                $startingDate = Carbon::parse($order->starting_date);

                if ($startingDate->gt($today)) {

                    $cannotFreezeBeforeStartMessage = $this->getTranslations(
                        'page63',
                        'cannotFreezeBeforeStartDate',
                        $lang
                    );

                    return $this->sendNotOk(
                        $cannotFreezeBeforeStartMessage,
                        302
                    );
                }
            }

            $dayUntilExpiry = $today->diffInDays(
                Carbon::parse($order->expiry_date)
            );

            if ($dayUntilExpiry <= 3) {

                $cannotFreezeWithinThreeDaysMessage = $this->getTranslations(
                    'page63',
                    'cannotFreezeWithinThreeDays',
                    $lang
                );

                return $this->sendNotOk(
                    $cannotFreezeWithinThreeDaysMessage,
                    '302'
                );
            }

            // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {

                $alreadyInFreezeMessage = $this->getTranslations(
                    'page63',
                    'alreadyInFreezeSession',
                    $lang
                );

                return $this->sendNotOk(
                    $alreadyInFreezeMessage,
                    '302'
                );
            }

            if ($requestedFreezeDays > $remainingFreezeDays) {

                $maxAllowedDate = $today->copy()
                    ->addDays($remainingFreezeDays)
                    ->toDateString();

                if ($lang == 'ar') {

                    $dynamicMessage = "يمكنك تجميد الحزمة الخاصة بك حتى:
                $maxAllowedDate";

                } else {

                    $dynamicMessage = "You can freeze your package until: $maxAllowedDate";
                }

                return $this->sendNotOk($dynamicMessage, '302');
            }

            // Enforce the maximum number of freeze times per package (max 3 cycles).
            if (($order->freeze_cycles ?? 0) >= self::MAX_FREEZE_CYCLES) {
                return $this->sendNotOk("You have reached the maximum number of freeze times (" . self::MAX_FREEZE_CYCLES . ") for this package", '302');
            }

            $daysUntilExpiry = $today->diffInDays(
                Carbon::parse($order->expiry_date)
            );

            if ($daysUntilExpiry < $requestedFreezeDays) {

                $insufficientDaysMessage = $this->getTranslations(
                    'page63',
                    'insufficientDaysToFreeze',
                    $lang
                );

                return $this->sendNotOk(
                    $insufficientDaysMessage,
                    '302'
                );
            }

            // Check if there are remaining freeze days
            if ($remainingFreezeDays <= 0) {

                $noFreezeDaysMessage = $this->getTranslations(
                    'page63',
                    'noFreezeSession',
                    $lang
                );

                $noFreezeDaysMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $noFreezeDaysMessage
                );

                return $this->sendNotOk($noFreezeDaysMessage, '302');
            }

            // Check if order is already frozen
            if (
                $order->freeze_end_date &&
                Carbon::parse($order->freeze_end_date)->gte($today)
            ) {

                $alreadyFrozenMessage = $this->getTranslations(
                    'page63',
                    'alreadyFrozen',
                    $lang
                );

                $alreadyFrozenMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $alreadyFrozenMessage
                );

                return $this->sendNotOk($alreadyFrozenMessage, '302');
            }

            /// NEW CHANGE START

            $freezeEndDate = Carbon::parse($request->freeze_session_end_date);

            $pendingSessionsQuery = TeacherSlot::where('order_id', $request->order_id)
                ->whereIn('status', ['scheduled'])
                ->whereDate('date', '>=', $freezeStartDate)
                ->whereDate('date', '<=', $freezeEndDate);

            /// NEW CHANGE END

            $pendingSessionsExist = $pendingSessionsQuery->exists();
            $pendingSessionsMessage = null;

            $cancelPending = filter_var(
                $request->get('cancel_pending_sessions', false),
                FILTER_VALIDATE_BOOLEAN
            );

            if ($pendingSessionsExist) {

                /// NEW CHANGE START

                $pendingSessionsCount = $pendingSessionsQuery->count();

                /// NEW CHANGE END

                if (!$cancelPending) {

                    /// NEW CHANGE START

                    $message = $lang === 'ar'
                        ? "لديك {$pendingSessionsCount} جلسات معلقة. هل تريد إلغاء جميع الجلسات المعلقة والمتابعة؟"
                        : "You have {$pendingSessionsCount} pending sessions. Do you want to cancel all pending sessions and continue freezing?";

                    return response()->json([
                        'status' => 'confirmation_required',
                        'message' => $message,
                        'pending_sessions_count' => $pendingSessionsCount,
                        'confirmation_key' => 'cancel_pending_sessions'
                    ], 409);

                    /// NEW CHANGE END
                }

                $pendingSessionsQuery->update([
                    'status' => 'free',
                    'updated_at' => now()
                ]);
            }
            // Check if order was previously frozen and auto-unfreeze is needed
            if (
                $order->freeze_end_date &&
                Carbon::parse($order->freeze_end_date)->lt($today)
            ) {

                $order->freeze_session_status = 'unfreeze';
                $order->freeze_end_date = null;
                $order->freeze_start_date = null;
                $order->save();
            }

            // Update expiry date and freeze end date
            $extendDays = $requestedFreezeDays;

            $newExpiryDate = Carbon::parse($order->expiry_date)
                ->addDays($extendDays);

            $freezeEndDate = Carbon::parse(
                $request->freeze_session_end_date
            );

            $order->expiry_date = $newExpiryDate;

            /// NEW CHANGE START
            $order->freeze_start_date = $freezeStartDate;
            /// NEW CHANGE END

            $order->freeze_end_date = $freezeEndDate;

            $order->freeze_used_days =
                $usedFreezeDays + $requestedFreezeDays;

            $order->freeze_session_status = 'freeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = $requestedFreezeDays;
            $order->freeze_cycles = ($order->freeze_cycles ?? 0) + 1; // count this freeze toward the 3-cycle limit

            $order->save();

            // Prepare response data
            $data = [
                'order_id' => $order->id,

                /// NEW CHANGE START
                'freezeStartDate' => $freezeStartDate->toDateString(),
                /// NEW CHANGE END

                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $requestedFreezeDays,
                'remainingFreezeDays' => 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            $frozeSuccMessage = $this->getTranslations(
                'page63',
                'FrozeSucc',
                $lang
            );

            $pendingHandled = false;

            if (!empty($pendingSessionsMessage)) {
                $pendingHandled = true;
            }

            return response()->json([
                'status' => 'ok',
                'message' => $frozeSuccMessage,

                'pending_sessions_handled' => $pendingHandled,
                'pending_sessions_message' => $pendingSessionsMessage,

                'data' => [
                    'order_id' => $order->id,

                    /// NEW CHANGE START
                    'freezeStartDate' => $freezeStartDate->toDateString(),
                    /// NEW CHANGE END

                    'newExpiryDate' => $order->expiry_date->toDateString(),
                    'freezeEndDate' => $order->freeze_end_date->toDateString(),
                    'freezeDuration' => $requestedFreezeDays,
                    'remainingFreezeDays' => 0,
                    'freezeDaysCount' => $order->freeze_days_count
                ]
            ], 200);

        } 
         elseif ($request->action === 'unfreeze') {

            // Check if already unfrozen
            if (
                $order->freeze_session_status === 'unfreeze' ||
                is_null($order->freeze_session_status)
            ) {

                $alreadyInUnfreezeMessage = $this->getTranslations(
                    'page63',
                    'UnfreezeSucc',
                    $lang
                );

                return $this->sendOk(
                    $alreadyInUnfreezeMessage,
                    "unfreezeSuccMessage",
                    200
                );
            }

            // Check if order is currently frozen
            if (
                !$order->freeze_end_date ||
                Carbon::parse($order->freeze_end_date)->lt($today)
            ) {

                $notFrozenMessage = $this->getTranslations(
                    'page63',
                    'notFrozenAlreadyReached',
                    $lang
                );

                $notFrozenMessage = str_replace(
                    '{order_id}',
                    $order->id,
                    $notFrozenMessage
                );

                return $this->sendNotOk(
                    $notFrozenMessage,
                    302
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Parse freeze dates
            |--------------------------------------------------------------------------
            */

            $freezeStartDate = Carbon::parse($order->freeze_start_date);
            $freezeEndDate   = Carbon::parse($order->freeze_end_date);

            // Total freeze days requested
            $requestedFreezeDays =
                $freezeStartDate->diffInDays($freezeEndDate) + 1;

            /*
            |--------------------------------------------------------------------------
            | Calculate used and unused freeze days
            |--------------------------------------------------------------------------
            */

            if (
                $freezeStartDate->isSameDay($today) ||
                $freezeStartDate->gt($today)
            ) {

                // Same day unfreeze counts as 1 day
                $daysUsed = 1;

                $unusedFreezeDays =
                    $requestedFreezeDays - $daysUsed;

            } else {

                // Include both start and today
                $daysUsed =
                    $freezeStartDate->diffInDays($today) + 1;

                $unusedFreezeDays =
                    $requestedFreezeDays - $daysUsed;
            }

            /*
            |--------------------------------------------------------------------------
            | Update used freeze days
            |--------------------------------------------------------------------------
            */

            $order->freeze_used_days =
                $usedFreezeDays - $unusedFreezeDays;

            /*
            |--------------------------------------------------------------------------
            | Restore expiry date
            |--------------------------------------------------------------------------
            */

            $newExpiryDate = Carbon::parse($order->expiry_date)
                ->subDays($unusedFreezeDays);

            $order->expiry_date = $newExpiryDate;

            /*
            |--------------------------------------------------------------------------
            | Update freeze status
            |--------------------------------------------------------------------------
            */

            $order->freeze_session_status = 'unfreeze';

            $order->last_freeze_unfreeze_action = $today;

            // Save actual used freeze days
            $order->freeze_days_count = $daysUsed;

            // Clear freeze dates
            $order->freeze_start_date = null;
            $order->freeze_end_date = null;

            // Reset requested freeze days
            $order->last_requested_freeze_days = null;

            // Freeze cancelled before it started → refund the cycle (don't count it toward the 3-cycle limit).
            if ($freezeStartDate->gt($today)) {
                $order->freeze_cycles = max(($order->freeze_cycles ?? 0) - 1, 0);
            }

            $order->save();

            /*
            |--------------------------------------------------------------------------
            | Response data
            |--------------------------------------------------------------------------
            */

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => null,
                'daysUsed' => $daysUsed,
                'remainingFreezeDays' =>
                    $totalFreezeDays - $order->freeze_used_days,
                'freezeCyclesUsed' =>
                    $order->freeze_cycles ?? 0,
                'freezeDaysCount' =>
                    $order->freeze_days_count
            ];

            /*
            |--------------------------------------------------------------------------
            | Success message
            |--------------------------------------------------------------------------
            */

            $unfreezeSuccMessage = $this->getTranslations(
                'page63',
                'UnfreezeSucc',
                $lang
            );

            $unfreezeSuccMessage = str_replace(
                [
                    '{order_id}',
                    '{expiry_date}',
                    '{days_used}',
                    '{remaining_freeze_days}',
                    '{freeze_cycles}'
                ],
                [
                    $order->id,
                    $data['newExpiryDate'],
                    $daysUsed,
                    $data['remainingFreezeDays'],
                    $data['freezeCyclesUsed']
                ],
                $unfreezeSuccMessage
            );

            return $this->sendOk(
                $unfreezeSuccMessage,
                "unfreezeSuccMessage",
                200
            );
        }
    }

    public function saveanalytics(Request $request)
    {

        $user = JWTAuth::parseToken()->toUser();

        $event = new ClickEvent();
        $event->event_type = $request->event_type;
        $event->user_id = $user->id;
        $event->banner_id = $request->banner_id;
        $event->banner_name = $request->banner_name;
        $event->screen_type = $request->screen_type;
        $event->save();

        $clickCount = ClickEvent::where('banner_id', $request->banner_id)->count();

        return $this->sendOK([
            'event' => $event,
            'click_count' => $clickCount
        ], 'Event saved successfully.', 200); 
    }

    public function adminFreezePackage(Request $request)
    {

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'order_id' => 'required|integer|exists:orders,id',
            'action' => 'required|in:freeze,unfreeze',
            'freeze_session_from_date' => 'required_if:action,freeze|date',
            'freeze_session_to_date' => 'required_if:action,freeze|date'
        ], [
            'freeze_session_to_date.required_if' => 'The freeze end date is required.',
        ]);

        $authuser = JWTAuth::parseToken()->toUser();


        // Add manual validation for the date comparison
        if ($request->action === 'freeze') {
            $freezeFrom = Carbon::parse($request->freeze_session_from_date);
            $freezeTo = Carbon::parse($request->freeze_session_to_date);

            if ($freezeFrom->lessThan(Carbon::today())) {
                return $this->sendNotOk("The freeze start date must be today or a future date", 302);
            }

            if ($freezeTo->lessThanOrEqualTo($freezeFrom)) {
                return $this->sendNotOk("The freeze end date must be after the freeze start date", 302);
            }
        }


        $user = User::find($request->user_id);
        $today = Carbon::today();


        // Fetch the specific order with order items and product
        $order = Order::with(['orderitems.product'])
            ->where('user_id', $user->id)
            ->where('id', $request->order_id)
            ->where('expiry_date', '>=', $today)
            ->first();

        // Check if order exists and is valid
        if (!$order) {
            $noOrderFoundMessage = "No Order Found";
            return $this->sendNotOk($noOrderFoundMessage, 204);
        }

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date) {
            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $order->freeze_days_count = $freezeEndDate->gte($today) ? $today->diffInDays($freezeEndDate) : 0; // NEW: Set freeze_days_count based on remaining days
            $order->save();
        }

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lte($today)) {
            $order->freeze_session_status = 'unfreeze';
            $order->freeze_days_count = 0;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->save();
        }

        // Check if order has order items and a valid product
        if ($order->orderitems->isEmpty() || !$order->orderitems[0]->product || !isset($order->orderitems[0]->product->sessions)) {
            $noProductMessage = "No valid product with sessions found for this order";
            return $this->sendNotOk($noProductMessage, 302);
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $order->id)->first();
        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotFreezeSessionWiseMessage = "You cannot freeze free trial packages";
            return $this->sendNotOk($freePackageNotFreezeSessionWiseMessage, '302');
        }

        $product = $order->orderitems[0]->product;
        $totalFreezeDays = $product->sessions; // Total freeze days based on sessions (8, 12, or 16)
        $usedFreezeDays = $order->freeze_used_days ?? 0; // Track used freeze days
        // $freezeUsedCount = $order->freeze_used_count ?? 0; // Track used freeze days
        $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays; // Calculate remaining freeze days

        // Check for pending sessions (scheduled, arrived, enroute)
        // $pendingSessions = ServiceProviderSlot::where('order_id', $request->order_id)
        //     ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
        //     ->exists();
        // if ($pendingSessions) {
        //     $needToCompletePendingSessionMessage = "Please complete all pending sessions before proceeding";
        //     return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        // }

        
        $freezeFrom = Carbon::parse($request->freeze_session_from_date)->startOfDay();
        // Booked sessions inside the freeze window are handled below (warn + confirm
        // + cancel) instead of hard-blocking the freeze.



        // Check for complete sessions (only relevant when freezing; $freezeTo is only
        // defined for the freeze action, so this must not run on unfreeze).
        if ($request->action === 'freeze') {
            $completeSessions = ServiceProviderSlot::where('order_id', $request->order_id)
                ->whereIn('status', ['completed'])
                ->whereBetween('date', [$freezeFrom, $freezeTo])
                ->exists();
            if ($completeSessions) {
                $needToConfirmOrRejectSessionMessage = "Please confirm or reject the completed session before proceeding";
                return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
            }
        }

        if ($request->action === 'freeze') {
            $requestedFreezeDays = $freezeFrom->diffInDays($freezeTo) + 1;
            $order->last_requested_freeze_days = $requestedFreezeDays;

            if (!empty($order->starting_date) && strtotime($order->starting_date) !== false) {
                $startingDate = Carbon::parse($order->starting_date);
                if ($startingDate->gt($today)) {
                    $cannotFreezeBeforeStartMessage = "You cannot freeze the session before the package start date";
                    return $this->sendNotOk($cannotFreezeBeforeStartMessage, 302);
                }
            }

            // (Removed) "within 3 days of expiry" block: freezing extends the expiry,
            // so a near-expiry package can still be frozen from the dashboard.
            // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {
                $alreadyInFreezeMessage = "You cannot freeze, you are already in a freeze session";
                return $this->sendNotOk($alreadyInFreezeMessage, '302');
            }

            // Check if trying to freeze within 24 hours of last unfreeze
            //        if ($order->last_freeze_unfreeze_action && $order->freeze_session_status === 'unfreeze' && Carbon::parse($order->last_freeze_unfreeze_action)->diffInHours($today) < 24) {
            //            $cannotFreezeWithin24HoursMessage = $this->getTranslations('page63', 'cannotFreezeWithin24Hours', $lang);
            //            return $this->sendNotOk($cannotFreezeWithin24HoursMessage, '302');
            //        }

            // Super-admin exception: a super admin may bypass the freeze-days allowance
            // and the 3-cycle limit (with a reason). Verified server-side by role.
            $requestedOverride = filter_var($request->input('override'), FILTER_VALIDATE_BOOLEAN);
            $overrideReason = trim((string) $request->input('override_reason', ''));
            $freezeActor = JWTAuth::parseToken()->toUser();
            $actorType = \App\UserType::find(optional($freezeActor)->type);
            $isSuperAdmin = $actorType && strtolower($actorType->name) === 'super admin';
            if ($requestedOverride && !$isSuperAdmin) {
                return $this->sendNotOk("Only a super admin can apply a freeze exception", 403);
            }
            $isOverride = $requestedOverride && $isSuperAdmin;
            if ($isOverride && $overrideReason === '') {
                return $this->sendNotOk("A reason is required for a super-admin freeze exception", 302);
            }

            // Enforce the per-package freeze allowance (max freeze days = number of sessions),
            // unless a super admin is applying an exception.
            if (!$isOverride && $requestedFreezeDays > $remainingFreezeDays) {
                $maxAllowedDays = max($remainingFreezeDays, 0);
                return $this->sendNotOk("You cannot freeze more than the package allowance. Remaining freeze days: {$maxAllowedDays}", 302);
            }

            // Enforce the maximum number of freeze times per package (max 3 cycles),
            // unless a super admin is applying an exception.
            if (!$isOverride && ($order->freeze_cycles ?? 0) >= self::MAX_FREEZE_CYCLES) {
                return $this->sendNotOk("You have reached the maximum number of freeze times (" . self::MAX_FREEZE_CYCLES . ") for this package", 302);
            }


            // (Removed) "not enough days remaining" block: the freeze extends the
            // expiry, so freezing a package with few days left is allowed.

            // If the customer has booked sessions inside the freeze window, warn the
            // admin and require confirmation; on confirm (cancel_sessions=true) cancel
            // those sessions, then continue with the freeze.
            $bookedSessions = ServiceProviderSlot::where('order_id', $request->order_id)
                ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
                ->whereBetween('date', [$freezeFrom, $freezeTo->copy()->endOfDay()])
                ->get();
            if ($bookedSessions->count() > 0) {
                if (!filter_var($request->input('cancel_sessions'), FILTER_VALIDATE_BOOLEAN)) {
                    return $this->sendNotOkWithData(
                        ['requires_confirmation' => true, 'session_count' => $bookedSessions->count()],
                        "The customer has " . $bookedSessions->count() . " booked session(s) during this period. Do you want to cancel them and continue?",
                        'confirm_cancel_sessions'
                    );
                }
                ServiceProviderSlot::whereIn('id', $bookedSessions->pluck('id')->all())->update(['status' => 'cancelled']);
            }

            // Check if there are remaining freeze days (skipped for a super-admin exception).
            if (!$isOverride && $remainingFreezeDays <= 0) {
                $noFreezeDaysMessage = "No freeze days remaining for this order";
                return $this->sendNotOk($noFreezeDaysMessage, '302');
            }

            // Check if order is already frozen
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
                $alreadyFrozenMessage = "This order is already frozen";
                return $this->sendNotOk($alreadyFrozenMessage, '302');
            }

            // Check if order was previously frozen and auto-unfreeze is needed
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lt($today)) {
                $order->freeze_session_status = 'unfreeze';
                $order->freeze_end_date = null;
                $order->freeze_start_date = null;
                $order->save();
            }

            // Update expiry date and freeze end date
            $extendDays = $requestedFreezeDays;
            $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($extendDays);
            $order->expiry_date = Carbon::parse($order->expiry_date)->addDays($requestedFreezeDays);
            $order->freeze_start_date = $freezeFrom;
            $order->freeze_end_date = $freezeTo;
            $order->freeze_used_days = $usedFreezeDays + $requestedFreezeDays;
            $order->freeze_session_status = 'freeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = $requestedFreezeDays;
            $order->freeze_cycles = ($order->freeze_cycles ?? 0) + 1; // count this freeze toward the 3-cycle limit
            $order->save();



            Freezehistroy::create([
                'user_id' => $authuser->id,
                'order_id' => $order->id,
                'app_type' => $order->app_type,
                'freeze_start_date' => $freezeFrom,
                'freeze_end_date' => $freezeTo,
                'freeze_days' => $requestedFreezeDays,
                'expiry_date_before' => Carbon::parse($order->expiry_date)->subDays($extendDays),
                'expiry_date_after' => $newExpiryDate,
                'action' => 'freeze',
                'is_override' => $isOverride ? 1 : 0,
                'override_reason' => $isOverride ? $overrideReason : null
            ]);
            if ($isOverride) {
                \Log::info('Freeze super-admin exception', ['order_id' => $order->id, 'by_user_id' => optional($freezeActor)->id, 'freeze_days' => $requestedFreezeDays, 'reason' => $overrideReason]);
            }

           

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeFromDate' => $order->freeze_start_date->toDateString(),
                'freezeToDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $requestedFreezeDays,
                'remainingFreezeDays' => $remainingFreezeDays - $requestedFreezeDays,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            // Get dynamic success message
            $frozeSuccMessage = "Order frozen successfully";
            // $frozeSuccMessage = str_replace(
            //     ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}', '{remaining_freeze_days}'],
            //     [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $remainingFreezeDays, 0],
            //     $frozeSuccMessage
            // );

            return $this->sendOk($frozeSuccMessage, "frozeSuccMessage", 200);
        } elseif ($request->action === 'unfreeze') {
            if ($order->freeze_session_status === 'unfreeze' || is_null($order->freeze_session_status)) {
                return $this->sendNotOk(["You cannot unfreeze, you are already in an unfreeze session"], 302);
            }

            if (!$order->freeze_end_date || Carbon::parse($order->freeze_end_date)->lt($today)) {
                return $this->sendNotOk("The order is not currently frozen or the freeze period has already ended", '302');
            }

            $freezeEndDate   = Carbon::parse($order->freeze_end_date);
            $freezeStartDate = Carbon::parse($order->freeze_start_date);
            $requestedFreezeDays = $order->last_requested_freeze_days; // Get stored freeze days

            if ($freezeStartDate->isSameDay($today) || $freezeStartDate->gt($today)) {
                $daysUsed = 1;
                $unusedFreezeDays = $requestedFreezeDays - $daysUsed;
                $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays;
                $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays);
            } else {
                $daysUsed = $freezeStartDate->diffInDays($today) + 1; // +1 to include both dates
                $unusedFreezeDays = $requestedFreezeDays - $daysUsed;
                $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays;
                $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays);
            }
            $order->expiry_date = $newExpiryDate;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->freeze_session_status = 'unfreeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->last_requested_freeze_days = null;
            $order->freeze_days_count = 0;
            // Freeze cancelled before it started → refund the cycle (don't count it toward the 3-cycle limit).
            if ($freezeStartDate->gt($today)) {
                $order->freeze_cycles = max(($order->freeze_cycles ?? 0) - 1, 0);
            }
            $order->save();

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => null,
                'daysUsed' => $daysUsed,
                'remainingFreezeDays' => $totalFreezeDays - $order->freeze_used_days,
                'freezeCyclesUsed' => $order->freeze_cycles ?? 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            return $this->sendOk("Order unfrozen successfully", "unfreezeSuccMessage", 200);
        }

    }

    public function adminFreezePackageteacher(Request $request)
    {

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'order_id' => 'required|integer|exists:orders,id',
            'action' => 'required|in:freeze,unfreeze',
            'freeze_session_from_date' => 'required_if:action,freeze|date',
            'freeze_session_to_date' => 'required_if:action,freeze|date'
        ], [
            'freeze_session_to_date.required_if' => 'The freeze end date is required.',
        ]);

        // Add manual validation for the date comparison
        if ($request->action === 'freeze') {
            $freezeFrom = Carbon::parse($request->freeze_session_from_date);
            $freezeTo = Carbon::parse($request->freeze_session_to_date);

            if ($freezeFrom->lessThan(Carbon::today())) {
                return $this->sendNotOk("The freeze start date must be today or a future date", 302);
            }

            if ($freezeTo->lessThanOrEqualTo($freezeFrom)) {
                return $this->sendNotOk("The freeze end date must be after the freeze start date", 302);
            }
        }

        $user = User::find($request->user_id);
        $today = Carbon::today();


        // Fetch the specific order with order items and product
        $order = Order::with(['orderitems.product'])
            ->where('user_id', $user->id)
            ->where('id', $request->order_id)
            ->where('expiry_date', '>=', $today)
            ->first();

        // Check if order exists and is valid
        if (!$order) {
            $noOrderFoundMessage = "No Order Found";
            return $this->sendNotOk($noOrderFoundMessage, 204);
        }

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date) {
            $freezeEndDate = Carbon::parse($order->freeze_end_date);
            $order->freeze_days_count = $freezeEndDate->gte($today) ? $today->diffInDays($freezeEndDate) : 0; // NEW: Set freeze_days_count based on remaining days
            $order->save();
        }

        if ($order->freeze_session_status === 'freeze' && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lte($today)) {
            $order->freeze_session_status = 'unfreeze';
            $order->freeze_days_count = 0;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->save();
        }

        // Check if order has order items and a valid product
        if ($order->orderitems->isEmpty() || !$order->orderitems[0]->product || !isset($order->orderitems[0]->product->sessions)) {
            $noProductMessage = "No valid product with sessions found for this order";
            return $this->sendNotOk($noProductMessage, 302);
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $order->id)->first();
        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotFreezeSessionWiseMessage = "You cannot freeze free trial packages";
            return $this->sendNotOk($freePackageNotFreezeSessionWiseMessage, '302');
        }

        $product = $order->orderitems[0]->product;
        $totalFreezeDays = $product->sessions; // Total freeze days based on sessions (8, 12, or 16)
        $usedFreezeDays = $order->freeze_used_days ?? 0; // Track used freeze days
        // $freezeUsedCount = $order->freeze_used_count ?? 0; // Track used freeze days
        $remainingFreezeDays = $totalFreezeDays - $usedFreezeDays; // Calculate remaining freeze days

        // Check for pending sessions (scheduled, arrived, enroute)
        // $pendingSessions = ServiceProviderSlot::where('order_id', $request->order_id)
        //     ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
        //     ->exists();
        // if ($pendingSessions) {
        //     $needToCompletePendingSessionMessage = "Please complete all pending sessions before proceeding";
        //     return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        // }

        
        $freezeFrom = Carbon::parse($request->freeze_session_from_date)->startOfDay();
        $sevenDaysLater = $freezeFrom->copy()->addDays(6)->endOfDay();

        // Check if any session exists in the next 7 days
        $pendingSessions = TeacherSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
            ->whereBetween('date', [$freezeFrom, $sevenDaysLater])
            ->exists();

        if ($pendingSessions) {
            return $this->sendNotOk(
                "You cannot freeze the package because a session is already scheduled within the 7 days.",
                302
            );
        }

        // If no conflicting session, freeze is allowed

        // If code reaches here, no sessions exist in next 7 days → freeze allowed



        // Check for complete sessions
        $completeSessions = TeacherSlot::where('order_id', $request->order_id)
            ->whereIn('status', ['completed'])
            ->exists();
        if ($completeSessions) {
            $needToConfirmOrRejectSessionMessage = "Please confirm or reject the completed session before proceeding";
            return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
        }

        if ($request->action === 'freeze') {
            $requestedFreezeDays = $freezeFrom->diffInDays($freezeTo) + 1;
            $order->last_requested_freeze_days = $requestedFreezeDays;

            if (!empty($order->starting_date) && strtotime($order->starting_date) !== false) {
                $startingDate = Carbon::parse($order->starting_date);
                if ($startingDate->gt($today)) {
                    $cannotFreezeBeforeStartMessage = "You cannot freeze the session before the package start date";
                    return $this->sendNotOk($cannotFreezeBeforeStartMessage, 302);
                }
            }

            // (Removed) "within 3 days of expiry" block: freezing extends the expiry,
            // so a near-expiry package can still be frozen from the dashboard.
            // Check if order is already in freeze status
            if ($order->freeze_session_status === 'freeze') {
                $alreadyInFreezeMessage = "You cannot freeze, you are already in a freeze session";
                return $this->sendNotOk($alreadyInFreezeMessage, '302');
            }

            // Check if trying to freeze within 24 hours of last unfreeze
            //        if ($order->last_freeze_unfreeze_action && $order->freeze_session_status === 'unfreeze' && Carbon::parse($order->last_freeze_unfreeze_action)->diffInHours($today) < 24) {
            //            $cannotFreezeWithin24HoursMessage = $this->getTranslations('page63', 'cannotFreezeWithin24Hours', $lang);
            //            return $this->sendNotOk($cannotFreezeWithin24HoursMessage, '302');
            //        }

            // Super-admin exception: a super admin may bypass the freeze-days allowance
            // and the 3-cycle limit (with a reason). Verified server-side by role.
            $requestedOverride = filter_var($request->input('override'), FILTER_VALIDATE_BOOLEAN);
            $overrideReason = trim((string) $request->input('override_reason', ''));
            $freezeActor = JWTAuth::parseToken()->toUser();
            $actorType = \App\UserType::find(optional($freezeActor)->type);
            $isSuperAdmin = $actorType && strtolower($actorType->name) === 'super admin';
            if ($requestedOverride && !$isSuperAdmin) {
                return $this->sendNotOk("Only a super admin can apply a freeze exception", 403);
            }
            $isOverride = $requestedOverride && $isSuperAdmin;
            if ($isOverride && $overrideReason === '') {
                return $this->sendNotOk("A reason is required for a super-admin freeze exception", 302);
            }

            // Enforce the per-package freeze allowance (max freeze days = number of sessions),
            // unless a super admin is applying an exception.
            if (!$isOverride && $requestedFreezeDays > $remainingFreezeDays) {
                $maxAllowedDays = max($remainingFreezeDays, 0);
                return $this->sendNotOk("You cannot freeze more than the package allowance. Remaining freeze days: {$maxAllowedDays}", 302);
            }

            // Enforce the maximum number of freeze times per package (max 3 cycles),
            // unless a super admin is applying an exception.
            if (!$isOverride && ($order->freeze_cycles ?? 0) >= self::MAX_FREEZE_CYCLES) {
                return $this->sendNotOk("You have reached the maximum number of freeze times (" . self::MAX_FREEZE_CYCLES . ") for this package", 302);
            }


            // (Removed) "not enough days remaining" block: the freeze extends the
            // expiry, so freezing a package with few days left is allowed.

            // If the customer has booked sessions inside the freeze window, warn the
            // admin and require confirmation; on confirm (cancel_sessions=true) cancel
            // those sessions, then continue with the freeze.
            $bookedSessions = ServiceProviderSlot::where('order_id', $request->order_id)
                ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
                ->whereBetween('date', [$freezeFrom, $freezeTo->copy()->endOfDay()])
                ->get();
            if ($bookedSessions->count() > 0) {
                if (!filter_var($request->input('cancel_sessions'), FILTER_VALIDATE_BOOLEAN)) {
                    return $this->sendNotOkWithData(
                        ['requires_confirmation' => true, 'session_count' => $bookedSessions->count()],
                        "The customer has " . $bookedSessions->count() . " booked session(s) during this period. Do you want to cancel them and continue?",
                        'confirm_cancel_sessions'
                    );
                }
                ServiceProviderSlot::whereIn('id', $bookedSessions->pluck('id')->all())->update(['status' => 'cancelled']);
            }

            // Check if there are remaining freeze days (skipped for a super-admin exception).
            if (!$isOverride && $remainingFreezeDays <= 0) {
                $noFreezeDaysMessage = "No freeze days remaining for this order";
                return $this->sendNotOk($noFreezeDaysMessage, '302');
            }

            // Check if order is already frozen
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
                $alreadyFrozenMessage = "This order is already frozen";
                return $this->sendNotOk($alreadyFrozenMessage, '302');
            }

            // Check if order was previously frozen and auto-unfreeze is needed
            if ($order->freeze_end_date && Carbon::parse($order->freeze_end_date)->lt($today)) {
                $order->freeze_session_status = 'unfreeze';
                $order->freeze_end_date = null;
                $order->freeze_start_date = null;
                $order->save();
            }

            // Update expiry date and freeze end date
            $extendDays = $requestedFreezeDays;
            $newExpiryDate = Carbon::parse($order->expiry_date)->addDays($extendDays);
            $order->expiry_date = Carbon::parse($order->expiry_date)->addDays($requestedFreezeDays);
            $order->freeze_start_date = $freezeFrom;
            $order->freeze_end_date = $freezeTo;
            $order->freeze_used_days = $usedFreezeDays + $requestedFreezeDays;
            $order->freeze_session_status = 'freeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->freeze_days_count = $requestedFreezeDays;
            $order->freeze_cycles = ($order->freeze_cycles ?? 0) + 1; // count this freeze toward the 3-cycle limit
            $order->save();

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeFromDate' => $order->freeze_start_date->toDateString(),
                'freezeToDate' => $order->freeze_end_date->toDateString(),
                'freezeDuration' => $requestedFreezeDays,
                'remainingFreezeDays' => $remainingFreezeDays - $requestedFreezeDays,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            // Get dynamic success message
            $frozeSuccMessage = "Order frozen successfully";
            // $frozeSuccMessage = str_replace(
            //     ['{order_id}', '{expiry_date}', '{freeze_end_date}', '{freeze_duration}', '{remaining_freeze_days}'],
            //     [$order->id, $data['newExpiryDate'], $data['freezeEndDate'], $remainingFreezeDays, 0],
            //     $frozeSuccMessage
            // );

            return $this->sendOk($frozeSuccMessage, "frozeSuccMessage", 200);
        } elseif ($request->action === 'unfreeze') {
            if ($order->freeze_session_status === 'unfreeze' || is_null($order->freeze_session_status)) {
                return $this->sendNotOk(["You cannot unfreeze, you are already in an unfreeze session"], 302);
            }

            if (!$order->freeze_end_date || Carbon::parse($order->freeze_end_date)->lt($today)) {
                return $this->sendNotOk("The order is not currently frozen or the freeze period has already ended", '302');
            }

            $freezeEndDate   = Carbon::parse($order->freeze_end_date);
            $freezeStartDate = Carbon::parse($order->freeze_start_date);
            $requestedFreezeDays = $order->last_requested_freeze_days; // Get stored freeze days

            if ($freezeStartDate->isSameDay($today) || $freezeStartDate->gt($today)) {
                $daysUsed = 1;
                $unusedFreezeDays = $requestedFreezeDays - $daysUsed;
                $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays;
                $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays);
            } else {
                $daysUsed = $freezeStartDate->diffInDays($today) + 1; // +1 to include both dates
                $unusedFreezeDays = $requestedFreezeDays - $daysUsed;
                $order->freeze_used_days = $usedFreezeDays - $unusedFreezeDays;
                $newExpiryDate = Carbon::parse($order->expiry_date)->subDays($unusedFreezeDays);
            }
            $order->expiry_date = $newExpiryDate;
            $order->freeze_end_date = null;
            $order->freeze_start_date = null;
            $order->freeze_session_status = 'unfreeze';
            $order->last_freeze_unfreeze_action = $today;
            $order->last_requested_freeze_days = null;
            $order->freeze_days_count = 0;
            // Freeze cancelled before it started → refund the cycle (don't count it toward the 3-cycle limit).
            if ($freezeStartDate->gt($today)) {
                $order->freeze_cycles = max(($order->freeze_cycles ?? 0) - 1, 0);
            }
            $order->save();

            $data = [
                'order_id' => $order->id,
                'newExpiryDate' => $order->expiry_date->toDateString(),
                'freezeEndDate' => null,
                'daysUsed' => $daysUsed,
                'remainingFreezeDays' => $totalFreezeDays - $order->freeze_used_days,
                'freezeCyclesUsed' => $order->freeze_cycles ?? 0,
                'freezeDaysCount' => $order->freeze_days_count
            ];

            return $this->sendOk("Order unfrozen successfully", "unfreezeSuccMessage", 200);
        }

    }

    public function requestTrainerChange(Request $request)
    {
        log::info("change trainer start");
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;

        // Validate the request
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'reason' => 'nullable|string|max:500',
        ]);

        $orderId = $request->order_id;
        $reason = $request->reason ?? 'No reason provided';

        $order = Order::where('id', $orderId)->where('user_id', $user->id)->first();
        if (!$order) {
            $orderNotFoundMessage = $this->getTranslations($page_id = 'page61', $label = 'orderNotFound', $lang);
            return $this->sendNotOk($orderNotFoundMessage, '302');
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $orderId)->first();
        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotAlowChangeTrainerMessage = $this->getTranslations($page_id = 'page64', $label = 'freePackageNotAlowChangeTrainer', $lang);
            return $this->sendNotOk($freePackageNotAlowChangeTrainerMessage, '302');
        }

        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
            ->exists();
        if ($pendingSessions) {
            $needToCompletePendingSessionMessage = $this->getTranslations($page_id = 'page61', $label = 'needToCompletePendingSession', $lang);
            return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        }

        // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['completed'])
            ->exists();
        if($completeSessions) {
            $needToConfirmOrRejectSessionBfChangeTMessage = $this->getTranslations($page_id = 'page64', $label = 'needToConfirmOrRejectSessionBfChangeT', $lang);
            return $this->sendNotOk($needToConfirmOrRejectSessionBfChangeTMessage, '302');
        }

        // Create the ticket
        DB::beginTransaction();
        try {
            $ticket = Ticket::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'user_name' => $order->service_provider_id,
                'title' => 'Request to Change Trainer for Invoice ID #' . $order->order_id,
                'description' => $reason,
                'status' => 'Pending'
            ]);
            DB::commit();

            $responseData = [
                'ticket_id' => $ticket->id
            ];
            $successRequetChangeTrainerMessage = $this->getTranslations($page_id = 'page64', $label = 'succReqChangeTrainer', $lang);
            return $this->sendOk($responseData, $successRequetChangeTrainerMessage, 200);

        } catch (\Exception $e) {
            log::info("err",[$e]);
            DB::rollback();
            return response()->json(['error' => 'Failed to submit request. Please try again.'], 500);
        }
    }

}
