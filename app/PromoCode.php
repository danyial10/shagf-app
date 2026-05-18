<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PromoCode extends Model
{
    public function products()
    {
        return $this->belongsToMany(Cake::class, 'cakepromocodeproduct', 'promo_code_id', 'cake_id');
    }

    public function children()
    {
        return $this->hasMany(ChildPromocode::class, 'parent_promo_code_id', 'id');
    }
    public function orders()
{
    return $this->hasMany(\App\Order::class, 'discount_code', 'code');
}
    public function couponTracks()
    {
        return $this->hasMany(Coupontrack::class, 'promo_code_id', 'id');
    }

}
