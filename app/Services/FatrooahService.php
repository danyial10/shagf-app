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
}



?>