<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $guarded = false;

    public function productItem()
    {
        //return $this->belongsTo(ProductItemAttribute::class, 'product_item_id')->with('attribute_details');
        return $this->belongsTo('App\ProductItem','product_item_id')->with('item_details');
    }

    
    public function cartItemAttributes()
    {
        return $this->hasMany(CartItemAttribute::class, 'cart_item_id')->with('productItemAttributeValues');
    }

    public function cartItemAttributesOnly()
    {
        return $this->hasMany(CartItemAttribute::class, 'cart_item_id')->with('productItemAttributeValues');
    }
}
