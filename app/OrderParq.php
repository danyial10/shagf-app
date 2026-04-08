<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderParq extends Model
{
    protected $table = 'order_parqs';
    protected $guarded = false;

    public function children()
    {
        return $this->hasMany(OrderChild::class, 'order_id', 'order_id');
    }
}
