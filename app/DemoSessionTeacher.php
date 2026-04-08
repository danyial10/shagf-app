<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class DemoSessionTeacher extends Model
{
   protected $table = "demo_sessions_teacher";
   protected $casts = [
      'start_date_time' => 'datetime',
      'end_date_time' => 'datetime', // ✅ This fixes the issue
   ];

   protected $fillable = [
        'teacher_id',
        'start_date_time',
        'end_date_time',
        'duration',
        'teacher_phone',
        'attempt',
        'created_by',
        'status',
        'timezone',
        'meet_link',
    ];

   protected $appends = ['start_date', 'start_time']; // 👈 Add this
   public function getStartDateAttribute()
   {
      return optional($this->start_date_time)->format('Y-m-d');
   }

   public function getStartTimeAttribute()
   {
      return optional($this->start_date_time)->format('H:i:s');
   }
   
   
}