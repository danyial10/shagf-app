<?php

namespace App\Http\Controllers;

use App\DemoSession;
use App\DemoSessionTeacher;
use App\Teacher;
use Illuminate\Http\Request;
use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;
use App\ServiceProviderProfile;
use Illuminate\Support\Facades\Log;
use JWTAuth;
use Carbon\Carbon;
use App\Helpers\MShastra;
use Validator;
use Illuminate\Support\Facades\Mail;
use App\Mail\GoogleLinkMail;

class MeetingController extends Controller
{
    public function bookDemoSession(Request $request)
    {

        $loginuser = JWTAuth::parseToken()->authenticate();

        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i:s',
        ]);

        $startDateTime = Carbon::parse($request->start_date . ' ' . $request->start_time);
        $tomorrow = Carbon::tomorrow();
        $oneMonthLater = Carbon::now()->addMonth();

        // Custom validation for range
        if ($startDateTime->lt($tomorrow)) {
            return response()->json([
                'message' => 'The start date must be from tomorrow onwards.'
            ], 422);
        }

        if ($startDateTime->gt($oneMonthLater)) {
            return response()->json([
                'message' => 'The start date must be within one month from today.'
            ], 422);
        }


        $demosession = DemoSession::where('service_provider_id', $loginuser->id)->first();
        if ($demosession) {

            if ($demosession->attempt == 3) {
                return response()->json([
                    'message' => 'You’ve reached the update limit for this session.',
                ], 403);
            }
        }
        if (!$demosession) {
            $demosession = new DemoSession(); // No existing session, create a new one
            $demosession->service_provider_id = $loginuser->id;
        }

        // Either way, update the values (whether new or existing)

        $demosession->start_date_time = $startDateTime;
        $demosession->end_date_time = $startDateTime->copy()->addDays(2);
        $demosession->duration = 45;
        $demosession->trainer_phone = $loginuser->mobileno;
        if ($demosession->attempt) {
            $demosession->attempt += 1;
        }
        $demosession->created_by = 'trainer';
        $demosession->status = "scheduled";
        $demosession->timezone = 'Asia/Riyadh';

        try {
            $meetData = $this->create(new Request([
                'start_time' => $startDateTime,
                'end_time' => $startDateTime->copy()->addDays(2),
                'title' => 'Demo Session',
            ]));
            $demosession->meet_link = $meetData['data']['meet_link'];
            $demosession->save();
            $startDate = $request->start_date;
            $startTime = $request->start_time;
            $this->sendMeetLinkViaSms($loginuser, $meetData['data']['meet_link'], $startDate, $startTime);
            $this->sendMeetLinkViaEmail($loginuser, $meetData['data']['meet_link'], $startDate, $startTime);
            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully with Google Meet link',
                'data' => $demosession,
                'meet_link' => $meetData['data']['meet_link'],
            ], 200);
        } catch (\Exception $e) {
            // Log the error but don't fail the booking
            \Log::error('Failed to create Google Meet link for DemoSession ID ' . $demosession->id . ': ' . $e->getMessage());
            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully (Google Meet link creation failed)',
                'data' => $demosession,
                'meet_link' => null,
            ], 200);
        }
    }
    public function sessionDetail()
    {
        $loginuser = JWTAuth::parseToken()->authenticate();

        // Fetch the current user's session
        $session = DemoSession::where('service_provider_id', $loginuser->id)->first();

        if (!$session) {
            return response()->json([
                'status' => 404,
                'message' => 'No demo session found for the current user.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Demo session retrieved successfully.',
            'data' => $session,
        ]);
    }

    public function updateDemoSession(Request $request)
    {

        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'session_id' => 'required',
            'start_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i:s',
        ]);
        $startDateTime = Carbon::parse($request->start_date . ' ' . $request->start_time);
        $tomorrow = Carbon::tomorrow();
        $oneMonthLater = Carbon::now()->addMonth();

        // Custom validation for range
        if ($startDateTime->lt($tomorrow)) {
            return response()->json([
                'message' => 'The start date must be from tomorrow onwards.'
            ], 422);
        }

        if ($startDateTime->gt($oneMonthLater)) {
            return response()->json([
                'message' => 'The start date must be within one month from today.'
            ], 422);
        }

        $id = $request->session_id;

        // Fetch existing session
        $demosession = DemoSession::where('id', $id)->first();

        if (!$demosession) {
            return response()->json([
                'message' => 'No existing demo session found for this user.',
            ], 404); // Not Found
        }

        // Update session details
        $demosession->start_date_time = $startDateTime;
        $demosession->end_date_time = $startDateTime->copy()->addDays(2);
        $demosession->duration = $request->duration;
        $demosession->created_by = 'admin';
        $demosession->save();

        return response()->json([
            'message' => 'Demo session updated successfully.',
            'data' => $demosession
        ], 200); // OK
    }

    private function sendMeetLinkViaSms($trainer, $google_meet_link, $startDate, $startTime)
    {
        $trainerName = optional($trainer->userprofile)->name ?? 'Trainer';
        // $smsMessage = "Dear {$trainerName}, your google meet link is : {$google_meet_link}. Date: {$startDate} Time: {$startTime}";
        $smsMessage = "Dear {$trainerName}, your Google Meet session has been scheduled. 
        Meeting Link: {$google_meet_link} 
        Date: {$startDate} 
        Time: {$startTime}.";

        $countryCode = optional($trainer->countrycode)->country_code ?? '';
        $mobile = $trainer->mobileno ?? '';

        Log::info('Sending SMS to trainer', ['mobile' => $mobile, 'countryCode' => $countryCode, 'trainerName' => $trainerName]);
        Log::info('SMS Message', ['message' => $smsMessage]);

        $mshastra = new MShastra();
        $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $smsMessage, 0);

        $this->logSmsResponse($smsResponse, $mobile);
    }
    private function sendMeetLinkViaEmail($trainer, $google_meet_link, $startDate, $startTime)
    {
        $trainerEmail = $trainer->email ?? '';
        $trainerName = optional($trainer->userprofile)->name ?? 'Trainer';

        if (empty($trainerEmail)) {
            Log::error("Trainer email is missing. Cannot send payment link via email.");
            throw new \Exception("Trainer email is missing.");
        }

        $Subject = "Google Meet Link";
        $message = "Dear {$trainerName}, your Google Meet session has been scheduled. 
        Meeting Link: {$google_meet_link} 
        Date: {$startDate} 
        Time: {$startTime}.";


        Log::info('Sending email to trainer', ['email' => $trainerEmail, 'trainerName' => $trainerName]);
        Log::info('Email Body', ['body' => $message]);

        // Use your email service to send the email
        try {
            Mail::to($trainerEmail)->send(new GoogleLinkMail($trainerEmail, $message, $google_meet_link, $startDate, $startTime));
            Log::info("Email sent successfully to {$trainerEmail}");
        } catch (\Exception $e) {
            Log::error("Failed to send email to {$trainerEmail}: " . $e->getMessage());
        }
    }
    private function logSmsResponse($smsResponse, $mobile)
    {
        if (isset($smsResponse['sms']['err'])) {
            if (empty($smsResponse['sms']['err'])) {
                Log::info("SMS sent successfully to {$mobile}", $smsResponse);
            } else {
                Log::error("Failed to send SMS to {$mobile}", $smsResponse);
            }
        } else {
            Log::error("Invalid SMS response format for {$mobile}", $smsResponse);
        }
    }
    private function getClient()
    {
        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google-credentials.json'));
        $client->addScope(Google_Service_Calendar::CALENDAR);
        $redirectUri = rtrim(config('app.url'), '/') . '/oauth2callback';
        $client->setRedirectUri($redirectUri);
        // $client->setRedirectUri('https://bc22febe527f.ngrok-free.app/oauth2callback');
        $client->setAccessType('offline');
        $client->setPrompt('consent'); // Ensures we get refresh_token the first time

        $tokenPath = storage_path('app/google-token.json');

        if (file_exists($tokenPath)) {
            $accessToken = json_decode(file_get_contents($tokenPath), true);
            $client->setAccessToken($accessToken);

            if ($client->isAccessTokenExpired()) {
                if ($client->getRefreshToken()) {
                    $newToken = $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                    $client->setAccessToken($newToken);
                    file_put_contents($tokenPath, json_encode($client->getAccessToken()));
                } else {
                    throw new \Exception('Missing refresh token. Please re-authenticate.');
                }
            }
        }

        return $client;
    }
    


    // Step 1: Redirect user to Google OAuth screen
    public function redirectToGoogle()
    {
        $client = $this->getClient();
        // dd([
        //     'auth_url' => $client->createAuthUrl(),
        //     'client' => $client,
        // ]);
        return redirect($client->createAuthUrl());
    }

    // Step 2: Handle the OAuth callback and save token
    public function handleGoogleCallback(Request $request)
    {
        $client = $this->getClient();
        $client->authenticate($request->get('code'));
        $token = $client->getAccessToken();

        file_put_contents(storage_path('app/google-token.json'), json_encode($token));

        return response()->json(['message' => 'Token saved successfully. You can now create meetings.']);
    }
   

    // Step 3: Create a Google Meet using stored token
    public function create(Request $request)
    {
        // Validate input
        $request->validate([
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'title' => 'nullable|string'
        ]);

        $user = auth()->user(); // Safe to use if route has auth middleware
        $client = $this->getClient();
        $service = new Google_Service_Calendar($client);

        $event = new Google_Service_Calendar_Event([
            'summary' => $request->title ?? 'Meeting',
            'start' => [
                'dateTime' => date(DATE_RFC3339, strtotime($request->start_time)),
                'timeZone' => 'Asia/Karachi',
            ],
            'end' => [
                'dateTime' => date(DATE_RFC3339, strtotime($request->end_time)),
                'timeZone' => 'Asia/Karachi',
            ],
            'conferenceData' => [
                'createRequest' => [
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    'requestId' => uniqid(),
                ],
            ],
        ]);

        $createdEvent = $service->events->insert('primary', $event, ['conferenceDataVersion' => 1]);

        $meetLink = optional($createdEvent->getConferenceData()->getEntryPoints()[0])->getUri();
        $eventId = $createdEvent->getId();
        $start = $createdEvent->getStart()->getDateTime();
        $end = $createdEvent->getEnd()->getDateTime();

        return [
            'status' => 'success',
            'data' => [
                'meet_link' => $meetLink,
                'event_id' => $eventId,
                'start' => $start,
                'end' => $end,
            ]
        ];
    }

    public function createteacher(Request $request)
    {
        
        try {
            $startTime = Carbon::parse($request->start_time)->setTimezone('Asia/Riyadh');
            $endTime   = Carbon::parse($request->end_time)->setTimezone('Asia/Riyadh');
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid date/time format'
            ], 422);
        }

        
        if ($endTime->lte($startTime)) {
            return response()->json([
                'status' => 'error',
                'message' => 'End time must be after start time'
            ], 422);
        }

        
        $client = $this->getClient();
        $service = new \Google_Service_Calendar($client);

        
        $event = new \Google_Service_Calendar_Event([
            'summary' => $request->title ?? 'Demo Session',
            'start' => [
                'dateTime' => $startTime->toRfc3339String(),
                'timeZone' => 'Asia/Riyadh',
            ],
            'end' => [
                'dateTime' => $endTime->toRfc3339String(),
                'timeZone' => 'Asia/Riyadh',
            ],
            'conferenceData' => [
                'createRequest' => [
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    'requestId' => uniqid(), // unique ID for Google Meet
                ],
            ],
        ]);

        try {
           
            $createdEvent = $service->events->insert(
                'primary',
                $event,
                ['conferenceDataVersion' => 1]
            );

           
            $meetLink = null;
            if ($createdEvent->getConferenceData()) {
                foreach ($createdEvent->getConferenceData()->getEntryPoints() as $entry) {
                    if ($entry->getEntryPointType() === 'video') {
                        $meetLink = $entry->getUri();
                        break;
                    }
                }
            }

            
            return response()->json([
                'status' => 'success',
                'data' => [
                    'meet_link' => $meetLink,
                    'event_id'  => $createdEvent->getId(),
                    'start'     => $startTime->toDateTimeString(),
                    'end'       => $endTime->toDateTimeString(),
                ],
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Google Meet creation failed: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Google Meet creation failed',
            ], 500);
        }
    }

    public function bookDemoSessionteacher1(Request $request)
    {
        $loginuser = JWTAuth::parseToken()->authenticate();

        // Validate input
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i:s',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $startDateTime = Carbon::parse($request->start_date . ' ' . $request->start_time);
        $tomorrow = Carbon::tomorrow();
        $oneMonthLater = Carbon::now()->addMonth();

        if ($startDateTime->lt($tomorrow)) {
            return response()->json(['message' => 'The start date must be from tomorrow onwards.'], 422);
        }

        if ($startDateTime->gt($oneMonthLater)) {
            return response()->json(['message' => 'The start date must be within one month from today.'], 422);
        }

        // Get or create DemoSession for this teacher
        $demosession = DemoSessionTeacher::firstOrNew(['teacher_id' => $loginuser->id]);

        if ($demosession->exists && $demosession->attempt >= 3) {
            return response()->json(['message' => 'You’ve reached the update limit for this session.'], 403);
        }

        // Set session data
        $demosession->start_date_time = $startDateTime;
        $demosession->end_date_time = $startDateTime->copy()->addDays(2);
        $demosession->duration = 45;
        $demosession->teacher_phone = $loginuser->mobileno;
        $demosession->attempt = $demosession->attempt ? $demosession->attempt + 1 : 1;
        $demosession->created_by = 'trainer';
        $demosession->status = 'scheduled';
        $demosession->timezone = 'Asia/Riyadh';

        try {
            // --- Google Meet creation ---
            $client = $this->getClient();
            $service = new Google_Service_Calendar($client);

            $event = new Google_Service_Calendar_Event([
                'summary' => 'Demo Session',
                'start' => [
                    'dateTime' => $startDateTime->toRfc3339String(),
                    'timeZone' => 'Asia/Riyadh',
                ],
                'end' => [
                    'dateTime' => $demosession->end_date_time->toRfc3339String(),
                    'timeZone' => 'Asia/Riyadh',
                ],
                'conferenceData' => [
                    'createRequest' => [
                        'requestId' => uniqid(),
                    ],
                ],
            ]);

            $createdEvent = $service->events->insert(
                'primary',
                $event,
                ['conferenceDataVersion' => 1]
            );

            // Save the meet link
            $demosession->meet_link = $createdEvent->getHangoutLink();
            $demosession->save();

            // Use the meet link for notifications
            $meetLink = $demosession->meet_link;
            $startDate = $request->start_date;
            $startTime = $request->start_time;

            $this->sendMeetLinkViaSms($loginuser, $meetLink, $startDate, $startTime);
            $this->sendMeetLinkViaEmail($loginuser, $meetLink, $startDate, $startTime);

            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully with Google Meet link',
                'data' => $demosession,
                'meet_link' => $meetLink,
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Failed to create Google Meet link for DemoSession ID ' . $demosession->id . ': ' . $e->getMessage());

            // Save session anyway, meet_link remains null
            $demosession->save();

            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully (Google Meet link creation failed)',
                'data' => $demosession,
                'meet_link' => null,
            ], 200);
        }
    }


    public function bookDemoSessionteacher(Request $request)
    {

        $loginuser = JWTAuth::parseToken()->authenticate();

        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i:s',
        ]);

        $startDateTime = Carbon::parse($request->start_date . ' ' . $request->start_time);
        $tomorrow = Carbon::tomorrow();
        $oneMonthLater = Carbon::now()->addMonth();

        // Custom validation for range
        if ($startDateTime->lt($tomorrow)) {
            return response()->json([
                'message' => 'The start date must be from tomorrow onwards.'
            ], 422);
        }

        if ($startDateTime->gt($oneMonthLater)) {
            return response()->json([
                'message' => 'The start date must be within one month from today.'
            ], 422);
        }


        $demosession = DemoSessionTeacher::where('teacher_id', $loginuser->id)->first();
        if ($demosession) {

            if ($demosession->attempt == 3) {
                return response()->json([
                    'message' => 'You’ve reached the update limit for this session.',
                ], 403);
            }
        }
        if (!$demosession) {
            $demosession = new DemoSessionTeacher(); // No existing session, create a new one
            $demosession->teacher_id = $loginuser->id;
        }

        // Either way, update the values (whether new or existing)

        $demosession->start_date_time = $startDateTime;
        $demosession->end_date_time = $startDateTime->copy()->addDays(2);
        $demosession->duration = 45;
        $demosession->teacher_phone = $loginuser->mobileno;
        if ($demosession->attempt) {
            $demosession->attempt += 1;
        }
        $demosession->created_by = 'Teacher';
        $demosession->status = "scheduled";
        $demosession->timezone = 'Asia/Riyadh';

        try {
            $meetData = $this->create(new Request([
                'start_time' => $startDateTime,
                'end_time' => $startDateTime->copy()->addDays(2),
                'title' => 'Demo Session',
            ]));
            $demosession->meet_link = $meetData['data']['meet_link'];
            $demosession->save();
            $startDate = $request->start_date;
            $startTime = $request->start_time;
            $this->sendMeetLinkViaSms($loginuser, $meetData['data']['meet_link'], $startDate, $startTime);
            $this->sendMeetLinkViaEmail($loginuser, $meetData['data']['meet_link'], $startDate, $startTime);
            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully with Google Meet link',
                'data' => $demosession,
                'meet_link' => $meetData['data']['meet_link'],
            ], 200);
        } catch (\Exception $e) {
            // Log the error but don't fail the booking
            \Log::error('Failed to create Google Meet link for DemoSession ID ' . $demosession->id . ': ' . $e->getMessage());
            return response()->json([
                'status' => 200,
                'message' => 'DemoSession Scheduled successfully (Google Meet link creation failed)',
                'data' => $demosession,
                'meet_link' => null,
            ], 200);
        }
    }


    public function sessionDetailteacher()
    {
        $loginuser = JWTAuth::parseToken()->authenticate();

        // Fetch the current user's session
        $session = DemoSessionTeacher::where('teacher_id', $loginuser->id)->first();

        if (!$session) {
            return response()->json([
                'status' => 404,
                'message' => 'No demo session found for the current user.',
            ], 404);
        }

        return response()->json([
            'status' => 200,
            'message' => 'Demo session retrieved successfully.',
            'data' => $session,
        ]);
    }
}