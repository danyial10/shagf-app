<?php

namespace App\Http\Controllers;

use App\Goal;
use App\UserType;
use App\Userpermission;
use JWTAuth;
use Illuminate\Http\Request;
use Validator;

class GoalController extends CommonController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Goal  $goal
     * @return \Illuminate\Http\Response
     */
    public function show(Goal $goal)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Goal  $goal
     * @return \Illuminate\Http\Response
     */
    public function edit(Goal $goal)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Goal  $goal
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Goal $goal)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Goal  $goal
     * @return \Illuminate\Http\Response
     */
    public function destroy(Goal $goal)
    {
        //
    }
    
    public function goals(Request $request)
    {
        $goals = Goal::where('status', 'active')
                ->where(function ($query) {
                    $query->whereNull('app_type')
                          ->orWhere('app_type', 'Fitness');
                })
                ->get();
       
        
        return  $this->sendOk($goals,'Goals fetched Successfully', '200');
    }
     public function edugoals(Request $request)
    {
        $goals = Goal::where('status', 'active')
                 ->where('app_type', 'Education')
                 ->get();
       
        
        return  $this->sendOk($goals,'Goals fetched Successfully', '200');
    }
    
    public function adminGoalsList(Request $request) {
        $goals = Goal::where('status', '<>', 'pending')->where('app_type',$request->app_type)->get();

        
        return  $this->sendOk($goals,'Goals fetched Successfully', '200');
    }
    
    public function adminGoal($goal_id) {
        $goal = Goal::where('id', $goal_id)->first();
        
        return  $this->sendOk($goal,'Goals fetched Successfully', '200');
    }
    
    public function adminUpdateGoal(Request $request, $goal_id) {
        $validator = Validator::make($request->all(), [
            'title' => 'max:255|string',
            'title_ar' => 'max:255|string',
            'status' => 'in:active,inactive',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $goal = Goal::find($goal_id);
        if(!$goal){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','goals')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $goal->title = $request->title;
        $goal->title_ar = $request->title_ar;
        $goal->image = $request->image;
        $goal->status = $request->status;
        $goal->app_type = $request->app_type;
        $saved = $goal->save();
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Updated Successfully','304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request','308');
    }
    
    public function adminGoalStatusUpdate(Request $request, $goal_id)
    {   
        $validator = Validator::make($request->all(), [
            'status'        => 'in:active,inactive',
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        
        $goal = Goal::find($goal_id);
        if(!$goal){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','goals')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }


        $goal->status = $request->status;
        $saved = $goal->save();
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Updated Successfully','304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request','308'); 
 
    }
    
    public function adminAddGoal(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           'title' => 'required|max:255|string',
           'title_ar' => 'required|max:255|string',
            'status' => 'in:active,inactive',
            'image' => [ 'required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','goals')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }


        $goal = new Goal;
        $goal->title = $request->title;
        $goal->title_ar = $request->title_ar;
        $goal->image = $request->image;
        $goal->status = $request->status;
        $goal->app_type = $request->app_type;
        $saved = $goal->save();

       
        
        if ($saved) {
            return  $this->sendOk($goal,'goal Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
}
