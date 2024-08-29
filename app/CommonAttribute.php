<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CommonAttribute extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];

    protected $guarded = false;

    public function values()
    {
        return $this->hasMany('App\CommonAttributeValue');
    }
}
