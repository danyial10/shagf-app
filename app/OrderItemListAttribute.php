<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderItemListAttribute extends Model
{
    public function order_item_list_attribute_value_relation()
    {
        return $this->hasMany('App\OrderItemListAttributeValue');
    }

    public function order_item_list_attribute_value_relation_withselected()
    {
        return $this->hasMany('App\OrderItemListAttributeValue')->where('qty','>',0);
    }
}
