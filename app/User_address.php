<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class User_address extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];
    protected $table = "user_addresses";
    protected $hidden = array('created_at', 'updated_at');
    public function areaDetails()
    {
        return $this->belongsTo('App\DeliveryArea','area_id');
    }
    
    public function stores()
    {
        return $this->belongsTo('App\Branch','store_id');
    }
    
    public function country()
    {
        return $this->belongsTo(Country_code::class, 'country_code_id');
    }
}
