<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CartAddon extends Model
{
    protected $guarded = false;

    public function addon_details()
    {
        return $this->belongsTo(CommonAddon::class,'common_addon_id');
    }

}
