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
        return $this->belongsTo(User::class,'service_provider_id','id');
    }
    public function trainerzone()
    {
        return $this->hasMany(Assignzone::class, 'service_provider_id', 'service_provider_id');
    }

    public function Assigntrainerzone()
    {
        return $this->hasMany(Assignzone::class, 'service_provider_id', 'service_provider_id');
    }

    public function trainercity()
    {
        return $this->hasMany(Assigncity::class, 'service_provider_id', 'service_provider_id');
    }

    public function assignCity()
    {
        // This defines a relationship where each ServiceProviderProfile belongs to one City
        return $this->belongsTo(City::class, 'city_id');
    }
    

    public function serviceProviderProfile() {
        return $this->hasOne(ServiceProviderProfile::class);
    }

    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class, 'service_provider_id', 'id');
    }


}