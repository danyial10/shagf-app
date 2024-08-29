<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OnlinePayment extends Model
{
    public function order()
    {
        return $this->belongsTo('App\Order','order_id');
    }
}
