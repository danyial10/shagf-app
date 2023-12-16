<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notification extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];


    public function notificationCake()
    {
        return $this->belongsTo('App\Cake', 'common_id');
    }
}
