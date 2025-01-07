<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ServiceProviderGoal extends Model
{
    public function goal()
    {
        return $this->belongsTo(Goal::class, 'goal_id', 'id');
    }
}
