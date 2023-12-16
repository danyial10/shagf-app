<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class ProductItem extends Model
{
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['item_attributes'];
  
   
    protected $dates = ['deleted_at'];
    protected $hidden = array('created_at', 'updated_at');

    public function item_details()
    {
        return $this->belongsTo('App\CommonItem','item_id');
    }

    public function item_attributes()
    {
        return $this->hasMany('App\ProductItemAttribute');
    }
}
