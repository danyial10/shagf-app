<?php

namespace App\Helpers;

use GuzzleHttp\Client;

class TinyUrlHelper
{
    public static function shorten($url)
    {
        $client = new Client();
        $response = $client->get("http://tinyurl.com/api-create.php?url={$url}");

        return $response->getBody()->getContents();
    }
}
