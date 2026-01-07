<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class AssignzoneTeacher extends Model
{
    protected $table = "assignzone_teacher";

    public function zone()
    {
        return $this->belongsTo(Trainerzone::class, 'zone_id');
    }
    public function teacherdetail()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id', 'teacher_id');
    }
}

?>