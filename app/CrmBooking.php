<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CrmBooking extends Model
{
    protected $table = 'crm_bookings';

    public $timestamps = false;

    protected $fillable = [
        'customer_id', 'rep_user_id', 'session_date', 'status', 'created_at',
    ];
}
