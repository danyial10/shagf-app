<?php

namespace App\Http\Controllers;

use App\Helpers\QuickBlox;
use JWTAuth;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class RefreshQbloxController extends ApiBaseController
{
    public function refresh()
    {
        $data = null;
        $user = JWTAuth::parseToken()->toUser();
        
        try {
            $session = (new QuickBlox())->userLogin($user);
            $data['qbToken'] = isset($session['session']['token']) ? $session['session']['token'] : null;
            $data['qbID'] = isset($session['session']['user_id']) ? $session['session']['user_id'] : null;

        } catch (\Exception $e) {
            logger()->error($e->getMessage(), ["exception" => $e]);
            return $this->sendNotOk('Error loggin ' . $e, '304');
        }

        return $this->sendOk($data, 'Token fetched Successfully', '201');
    }
}