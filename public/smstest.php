<?php

// Initialize cURL session
$curl = curl_init();

// Set the URL of the API endpoint
$url = 'https://saudi.mshastra.com/sendurl.aspx?user=SAUDIGYMTR&pwd=Dd@335tThd&senderid=ShagfApp&CountryCode=966&mobileno=592826928&msgtext=test&smstype=0';

// Set cURL options
curl_setopt($curl, CURLOPT_URL, $url); // Set the URL
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true); // Return response as a string
curl_setopt($curl, CURLOPT_FOLLOWLOCATION, true); // Follow any redirects
curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false); // Disable SSL certificate verification (insecure)
// You can add more options here as needed

// Execute the cURL request and fetch response
$response = curl_exec($curl);

// Check for errors
if ($response === false) {
    // Handle cURL error
    $error = curl_error($curl);
    // Handle the error, log it, etc.
} else {
    // API call successful, process response
    // $response contains the response from the API
    echo $response;
}

// Close cURL session
curl_close($curl);
