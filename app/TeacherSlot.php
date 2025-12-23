<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class TeacherSlot extends Model
{
    protected $table = "teacher_slot";

    public function customerslotteacher()
    {
        return $this->hasMany(QueueBookedTeacher::class, 'teacher_slot_id', 'id');
    }
}

?>