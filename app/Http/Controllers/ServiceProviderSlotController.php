<?php

namespace App\Http\Controllers;

use App\Order;
use App\ServiceProviderSlot;
use App\Settings;
use App\Http\Controllers\CommonController;
use App\User;
use App\Device_token;

use Illuminate\Http\Request;
use Validator;
use JWTAuth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Log;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event;
use Excel;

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
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems.product','serviceProvider.countryCode' )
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
            // $date = Carbon::parse($request->date);

            // // Get tomorrow's date
            // $tomorrow = Carbon::tomorrow();
            // if ($date->diffInDays($tomorrow) === 1) {
            //     $currentDateTime = Carbon::now();
            //     $futureDateTime = $currentDateTime->copy()->addHours(24);
                
            //     $currentTime = $currentDateTime->format('H:i:s');
            //     $futureTime = $futureDateTime->format('H:i:s');
            //     Log::info('slot time', [$currentTime, $futureTime]);
            //     $query->whereTime('time', '>', $futureTime);
            // }
            
            $query->where('date', $request->date);
            
        } else {
            $query->groupBy('date');
        }
            
        $data = $query->take(15)->get();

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

        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order', 'order.orderitems')->where('id', $request->slot_id)->first();

        $data->status = "scheduled";
        $data->order_id = $request->order_id;
        $data->address_id = $request->address_id;
        $data->user_id = $user->id;
        $saved = $data->save();
        //return $data['order']['orderitems'][0]['item_name'];
        if($saved) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $slot = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order.orderitems')->where('id', $request->slot_id)->first();

            $package_name = $slot['order']['orderitems'][0]['item_name'];
            $trainer_name =  $slot['serviceProvider']['serviceProviderProfile']['name'];
            
            $customer_name = $customer['userprofile']['name'];
            $date = $slot->date;
            $time = $slot->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            if($customer['userprofile']['language'] == 'ar') {
                $message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " في " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";
            } else {
                $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email";
            }
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $customer;
            $sendData['message'] = $message;
            $sendData['subject'] = "Shagf - New session scheduled";
            (new CommonController())->SendNotification($sendData);
            // send notification end
            
            // ics
            $startsAt = Carbon::parse("$date $time");
            $endsAt = $startsAt->copy()->addHour();
            $event = Event::create()
                ->name("$package_name session")
                ->description("$package_name session with $trainer_name on $date at $time")
                ->startsAt($startsAt)
                ->endsAt($endsAt);
            
            $calendar = Calendar::create()
                ->event($event);
            
            // Generate the .ics content
            $icsContent = $calendar->get();
            
            // Save the .ics file to storage
            $filePath = storage_path("app/public/ics/$slot->id.ics");
            file_put_contents($filePath, $icsContent);
            
            //$data1['calendar'] = config('app.url') . "storage/ics/$slot->id.ics";
            //Log::info('ics file path', [$data1['calendar']]);
            return $this->sendOk([], 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function nextSession() {
        $user = JWTAuth::parseToken()->toUser();
        
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems', 'order.orderitems.product','serviceProvider.countryCode')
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
        
        $order = Order::where('user_id', $user->id)->whereIn('order_status_id', [1,3, 4,5, 2])->count();
        
        $promo_session = Settings::where('attribute_name','promo_session_count')->first();
        
        Log::info("order count , settings count", [$order, $promo_session->attribute_value]);
        
        if($order >= $promo_session->attribute_value)
            return $this->sendNotOk([], 'No Session available', '302');
            
        $data = array('package_id' => 384, 'image' => "storage/images/promo/promo-2.jpeg");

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
        $old_date = $data->date;
        $old_time = $data->time;
        $trainer_id = $data->service_provider_id;
        if($data->status == "confirmed" || $data->status == "completed" || $data->status == "enroute" || $data->status == "rejected" || $data->status == "cancelled")
            return $this->sendNotOk('You cant cancel this session!', '302');
        // Convert $data->date to a Carbon instance
        $dateFromDB = Carbon::parse($data->date . ' ' . $data->time);
        
        // Subtract 24 hours from the date from the database
        $twentyFourHoursAgo = $dateFromDB->subHours(24);
        
        // Check if the given date is before or equal to 24 hours ago
        if (Carbon::now() >= $twentyFourHoursAgo) {
            return $this->sendNotOk('You can cancel before 24 hours only!', '302');
        }

        $data->status = "cancelled";
        if($data->save()) {
            $new = new ServiceProviderSlot;
            $new->service_provider_id = $trainer_id;
            $new->date = $old_date;
            $new->time = $old_time;
            $new->status = "free";
            $new->save();
        }
        
        

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            if($data['customer']['userprofile']['language'] == 'ar') {
                $message = "مرحبًا " . $customer_name . "، تم إلغاء جلسة التدريب الخاصة بك مع " . $trainer_name . " المحجوزة في " . $date . " و " . $time . ". للحصول على مزيد من المعلومات يرجى الاتصال بنا على " . $customer_care_email . ".";
            } else {
                $message = "Hello $customer_name, Your training session with $trainer_name booked on $date at $time has been cancelled. For information please contact $customer_care_email";
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $sendData['subject'] = "Shagf - Session cancelled";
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
        
        $order_details = Order::with('orderitems.product')->where('id', $data->order_id)->first();
        Log::info('order', [$order_details]);
        Log::info('confirm', [$order_details->orderitems]);
        $no_of_sessions = $order_details->orderitems[0]->product->sessions;
        $no_of_sessions_availed = ServiceProviderSlot::where('order_id', $data->order_id)->whereIn('status',['confirmed', 'rejected'])->count();
        
        if($no_of_sessions == $no_of_sessions_availed) {
            $order_details->order_status_id = 5;
            $order_details->save();
        }

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            
            if($data['customer']['userprofile']['language'] == 'ar') {
                $message = "مرحبًا " . $customer_name . "، شكرًا لتأكيدك الجلسة التي قدمها " . $trainer_name . " في " . $date . " و " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";

            } else {
                $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $sendData['subject'] = "Shagf - Session confirmed";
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
    
    public function adminBookingsList(Request $request) {
        $query = ServiceProviderSlot::with('order', 'order.orderitems', 'order.orderstatus', 'order.user.userprofile', 'order.user.countrycode', 'order.paymentStatus', 'order.orderitems.product', 'order.orderitems.product.categories', 'serviceProvider', 'serviceProvider.serviceProviderProfile', 'order.sessions')
            ->where('status', '<>', 'free');
            
        if (isset($request->s_customer_name)) {
            $query->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }
        
        if (isset($request->s_customer_email)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', $request->s_customer_email);
            });
        }
        if (isset($request->s_customer_id)) {
            $query->where('user_id', $request->s_customer_id);
        }
        
        if (isset($request->s_trainer_name)) {
            $query->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
        }
        if (isset($request->s_trainer_country_code_id) && isset($request->s_trainer_mobile)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
                $q->where('mobileno', $request->s_trainer_mobile);
            });
        }
        
        if (isset($request->s_trainer_email)) {
            $query->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_trainer_email}%");
            });
        }
        if (isset($request->s_trainer_id)) {
            $query->where('service_provider_id', $request->s_trainer_id);
        }
        
        if (isset($request->s_invoice_no)) {
            $query->whereHas('order', function ($q) use ($request) {
                $q->where('order_id', $request->s_invoice_no);
            });
        }
        
        if (isset($request->s_invoice_date_from) && isset($request->s_invoice_date_to)) {
            $query->whereHas('order', function ($q) use ($request) {
                $q->whereBetween('date_of_purchase', [$request->s_invoice_date_from, $request->s_invoice_date_to]);
            });
        }
        
        if (isset($request->s_created_date_from) && isset($request->s_created_date_to)) {
            $query->whereBetween('created_at', [$request->s_created_date_from, $request->s_created_date_to]);
        }
        
        if (isset($request->s_scheduled_date_from) && isset($request->s_scheduled_date_to)) {
            $query->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
        }
        
        if (isset($request->s_slot_id)) {
            $query->where('id', $request->s_slot_id);
        }
        
        if (isset($request->s_status)) {
            $query->where('status', $request->s_status);
        }
        
        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $query->orderBy('order.date_of_purchase', 'ASC');
            } else if($request->s_sort == 'sort_2') {
                $query->orderBy('order.date_of_purchase', 'DESC');
            } else if($request->s_sort == 'sort_3') {
                $query->orderBy('order.expiry_date', 'ASC');
            } else if($request->s_sort == 'sort_4') {
                $query->orderBy('order.expiry_date', 'DESC');
            } else if($request->s_sort == 'sort_5') {
                $query->orderBy('rating', 'ASC');
            } else if($request->s_sort == 'sort_6') {
                $query->orderBy('rating', 'DESC');
            } else if($request->s_sort == 'sort_7') {
                $query->orderBy('date', 'ASC')->orderBy('time', 'ASC');
            } else if($request->s_sort == 'sort_8') {
                $query->orderBy('date', 'DESC')->orderBy('time', 'DESC');
            } 
            
        }
        
        if($request->export == 'yes') {
            $orders = $query->get();
            return $this->downloadSessionsList($orders);
        }
        
        $data = $query->paginate(100)->toArray();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function downloadSessionsList($data)
    {
        
          //dd( $data);
          return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
                $sheet->cell('A1', 'Session ID');
                $sheet->cell('B1', 'Customer Name');
                $sheet->cell('C1', 'Customer Mobile');
                $sheet->cell('D1', 'Customer Email');
                $sheet->cell('E1', 'Address');
                $sheet->cell('F1', 'Package');
                $sheet->cell('G1', 'Invoice No');
                $sheet->cell('H1', 'Category');
                $sheet->cell('I1', 'Trainee');
                $sheet->cell('J1', 'Expiry Date');
                $sheet->cell('K1', 'Trainer Name');
                $sheet->cell('L1', 'Trainer Mobile');
                $sheet->cell('M1', 'Trainer Email');
                $sheet->cell('N1', 'Invoice Date');
                $sheet->cell('O1', 'Created Date');
                $sheet->cell('P1', 'Scheduled Date');
                $sheet->cell('Q1', 'Total Sessions');
                $sheet->cell('R1', 'Remaining Sessions');
                $sheet->cell('S1', 'Status');
                $sheet->cell('T1', 'ETA');
                $sheet->cell('U1', 'Rating');
                $sheet->cell('V1', 'Comments');
                $k=2;
                if (!empty($data)) {
                    foreach ($data as $key => $value) {
                        //if(is_array($value)) {
                            $i=$k++;
                            $sheet->cell('A' . $i, $value->id);
                            $sheet->cell('B' . $i, $value['order']['user']['userprofile']['name']);
                            $sheet->cell('C' . $i, '+' . $value['order']['user']['countrycode']['country_code'] . $value['order']['user']['mobileno']);
                            $sheet->cell('D' . $i, $value['order']['user']['email']);
                            $sheet->cell('E' . $i, $value['order']['address_other_details']);
                            $sheet->cell('F' . $i, $value['order']['orderitems'][0]['item_name']);
                            $sheet->cell('G' . $i, $value['order']['order_id']);
                            $sheet->cell('H' . $i,  $value['order']['orderitems'][0]['product']['categories'][0]['title']);
                            $sheet->cell('I' . $i, $value['order']['user']['userprofile']['name']);
                            $sheet->cell('J' . $i, $value['order']['expiry_date']);
                            $sheet->cell('K' . $i, $value['order']['serviceProvider']['serviceProviderProfile']['name']);
                            $sheet->cell('L' . $i, '+' . $value['order']['serviceProvider']['countrycode']['country_code'] . $value['order']['serviceProvider']['mobileno']);
                            $sheet->cell('M' . $i, $value['order']['serviceProvider']['email']);
                            $sheet->cell('N' . $i, $value['order']['date_of_purchase']);
                            $sheet->cell('O' . $i, $value['created_at']);
                            $sheet->cell('P' . $i, $value['date'] . ' at ' . $value['time']);
                            $sheet->cell('Q' . $i, $value['order']['orderitems'][0]['product']['sessions']);
                            $sheet->cell('R' . $i, $value['order']['orderitems'][0]['product']['sessions'] - count($value['order']['sessions']));
                            $sheet->cell('S' . $i, $value['status']);
                            $sheet->cell('T' . $i, 'NA');
                            $sheet->cell('U' . $i, $value['rating']);
                            $sheet->cell('V' . $i, $value['comments']);
                        //}
                        
                    }
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }
    
    public function adminServiceProviderSlots(Request $request, $service_provider_id) {
        $query = ServiceProviderSlot::
            where('service_provider_id', $service_provider_id)
            ->orderBy('date')
            ->orderBy('time');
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
        if($request->status == 'completed')
            $data->completed_on = Carbon::now();
        $data->status = $request->status;
        
        if($data->save()) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "customercare@shagfapp.com";
            $sendData['subject'] = "Shagf - Session status updated";
            $package_name = "";
            
            if($request->status == 'enroute') {
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $message = "أهلاً " . $customer_name . "، نبي نبلغك أن المدرب: " . $trainer_name . " جايك في الطريق على الموقع المحدد لاعطائك الجلسة المحجوزة في " . $date . " في " . $time . ". لطلب أي مساعدة، فضلاً تواصل معنا على $customer_care_email";
                } else {
                    $message = "Hello $customer_name, This to inform you that our  Trainer: $trainer_name is on the way to your choosen place to deliver the session booked on $date at $time. For any further assistance, please contact us at $customer_care_email";
                }
                
            } elseif($request->status == 'scheduled') {
                if($data['customer']['userprofile']['language'] == 'ar') {
                   $message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " و " . $time . ".";

                    $message.= "لأي مساعدة، يرجى الاتصال بنا على " . $customer_care;

                } else {
                    $message = "Hello $customer_name, Thank you for booking session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email";
                }
                
            } elseif($request->status == 'confirmed') {
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $message = "مرحبًا " . $customer_name . "، شكرًا لتأكيدك الجلسة التي قدمها " . $trainer_name . " في " . $date . " و " . $time . ".";

                    $message .= "لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";
                } else {
                    $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
                }
                
            } elseif($request->status == 'cancelled') {
                $new = new ServiceProviderSlot;
                $new->service_provider_id = $data->service_provider_id;
                $new->date = $data->date;
                $new->time = $data->time;
                $new->status = "free";
                $new->save();
                
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $message = "مرحبًا " . $customer_name . "، تم إلغاء جلسة التدريب الخاصة بك مع " . $trainer_name . " المحجوزة في " . $date . " و " . $time . ".";

                    $message .= "للحصول على مزيد من المعلومات يرجى الاتصال بنا على " . $customer_care_email . ".";
                } else {
                    $message = "Hello $customer_name, Your training session with $trainer_name booked on $date at $time has been cancelled. For information please contact $customer_care_email";
                }
                
            } elseif($request->status == 'completed') {
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $message = "مرحبًا " . $customer_name . "، تم إجراء الجلسة بنجاح من قبل مدربنا " . $trainer_name . " في " . $date . " و " . $time . ".";

                    $message .= "لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";
                } else {
                    $message = "Hello $customer_name, Your session was successfully conducted by our trainer $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
                }
                
            }
        
            if(isset($message)) {
                $sendData['sms'] = true;
                $sendData['email'] = true;
                $sendData['push'] = true;
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }
            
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
        
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->session_id)->first();
        $current_trainer_id = $data->service_provider_id;
        $old_date = $data->date;
        $old_time = $data->time;
        $data->service_provider_id = $request->trainer_id;
        $data->date = $request->date;
        $data->time = $request->time;
        
        if($data->save()) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $old_date_time = $old_date . '/' . $old_time;
            $new_date_time = $date . '/' . $time;
            
            $customer_care_email = "customercare@shagfapp.com";
            $package_name = "";
            
            if($current_trainer_id == $request->trainer_id) {
                $sendData['subject'] = "Shagf - Resheduled";
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $message = "أهلاً " . $customer_name . "\n" .
           "تمت اعادة جدولة جلستك للباقة " . $package_name . " المحددة مع المدرب " . $trainer_name . " في " . $old_date_time . " إلى " . $new_date_time . "\n\n" .
           "لأي مساعدة يرجى التواصل معنا على " . $customer_care_email;

                } else {
                    $message = "Hello $customer_name, We have rescheduled your session for $package_name booked with $trainer_name on $old_date/$old_time to $date/$time. For any further assistance, please contact us at $customer_care_email";
                }
            } else {
                $sendData['subject'] = "Shagf - Trainer and schedule updated";
                if($data['customer']['userprofile']['language'] == 'ar') {
                    $package_name = $new_date_time;
                    $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                } else {
                    $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your session $date at $time. For any further assistance, please contact us at $customer_care_email";
                }
                
            }
        
            if(isset($message)) {
                $sendData['sms'] = true;
                $sendData['email'] = true;
                $sendData['push'] = true;
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }
            
            // send notification end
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
        if($data->status != 'free') {
            return  $this->sendError('Slot already boooked',$validator->messages());
        }
        $data->time = $request->time;
        
        if($data->save()) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }
    
    public function adminServiceProviderDeleteSlot($slot_id) { 
        $data = ServiceProviderSlot::where('id',$slot_id)->first();
        
        if($data->status != 'free') {
            return  $this->sendError('Slot already boooked');
        }
        
        $data->delete();
        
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
