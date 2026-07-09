<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;

class User extends Authenticatable
{
    use Notifiable;

    use SoftDeletes, CascadeSoftDeletes;
    protected $cascadeDeletes = ['userprofile', 'user_address', 'userExternals'];
    protected $dates = ['deleted_at'];
    protected $table = 'users';
    protected $primaryKey = 'id';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'mobileno',
        'password',
        'country_code_id',
        'role',
        'type'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'qb_password',
        'deleted_at',
        'updated_at'
    ];

    const STATUS_REGISTRATION_PENDING = "registration-pending";

    public function userprofile()
    {
        return $this->hasOne('App\User_profile');
    }

    public function serviceProviderProfile()
    {
        return $this->hasOne('App\ServiceProviderProfile', 'service_provider_id');
    }
    public function Teacher()
    {
        return $this->hasOne(Teacher::class, 'teacher_id');
    }

    public function demoSessionteacher() {
        return $this->hasOne(DemoSessionTeacher::class, 'teacher_id', 'id');
    }

    public function user_address()
    {
        return $this->hasMany('App\User_address', 'user_id');
    }
    public function addresses()
    {
        return $this->hasMany('App\User_address'::class);
    }
    public function otpLog()
    {
        return $this->hasMany('App\Otp_log');
    }

    public function countrycode()
    {
        return $this->belongsTo('App\Country_code', 'country_code_id');
    }

    public function orders()
    {
        return $this->hasMany('App\Order', 'user_id')->where('order_status_id', '>', 0);
    }
    public function notifications()
    {
        return $this->hasMany('App\Notification');
    }

//    public function messages()
//    {
//        return $this->hasMany('App\Message');
//    }
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class, 'service_provider_id', 'id');
    }

    public function resetmobile()
    {
        return $this->hasMany('App\MobileNumberReset');
    }

    public function user_store()
    {
        return $this->hasOne('App\StoreUser');
    }

    public function driverProfile()
    {
        return $this->hasOne('App\DriverProfile', 'driver_id')->select('driver_id', 'photo', 'name');
    }

    public function userExternals()
    {
        return $this->hasMany(UserExternal::class, 'user_id');
    }

    public function userGoals()
    {
        return $this->hasMany(UserGoal::class, 'user_id');
    }

    public function deviceTokens()
    {
        return $this->hasMany('App\Device_token');
    }

    public function sessions()
    {
        return $this->hasMany('App\ServiceProviderSlot', 'user_id')->whereNotIn('status', ['free', 'cancelled']);
    }

    

    public function calculateTotalAmountSpent()
    {
        return $this->orders->where('order_status_id', [1])->sum('total_price');
    }

    public function countPurchasedProduct($productId = 384)
    {
        return $this->orders()
            ->where('order_status_id', '>', 0)
            ->whereHas('orderitems', function ($query) use ($productId) {
                $query->where('product_id', $productId);
            });
    }
    public function user_Addresss()
    {
        return $this->hasOne(User_address::class); // Adjust to your actual relationship (hasOne, hasMany, etc.)
    }

    public function orderitems()
    {
        return $this->hasManyThrough(Order_item::class, Order::class, 'user_id', 'order_id');
    }
    public function userType()
    {
        return $this->belongsTo(UserType::class, 'type');
    }
    public function userProfiles()
    {
        return $this->hasOne(UserProfile::class);
    }
    public function userfilemedical()
    {
        return $this->hasMany(User_files::class, 'user_id', 'id')->where('image_type', 'medical');
    }

    public function userfilebody()
    {
        return $this->hasMany(User_files::class, 'user_id', 'id')->where('image_type', 'body');
    }

    public function roletype()
    {
        return $this->belongsTo(UserType::class, 'type');
    }

    public function serviceProviderDemoSession()
    {
        return $this->hasOne(DemoSession::class, 'service_provider_id', 'id');
    }
    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }
    public function receivedMessages()
    {
        return $this->hasMany(Message::class, 'receiver_id');
    }
    public function serviceProviderfollowers()
    {
        return $this->hasOne(TrainerTeam::class, 'follower_id', 'id');
    }


    // User.php (Leader has many followers via TrainerTeam)
    public function followers()
    {
        return $this->hasMany(TrainerTeam::class, 'leader_id');
    }

    public function healthProfiles()
    {
        return $this->hasMany(CustomerHealthProfile::class, 'user_id', 'id');
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }
    
    public function serviceProviderProfiledata()
    {
        return $this->hasOne(ServiceProviderProfile::class, 'service_provider_id'); 
        // assuming service_provider_profiles has a user_id column
    }
    public function serviceProviderdata()
    {
       return $this->hasOne('App\ServiceProviderProfile', 'service_provider_id');
    }
    public function orderssearch()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }
     public function customernote()
    {
        return $this->hasMany(Customernote::class,'user_id','id');
    }
}
