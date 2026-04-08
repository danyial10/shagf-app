<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TeacherTeam extends Model
{
    protected $table = "teacher_team";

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
    public function leader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function follower()
    {
        return $this->belongsTo(User::class, 'follower_id');
    }
    public function teamleader()
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

}