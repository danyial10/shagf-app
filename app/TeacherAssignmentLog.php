<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherAssignmentLog extends Model
{
    protected $table = "teacher_assignment_log";
    protected $fillable = ['teacher_id', 'zone_id', 'assigned_at'];
}
