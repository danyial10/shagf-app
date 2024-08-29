<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name', 'email', 'mobile', 'city', 'nationality', 'gender', 'dob', 'address'
    ];
}
