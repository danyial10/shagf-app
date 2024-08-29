<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LoyaltyPointsLog extends Model
{
    use SoftDeletes;
    protected $table       = 'loyalty_points_log';

    protected $fillable    = [
        'user_id', 'type', 'points', 'created_on','order_id'
    ];

}
