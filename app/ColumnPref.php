<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class ColumnPref extends Model
{
    protected $table = "column_preference";

    protected $fillable = [
        'user_id',
        'type',
        'selected_columns',
    ];

    // If selected_columns is JSON in DB
    protected $casts = [
        'selected_columns' => 'array',
    ];

}

?>