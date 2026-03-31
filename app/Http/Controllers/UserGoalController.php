<?php

namespace App\Http\Controllers;

use App\Goal;

use Illuminate\Http\Request;
use JWTAuth;

class UserGoalController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $goals = Goal::where('status', 'active')
            ->where(function ($query) use ($request) {
                $query->whereNull('app_type')
                      ->orWhere('app_type', $request->app_type);
            })
            ->with(['userGoals' => function($query) use ($user){
                $query->where('user_goals.user_id', $user->id);
            }])
            ->get();
        $data = array();
        if($goals->isNotEmpty()) {
            $data['goals'] = $goals;
            $data['custom'] = optional($user->userprofile)->custom_goal;
            return $this->sendOk($data, 'Goals fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Goals available', '302');
        }
    }
    public function eduindex(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $goals = Goal::where('status', 'active')->where('app_type','Education')

            //->with('userGoals')
            ->with(['userGoals' => function($query) use ($user){
                $query->where('user_goals.user_id', $user->id);
            }])
                       ->get();
        $data = array();
        if($goals->isNotEmpty()) {
            $data['goals'] = $goals;
            $data['custom'] = optional($user->userprofile)->custom_goal;
            return $this->sendOk($data, 'Goals fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Goals available', '302');
        }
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
     * @param  \App\UserGoal  $userGoal
     * @return \Illuminate\Http\Response
     */
    public function show(UserGoal $userGoal)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\UserGoal  $userGoal
     * @return \Illuminate\Http\Response
     */
    public function edit(UserGoal $userGoal)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\UserGoal  $userGoal
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, UserGoal $userGoal)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\UserGoal  $userGoal
     * @return \Illuminate\Http\Response
     */
    public function destroy(UserGoal $userGoal)
    {
        //
    }
}
