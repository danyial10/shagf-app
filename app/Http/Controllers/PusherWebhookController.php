<?php

namespace App\Http\Controllers;
use App\ServiceProviderSlot;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Events\TrainerLocationUpdated;

class PusherWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('Pusher Subscription Count Webhook received', $payload);

        // No events, exit early
        if (!isset($payload['events']) || !is_array($payload['events'])) {
            return response()->json(['status' => 'no events']);
        }

        foreach ($payload['events'] as $event) {

            $channel = $event['channel'] ?? null;
            if (!$channel) continue;

            // Extract sessionId from channel name: trainer.session.{sessionId}
            if (preg_match('/trainer\.session\.(\d+)/', $channel, $matches)) {
                $sessionId = $matches[1];

                $session = ServiceProviderSlot::find($sessionId);
                if (!$session) continue;

                switch ($event['name']) {

                    case 'channel_occupied':
                        $session->is_customer_connected = 1;
                        $session->save();

                        Log::info("Customer connected to session {$sessionId}");

                        // Send last known trainer location immediately
                        if (!is_null($session->latitude) && !is_null($session->longitude)) {
                            log::info("first time connected",[$session]);
                            broadcast(new TrainerLocationUpdated(
                                $session->trainer_id,
                                $session->last_latitude,
                                $session->last_longitude,
                                $session->id
                            ));
                        }
                        break;

                    case 'channel_vacated':
                        $session->is_customer_connected = 0;
                        $session->save();

                        Log::info("Customer disconnected from session {$sessionId}");
                        break;

                    default:
                        Log::info("Webhook event ignored", ['event' => $event['name']]);
                        break;
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

}
