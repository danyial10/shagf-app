<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    protected $table = 'children_table';
    protected $fillable = ['user_id', 'name', 'age','cart_id','gender','grade','question_type','selected_child','school'];
}


?>