<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class User_files extends Model
{

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
