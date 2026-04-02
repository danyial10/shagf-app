<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderItemListAddon extends Model
{
    protected $fillable = [
        'order_item_id',
        'price',
        // add other columns you want mass assignable, e.g. 'title', 'code', 'qty'
    ];
    public function order_item()
    {
        return $this->belongsTo('App\Order_item','order_item_id','id');
    }
}
