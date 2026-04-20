<?php

namespace App;
use App\Transaction;
use Illuminate\Database\Eloquent\Model;

class Wallet extends Model
{
    protected $table = "wallet";
    protected $fillable = [
        'user_id',
        'balance',
        'description',
        'type',
        'amount',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
