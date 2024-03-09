<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes;

class CartGroup extends Model
{
    protected $table = 'cart_group';
    
    protected $guarded = false;

    // use SoftDeletes;
//    protected $fillable = ['product_addon_id', 'cake_id', 'quantity', 'user_id'];
    //protected $fillable = ['promo_code_id', 'user_id', 'store_id', 'service_provider_id'];

    public function addons()
    {
        return $this->hasMany('App\ProductAddon', 'cake_id', 'cake_id');
    }

    public function promocode()
    {
        return $this->belongsTo(PromoCode::class);
    }
//
//    public function favorites()
//    {
//        return $this->hasMany('App\FavoriteProduct', 'cake_id', 'cake_id');
//    }
}
