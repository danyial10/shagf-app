<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CrmAssignment extends Model
{
    protected $table = 'crm_assignments';

    protected $fillable = ['customer_id', 'owner_user_id', 'source', 'assigned_at'];
}
