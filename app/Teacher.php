<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Teacher extends Model
{
    protected $table = "teacherprofile";

    protected $fillable = [
        'name',
        'name_ar',
        'email',
        'designation',
        'description',
        'type',
        'gender',
        'photo',
        'govt_id',
        'dob',
        'country_code_id',
        'address',
        'category',
        'latitude',
        'longitude',
        'capacity',
        'radius',
        'min_age',
        'max_age',
        'allow_free_session',
        'user_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}

?>