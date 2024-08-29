<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FavoriteProduct extends Model
{
    public function cakes()
    {
        return $this->hasMany('App\Cake','id','cake_id');
    }
}
