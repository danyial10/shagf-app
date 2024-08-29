<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderReturn extends Model
{
   protected $fillable = ['order_id','user_id','return_status','order_setting_return_reason_id'];

   public function returnHistory(){
      return $this->hasMany('App\ReturnHistory','return_id','id');
   }
   
   public function returnItems(){
      return $this->hasMany('App\OrderReturnItem','order_return_id','id');
   }
   public function order(){
      return $this->belongsTo('App\Order','order_id','id');
   }
   public function user(){
      return $this->belongsTo('App\User','user_id','id');
   }
}
