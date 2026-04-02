<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class Assignzone extends Model
{
    protected $table = "assign_zone";

    public function zone()
    {
        return $this->belongsTo(Trainerzone::class, 'zone_id');
    }
    public function serviceprovider()
    {
        return $this->belongsTo(ServiceProviderProfile::class, 'service_provider_id', 'service_provider_id');
    }

}

?>