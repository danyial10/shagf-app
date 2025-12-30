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
use App\Question;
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


    public function getProfileDetails(Request $request)
    {
        try {
            if (!$user = JWTAuth::parseToken()->authenticate()) {
                return $this->sendNotOk('user_not_found', '302');
            }
        } catch (Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return $this->sendNotOk('token_expired', '302');
        } catch (Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            return $this->sendNotOk('token_invalid', '302');
        } catch (Tymon\JWTAuth\Exceptions\JWTException $e) {
            return $this->sendNotOk('token_absent', '302');
        }

        $userid = $user->id;

        $userdetails = User::with([
            'userprofile',
            'userprofile.city',
            'userprofile.nationality',
            'userfilemedical' => function ($query) {
                $query->where('image_type', 'medical');
            },
            'userfilebody' => function ($query) {
                $query->where('image_type', 'body');
            }
        ])
        ->where('id', $userid)
        ->where('status', 'active')
        ->get(); // Using `first()` to return a single user instead of a collection

        if (!$userdetails) {
            return $this->sendNotOk('Please logout and login again', '302');
        }

        return $this->sendOk($userdetails->toArray(), 'User profile retrieved successfully.', '301');
        // return response()->json([
        //     "status" => "ok",
        //     "statuscode" => "301",
        //     "message" => "User profile retrieved successfully.",
        //     "data" => [
        //         $userdetails->toArray() // Wrap inside an array
        //     ]
        // ]);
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

    public function addquestion1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $questionsData = $request->input('questions'); // array of questions
        $insertedQuestions = [];

        foreach ($questionsData as $q) {
            // Create a new Question model
            $question = Question::create([
                'title' => $q['title'],
                'description' => $q['description'],
                'user_id' => $user->id,
            ]);

            $insertedQuestions[] = $question; // store created question
        }

        return $this->sendOk($insertedQuestions, 'Questions added successfully', 200);
    }

    public function addquestion2(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $questionsData = $request->input('questions'); // array of questions
        $processedQuestions = [];

        foreach ($questionsData as $q) {
            if (isset($q['id'])) {
                // Update by ID if provided and belongs to this user
                $question = Question::where('id', $q['id'])
                                    ->where('user_id', $user->id)
                                    ->first();

                if ($question) {
                    $question->update([
                        'title' => $q['title'],
                        'description' => $q['description'],
                    ]);
                } else {
                    // ID not found, create new
                    $question = Question::create([
                        'title' => $q['title'],
                        'description' => $q['description'],
                        'user_id' => $user->id,
                    ]);
                }
            } else {
                // Check if a question with the same title exists for this user
                $question = Question::where('user_id', $user->id)
                                    ->where('title', $q['title'])
                                    ->first();

                if ($question) {
                    // Update title and description
                    $question->update([
                        'title' => $q['title'],
                        'description' => $q['description'],
                    ]);
                } else {
                    // Create new question
                    $question = Question::create([
                        'title' => $q['title'],
                        'description' => $q['description'],
                        'user_id' => $user->id,
                    ]);
                }
            }

            $processedQuestions[] = $question; // store created/updated question
        }

        return $this->sendOk($processedQuestions, 'Questions added/updated successfully', 200);
    }
    
    public function addQuestion3(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $questions = $request->input('questions'); // array of questions

        $result = [];

        foreach ($questions as $q) {
            // Ensure 'options' exists and is an array
            $options = isset($q['options']) && is_array($q['options']) ? $q['options'] : [];

            // Convert all option values to boolean
            foreach ($options as $key => $value) {
                $options[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            // Check if question exists for this user
            $question = Question::where('user_id', $user->id)
                                ->where('title', $q['title'])
                                ->first();

            if ($question) {
                // UPDATE existing question
                $question->update([
                    'description' => $q['description'] ?? null,
                    'options' => json_encode($options), // Save as JSON
                ]);
            } else {
                // CREATE new question
                $question = Question::create([
                    'title' => $q['title'],
                    'description' => $q['description'] ?? null,
                    'options' => json_encode($options),
                    'user_id' => $user->id,
                ]);
            }

            // Decode JSON back to array for response
            $question->options = $options;

            $result[] = $question;
        }

        return $this->sendOk($result, 'Questions added/updated successfully', 200);
    }

    public function addQuestion(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $questions = $request->input('questions', []); // default to empty array

        $result = [];

        foreach ($questions as $q) {
            // Ensure 'options' exists and is an array
            $options = isset($q['options']) && is_array($q['options']) ? $q['options'] : [];

            // Convert all option values to boolean
            foreach ($options as $key => $value) {
                $options[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }

            // Create or update the question
            $question = Question::updateOrCreate(
                ['user_id' => $user->id, 'title' => $q['title']],
                [
                    'description' => $q['description'] ?? null,
                    'options' => $options, // save as array, Laravel handles JSON automatically
                ]
            );

            $result[] = $question;
        }

        return $this->sendOk($result, 'Questions added/updated successfully', 200);
    }

    public function viewquestion()
{
    $user = JWTAuth::parseToken()->toUser();

    $questions = Question::where('user_id', $user->id)->get();

    $formattedQuestions = $questions->map(function ($q) {
        return [
            'id' => $q->id,
            'title' => $q->title,
            'description' => $q->description,
            'options' => $q->options, // now a proper array
            'user_id' => $q->user_id,
            'created_at' => $q->created_at->toDateTimeString(),
            'updated_at' => $q->updated_at->toDateTimeString(),
        ];
    });

    return response()->json([
        "status" => "ok",
        "statuscode" => 200,
        "message" => "Questions fetched successfully",
        "data" => $formattedQuestions
    ]);
}




}
