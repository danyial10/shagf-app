<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LoginPageStat extends Model
{
    protected $fillable = [
        'device_token',
        'date',
        'banner_id',
        'impressions',
        'clicks'
    ];

    protected $casts = [
        'date' => 'date:Y-m-d'
    ];
}