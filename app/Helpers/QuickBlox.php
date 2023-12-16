<?php


namespace App\Helpers;

use App\User;
use App\UserExternal;
use http\Exception\InvalidArgumentException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Rahulreghunath\Textlocal\Textlocal;
use Illuminate\Support\Facades\Log;

class QuickBlox
{
    public function createUser(User $user)
    {
        $applicationId = config('services.quickblox.application_id');
        $authKey = config('services.quickblox.auth_key');
        $authSecret = config('services.quickblox.auth_secret');
        $timeStamp = now()->timestamp;
        $nonce = mt_rand(11111, 99999);
        $data = "application_id={$applicationId}&auth_key={$authKey}&nonce={$nonce}&timestamp={$timeStamp}";
        $signature = hash_hmac('sha1', $data, $authSecret);

        //create QB-token

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'https://api.quickblox.com/session.json');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        $post = [
            'application_id' => $applicationId,
            'auth_key' => $authKey,
            'timestamp' => $timeStamp,
            'nonce' => $nonce,
            'signature' => $signature,
        ];
        $post = json_encode($post);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);

        $headers = array();
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $sessionResponse = curl_exec($ch);
        if (curl_errno($ch)) {
            throw new InvalidArgumentException(curl_error($ch));
        }
        curl_close($ch);


        //end of QB-token


        $phone = optional($user->countrycode)->country_code . $user->mobileno;
        $name = ($user->type == 6) ? $user->userprofile->name : $user->doctorProfile->name;
        $email = ($user->type == 6) ? $user->userprofile->email : $user->doctorProfile->email;
        
        $tags = ($user->type == 6) ? 'customer' : 'doctor';
        $password = Str::random(8);
        $externalUserId = $user->id;
        $sessionResponse =  json_decode($sessionResponse, true);

        if (array_key_exists('session', $sessionResponse)) {
            $qbToken = $sessionResponse['session']['token'];

            //create user in quickblox

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, 'https://api.quickblox.com/users.json');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_POST, 1);

            $post = [
                'user' => [
                    'email' => $email,
                    'password' => $password,
                    'external_user_id' => $externalUserId,
                    'full_name' => $name,
                    'phone' => $phone,
                    'tag_list' => $tags
                ]
            ];
            $post = json_encode($post);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);

            $headers = array();
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'QB-Token: ' . $qbToken;
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

            $userResponse = curl_exec($ch);
            if (curl_errno($ch)) {
                Log::info('qblox error create user', [curl_errno($ch)]);
                throw new InvalidArgumentException(curl_error($ch));
            }
            curl_close($ch);


            $userResponse =  json_decode($userResponse, true);

            if (array_key_exists('user', $userResponse)) {
                $user->qb_password = $password;
                $user->save();

                $userExternal = new UserExternal();
                $userExternal->user_id = $user->id;
                $userExternal->uuid = $userResponse['user']['id'];
                $userExternal->vendor = 'quickblox';
                $userExternal->save();
            }

            //end of QB-token

            $data = [
                "session_response" => $sessionResponse,
                "user_response" => $userResponse
            ];

            return $data;
        }

    }

    public function userLogin(User $user)
    {
        $applicationId = config('services.quickblox.application_id');
        $authKey = config('services.quickblox.auth_key');
        $authSecret = config('services.quickblox.auth_secret');
        $timeStamp = now()->timestamp;
        $nonce = mt_rand(11111, 99999);
        $email = $user->type == 7 ? $user->doctorProfile->email : $user->userprofile->email;
        $password = $user->qb_password;
        $data = "application_id={$applicationId}&auth_key={$authKey}&nonce={$nonce}&timestamp={$timeStamp}&user[email]={$email}&user[password]=$password";
        $signature = hash_hmac('sha1', $data, $authSecret);


        //create user-session

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, 'https://api.quickblox.com/session.json');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        $post = [
            'application_id' => $applicationId,
            'auth_key' => $authKey,
            'timestamp' => $timeStamp,
            'nonce' => $nonce,
            'signature' => $signature,
            'user' => [
                'email' => $email,
                'password' => $password
            ]
        ];
        $post = json_encode($post);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post);

        $headers = array();
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $sessionResponse = curl_exec($ch);
        if (curl_errno($ch)) {
            Log::info('qblox error login user', [curl_errno($ch)]);
            throw new InvalidArgumentException(curl_error($ch));
        }
        curl_close($ch);

        //end of user-session

        return json_decode($sessionResponse, true);

    }

}
