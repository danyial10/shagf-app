<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserReferral extends Model
{
    use SoftDeletes;
    protected $table       = 'user_referrals';

    protected $fillable    = [
        'user_id', 'referred_by', 'created_on'
    ];
}
