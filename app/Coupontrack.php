<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Coupontrack extends Model
{
    protected $table = "coupon_track";

    protected $fillable = [
        'user_id', 
        'promo_code_id', 
        'product_id', 
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relationship to Promocode
    public function promocode()
    {
        return $this->belongsTo(PromoCode::class, 'promo_code_id');
    }
    public function product()
    {
        return $this->belongsTo(Cake::class, 'product_id');
    }

}

?>
