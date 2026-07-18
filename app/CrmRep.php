<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CrmRep extends Model
{
    protected $table = 'crm_sales_reps';

    protected $fillable = ['user_id', 'name', 'active', 'sort_order'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
