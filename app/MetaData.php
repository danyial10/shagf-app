<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class MetaData extends Model
{
    use SoftDeletes;


    protected $table = 'meta_datas';
    protected $dates = ['deleted_at'];
}
