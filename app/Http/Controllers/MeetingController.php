<?php

namespace App\Http\Controllers;

use App\DemoSession;
use Illuminate\Http\Request;
use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;
use App\ServiceProviderProfile;
use Illuminate\Support\Facades\Log;
use JWTAuth;

class MeetingController extends Controller
{
    public function bookdemosession(Request $request)
   {

    $loginuser = JWTAuth::parseToken()->authenticate();

      $this->validate($request, [
        'start_date_time' => 'required|date_format:Y-m-d H:i:s',
        'end_date_time' => 'required|date_format:Y-m-d H:i:s|after:start_date_time',
    ]);

    $demosession = new DemoSession();
    $demosession->service_provider_id = $loginuser->id;
    $demosession->start_date_time = $request->start_date_time;
    $demosession->end_date_time = $request->end_date_time;
    $demosession->status = "scheduled";
    $demosession->save();

    try {
        $meetData = $this->create(new Request([
            'start_time' => $request->start_date_time,
            'end_time' => $request->end_date_time,
            'title' => 'Demo Session',
        ]));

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

 private function getClient()
    {
        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google-credentials.json'));
        $client->addScope(Google_Service_Calendar::CALENDAR);
        $client->setRedirectUri(url('/oauth2callback'));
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
}