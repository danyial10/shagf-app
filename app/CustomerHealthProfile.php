<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CustomerHealthProfile extends Model
{
    protected $fillable = [
        'user_id',
        "service_provider_id",
        'right_arm_circumference',
        'left_arm_circumference',
        'chest_circumference',
        'waistline',
        'abdominal_circumference',
        'hip_or_pelvis_circumference',
        'left_thigh_circumference',
        'right_thigh_circumference',
        'height',
        'weight',
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
