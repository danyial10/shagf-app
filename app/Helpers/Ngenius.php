<?php


namespace App\Helpers;


use Exception;
use Illuminate\Http\Request;
use stdClass;

class Ngenius
{

    public function generatePaymentLink()
    {
        $outletRef 	 	 = config('services.ngenius.outlet_ref');
        $apikey 		 = config('services.ngenius.api_key');

        $action = 'SALE';
        $amount = 1*100;
        $currency = 'INR';
        $email = "sample@gmail.com";


        $idServiceURL  = "https://identity.sandbox.ngenius-payments.com/auth/realms/ni/protocol/openid-connect/token";           // set the identity service URL (example only)
        $txnServiceURL = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/".$outletRef."/orders";


        $tokenHeaders  = array("Authorization: Basic ".$apikey, "Content-Type: application/x-www-form-urlencoded");
        $tokenResponse = $this->invokeCurlRequest("POST", $idServiceURL, $tokenHeaders, http_build_query(array('grant_type' => 'client_credentials')));

        $access_token  = $tokenResponse->access_token;


        $order = array();

        $order['action'] 				 	  = $action;
        $order['amount']['currencyCode'] 	  = $currency;
        $order['amount']['value'] 		 	  = $amount;
        $order['emailAddress'] 			 	  = $email;

        $order = json_encode($order);
        $orderCreateHeaders  = array("Authorization: Bearer ".$access_token, "Content-Type: application/vnd.ni-payment.v2+json", "Accept: application/vnd.ni-payment.v2+json");
        $orderCreateResponse = $this->invokeCurlRequest("POST", $txnServiceURL, $orderCreateHeaders, $order);

        return $paymentLink = $orderCreateResponse->_links->payment->href;
    }

    public function reference($request)
    {
        $outletRef 	 	 = config('services.ngenius.outlet_ref');
        $apikey 		 = config('services.ngenius.api_key');


        if ($request->filled('reference')) {
            $orderReference = $request->get('reference');
            $orderReference = $request;
            $idServiceURL    = "https://identity.sandbox.ngenius-payments.com/auth/realms/ni/protocol/openid-connect/token";           // set the identity service URL (example only)
            $residServiceURL = "https://api-gateway.sandbox.ngenius-payments.com/transactions/outlets/".$outletRef."/orders/".$orderReference;


            $tokenHeaders    = array("Authorization: Basic ".$apikey, "Content-Type: application/x-www-form-urlencoded");
            $tokenResponse   = $this->invokeCurlRequest("POST", $idServiceURL, $tokenHeaders, http_build_query(array('grant_type' => 'client_credentials')));
            $access_token 	 = $tokenResponse->access_token;

            $responseHeaders  = array("Authorization: Bearer ".$access_token, "Content-Type: application/vnd.ni-payment.v2+json", "Accept: application/vnd.ni-payment.v2+json");
            $orderResponse 	  = $this->invokeCurlRequest("GET", $residServiceURL, $responseHeaders, '');

            return json_encode($orderResponse);
        }


    }



    public function invokeCurlRequest($type, $url, $headers, $post, $json = null)
    {

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        if ($type == "POST" || $type == "PUT") {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            if ($type == "PUT") {
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
            }
        }

        $server_output = curl_exec ($ch);

        info($server_output);

        return json_decode($server_output);

    }
}