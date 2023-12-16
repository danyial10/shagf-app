<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderReturnItem extends Model
{
    protected $fillable = ['order_return_id','order_item_id','order_setting_return_reason_id',''];

    public function order_item(){
        return $this->belongsTo('App\Order_item','order_item_id','id');
    }
}
