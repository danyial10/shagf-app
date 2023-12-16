<?php

namespace App\Http\Middleware;

use Auth;
use Config;
use Closure;
use App\Users_role;
use App\Resource;
use App\Permission;
use App\Admin;
use JWTAuth;
use JWTAuthException;

class CheckDriverUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $user = JWTAuth::parseToken()->toUser();
        if($user->type=='5')
        {
            return $next($request); //pass the request
        }

        $status = [
                'status'=>'notok',
                'statuscode'=>'1005',
                'message'=>'No Access Premission'
            ];
        return response()->json($status);
    }
}
