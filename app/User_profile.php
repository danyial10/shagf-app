<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;


class User_profile extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',  'email','dob','loality_card','image','wallet'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        
    ];

    public function user()
    {
        return $this->belongsTo('App\User');
    }
    
    public function nationality()
    {
        return $this->belongsTo('App\Country_code','country_code_id');
    }
    
    public function city()
    {
        return $this->belongsTo('App\City','city_id');
    }


    public function badge()
    {
        return $this->belongsTo(CustomerBadge::class, 'badge_id');
    }

    public function profile()
    {
        return $this->hasOne(User_profile::class);
    }



    public function badge()
    {
        return $this->belongsTo(CustomerBadge::class, 'badge_id');
    }

}
