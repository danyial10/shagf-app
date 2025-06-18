<?php

namespace App;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;

class ProductAddon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'price',
        'cake_id',
        // add other fields you allow for mass assignment
    ];

    public function addon_details()
    {
        return $this->belongsTo('App\CommonAddon','common_addon_id');
    }

    public function carts()
   {
      return $this->hasMany('App\CartGroup','product_addon_id','id');
   }
}
