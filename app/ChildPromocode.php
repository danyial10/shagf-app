<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class ChildPromocode extends Model
{
    protected $table = "child_promocodes";


    public function orders()
{
    return $this->hasMany(Order::class, 'discount_code', 'code');
}
}

?>