<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class StoreUser extends Model
{
    use SoftDeletes;

    protected $fillable = ['store_id','user_id'];

    public function store()
    {
        return $this->belongsTo('App\Branch', 'store_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo('App\User', 'user_id', 'id');
    }
}
