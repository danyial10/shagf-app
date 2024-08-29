<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceableLocation extends Model
{
    use SoftDeletes;

    protected $fillable = ['title', 'lat', 'long', 'distance', 'status'];

    protected $dates = ['deleted_at'];
}
