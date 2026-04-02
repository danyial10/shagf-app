<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class LoginPageStat extends Model
{
    protected $fillable = [
        'device_id',
        'device_name',
        'user_region',
        'date',
        'banner_id',
        'impressions',
        'clicks',
        'brand',
        'system_name',
        'system_version',
        'manufacturer',
        'is_emulator',
        'unique_id',
        'app_version',
        'build_number',
        'readable_version',    
        'screen',
        'guest_id',
        
        
    ];

    protected $casts = [
        'date' => 'date:Y-m-d'
    ];
}