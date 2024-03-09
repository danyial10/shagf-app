<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PaymentsDetail extends Model
{
    protected $table = 'payments_details';
    protected $guarded = false;

    public function order()
    {
        return $this->belongsTo('App\Order','order_id');
    }
}
