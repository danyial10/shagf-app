<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;

class City extends Model
{
    use SoftDeletes, CascadeSoftDeletes;
    protected $cascadeDeletes = ['branches'];
    protected $dates = ['deleted_at'];

    public function branches()
    {
        return $this->hasMany('App\Branch');
    }

    public function country()
    {
        return $this->belongsTo(Country_code::class, 'country_id');
    }
}
