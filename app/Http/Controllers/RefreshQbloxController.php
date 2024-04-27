<?php

namespace App\Http\Controllers;

use App\Helpers\QuickBlox;
use App\SettingsModule;
use App\UserExternal;

use JWTAuth;
use Illuminate\Support\Facades\Log;

use App\Http\Controllers\ApiBaseController as ApiBaseController;

class RefreshQbloxController extends ApiBaseController
{
    public function refresh()
    {
        $user = JWTAuth::parseToken()->toUser();
        
        // qblox
            Log::info('qblox initi');
            // Check qblox module is active
            $quickBloxActive = SettingsModule::query()
                ->where('name', 'quickblox')
                ->where('status', 'inactive')->first();

            if ($quickBloxActive) {
                try {
                    // check user already registered on qblox
                    $qbID = UserExternal::where('user_id',$user->id)->first();
                    if($qbID) {
                        Log::info('qblox login');
                        $data = (new QuickBlox())->userLogin($user);
                        Log::info('qblox login data', [$data]);
                    } else {
                        Log::info('qblox create');
                        $data = (new QuickBlox())->createUser($user);
                        Log::info('qblox login data', [$data]);
                    }
                    
                } catch (\Exception $e) {
                    logger()->error($e->getMessage(), ["exception" => $e]);
                }
            }

            $user['qbToken'] = isset($data['session']['token']) ? $data['session']['token'] : null;
        
            $user['qbID'] = isset($data['session']['user_id']) ? $data['session']['user_id'] : null;
            Log::info('qblox login user', [$user]);

        return response()->json([
		    
                'status' => 'ok',
                'statuscode'    => '402',
                'message' => 'refreshed successfully',
                'data'    => $user
		   
        ]);
    }
}