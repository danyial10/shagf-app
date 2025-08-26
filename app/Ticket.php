<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Ticket extends Model
{
    protected $table = "ticket_system";


    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

?>