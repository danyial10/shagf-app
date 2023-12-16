<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Food_item extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];

    public function foodcategory()
    {
        return $this->belongsTo('App\Food_category','food_category_id');
    }
}
