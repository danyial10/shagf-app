<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class StripePaymentLog extends Model
{   protected $table       = 'stripe_payment_logs';

    protected $fillable    = [
        'order_id', 'payment_gateway',  'total', 'reference_id',
        'response', 'payment_status', 
    ];
}
