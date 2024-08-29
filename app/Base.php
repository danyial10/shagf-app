<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class Base extends Model
{
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['baseprice'];
    protected $dates = ['deleted_at'];

    public function baseprice()
    {
        return $this->hasMany('App\Base_Price');
    }
}
