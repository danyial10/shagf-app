<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cake_attribute extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];
    protected $hidden = array('created_at', 'updated_at');
}
