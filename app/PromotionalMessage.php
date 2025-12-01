<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PromotionalMessage extends Model
{
    protected $table = 'promotional_messages';

    // Allow mass assignment for these fields
    protected $fillable = [
        'id',
        'title',
        'file_id',
        'description'
    ];
}