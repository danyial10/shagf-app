<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Message extends Model
{

    protected $fillable = ['message', 'sender_id','receiver_id','sender_name','receiver_name'];
    use SoftDeletes;
        protected $dates = ['deleted_at'];
//    public function user()
//    {
//
//        return $this->belongsTo('App\User', 'user_id');
//    }
    public function sender()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }
}
