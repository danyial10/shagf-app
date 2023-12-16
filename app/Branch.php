<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Branch extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];

    protected $fillable = ['title', 'address', 'mobile', 'latitude', 'longitude', 'opening_time', 'closing_time', 'online_payment', 'cod', 'pickup', 'company_id', 'status'];

    public function city()
    {
        return $this->belongsTo('App\City');
    }

    public function managers()
    {
        return $this->hasMany('App\StoreUser','store_id');
    }

    public function products()
    {
        return $this->belongsToMany(Cake::class, 'product_stores', 'branch_id')->withTimestamps();
    }
}
