<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;

class Cake extends Model
{
    use SoftDeletes, CascadeSoftDeletes;
    protected $cascadeDeletes = ['cake_attributes', 'item_list', 'addons'];

    protected $dates = ['deleted_at'];
    protected $hidden = array('created_at', 'updated_at');
    

    public function cake_attributes()
    {
        return $this->hasMany('App\Cake_attribute');
    }

    public function category()
    {
        return $this->belongsTo('App\Cake_category', 'cake_category_id');
    }

    public function item_list()
    {
        return $this->hasMany('App\ProductItem');
    }

    public function addons()
    {
        return $this->hasMany('App\ProductAddon');
    }

    public function available()
    {
        return $this->belongsToMany('App\AvailableDay', 'available_days_cakes');
    }


    public function categories()
    {
        return $this->belongsToMany('App\Cake_category', 'product_product_categories', 'cake_id', 'cake_category_id');
    }

    public function brand()
    {
        return $this->belongsTo('App\Brand', 'brand_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product_store()
    {
        return $this->hasMany('App\ProductStore');
    }

    public function products()
    {
        return $this->hasMany('App\CartGroup', 'cake_id', 'id')->distinct();
    }

    public function favorites()
    {
        return $this->hasMany('App\FavoriteProduct', 'cake_id', 'id');
    }

    public function carts()
    {
        return $this->hasOne(CartNew::class, 'cake_id', 'id');
    }
    
    public function productStore()
    {
        return $this->hasOne(ProductStore::class, 'cake_id');
    }
    
    public function country() {
        return $this->belongsTo(Country_code::class, 'country_code_id');
    }
    public function promoCodes()
    {
        return $this->belongsToMany(PromoCode::class, 'cakepromocodeproduct', 'cake_id', 'promo_code_id');
    }
}
