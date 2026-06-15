<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UserGoal extends Model
{
    protected $hidden = [
        'user_id', 'deleted_at', 'created_at', 'updated_at'
    ];
    
    public function goal()
    {
        return $this->belongsTo(Goal::class, 'goal_id');
    }

    public function goaldata()
    {
        return $this->belongsTo(Goal::class, 'goal_id', 'id');
    }
}
