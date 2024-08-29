<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class Topping extends Model
{
    
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['toppingprices'];
    protected $dates = ['deleted_at'];

    public function toppingprices()
    {
        return $this->hasMany('App\Topping_Price','topping_id','id');
    }
}
