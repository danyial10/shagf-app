<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $fillable = ['user_id', 'service_provider_id', 'name', 'email', 'package_name','order_id'];
    protected $table = 'subscription';
    protected $guarded = [];

    
}


?>