<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class Card extends Model
{
    use SoftDeletes,CascadeSoftDeletes;

    protected $fillable = ['card_no', 'card_uuid', 'outlet_code', 'status'];
}
