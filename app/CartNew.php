<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CartNew extends Model
{
    protected $guarded = false;

    protected $table = 'cart';

    public function cake()
    {
        return $this->belongsTo(Cake::class, 'cake_id');
    }
    
    public function cartGroup()
    {
        return $this->belongsTo(CartGroup::class, 'cart_group_id');
    }
    
    public function cartAddons()
    {
        return $this->hasMany(CartAddon::class, 'cart_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'cart_id')->with('cartItemAttributesOnly');
    }

    public function itemsList()
    {
        return $this->hasMany(CartItem::class, 'cart_id')->with('cartItemAttributes','productItem');
    }
    
    public function cartBuddies()
    {
        return $this->hasMany(CartBuddie::class, 'cart_id');
    }
    
    public function cartParqs()
    {
        return $this->hasMany(CartParq::class, 'cart_id');
    }

    public function cartChildren()
    {
        return $this->hasMany(Child::class, 'cart_id');
    }

    public function favorites()
    {
        return $this->hasMany('App\FavoriteProduct', 'cake_id', 'cake_id');
    }
}
