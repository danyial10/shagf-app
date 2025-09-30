<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class AssignTask extends Model
{
    protected $table = "assign_task";

    public function ticket()
    {
        return $this->belongsTo(Ticket::class, 'ticket_id', 'id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assign_id', 'id');
    }

    public function assigntype()
    {
        return $this->belongsTo(UserType::class, 'assign_id', 'id');
    }

}

?>