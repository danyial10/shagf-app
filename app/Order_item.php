<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order_item extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];

    public function options()
    {
        return $this->hasOne('App\Customization');
    }

    public function order_item_list_relation()
    {
        return $this->hasMany('App\OrderItemList');
    }

    public function order_item_addon_relation()
    {
        return $this->hasMany('App\OrderItemListAddon');
    }
    
    public function order_return_item(){
        return $this->hasOne('App\OrderReturnItem','order_item_id','id');
    }

    public function product(){
        return $this->belongsTo('App\Cake','product_id','id');
    }

    public function order(){
        return $this->belongsTo('App\Order','order_id','id');
    }
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'order_id', 'id');
    }

    public function cake()
    {
        return $this->belongsTo(Cake::class, 'product_id','id');
    }

    public function cakes()
    {
        return $this->belongsTo(Cake::class, 'product_id');
    }

    public function addons()
    {
        return $this->hasMany(OrderItemListAddon::class, 'order_item_id');
    }
}
