<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainerChangerequest extends Model
{
    protected $table = "trianer_change_request";

    public function user()
    {

        return $this->belongsTo(User::class, 'user_id');
    }

    public function orders()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

}
