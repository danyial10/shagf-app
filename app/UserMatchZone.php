<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class UserMatchZone extends Model
{
    protected $table = 'user_match_zones';
     public $timestamps = false;

    protected $fillable = [
        'id',
        'user_id',
        'address_id',
        'zone_id',
    ];

    // Optional: relationships
    public function zone()
    {
        return $this->belongsTo(Trainerzone::class, 'zone_id');
    }

    public function address()
    {
        return $this->belongsTo(User_address::class, 'address_id');
    }
}
