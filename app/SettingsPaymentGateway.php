<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SettingsPaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'status'
    ];

    const RAZORPAY = "razorpay";
    const CCAVENUE = "ccavenue";
    const STRIPE = "stripe";
    const FEDERAL_BANK = "federal_bank";
    const NETWORK_PAYMENT = "network_payment";
}
