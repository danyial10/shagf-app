<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class ProductItemAttribute extends Model
{
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['attribute_values'];
    protected $dates = ['deleted_at'];
    protected $hidden = array('created_at', 'updated_at');
    
    public function attribute_details()
    {
        return $this->belongsTo('App\CommonAttribute','common_attribute_id');
    }

    public function attribute_values()
    {
        return $this->hasMany('App\ProductItemAttributeValue');
    }
}
