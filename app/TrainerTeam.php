<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TrainerTeam extends Model
{
    // app/Models/TrainerTeam.php
    protected $fillable = [
        'follower_id',
        'leader_id',
    ];
    // TrainerTeam.php
    public function users() // follower user
    {
        return $this->belongsTo(User::class, 'follower_id');
    }
}