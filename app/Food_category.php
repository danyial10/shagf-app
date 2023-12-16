<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class Food_category extends Model
{
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['food_items'];
    protected $dates = ['deleted_at']; 
    public function food_items()
    {
        return $this->hasMany('App\Food_item');
    }
}
