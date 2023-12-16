<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Topping_Price extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];
}
