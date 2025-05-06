<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Assigncity extends Model
{
    protected $table = "assign_city";

    public function cities()
    {
        return $this->belongsTo(City::class, 'city_id');
    }
}

?>