<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OrderChild extends Model
{
    protected $table = 'order_child';
    protected $fillable = ['user_id', 'name', 'age','order_id','gender','question_type','selected_child','school','grade'];
}


?>