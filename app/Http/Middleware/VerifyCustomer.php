<?php

namespace App\Http\Middleware;

use App\User;
use Closure;
use JWTAuth;
use Illuminate\Auth\AuthenticationException;


class VerifyCustomer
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
        $token = $request->header('token');

        if (empty($token)) {
            return response()->json(['error' => 'Unauthenticated.'], 401);
        }

        try {
            $user = JWTAuth::authenticate($token);
        } catch (\Exception $exception) {
            return response()->json(['error' => 'User not found.'], 401);
        }

        return $next($request);
    }
}
