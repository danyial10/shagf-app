<?php

namespace App\Services;
use GuzzleHttp\Client;


class FatrooahService
{
    protected $client;
    protected $baseUrl;
    protected $merchantId;
    protected $apiKey;

    public function __construct()
    {
        $this->baseUrl = config('services.fatrooah.base_url');
        $this->merchantId = config('services.fatrooah.merchant_id');
        $this->apiKey = config('services.fatrooah.api_key');
        $this->client = new Client(['base_uri' => $this->baseUrl]);

        
    }

    public function createPayment($amount, $description, $callbackUrl)
    {
        $response = $this->client->post('/payments', [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
            ],
            'form_params' => [
                'merchant_id' => $this->merchantId,
                'amount' => $amount,
                'description' => $description,
                'callback_url' => $callbackUrl,
            ],
        ]);

        return json_decode($response->getBody(), true);
    }

    public function verifyPayment($transactionId)
    {
        $response = $this->client->get("/payments/verify/{$transactionId}", [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Accept' => 'application/json',
            ],
        ]);

        return json_decode($response->getBody(), true);
    }

    public function refund1($tracking_id, $amount)
    {
        try {
            $url = "https://api.myfatoorah.com/v2/MakeRefund";

            $data = [
                "KeyType" => "PaymentId",
                "Key" => $tracking_id,
                "Amount" => $amount,
                "Comment" => "Refund to wallet"
            ];

            $headers = [
                "Authorization: Bearer " . env('MYFATOORAH_TOKEN'),
                "Content-Type: application/json"
            ];

            dd($headers);
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $result = curl_exec($ch);
            $response = json_decode($result, true);

            if (isset($response['IsSuccess']) && $response['IsSuccess']) {
                return ['success' => true];
            }

            return ['success' => false, 'error' => $response];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
}



?>