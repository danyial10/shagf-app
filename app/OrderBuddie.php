<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderBuddie extends Model
{
    protected $table = 'order_buddies';
    protected $guarded = false;
    
    public function countrycode()
    {
        return $this->belongsTo('App\Country_code','country_code_id');
    }
}
