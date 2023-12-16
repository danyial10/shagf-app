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
class CheckPermission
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
       
        // $asname = $request->route()->getAction();

        // if($asname["as"])
        // {
        //     $resource = Resource::where('resource_name', '=', $asname["as"])->first(); //fetch resources id from Resources Table by passing the route Name.

        //     if($resource && $request->user()->id)
        //     {
        //         $comments = Users_role::where('user_id', '=', $request->user()->id)->get(); //fetch the all roles id that assigned to the User
        //         if($comments)
        //         {
        //             foreach($comments as $r)
        //             {
        //                 $whereclause = ['role_id' => $r->role_id, 'resource_id' => $resource->id]; //store the resource id and role id for making query.

        //                 $permis = Permission::where($whereclause)->first(); // fetch the rows  which have same role id and resource id

        //                 if(isset($permis->status) && $permis->status==1) //check the status is one
        //                 {
        //                     return $next($request); //pass the request
        //                 }
        //             }
        //         }
        //     }
        // }
       
        $user = JWTAuth::parseToken()->toUser(); 
       if($user->type=='1'||$user->type=='2'||$user->type=='3')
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
