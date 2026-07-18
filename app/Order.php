<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Iatstuti\Database\Support\CascadeSoftDeletes;
class Order extends Model
{
    use SoftDeletes,CascadeSoftDeletes;
    protected $cascadeDeletes = ['orderitems'];
   
    protected $dates = ['deleted_at'];
    // protected $casts = [
    //     'expiry_date' => 'date',
    //     'starting_date' => 'date',
    // ];
    //  protected $hidden = array('created_at', 'updated_at');
    public function orderitem()
    {
        return $this->hasOne('App\Order_item');
    }

    public function orderitems()
    {
        return $this->hasMany('App\Order_item');
    }
    public function orderstatus()
    {
        return $this->belongsTo('App\Order_status','order_status_id');
    }
    public function user()
    {
        return $this->belongsTo('App\User','user_id');
    }

   public function order_rating()
   {
       return $this->hasOne('App\OrderRating');
   }

   public function paymentStatus()
   {
       return $this->belongsTo('App\PaymentStatus','payment_status_id');
   }

   public function payment_details()
   {
       return $this->hasMany('App\OnlinePayment','order_id');
   }
   
   public function paymentDetails()
   {
       return $this->hasOne('App\PaymentsDetail','order_id')->where('order_status', 'success');
   }
//  order status track
   public function orderStatusTrack()
   {
       return $this->hasOne('App\Order_status_track');
   }   

   public function orderReturn(){
       return $this->hasOne('App\OrderReturn');
   }
   
   public function company()
   {
       return $this->hasOne('App\Company');
   }
   
   public function branch()
   {
       return $this->belongsTo('App\Branch', 'store_id');
   }
   
    public function serviceProvider()
    {
        return $this->belongsTo('App\User','service_provider_id');
    }

    // Staff member who manually reassigned the trainer (assignment_source = 'manual').
    public function assignedByUser()
    {
        return $this->belongsTo('App\User','assigned_by');
    }

    // Most recent trainer-assignment audit row (how the trainer was set). Append-only,
    // so it survives later order saves that clobbered the columns on `orders`.
    public function latestTrainerAssignment()
    {
        return $this->hasOne('App\OrderTrainerAssignment', 'order_id')->latest('id');
    }

     public function sessions()
    {
        return $this->hasMany('App\ServiceProviderSlot', 'order_id')->where('status', '!=', 'cancelled')->where('status','!=','free');
    }

    public function sessionstotal()
    {
        return $this->hasMany('App\ServiceProviderSlot', 'order_id')->where('status', '!=', 'cancelled');
    }

    public function sessionsteacher()
    {
        return $this->hasMany('App\TeacherSlot', 'order_id')->where('status', '!=', 'cancelled')->where('status','!=','free');
    }


    public function freesessions()
    {
        return $this->hasMany('App\ServiceProviderSlot', 'order_id')->where('status', '!=', 'cancelled')->where('free_sessions','free');
    }

    public function freesessionstotal()
    {
        return $this->hasMany('App\ServiceProviderSlot', 'order_id')->where('status', '!=', 'cancelled')->where('free_sessions','free');
    } 
    public function sessionstotalteacher() 

    {
        return $this->hasMany('App\TeacherSlot', 'order_id')->where('status', '!=', 'cancelled');
    }
    
    public function parq()
    {
        return $this->hasOne('App\OrderParq','order_id');
    }
    public function singleSession()
    {
         return $this->hasMany('App\ServiceProviderSlot', 'order_id')
                ->where('status', '!=', 'cancelled')->where('status','!=','rejected') // Excluding 'free' sessions
                ->orderBy('updated_at', 'desc') // Ordering by most recent updates
                ->latest(); 
    }


    public function this_session()
    {
        // Adjust the relationship type as per your requirements
        // For example, if an order can have one session, use hasOne
        return $this->hasOne('App\ServiceProviderSlot'::class); // or another appropriate relationship
    }

    public function cake()
    {
        return $this->belongsTo(Cake::class, 'product_id', 'id'); // Ensure 'product_id' links to 'id' in the cake table
    }

    public function cakepackage()
    {
        return $this->belongsTo(Cake::class, 'package_id', 'id'); // Ensure 'product_id' links to 'id' in the cake table
    }

    public function users()
    {
        return $this->belongsTo(User::class);
    }
    
    public function serviceProviderSlot()
    {
        return $this->belongsTo(ServiceProviderSlot::class, 'service_provider_id');
    }
    public function serviceProviderSlots()
    {
        return $this->hasMany(ServiceProviderSlot::class, 'order_id', 'id'); // Adjust foreign key if needed
    }

    public function cakes()
    {
        return $this->belongsTo(Cake::class, 'product_id');
    }
    public function trainers()
    {
        return $this->belongsToMany(User::class, 'order_trainer', 'order_id', 'trainer_id');
    }
    public function serviceProviders()
    {
        return $this->belongsToMany(ServiceProviderProfile::class, 'order_trainer', 'order_id', 'trainer_id');
    }
    public function zone()
    {
        return $this->belongsTo(Trainerzone::class, 'zone_id');
    }
    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }
    public function filtercake()
    {
        return $this->belongsTo(Cake::class, 'package_id', 'id');
    }
    public function usedSessions()
    {
        return $this->hasMany(ServiceProviderSlot::class, 'order_id');
                   
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id','id');
    }

    public function teacherdetail()
    {
        return $this->belongsTo(Teacher::class, 'teacher_id', 'teacher_id');
    }

    public function teacherSlots()
    {
        return $this->hasMany(TeacherSlot::class, 'order_id');
    }

}
