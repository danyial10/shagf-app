<?php

 return
array(

    'fcm' => array(
        'environment' =>'production',
        'serverKey'      =>env('FCM_SERVER_KEY'),
        'service'     =>'fcm'
    ),
    'ChickingIOS' => array(
        'environment' =>'production',
        'apiKey'      =>'',
        'service'     =>'fcm'
    ),
    'ccavenue_uae' => array(
        "CCAVENUE_UAE_MID" => env('CCAVENUE_UAE_MID'),
        "CCAVENUE_UAE_KEY" => env('CCAVENUE_UAE_KEY'),
        "CCAVENUE_UAE_CODE" => env('CCAVENUE_UAE_CODE')
    )
 );
