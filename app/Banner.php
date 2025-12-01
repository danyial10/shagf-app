<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Banner extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];


    public function destination()
    {
        return $this->belongsTo('App\Cake','destination_id');
    }
    
    public function country() {
        return $this->belongsTo(Country_code::class, 'country_code_id');
    }
    public function clickEvents(){
        return $this->hasMany(ClickEvent::class);
    }
}