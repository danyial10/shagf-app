<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BookingDoctor extends Model
{
    protected $guarded = [];
    
    public function serviceBooking()
    {
        return $this->belongsTo(ServiceBooking::class , 'service_booking_id', 'id')->with('customer', 'bookingDetails', 'userExternal', 'customer.userprofile');
    }
}
