<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderRating extends Model
{
    public function rating_food_attribute()
    {
        return $this->hasMany('App\OrderRatingFoodAttributes');
    }

    public function rating_delivery_attribute()
    {
        return $this->hasMany('App\OrderRatingDeliveryAttribute');
    }

    public function order()
    {
        return $this->belongsTo('App\Order','order_id');
    }
}
