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
    public function trainergoal()
    {
        return $this->hasMany(ServiceProviderGoal::class, 'service_provider_id', 'service_provider_id');
    }
    public function serviceProviderGoals()
    {
        return $this->hasMany(ServiceProviderGoal::class, 'service_provider_id', 'service_provider_id');
    }
    public function orders()
    {
        return $this->hasMany(Order::class, 'service_provider_id', 'id');
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function trainerzone()
    {
        return $this->hasMany(Assignzone::class, 'service_provider_id', 'service_provider_id');
    }

    public function Assigntrainerzone()
    {
        return $this->hasMany(Assignzone::class, 'service_provider_id', 'service_provider_id');
    }
    

}
