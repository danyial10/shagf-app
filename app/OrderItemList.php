<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderItemList extends Model
{
    public function order_item_list_attribute_relation()
    {
        return $this->hasMany('App\OrderItemListAttribute');
    }
}
