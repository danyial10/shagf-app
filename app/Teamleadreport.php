<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Teamleadreport extends Model
{
    protected $table = "team_lead_report";

    public function teamleaduser()
    {
        return $this->belongsTo(User::class, 'service_provider_id');
    }

}

?>