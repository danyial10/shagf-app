<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Google_Client;
use Google_Service_Calendar;
use Google_Service_Calendar_Event;
use Google_Service_Calendar_EventDateTime;
class GoogleCalendarController extends Controller
{
    private function getClient()
    {
        $client = new \Google_Client();
        $client->setAuthConfig(storage_path('app/google-credentials.json'));
        $client->addScope(\Google_Service_Calendar::CALENDAR);
        $client->setRedirectUri(route('oauth2callback'));
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        $tokenPath = storage_path('app/google-token.json');

        if (file_exists($tokenPath)) {
            $accessToken = json_decode(file_get_contents($tokenPath), true);
            $client->setAccessToken($accessToken);

            // Check if token is expired
            if ($client->isAccessTokenExpired()) {
                if ($client->getRefreshToken()) {
                    $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
                    file_put_contents($tokenPath, json_encode($client->getAccessToken()));
                } else {
                    throw new \Exception('Refresh token missing. Please re-authenticate.');
                }
            }
        }

        return $client;
    }



    public function redirectToGoogle()
    {
        $client = $this->getClient();
        return redirect($client->createAuthUrl());
    }

    public function handleGoogleCallback(Request $request)
    {
        $client = $this->getClient();
        $client->authenticate($request->get('code'));
        session(['google_token' => $client->getAccessToken()]);
        return redirect('/create-meet');
    }

    public function createMeetEvent()
    {
        $client = $this->getClient();
        $client->setAccessToken(session('google_token'));

        $service = new Google_Service_Calendar($client);

        $event = new Google_Service_Calendar_Event([
            'summary' => 'Test Google Meet',
            'start' => ['dateTime' => now()->addHour()->toRfc3339String(), 'timeZone' => 'Asia/Karachi'],
            'end' => ['dateTime' => now()->addHours(2)->toRfc3339String(), 'timeZone' => 'Asia/Karachi'],
            'conferenceData' => [
                'createRequest' => [
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                    'requestId' => 'some-random-id-' . time(),
                ],
            ],
        ]);

        $event = $service->events->insert('primary', $event, ['conferenceDataVersion' => 1]);

        $meetLink = $event->getConferenceData()->getEntryPoints()[0]->getUri();

        return response()->json([
            'status' => 'success',
            'meet_link' => $meetLink,
            'event_id' => $event->id,
            'start' => $event->start->dateTime,
            'end' => $event->end->dateTime,
        ]);
    }
}