<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = "transactions";

    protected $fillable = [
        'amount',
        'type',
        'description',
        "wallet_id",
        "payment_id",
        "reference_id",
        "status",
        "payment_url",
        "invoice_id",
        "user_id",
        "title_ar",
        "title",
        "description_ar"

    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class, 'wallet_id', 'id');
    }
}