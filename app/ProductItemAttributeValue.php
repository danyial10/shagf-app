<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductItemAttributeValue extends Model
{
    use SoftDeletes;
    public function attribute_value_details()
    {
        return $this->belongsTo('App\CommonAttributeValue','common_value_id');
    }
}
