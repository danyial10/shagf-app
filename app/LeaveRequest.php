<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class LeaveRequest extends Model
{
    protected $table = "leave_request";

    public function serviceProviderProfile()
    {
        return $this->belongsTo(ServiceProviderProfile::class, 'service_provider_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class,'service_provider_id','id');
    }


}

?>