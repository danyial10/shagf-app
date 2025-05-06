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
}
