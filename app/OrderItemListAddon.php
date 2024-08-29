<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderItemListAddon extends Model
{
    public function order_item()
    {
        return $this->belongsTo('App\Order_item','order_item_id','id');
    }
}
