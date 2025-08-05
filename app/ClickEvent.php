<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class ClickEvent extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];


}
