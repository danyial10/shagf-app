<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Device_token extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];  
    protected $fillable = ['device','token','user_id'];

    public function user()
    {
        return $this->belongsTo('App\User','user_id');
    }
}
