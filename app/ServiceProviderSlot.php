<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ServiceProviderSlot extends Model
{
    protected $guarded = [];
    public function serviceProvider()
    {
        return $this->belongsTo('App\User','service_provider_id');
    }
    
    public function userAddress()
    {
        return $this->belongsTo('App\User_address','address_id');
    }
    
    public function order()
    {
        return $this->belongsTo('App\Order','order_id');
    }
    
    public function customer()
    {
        return $this->belongsTo('App\User','user_id');
    }

    public function user_Address()
    {
        return $this->belongsTo(User_address::class, 'user_id'); // Adjust 'user_id' to the correct foreign key
    }
    public function orderItems()
    {
        return $this->hasMany(Order_item::class);
    }
    // In the ServiceProviderSlot model
    public function cake()
    {
        return $this->belongsTo(Cake::class);
    }

    public function orders()
    {
         return $this->belongsTo(Order::class, 'order_id');
    }
    public function serviceProviderProfile()
    {
        return $this->belongsTo(ServiceProviderProfile::class, 'service_provider_id', 'service_provider_id');
    }

    public function orderf()
    {
        return $this->belongsTo(Order::class, 'order_id', 'id');
    }
    public function customerslot()
    {
        return $this->hasMany(QueueBookedCustomer::class, 'service_provider_slot_id', 'id');
    }
   // public function customerslotadmin()
   //  {
   //      return $this->hasMany(
   //          QueueBookedCustomer::class,
   //          'service_provider_slot_id',
   //          'id'
   //      );
   //  }

    public function customercancelsession()
    {
        return $this->hasMany(ServiceProviderSlot::class, 'user_id', 'user_id')->where('status','cancelled');
    }

    public function customerslotadmin()
    {
        return $this->hasMany(
            QueueBookedCustomer::class,
            'service_provider_slot_id', // FK in queue table
            'id'                        // PK in slots table
        );
    }



}