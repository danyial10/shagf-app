<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainerAssignmentLog extends Model
{
    protected $table = "trainer_assignment_log";
    protected $fillable = ['service_provider_id', 'zone_id', 'assigned_at'];
}
