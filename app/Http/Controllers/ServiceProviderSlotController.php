<?php

namespace App\Http\Controllers;

use App\Order;
use App\ServiceProviderSlot;
use App\Settings;
use App\Http\Controllers\CommonController;
use App\User;

use Illuminate\Http\Request;
use Validator;
use JWTAuth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Log;

class ServiceProviderSlotController extends ApiBaseController
{
    public function getSessions($order_id) {
        $data = ServiceProviderSlot::where('order_id', $order_id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->get();

        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function getSessionDetails($session_id) {
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems')
            ->where('id', $session_id)
            ->first();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function getSlots($order_id, Request $request) {
        $order = Order::find($order_id);

        $query = ServiceProviderSlot::where('service_provider_id', $order->service_provider_id)
            ->where('date', '>', Carbon::today())
            ->where('status', 'free');
        
        if($request->date) {
            $query->where('date', $request->date);
        } else {
            $query->groupBy('date');
        }
            
        $data = $query->get();

        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function scheduleSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'slot_id' => 'required|integer',
            'address_id'=> 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();
        $customer = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();

        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order.orderitems')->where('id', $request->slot_id)->first();

        $data->status = "scheduled";
        $data->order_id = $request->order_id;
        $data->address_id = $request->address_id;
        $data->user_id = $user->id;
        $data->save();

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $package_name = $data['order']['orderitems'][0]['item_name'];
            $customer_name = $customer['userprofile']['name'];
            $trainer_name =  $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email";
        
            $sendData['sms'] = true;
            $sendData['email'] = false;
            $sendData['push'] = false;
            $sendData['customer'] = $customer;
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            // send notification end
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function nextSession() {
        $user = JWTAuth::parseToken()->toUser();
        
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems', 'order.orderitems.product')
            ->where('user_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today())
            ->first();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
    }
    
    public function freeSession() {
        $user = JWTAuth::parseToken()->toUser();
        
        $order = Order::where('user_id', $user->id)->whereIn('order_status_id', [1,3, 4,2])->count();
        
        $promo_session = Settings::where('attribute_name','promo_session_count')->first();
        
        Log::info("order count , settings count", [$order, $promo_session->attribute_value]);
        
        if($order > $promo_session->attribute_value)
            return $this->sendNotOk([], 'No Session available', '302');
            
        $data = array('package_id' => 384);

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function cancelSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->slot_id)->first();
        if($data->status == "confirmed" || $data->status == "completed")
            return $this->sendNotOk('You Cant cancel completed session!', '302');
        if($data->date <= Carbon::today())
            return $this->sendNotOk('You can cancel before 1 day only!', '302');
        $data->status = "cancelled";
        $data->save();
        
        $new = new ServiceProviderSlot;
        $new->service_provider_id = $data->service_provider_id;
        $new->date = $data->date;
        $new->time = $data->time;
        $new->status = "free";
        $new->save();

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            $message = "Hello $customer_name, Your training session with $trainer_name booked on $date at $time has been cancelled. For information please contact $customer_care_email";
        
            $sendData['sms'] = true;
            $sendData['email'] = false;
            $sendData['push'] = false;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            // send notification end
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function pendingSessions(Request $request) {
        $user = JWTAuth::parseToken()->toUser();
        
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems')
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('date', '>=', Carbon::today())
            ->first();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
    }
    
    public function confirmSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->slot_id)->first();
        $data->status = "confirmed";
        $data->save();

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
        
            $sendData['sms'] = true;
            $sendData['email'] = false;
            $sendData['push'] = false;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function rejectSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        $data->status = "rejected";
        $data->save();

        if($data) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function rateSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'rating' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        $data->rating = $request->rating;
        $data->comments = $request->comment;
        $data->save();

        if($data) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    // Admin 
    
    public function adminBookingsList() {
        $data = ServiceProviderSlot::with('order.orderitems', 'order.orderstatus', 'order.user.userprofile', 'order.user.countrycode', 'order.paymentStatus', 'order.orderitems.product', 'order.orderitems.product.categories', 'serviceProvider', 'serviceProvider.serviceProviderProfile')
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->paginate(100)->toArray();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function adminServiceProviderSlots(Request $request, $service_provider_id) {
        $query = ServiceProviderSlot::
            where('status', 'free')
            ->where('service_provider_id', $service_provider_id);
        if($request->date) {
            $query->where('date', $request->date);
        }
        
        $data = $query->get();

        if($data) {
            return $this->sendOk($data, 'Slots fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Slots available', '302');
        }
    }
    
    public function adminServiceProviderAddSlot(Request $request) {
        $validator = Validator::make($request->all(), [
            'trainer_id' => 'required|integer',
            'date_from' => 'required|date|after:' . Carbon::now(),
            'date_to' => 'required|date|after:' . Carbon::now(),
            'time' => 'required'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $period = CarbonPeriod::create($request->date_from, $request->date_to);

        // Iterate over the period
        foreach ($period as $date) {
            foreach($request->time as $time) {
                $data = new ServiceProviderSlot;
                $data->service_provider_id = $request->trainer_id;
                $data->date = $date;
                $data->time = $time['from_time'];
                $data->status = "free";
                $data->save();
            }
        }
        
        

        if($data) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function adminUpdateSessionStatus(Request $request) {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:scheduled,enroute,completed,confirmed,cancelled,rejected'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->session_id)->first();
        Log::info('sendData', [$data]);
        $data->status = $request->status;
        
        if($data->save()) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            if($request->status == 'scheduled') {
                $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email";
            } elseif($request->status == 'confirmed') {
                $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
            } elseif($request->status == 'cancelled') {
                $message = "Hello $customer_name, Your training session with $trainer_name booked on $date at $time has been cancelled. For information please contact $customer_care_email";
            } elseif($request->status == 'completed') {
                $message = "Hello $customer_name, Your session was successfully conducted by our trainer $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
            }
        
            $sendData['sms'] = true;
            $sendData['email'] = false;
            $sendData['push'] = false;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }
    
    public function adminTrainerFreeSlots(Request $request, $order_id) {
        $order = Order::find($order_id);

        $query = ServiceProviderSlot::where('service_provider_id', $order->service_provider_id)
            ->where('date', '>=', Carbon::today())
            ->where('status', 'free');
        
        if($request->date) {
            $query->where('date', $request->date);
        } else {
            $query->groupBy('date');
        }
            
        $data = $query->get();

        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function adminTrainerSlots(Request $request, $trainer_id) {
        $query = ServiceProviderSlot::where('service_provider_id', $trainer_id)
            ->where('date', '>', Carbon::today())
            ->where('status', 'free');
        
        if($request->date) {
            $query->where('date', $request->date);
        } else {
            $query->groupBy('date');
        }
            
        $data = $query->get();

        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function adminRescheduleSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'date' => 'required|date|after:' . Carbon::now(),
            'time' => 'required'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $data = ServiceProviderSlot::where('id', $request->session_id)->first();
        $data->service_provider_id = $request->trainer_id;
        $data->date = $request->date;
        $data->time = $request->time;
        
        if($data->save()) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }
    
    public function adminServiceProviderUpdateSlot(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'time' => 'required'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        $data->time = $request->time;
        
        if($data->save()) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }
    
    public function adminServiceProviderDeleteSlot($slot_id) { 
        ServiceProviderSlot::where('id',$slot_id)->delete();
        return $this->sendOk([], 'Session deleted Successfully', '302');
    }
    
    public function adminAddSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'address_id' =>'required|integer',
            'slot_id' => 'required|integer',
            'order_id' => 'required|integer',
            'service_provider_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        $data->service_provider_id = $request->service_provider_id;
        $data->order_id = $request->order_id;
        $data->user_id = $request->customer_id;
        $data->address_id = $request->address_id;
        $data->status = "scheduled";
        
        if($data->save()) {
            return $this->sendOk($data, 'Sessions added Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
    }

}
