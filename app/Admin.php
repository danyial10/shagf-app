<?php

namespace App;
use Eloquent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Auth\Authenticatable as AuthenticableTrait;

class Admin  extends Eloquent implements Authenticatable
{
    use AuthenticableTrait;
    protected $hidden = [
        'password', 'remember_token',
    ];
}
