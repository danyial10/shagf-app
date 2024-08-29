<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ServiceProviderProfile extends Model
{
    const TYPE_JUNIOR = 'inhouse';
    protected $guarded = false;
    
    public function nationality()
    {
        return $this->belongsTo('App\Country_code','country_code_id');
    }
}
