<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Ticket extends Model
{
    protected $table = "ticket_system";
    protected $fillable = [
        'user_id',
        'user_name',
        'title',
        'description',
        'priority',
        'image',
        'status',
        'order_id',
        "session_id"
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function assigntask()
    {
        return $this->hasMany('App\AssignTask'::class, 'ticket_id', 'id')
                    ->with('assignedUser.usertype');
    }
}

?>