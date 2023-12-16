<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CardOrder extends Model
{
    protected $fillable = ['user_id','order_id','amount','response','status'];

 public function payment_details()
 {
     return $this->hasMany('App\FbCardPayment','order_number');
 }

 public function user()
{
    return $this->belongsTo('App\User');
}

}
