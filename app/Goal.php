<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Goal extends Model
{
    protected $hidden = [
        'user_id', 'deleted_at', 'created_at', 'updated_at'
    ];
    
    public function userGoals()
    {
        return $this->hasMany('App\UserGoal');
    }
}
