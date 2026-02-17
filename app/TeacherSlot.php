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
    public function Teacher()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id', 'id');
    }
    public function userAddress()
    {
        return $this->belongsTo(User_address::class, 'address_id', 'id');
    }
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
    public function teacherdetail()
    {
        return $this->belongsTo(User::class, 'teacher_id', 'id');
    }
    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function demoSessionteacher() {
        return $this->hasOne(DemoSessionTeacher::class, 'teacher_id', 'id');
    }

    public function customerslotadminteacher()
    {
        return $this->hasMany(
            QueueBookedCustomer::class,
            'teacher_slot_id', // FK in queue table
            'id'                        // PK in slots table
        );
    }
}

?>