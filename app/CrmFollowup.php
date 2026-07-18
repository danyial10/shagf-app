<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CrmFollowup extends Model
{
    protected $table = 'crm_followups';

    public $timestamps = false;

    protected $fillable = [
        'customer_id', 'owner_user_id', 'created_by',
        'type', 'status', 'note', 'next_follow_date', 'created_at',
    ];
}
