<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Freezehistroy extends Model
{
    protected $table = "freeze_histroy";

    protected $fillable = [
        'user_id',
        'order_id',
        'freeze_start_date',
        'freeze_end_date',
        'freeze_days',
        'expiry_date_before',
        'expiry_date_after',
        'action',
        'app_type',
        'is_override',
        'override_reason'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
