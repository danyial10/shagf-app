<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class TeacherGoal extends Model
{
    protected $table = "teacher_goal";

    public function goal()
    {
        return $this->belongsTo(Goal::class, 'goal_id', 'id');
    }
   
}

?>