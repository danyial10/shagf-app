<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class AssigncityTeacher extends Model
{
    protected $table = "assigncity_teacher";
    protected $primaryKey = 'id';      

    public function cities()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }
}

?>