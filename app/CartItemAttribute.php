<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CartItemAttribute extends Model
{
    protected $guarded = false;

    public function productItemAttributeValues()
    {
        return $this->belongsTo(ProductItemAttributeValue::class, 'product_item_attribute_id')->with('attribute_value_details');
    }

    public function productItemAttribute()
    {
        return $this->belongsTo(ProductItemAttribute::class, 'product_item_attribute_id')
                    ->with('attribute_details:id,title','attribute_values.attribute_value_details:id,common_attribute_id,title');
    }
}
