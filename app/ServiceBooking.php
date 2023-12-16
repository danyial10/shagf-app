<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ServiceBooking extends Model
{
    protected $guarded = [];

    const STATUS_PENDING = 'pending';

    public function customer()
    {
        return $this->belongsTo(USer::class, 'user_id');
    }

    public function service()
    {
        return $this->belongsTo(Services::class);
    }

    public function userExternal()
    {
        return $this->belongsTo(UserExternal::class, 'user_id', 'user_id');
    }

    public function doctors()
    {
        return $this->belongsToMany(User::class, 'booking_doctors', 'service_booking_id', 'doctor_id')->with('userExternals');
    }

    public function bookingDetails()
    {
        return $this->hasMany(BookingDetail::class, 'service_booking_id');
    }

    public function bookingDoctor()
    {
        return $this->hasOne(BookingDoctor::class, 'service_booking_id');
    }
}
