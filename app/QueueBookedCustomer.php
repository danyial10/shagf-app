<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class QueueBookedCustomer extends Model
{
    protected $table = 'queue_booked_customers';

    // Mass assignable attributes
    protected $fillable = [
        'service_provider_slot_id',
        'user_id',
        'order_id',
        'address_id',
    ];

    // Relationships
    public function serviceProviderSlot()
    {
        return $this->belongsTo(ServiceProviderSlot::class, 'service_provider_slot_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function address()
    {
        return $this->belongsTo(Address::class, 'address_id');
    }
}
