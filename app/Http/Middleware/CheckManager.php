<?php

namespace App\Http\Middleware;

use Closure;
use JWTAuth;
use JWTAuthException;
class CheckManager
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
        if($user->type=='4')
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
