<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UserLocation extends Model
{
	 protected $table = 'user_location';

    // Allow mass assignment for these fields
    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
    ];
}
