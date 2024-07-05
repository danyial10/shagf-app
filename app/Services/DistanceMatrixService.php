<?php
namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;
use Carbon\CarbonInterval;

class DistanceMatrixService
{
    protected $client;
    protected $apiKey;

    public function __construct()
    {
        $this->client = new Client();
        $this->apiKey = env('GOOGLE_MAPS_API_KEY');
    }

    public function getTravelTime($fromLat, $fromLng, $toLat, $toLng, $mode = 'driving')
    {
        $url = 'https://maps.googleapis.com/maps/api/distancematrix/json';
        
        try {
            $query = [
                'origins' => $fromLat . ',' . $fromLng,
                'destinations' => $toLat . ',' . $toLng,
                'mode' => $mode,
                'key' => $this->apiKey,
            ];

            Log::debug('Google Maps API request URL: ' . $url);
            Log::debug('Google Maps API request query: ', $query);

            $response = $this->client->get($url, [
                'query' => $query
            ]);

            $data = json_decode($response->getBody(), true);

            if (isset($data['error_message'])) {
                Log::error('Google Maps API error: ' . $data['error_message']);
                return 'Google Maps API error: ' . $data['error_message'];
            }

            if (isset($data['rows'][0]['elements'][0]['status'])) {
                $status = $data['rows'][0]['elements'][0]['status'];
                if ($status != 'OK') {
                    Log::error('Error in response: ' . $status);
                    return 'Error in response: ' . $status;
                }
            }

            if (isset($data['rows'][0]['elements'][0]['duration']['value'])) {
                $durationInSeconds = $data['rows'][0]['elements'][0]['duration']['value'];
                $currentDateTime = \Carbon\Carbon::now();
                $eta = $currentDateTime->addSeconds($durationInSeconds);
            
                return $eta->format('h:i A');
            } else {
                Log::error('Duration value not found in response');
                return 'Duration value not found in response';
            }

        } catch (RequestException $e) {
            Log::error('Request error: ' . $e->getMessage());
            return 'Request error: ' . $e->getMessage();
        } catch (\Exception $e) {
            Log::error('Error: ' . $e->getMessage());
            return 'Error: ' . $e->getMessage();
        }
    }
}
