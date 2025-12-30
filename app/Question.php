<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Question extends Model
{
    protected $table = "question_table";

    protected $fillable = ['title', 'description', 'user_id','options','user_type','gender'];

    protected $casts = [
        'options' => 'array',
    ];

    
}

?>