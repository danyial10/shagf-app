<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;

class Cake_category extends Model
{
    use SoftDeletes, CascadeSoftDeletes;

    protected $cascadeDeletes = ['cakes'];

    protected $dates = ['deleted_at'];

    protected $guarded = false;

    public function cakes()
    {
        return $this->hasMany('App\Cake');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cakesWithAttributes()
    {
        return $this->hasMany('App\Cake')->with('cake_attributes')->where('status', 'active');
    }

    public function sub_category()
    {
        return $this->belongsToMany('App\Cake_category', 'sub_categories', 'parent_id', 'child_id');
    }

    public function category()
    {
        return $this->belongsToMany('App\Cake_category', 'sub_categories', 'child_id', 'parent_id');
    }

    public function categoryall()
    {
        return $this->belongsToMany('App\Cake_category', 'sub_categories', 'child_id', 'parent_id')->with('categoryall');
    }

    public function products()
    {
        return $this->belongsToMany('App\Cake', 'product_product_categories', 'cake_category_id', 'cake_id');
    }


    public function parent_category()
    {
        return $this->belongsToMany('App\Cake_category', 'sub_categories', 'child_id', 'parent_id')->select('cake_categories.id', 'title')->with('parent_category');
    }


    public function getProducts1()
    {
        return $this->belongsToMany('App\Cake', 'product_product_categories', 'cake_category_id', 'cake_id')->select('cakes.id', 'title', 'image', 'description', 'cakes.cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section', 'slug');
    }

    public function getProducts()
    {
        return $this->belongsToMany('App\Cake', 'product_product_categories', 'cake_category_id', 'cake_id')->select('cakes.id', 'title', 'cakes.cake_category_id', 'is_popular', 'price', 'available_from', 'slug');
    }

    public function getActiveProducts()
    {
        return $this->belongsToMany('App\Cake', 'product_product_categories', 'cake_category_id', 'cake_id')->select('cakes.id', 'title', 'image', 'description', 'cakes.cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section', 'slug')->where('status', 'active');
    }
    public function available()
    {
        return $this->belongsToMany('App\AvailableDay', 'available_days_cakes');
    }
}
