<?php

namespace App\Http\Controllers;

use App\Order;
use App\ServiceProviderSlot;
use App\TeacherSlot;
use App\ServiceProviderProfile;
use App\Subscription;
use App\Settings;
use App\Http\Controllers\CommonController;
use App\Jobs\CheckUserLocation;
use App\User;
use App\Order_item;
use App\OrderItemListAddon;
use App\User_profile;
use App\UserLocation;
use App\UserGoal;
use App\Device_token;
use App\UserType;
use App\Wallet;
use App\Transaction;
use App\Userpermission;
use App\Services\DistanceMatrixService;
use App\Helpers\TranslationHelper;
use App\Gymdetail;
use App\Cake;
use App\TrainerTeam;
use App\ProductAddon;

use App\Bookteacher;

use App\TeacherTeam;
use App\QueueBookedTeacher;

use App\SessionStatus;
use Illuminate\Http\Request;
use Validator;
use JWTAuth;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Log;
use Spatie\IcalendarGenerator\Components\Calendar;
use Spatie\IcalendarGenerator\Components\Event;
use Excel;
use Illuminate\Support\Facades\DB;
use App\User_address;
use App\Ticket;
use App\QueueBookedCustomer;
use Illuminate\Pagination\LengthAwarePaginator;

use Illuminate\Support\Facades\Storage;
use App\Events\TrainerLocationUpdated;
use DB;

class ServiceProviderSlotController extends ApiBaseController
{
    protected $distanceMatrixService;

    public function __construct(DistanceMatrixService $distanceMatrixService)
    {
        $this->distanceMatrixService = $distanceMatrixService;
    }
    
    public function getSessions1($order_id) {

        $user = JWTAuth::parseToken()->authenticate();
        $lang = $user->userprofile->language;
        $data = ServiceProviderSlot::where('order_id', $order_id)
            ->where('status', 'completed')
            ->get();


        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {

            $sessionmesg = $this->getTranslations($page_id = 'page43', $label = 'sessionmesg', $lang);
                return  $this->sendNotOk($sessionmesg, '204');

        }
    }

    public function getSessions(Request $request, $order_id) {
        $user = JWTAuth::parseToken()->authenticate();
        $lang = $user->userprofile->language;

       
        $alert = $request->input('alert', 'inactive'); 

        $order = Order::where('id', $order_id)->first();

        if (!$order) {
            $sessionmesg = $this->getTranslations('page43', 'sessionmesg', $lang);
            return $this->sendNotOk($sessionmesg, '204');
        }

        
       if ($alert === "active") {
            if ($order->app_type == "Fitness" && empty($order->service_provider_id)) {
                $notAssignedMsg = $this->getTranslations('page43', 'trainer_not_assigned', $lang);
                return $this->sendNotOk($notAssignedMsg, '204');
            } elseif ($order->app_type == "Education" && empty($order->teacher_id)) {
                $notAssignedMsg = $this->getTranslations('page43', 'teacher_not_assigned', $lang);
                return $this->sendNotOk($notAssignedMsg, '204');
            }
        }

        if($order->app_type=="Fitness")

        {
            $data = ServiceProviderSlot::with('customerslot')->where('order_id', $order_id)
                ->whereNotIn('status', ['free', 'cancelled'])
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 1 ELSE 2 END") // scheduled first
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN date END DESC") // latest scheduled first
                ->orderBy('id', 'asc') // fallback ordering
                ->get();

            if ($alert === "inactive") {
                return $this->sendOk($data, 'Sessions fetched Successfully', '302');
            }

            // If no sessions exist, show session message
            if ($data->isEmpty()) {
                $sessionmesg = $this->getTranslations('page43', 'sessionmesg', $lang);
                return $this->sendNotOk($sessionmesg, '204');
            }
            
        }
        if($order->app_type=="Education")
        {
             $data = TeacherSlot::where('order_id', $order_id)
                ->whereNotIn('status', ['free', 'cancelled'])
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 1 ELSE 2 END") // scheduled first
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN date END DESC") // latest scheduled first
                ->orderBy('id', 'asc') // fallback ordering
                ->get();

            if ($alert === "inactive") {
                return $this->sendOk($data, 'Sessions fetched Successfully', '302');
            }

            // If no sessions exist, show session message
            if ($data->isEmpty()) {
                $sessionmesg = $this->getTranslations('page43', 'sessionmesgteacher', $lang);
                return $this->sendNotOk($sessionmesg, '204');
            }
        }

       

        
        

        return $this->sendOk($data, 'Sessions fetched Successfully', '302');
    }



    public function getSessionDetails($session_id) {
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'userAddress',  'order.orderitems.product','serviceProvider.countryCode' )
            ->where('id', $session_id)
            ->first();

        if($data) {
            if($data->status == 'enroute') {
                $data->serviceProvider->serviceProviderProfile->name = $data->serviceProvider->serviceProviderProfile->name . ' (ETA : ' . $data->eta . ')';
                $data->serviceProvider->serviceProviderProfile->name_ar = $data->serviceProvider->serviceProviderProfile->name_ar . ' (' . $data->eta . ' : إيتا)';
            }
                
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
    public function getSlots1($order_id, Request $request) {
        Log::info('sessions request', [$request->all(), $order_id]);
        $order = Order::find($order_id);


        $query = ServiceProviderSlot::where('service_provider_id', $order->service_provider_id)
            ->where('date', '>', Carbon::today())
            ->whereIn('status', ['free', 'scheduled']);
        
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
            $data = $query->take(15)->orderBy('time')->get();


            
            foreach($data as $item) {
                $current = Carbon::now();
                // Add 24 hours to the current time
                $futureTime = $current->addHours(12);
                $slot = $request->date . ' ' . $item->time;
                
                if($slot < $futureTime) {
                    
                } else {
                    $data1[] = $item;
                }
            }

            if(isset($data1)) {
                return $this->sendOk($data1, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No Slots available', '302');
            }
            
        } else {

            $query->groupBy('date')->whereIn('status',['free','scheduled']);
            $data = $query->take(15)->get();

            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
            
        $data = $query->take(15)->get();
        
        
        if($data->isNotEmpty()) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendOk([],'No Session available', '200');
        }
    }

    public function getSlots2($order_id, Request $request) {
        Log::info('sessions request', [$request->all(), $order_id]);


        $order = Order::find($order_id);
        if (!$order) {
            return $this->sendNotOk('Order not found', '404');
        }

        $query = ServiceProviderSlot::with('customerslot')->where('service_provider_id', $order->service_provider_id)
            ->where('date', '>', Carbon::today())
            ->whereIn('status', ['free', 'scheduled']);

        if ($request->date) {
            $query->where('date', $request->date);
            $slots = $query->orderBy('time')->take(15)->get();

            $filteredSlots = [];
            $futureTimeLimit = Carbon::now()->addHours(12);

            foreach ($slots as $slot) {
                $slotDateTime = Carbon::parse($request->date . ' ' . $slot->time);
                if ($slotDateTime->greaterThan($futureTimeLimit)) {
                    $filteredSlots[] = $slot;
                }
            }

            if (!empty($filteredSlots)) {
                return $this->sendOk($filteredSlots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No Slots available', '302');
            }
        } else {
            // NO date provided, get upcoming slots without groupBy
            $slots = $query->orderBy('date')->get();

            if ($slots->isNotEmpty()) {
                return $this->sendOk($slots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendOk([], 'No Session available', '200');
            }
        }
    }


    public function getSlots($order_id, Request $request) {
        Log::info('sessions request', [$request->all(), $order_id]);

        $user = JWTAuth::parseToken()->authenticate(); 

        $order = Order::find($order_id);
        if (!$order) {
            return $this->sendNotOk('Order not found', '404');
        }

       
        $query = ServiceProviderSlot::with(['customerslot' => function($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->where('service_provider_id', $order->service_provider_id)
            ->where('date', '>', Carbon::today())
            ->whereIn('status', ['free', 'scheduled']);

        if ($request->date) {
            $query->where('date', $request->date);
            $slots = $query->orderBy('time')->take(15)->get();

            $filteredSlots = [];
            $futureTimeLimit = Carbon::now()->addHours(12);

            foreach ($slots as $slot) {
                $slotDateTime = Carbon::parse($request->date . ' ' . $slot->time);
                if ($slotDateTime->greaterThan($futureTimeLimit)) {
                    if ($slot->customerslot) {
                        $filteredSlots[] = $slot;
                    }
                }
            }

            if (!empty($filteredSlots)) {
                return $this->sendOk($filteredSlots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No Slots available', '302');
            }
        } else {
            
            $slots = $query->orderBy('date')->get();

            $slots = $slots->filter(function ($slot) {
                return $slot->customerslot !== null;
            });

            if ($slots->isNotEmpty()) {
                return $this->sendOk($slots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendOk([], 'No Session available', '200');
            }
        }
    }

   


    public function scheduleSession(Request $request)
    {
        Log::info('schedule session request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'slot_id' => 'required|integer',
            'address_id' => 'required|integer'
        ]);


        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $orderId = $request->order_id;

        $user = JWTAuth::parseToken()->toUser();
        $registeredAt = \Carbon\Carbon::parse($user->created_at);
            $daysSinceRegister = $registeredAt->diffInDays(\Carbon\Carbon::now());
        log::info("new booking system",[$user]);
        $lang = $user->userprofile->language;
        $session_status = Order::where('id', $request->order_id)->first();
        // dd($session_status);
       
        $customer = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();



        $today = Carbon::today();
        //   if ($data->order->freeze_end_date && Carbon::parse($data->order->freeze_end_date)->gte($today)) {
        //         $freezeMessage = $this->getTranslations($page_id = 'page24', $label = 'notSchFreezePeriod', $lang);
        //         return $this->sendNotOk($freezeMessage, '302');
        //   } 
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->where('expiry_date', '>=', Carbon::today())->first();
        if (!$order) {

            $expiryExceededMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'expiryDateExceeded',
                $lang
            );
        
            return $this->sendNotOk($expiryExceededMessage, '302');
        }
        $productitem = ProductAddon::where('cake_id',$order->package_id)->first();
        
        
        // if ($order && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
        //     $canotScheduleSessionFreezePeriodnMessage = $this->getTranslations($page_id = 'page63', $label = 'canotScheduleSessionFreezePeriod', $lang);
        //     return $this->sendNotOk($canotScheduleSessionFreezePeriodnMessage, '302');
        // }

        if (
            $order && 
            $order->freeze_session_status === 'freeze' && 
            $order->freeze_start_date && 
            $order->freeze_end_date
        ) {
            // 1. Parse freeze boundaries safely
            $freezeStartDate = Carbon::parse($order->freeze_start_date)->startOfDay();
            $freezeEndDate = Carbon::parse($order->freeze_end_date)->endOfDay();

            // 2. Find the slot and ensure it exists
            $slot = ServiceProviderSlot::find($request->slot_id);

            if ($slot && $slot->date) {
                $sessionDate = Carbon::parse($slot->date)->startOfDay();

                // 3. Check if the session date falls inside the freeze period
                if ($sessionDate->between($freezeStartDate, $freezeEndDate)) {
                    
                    $canotScheduleSessionFreezePeriodnMessage = $this->getTranslations(
                        $page_id = 'page63',
                        $label = 'canotScheduleSessionFreezePeriod',
                        $lang
                    );

                    return $this->sendNotOk(
                        $canotScheduleSessionFreezePeriodnMessage,
                        '302'
                    );
                }
            }
        }

        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order', 'order.orderitems')->findOrFail($request->slot_id);
        $requestedDate = Carbon::parse($data->date)->toDateString();

      // NEW RULE: check if user already has a session on SAME DATE (any status scheduled)
        $existingSessionOnDate = ServiceProviderSlot::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->whereDate('date', $requestedDate)
            ->exists();

        if ($existingSessionOnDate) {
            $oneSessionDay = $this->getTranslations($page_id = 'page24', $label = 'oneSessionDay', $lang);
             return $this->sendNotOk($oneSessionDay, '302');
        }

        if ($session_status->starting_date) {
            $slotDate = Carbon::parse($data->date);
            $startingDate = Carbon::parse($session_status->starting_date);

            if ($slotDate->lt($startingDate)) {
                $cannotScheduleSession = $this->getTranslations($page_id = 'page43', $label = 'scheduleSessionStartingDate', $lang);
                return $this->sendNotOk($cannotScheduleSession, '403');
            }
        }
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->first();
        // Check if the order has been transferred

        if ($order && $order->transfer_type === 'transferred') {
            $failTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'canotScheduleTransfSes', $lang);
            return $this->sendNotOk($failTransferMessage, '302');
        }

        // $now = now(); // Current time

        // // Find the most recent session that was actually scheduled
        // $lastScheduledSession = ServiceProviderSlot::where('user_id', $user->id)
        //     ->where('status', 'scheduled') // Only check scheduled sessions
        //     ->orderBy('created_at', 'desc') // Get the most recent scheduled session
        //     ->first();

        // if ($lastScheduledSession) {
        //     $createdAt = $lastScheduledSession->created_at;
        //     $timeDiff = $createdAt->diffInHours($now);

        //     // Prevent scheduling if the last session was within 24 hours
        //     if ($timeDiff < 24) {
        //         return $this->sendNotOk('You cannot schedule another session within 24 hours of your last scheduled session.','302');
        //     }

        //     // Prevent multiple sessions on the same date
        //     if ($createdAt->toDateString() === $now->toDateString()) {
        //         return $this->sendNotOk('You can only schedule one session per day.','302');
        //     }
        // }
        $sessionDate = $data->date; // Requested session date (YYYY-MM-DD)
        $sessionTime = $data->time; // Requested session time (e.g., "12:00 PM")
        $currentDate = now()->format('Y-m-d'); // Today's date
        $currentTime = now()->format('H:i:s');

        // 1. Check if user has any scheduled session for TODAY
        $todaysSessions = ServiceProviderSlot::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->where('date', $currentDate)
            ->orderBy('time', 'asc')
            ->get();

        // if ($todaysSessions->isNotEmpty()) {
        //     foreach ($todaysSessions as $session) {
        //         $sessionTime = Carbon::parse($session->time)->format('H:i:s'); // Convert to 24-hour format

        //         // If current time is AFTER the session's scheduled time → Block new scheduling
        //         if ($currentTime < $sessionTime) {
        //             $book_today_only_message = $this->getTranslations($page_id = 'page24', $label = 'book_today_only', $lang);
        //             return $this->sendNotOk($book_today_only_message, '302');
        //         }
        //     }
        // }

         if ($data->status !== 'free') {
            if ($data->status === 'scheduled') {
                $alreadyQueued = QueueBookedCustomer::where('service_provider_slot_id', $request->slot_id)
                    ->where('user_id', $user->id)
                    ->first();
                if ($alreadyQueued) {
                    $alreadyQueueMessage = $this->getTranslations($page_id = 'page43', $label = 'alreadyQueue', $lang);
                    return $this->sendNotOk($alreadyQueueMessage, '302');
                }
                $waiting = new QueueBookedCustomer();
                $waiting->service_provider_slot_id = $request->slot_id;
                $waiting->user_id = $user->id;
                $waiting->order_id = $request->order_id;
                $waiting->address_id = $request->address_id;
                $waiting->status = "Wishlist";
                $savedwaiting = $waiting->save();

                if ($savedwaiting) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                    log::info("notification start",[$sendData['customer_tokens']]);
                    if (empty($sendData['customer_tokens'])) {
                        return $this->sendOk([], 'Added to waiting list, but no customer tokens found for notification.', '302');
                    }

                    $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
                    $customer_name = $customer['userprofile']['name'];
                    $date = $data->date;
                    $time = $data->time;
                    $customer_care_email = "info@shagfapp.com";
                    $customer_care_phone = "+966 55 130 9323";

                    $message_ar = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_ar = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_ar
                    );

                    $message_en = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_en
                    );

                    if ($customer['userprofile']['language'] == 'ar') {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'ar',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    } else {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'en',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    }

                    $customerProfile = $customer['userprofile'];
                    $sendData['sms'] = $customerProfile['sms_notify'];
                    $sendData['email'] = $customerProfile['email_notify'];
                    $sendData['push'] = $customerProfile['push_notify'];
                    $sendData['customer'] = $customer;
                    $sendData['message'] = $message;
                    $sendData['subject'] = "Shagf - Added to Waiting List";
                    $sendData['subject_ar'] = "شغف - تمت الإضافة إلى قائمة الانتظار";
                    $sendData['message_en'] = $message_en;
                    $sendData['message_ar'] = $message_ar;
                    $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
                    log::info("subject",[$sendData['message']]);
                    log::info("subject1",[ $sendData['message_en']]);
                    log::info("subject11",[$sendData['message_ar']]);

                    if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                        $data['notifications'] = (new CommonController())->SendNotification($sendData);
                    }

                    return $this->sendOk([], 'Slot added in queue', '200');
                } else {
                    return $this->sendNotOk('Failed to add to waiting list', '302');
                }
            } else {
                return $this->sendNotOk('Slot not available for scheduling', '302');
            }
        }

        $data->status = "scheduled";
        $data->order_id = $request->order_id;
        $data->address_id = $request->address_id;
        $data->user_id = $user->id;

        if ($productitem && $productitem->cake_id == 384) {

            

            if ($daysSinceRegister <= 15) {
                
                $finalAmount = $productitem->price;
            } elseif ($daysSinceRegister <= 20) {
                
                $finalAmount = $productitem->price * 0.5;
            } else {
                
                $finalAmount = 0;
            }

            Log::info('Wallet calculation', [
                'days' => $daysSinceRegister,
                'price' => $productitem->price,
                'finalAmount' => $finalAmount
            ]);

            if ($finalAmount > 0) {
                

                DB::beginTransaction();

                try {

                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $user->id],
                        ['balance' => 0]
                    );

                    // Lock row properly
                    $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

                    $wallet->balance = $wallet->balance + $finalAmount;
                    $wallet->description = "Wallet Amount Added From Free Trial Package";
                    $wallet->type = "Credit";
                    

                    if (!$wallet->save()) {
                        throw new \Exception('Wallet not saved');
                    }

                    Transaction::create([
                        'user_id'        => $user->id,
                        'amount'         => $finalAmount,
                        'type'           => 'Credit',
                        'title'          => 'Free Trial',
                        'title_ar'       => 'تجربة مجانية',
                        'description'    => 'Wallet amount added based on registration days rule',
                        'description_ar' => 'تمت إضافة مبلغ المحفظة بناءً على قاعدة أيام التسجيل',
                        'status'         => 'Success',
                        'reference_id'   => 'TRX-' . time() . '-' . $user->id,
                    ]);

                    DB::commit();

                    Log::info('Wallet credited successfully', [
                        'user_id' => $user->id,
                        'amount' => $finalAmount
                    ]);

                } catch (\Exception $e) {
                    dd($e);
                    DB::rollBack();

                    Log::error('Wallet error', [
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        $saved = $data->save();
        //return $data['order']['orderitems'][0]['item_name'];
        if ($saved) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session scheduled, but no customer tokens found for notification.', '302');
            }

            $slot = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order.orderitems')->where('id', $request->slot_id)->first();


            $trainer_name =  $slot['serviceProvider']['serviceProviderProfile']['name'];

            $customer_name = $customer['userprofile']['name'];
            $dob = $customer['userprofile']['dob'];
            $date = $slot->date;
            $time = $slot->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            // if($customer['userprofile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     //$message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " في " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            //     $message = "مرحبًا " . $customer_name . "شكرًا لحجزك مع المدرب/ة " . $trainer_name . " في " . $date . " الساعة " . $time  . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     // $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            //     $message = "Hello $customer_name, Thank you for booking session with $trainer_name on $date at $time.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            // }

            $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the Arabic message dynamically using the getTranslation function
            $message_ar = getTranslation(
                'scheduled_message',  // Translation key
                'ar',  // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_ar = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );

            $package_name = $slot['order']['orderitems'][0]['product']['title'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the English message dynamically using the getTranslation function
            $message_en = getTranslation(
                'scheduled_message',  // Translation key
                'en',  // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_en = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            if ($customer['userprofile']['language'] == 'ar') {
                // Set Arabic package name
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the Arabic message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            } else {
                // Set English package name
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the English message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            }
            // $sendData['sms'] = true;
            // $sendData['email'] = true;
            // $sendData['push'] = true;
            // $sendData['customer'] = $customer;
            // $sendData['message'] = $message;
            // $sendData['subject'] = "Shagf - New session scheduled";
            // (new CommonController())->SendNotification($sendData);

            $customerProfile = $data['customer']['userprofile'];

            $sendData['sms'] = $customerProfile['sms_notify'];
            $sendData['email'] = $customerProfile['email_notify'];
            $sendData['push'] = $customerProfile['push_notify'];

            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - New session scheduled";
            $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
            // dd($sendData);
            // $data['notifications'] = (new CommonController())->SendNotification($sendData);

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }

            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $slot['service_provider_id'])->pluck('token')->toArray();

            // if($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     $messageTrainer = "مرحبًا $trainer_name 
            //     تم حجز جلسة لك مع العميل في $date / $time لباقة $package_name.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";

            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     $messageTrainer = "Hello $trainer_name , A session is booked for you with the Client: $customer_name on $date at $time for $package_name. Please contact Customer Care for any Further Assistance.";

            // }

            if ($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'ar', // Arabic language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            } else {
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch English message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'en', // English language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - New session scheduled";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);

            return $this->sendOk([], 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function rescheduleSession(Request $request) {
        Log::info('reschedule request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'date' => 'required|date|after:' . Carbon::now(),
            'time' => 'required'
        ]);

        $user = JWTAuth::parseToken()->authenticate();

        $lang = $user->userprofile->language;

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $logged_in_user_id = auth()->id();
        $data_old = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
        if ($data_old->order->starting_date) {
            $slotDate = Carbon::parse($request->date);
            $startingDate = Carbon::parse($data_old->order->starting_date);

            if ($slotDate->lt($startingDate)) {
                $cannotScheduleSession = $this->getTranslations($page_id = 'page43', $label = 'rescheduleSessionStartingDate', $lang);
                return $this->sendNotOk('You cannot reschedule a session before the allowed starting date', '403');
            }
        }
        $today = Carbon::today();
        if ($data_old->order->freeze_end_date && Carbon::parse($data_old->order->freeze_end_date)->gte($today)) {
            $freezeMessage = $this->getTranslations($page_id = 'page24', $label = 'notReSchFreezePeriod', $lang);
            return $this->sendNotOk($freezeMessage, '302');
        }


        // Check if the session status is "complete" or "confirm"
        if (in_array($data_old->status, ['completed', 'confirmed','enroute','arrived','cancelled','rejected'])) {
            return $this->sendError('This session cannot be rescheduled.');
        }

        // Check if package has expired
        if ($data_old->order && $data_old->order->expiry_date) {
         $currentTime = Carbon::now();
         $expiryDate = Carbon::parse($data_old->order->expiry_date);
    
          if ($currentTime > $expiryDate) {
              $expirePackageReschedule = $this->getTranslations($page_id = 'page43', $label = 'expirePkgReschedule', $lang);
            return  $this->sendNotOk($expirePackageReschedule, '204');
         }
        }
        
        $data_new = ServiceProviderSlot::where('id', $request->time)->first();
        Log::info('reschedule data old', [$data_old]);
        Log::info('reschedule data new', [$data_new]);

        // Check if the session has already been rescheduled
        if ($data_old->reschedule_count >= 1) {
          $reschedule = $this->getTranslations($page_id = 'page43', $label = 'onceReschedule', $lang);
          return  $this->sendNotOk($reschedule, '204');
        }

        

        // Calculate the combined reschedule count
        // $total_reschedule_count = $data_olds->reschedule_count + $data_new->reschedule_count;

        // // Check if the combined count exceeds the limit
        // if ($total_reschedule_count >= 5) {
        //     return $this->sendError('Rescheduling limit reached. You can reschedule up to only 5 times.');
        // }

        // $reschedule_count_logged_in_user = ServiceProviderSlot::where('user_id', $logged_in_user_id)
        //          ->sum('resche

        // $total_reschedule_count = $reschedule_count_logged_in_user;

        // if ($total_reschedule_count >= 5) {
        //     return $this->sendError('Rescheduling limit reached. You can reschedule up to only 5 times.');
        // }


        $current_trainer_id = $data_old->service_provider_id;
        $old_date = $data_old->date;
        $old_time = $data_old->time;

        $currentTime = Carbon::now();
        $sessionTime = Carbon::parse($old_date . ' ' . $old_time);

        // Check if the session has already expired
        if ($currentTime > $sessionTime) {
            return $this->sendError('The session has already expired and cannot be rescheduled.');
        }

        $timeDifference = $currentTime->diffInHours($sessionTime);


        // Check if reschedule is within 12 hours
        if ($timeDifference < 12) {

            $reschedule = $this->getTranslations($page_id = 'page43', $label = 'reschedule', $lang);
            return  $this->sendNotOk($reschedule, '204');
            // return $this->sendError('Reschedule not allowed within 12 hours of the session.');
        }



        //$data->service_provider_id = $request->trainer_id;
        $data_new->status = $data_old->status;
        $data_new->order_id = $data_old->order_id;
        $data_new->address_id = $data_old->address_id;
        $data_new->user_id = $data_old->user_id;
        $data_new->reschedule_count = $data_old->reschedule_count + 1;
        $data_new->reschedule_app = "App";
        
        if($data_new->save()) {
            //Log::info('reschedule data saved', [$data]);
            $data_old->status = 'free';
            $data_old->order_id = null;
            $data_old->address_id = null;
            $data_old->user_id = $data_old->user_id;

            // $data_old->user_id = $data_old->user_id ;
            // $data_new->old = $data_old->reschedule_count + 1;
            $data_old->save();

            // Check if there are any waiting list entries for this slot
            //            $waitingListEntries = QueueBookedCustomer::where('service_provider_slot_id', $data_old->id)->get();
            $waitingListEntries = QueueBookedCustomer::where('service_provider_slot_id', $request->session_id)
                ->orderBy('created_at', 'asc')
                ->get();

            if ($waitingListEntries->isNotEmpty()) {
                foreach ($waitingListEntries as $waitingEntry) {
                    $waitingCustomer = User::with('userprofile', 'countrycode')
                        ->where('id', $waitingEntry->user_id)
                        ->first();

                    if ($waitingCustomer) {
                        // Prepare notification data for waiting customer
                        $sendDataWaiting['customer_tokens'] = Device_token::where('user_id', $waitingCustomer->id)
                            ->pluck('token')->toArray();

                        $trainer_name = $data_old->serviceProvider->serviceProviderProfile->name;
                        $customer_name = $waitingCustomer->userprofile->name;
                        $date = $data_old->date;
                        $time = $data_old->time;
                        $customer_care_email = "info@shagfapp.com";
                        $customer_care_phone = "+966 55 130 9323";

                        if ($waitingCustomer->userprofile->language == 'ar') {
                            $message = getTranslation(
                                'slot_available',
                                'ar',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        } else {
                            $message = getTranslation(
                                'slot_available',
                                'en',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        }

                        $customerProfile = $waitingCustomer->userprofile;
                        $sendDataWaiting['sms'] = $customerProfile['sms_notify'];
                        $sendDataWaiting['email'] = $customerProfile['email_notify'];
                        $sendDataWaiting['push'] = "active";
                        $sendDataWaiting['customer'] = $waitingCustomer;
                        $sendDataWaiting['message'] = $message;
                        $sendDataWaiting['subject'] = "Shagf - Slot Available";
                        $sendDataWaiting['subject_ar'] = "شغف - فتحة متاحة";

                        // Send notification
                        if ($sendDataWaiting['sms'] || $sendDataWaiting['email'] || $sendDataWaiting['push'] === "active") {
                            (new CommonController())->SendNotification($sendDataWaiting);
                        }

                        // Remove from waiting list after notification
                        $waitingEntry->delete();

                        // Break after notifying the first customer
                        break;
                    }
                }
            }

            $order = $data_old->order; // Get the associated order

            if ($order) {
                // Update the service_provider_id in the Order table to reflect the new trainer
                $order->service_provider_id = $request->trainer_id;
                $order->save(); // Save the order with the updated trainer ID
            }

            $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->time)->first();

            Log::info('reschedule data new updated', [$data]);

            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session rescheduled, but no customer tokens found for notification.', '302');
            }

            $customer_name = $data['customer']['userprofile']['name'];
            $dob = $data['customer']['userprofile']['dob'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $old_date_time = $old_date . '/' . $old_time;
            $new_date_time = $date . '/' . $time;

            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";


            //  if($current_trainer_id == $request->trainer_id) {
            //      $sendData['subject'] = "Shagf - Resheduled";
            //      if($data['customer']['userprofile']['language'] == 'ar') {
            //          $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            //          $message = "أهلاً " . $customer_name . "\n" .
            // "تمت اعادة جدولة جلستك للباقة " . $package_name . " المحددة مع المدرب " . $trainer_name . " في " . $old_date_time . " إلى " . $new_date_time . "\n\n" .
            // "لأي مساعدة يرجى التواصل معنا على " . $customer_care_email;


            //      } else {
            //           $package_name = $data['order']['orderitems'][0]['product']['title'];
            //          $message = "Hello $customer_name, We have rescheduled your session for $package_name booked with $trainer_name on $old_date/$old_time to $date/$time. For any further assistance, please contact us at $customer_care_email";

            //      }
            //  } else {
            //      $sendData['subject'] = "Shagf - Trainer and schedule updated";
            //      if($data['customer']['userprofile']['language'] == 'ar') {
            //          $package_name = $new_date_time;
            //          $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;

            //      } else {
            //          $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your session $date at $time. For any further assistance, please contact us at $customer_care_email";

            //      }

            //  }

            if ($current_trainer_id == $request->trainer_id) {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Rescheduled";
                $sendData['subject_ar'] = "شغف - تم إعادة جدولته";
                $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                $expiry_date = $data['order']['expiry_date'] ?? '';
                $purchase_date = $data['order']['date_of_purchase'] ?? '';

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'rescheduled_session',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name ?? '',
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );


                $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                $expiry_date = $data['order']['expiry_date'] ?? '';
                $purchase_date = $data['order']['date_of_purchase'] ?? '';

                // Fetch the English message dynamically
                $message_en = getTranslation(
                    'rescheduled_session',  // Translation key for English message
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message_en = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_en
                );


                //  $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                // $expiry_date = $data['order']['expiry_date'];
                // $purchase_date = $data['order']['date_of_purchase'];

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'rescheduled_session',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );
                // Check if customer language is Arabic or English
                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Set Arabic package name
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];

                    // Fetch the Arabic message dynamically
                    $message = getTranslation(
                        'rescheduled_session',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                } else {

                    $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                    $expiry_date = $data['order']['expiry_date'] ?? '';
                    $purchase_date = $data['order']['date_of_purchase'] ?? '';

                    // Fetch the English message dynamically
                    $message_en = getTranslation(
                        'rescheduled_session',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message_en
                    );
                    // Set English package name
                    $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                    $expiry_date = $data['order']['expiry_date'] ?? '';
                    $purchase_date = $data['order']['date_of_purchase'] ?? '';

                    // Fetch the English message dynamically
                    $message = getTranslation(
                        'rescheduled_session',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                }
            } else {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Trainer and schedule updated";
                $sendData['subject_ar'] = "شغف - تم تحديث المدرب والجدول";

                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'trainer_assigned',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );

                // Check if customer language is Arabic or English
                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Set Arabic package name (new date-time)
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];

                    // Fetch the Arabic message dynamically
                    $message = getTranslation(
                        'trainer_assigned',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                } else {

                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    // Fetch the English message dynamically
                    $message_en = getTranslation(
                        'trainer_assigned',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message_en
                    );

                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    // Fetch the English message dynamically
                    $message = getTranslation(
                        'trainer_assigned',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                }
            }

            if(isset($message) || isset($message_en) || isset($message_ar)) {
                $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify'];
                $sendData['email'] = $customerProfile['email_notify'];
                $sendData['push'] = $customerProfile['push_notify'];
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                $sendData['message'] = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
                $sendData['customer'] = $data['customer'];
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }

                // $sendData['customer'] = $data['customer'];
                // $sendData['message'] = $message;
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                // if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                //     $data['notifications'] = (new CommonController())->SendNotification($sendData);
                // }

                $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
                $sendDataTrainer['sms'] = true;
                $sendDataTrainer['email'] = false;
                $sendDataTrainer['push'] = true;
                $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();

                // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                //     $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                //     $messageTrainer = "مرحبًا $trainer_name
                // تم إعادة جدولة الجلسة المحجوزة مع $customer_name في $old_date/$old_time لباقة $package_name إلى $date/$time.

                // يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
                // ";

                // } else {
                //     $package_name = $data['order']['orderitems'][0]['product']['title'];
                //     $messageTrainer = "Hello $trainer_name, A session booked with $customer_name on $old_date/$old_time for $package_name has been Rescheduled to $date/$time. Please contact Customer Care for futher assistance. ";

                // }

                if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    $messageTrainer = getTranslation(
                        'trainer_rescheduled_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $messageTrainer
                    );
                } else {
                    // $package_name = $data['order']['orderitems'][0]['product']['title'];
                    // $expiry_date = $data['order']['expiry_date'];
                    // $purchase_date = $data['order']['date_of_purchase'];
                    $messageTrainer = getTranslation(
                        'trainer_rescheduled_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $messageTrainer
                    );
                }

                $sendDataTrainer['message'] = $messageTrainer;
                $sendDataTrainer['subject'] = "Shagf - Session rescheduled";
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            }

            // send notification end
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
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
            ->orderBy('date')
            ->orderBy('time')
            ->first();

        if($data) {
            if($data->status == 'enroute') {
                $data->serviceProvider->serviceProviderProfile->name = $data->serviceProvider->serviceProviderProfile->name . ' (ETA : ' . $data->eta . ')';
                $data->serviceProvider->serviceProviderProfile->name_ar = $data->serviceProvider->serviceProviderProfile->name_ar . ' (' . $data->eta . ' : إيتا)';
            }
                
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
    }
    
    public function freeSession() {
        $user = JWTAuth::parseToken()->toUser();

        // $registeredAt = \Carbon\Carbon::parse($user->created_at);
        // $daysSinceRegister = $registeredAt->diffInDays(\Carbon\Carbon::now());

        // if ($daysSinceRegister > 3) {
        //     return $this->sendNotOk([], 'No Session available', '302');
        // }
        
        $order = Order::where('user_id', $user->id)->whereIn('order_status_id', [1,3, 4,5, 2])->where('app_type','Fitness')->where('package_id',384)->count();
        
        $promo_session = Settings::where('attribute_name','promo_session_count')->first();
        
        Log::info("order count , settings count", [$order, $promo_session->attribute_value]);
        
        if($order >= $promo_session->attribute_value)
            return $this->sendNotOk([], 'No Session available', '302');
            
        $data = array('package_id' => 384, 'image' => "images/banners/20260701062717_1782919637.png");

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }
    
     public function freeSessionteacher() {
        $user = JWTAuth::parseToken()->toUser();
        
        $order = Order::where('user_id', $user->id)->whereIn('order_status_id', [1,3, 4,5, 2])->where('app_type','Education')->where('package_id',383)->count();
        
        
        $promo_session = Settings::where('attribute_name','promo_session_count')->first();
        
        Log::info("order count , settings count", [$order, $promo_session->attribute_value]);
        
        if($order >= $promo_session->attribute_value)
            return $this->sendNotOk([], 'No Session available', '302');
            
        $data = array('package_id' => 383, 'image' => "storage/images/promo/20260420025227_1776685947.png");

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

     public function nextSessionteacher() {
        $user = JWTAuth::parseToken()->toUser();
        
        $data = TeacherSlot::with('teacherdetail.teacher', 'userAddress',  'order.orderitems', 'order.orderitems.product','teacherdetail.countryCode')
            ->where('user_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today())
            ->orderBy('date')
            ->orderBy('time')
            ->first();

        if($data) {
            if($data->status == 'enroute') {
                $data->teacherdetail->teacher->name = $data->teacherdetail->teacher->name . ' (ETA : ' . $data->eta . ')';
                $data->teacherdetail->teacher->name_ar = $data->teacherdetail->teacher->name_ar . ' (' . $data->eta . ' : إيتا)';
            }
                
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
    }


    public function cancelSession(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language ?? 'en';

        $data = ServiceProviderSlot::with(
            'serviceProvider.serviceProviderProfile',
            'customer.userprofile',
            'customer.countrycode',
            'order.orderitems.product'
        )->where('id', $request->slot_id)->first();

        if (!$data) {
            return $this->sendNotOk('Session not found', '302');
        }

        $old_date = $data->date;
        $old_time = $data->time;
        $trainer_id = $data->service_provider_id;

        if (in_array($data->status, ["confirmed","completed","enroute","rejected","cancelled"])) {
            return $this->sendNotOk('You cant cancel this session!', '302');
        }

        $dateFromDB = Carbon::parse($data->date . ' ' . $data->time);
        $twentyFourHoursAgo = $dateFromDB->copy()->subHours(24);

        if (Carbon::now() >= $twentyFourHoursAgo) {
            $berror1 = $this->getTranslations('page24','berror1',$lang);
            return $this->sendNotOk($berror1,'302');
        }

        $data->status = "cancelled";

        if ($data->save()) {

            $new = new ServiceProviderSlot();
            $new->service_provider_id = $trainer_id;
            $new->date = $old_date;
            $new->time = $old_time;
            $new->status = "free";
            $new->save();
        }

        /* -----------------------------
           SAFE PRODUCT FETCH
        ------------------------------*/

        $orderItem = optional($data->order)->orderitems->first();
        $product = optional($orderItem)->product;

        $package_name_ar = $product->title_ar ?? '';
        $package_name_en = $product->title ?? '';

        $expiry_date = $data->order->expiry_date ?? '';
        $purchase_date = $data->order->date_of_purchase ?? '';

        /* -----------------------------
           COMMON VARIABLES
        ------------------------------*/

        $customer_name = $data->customer->userprofile->name ?? '';
        $dob = $data->customer->userprofile->dob ?? '';
        $trainer_name = $data->serviceProvider->serviceProviderProfile->name ?? '';

        $date = $data->date;
        $time = $data->time;

        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";

        /* -----------------------------
           CUSTOMER MESSAGE
        ------------------------------*/

        $message_ar = getTranslation('cancel_session_message','ar',[
            'customer_name'=>$customer_name,
            'trainer_name'=>$trainer_name,
            'date'=>$date,
            'time'=>$time,
            'customer_care_email'=>$customer_care_email,
            'dob'=>$dob,
            'expiry_date'=>$expiry_date,
            'date_of_purchase'=>$purchase_date,
            'customer_care_phone'=>$customer_care_phone
        ]);

        $message_en = getTranslation('cancel_session_message','en',[
            'customer_name'=>$customer_name,
            'trainer_name'=>$trainer_name,
            'date'=>$date,
            'time'=>$time,
            'customer_care_email'=>$customer_care_email,
            'dob'=>$dob,
            'expiry_date'=>$expiry_date,
            'date_of_purchase'=>$purchase_date,
            'customer_care_phone'=>$customer_care_phone
        ]);

        $message_ar = str_replace(
            ["{customer_name}","{customer_dob}","{package_name}","{trainer_name}",
            "{session_schedule_date}","{session_schedule_time}",
            "{session_delivery_date}","{session_delivery_time}",
            "{customer_care_email}","{package_expiry_date}",
            "{package_start_date}","{customer_care_phone}"],
            [$customer_name,$dob,$package_name_ar,$trainer_name,
            $date,$time,$date,$time,$customer_care_email,
            $expiry_date,$purchase_date,$customer_care_phone],
            $message_ar
        );

        $message_en = str_replace(
            ["{customer_name}","{customer_dob}","{package_name}","{trainer_name}",
            "{session_schedule_date}","{session_schedule_time}",
            "{session_delivery_date}","{session_delivery_time}",
            "{customer_care_email}","{package_expiry_date}",
            "{package_start_date}","{customer_care_phone}"],
            [$customer_name,$dob,$package_name_en,$trainer_name,
            $date,$time,$date,$time,$customer_care_email,
            $expiry_date,$purchase_date,$customer_care_phone],
            $message_en
        );

        
        /* -----------------------------
           SEND CUSTOMER NOTIFICATION
        ------------------------------*/

        $sendData['customer_tokens'] = Device_token::where('user_id',$data->customer->id)->pluck('token')->toArray();
        $sendData['sms'] = "active";
        $sendData['email'] = "active";
        $sendData['push'] = "active";
        $sendData['customer'] = $data->customer;
        $sendData['message_en'] = $message_en;
        $sendData['message_ar'] = $message_ar;
        $sendData['message'] = ($data->customer->userprofile->language == 'ar') ? $message_ar : $message_en;
        $sendData['subject'] = "Shagf - Session cancelled";
        $sendData['subject_ar'] = "شغف - تم إلغاء الجلسة";

        (new CommonController())->SendNotification($sendData);

        /* -----------------------------
           TRAINER NOTIFICATION
        ------------------------------*/

        $trainerLang = $data->serviceProvider->serviceProviderProfile->language ?? 'en';

        $package_name = ($trainerLang == 'ar') ? $package_name_ar : $package_name_en;

        $messageTrainer = getTranslation(
            'trainer_session_cancelled',
            $trainerLang,
            [
                'trainer_name'=>$trainer_name,
                'customer_name'=>$customer_name,
                'date'=>$date,
                'time'=>$time,
                'package_name'=>$package_name,
                'customer_care_email'=>$customer_care_email
            ]
        );

        $sendDataTrainer['mobile'] = $data->serviceProvider->mobileno;
        $sendDataTrainer['sms'] = true;
        $sendDataTrainer['push'] = true;
        $sendDataTrainer['email'] = false;
        $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id',$trainer_id)->pluck('token')->toArray();
        $sendDataTrainer['message'] = $messageTrainer;
        $sendDataTrainer['subject'] = "Shagf - Session cancelled";

        (new CommonController())->SendTrainerNotification($sendDataTrainer);

        /* -----------------------------
           WISHLIST USERS
        ------------------------------*/

        $wishlistUsers = QueueBookedCustomer::with('user.userprofile')
            ->where('service_provider_slot_id',$request->slot_id)
            ->get();

        foreach ($wishlistUsers as $wishlist) {

            $wishlistUser = $wishlist->user;

            if (!$wishlistUser) {
                continue;
            }

            $wishlistUserName = $wishlistUser->userprofile->name ?? '';
            $wishlistLang = $wishlistUser->userprofile->language ?? 'en';

            $package_name = ($wishlistLang == 'ar') ? $package_name_ar : $package_name_en;

            $wishlistMessage = getTranslation(
                'wishlist_session_cancelled',
                $wishlistLang,
                [
                    'wishlist_user'=>$wishlistUserName,
                    'customer_name'=>$customer_name,
                    'trainer_name'=>$trainer_name,
                    'date'=>$date,
                    'time'=>$time,
                    'package_name'=>$package_name
                ]
            );

            $sendDataWishlist['sms'] = "active";
            $sendDataWishlist['email'] = "active";
            $sendDataWishlist['push'] = "active";
            $sendDataWishlist['customer'] = $wishlistUser;
            $sendDataWishlist['customer_tokens'] = Device_token::where('user_id',$wishlistUser->id)->pluck('token')->toArray();
            $sendDataWishlist['message'] = $wishlistMessage;
            $sendDataWishlist['subject'] = ($wishlistLang == 'ar')
                ? "شغف - تم إلغاء الجلسة"
                : "Shagf - Session cancelled notify";

            (new CommonController())->SendNotification($sendDataWishlist);
        }

        return $this->sendOk($data,'Session cancelled successfully','302');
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

     public function pendingSessionsteacher(Request $request) {
        $user = JWTAuth::parseToken()->toUser();
        
        $data = TeacherSlot::with('teacherdetail.teacher', 'userAddress',  'order.orderitems')
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->where('date', '>=', Carbon::today())
            ->first();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }
    }
    
    public function confirmSession(Request $request) {
        log::info("confirm new api");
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
            $dob = $data['customer']['userprofile']['dob'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";
            
            // if($data['customer']['userprofile']['language'] == 'ar') {
            //     $message = "مرحبًا " . $customer_name . "، شكرًا لتأكيدك الجلسة التي قدمها " . $trainer_name . " في " . $date . " و " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";

            // } else {
            //     $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
            // }
            $message_ar = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message_ar
                    );



                    // for eng

                    $message_en = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'en', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message_en
                    );

                    log::info("rrrb",[$message_ar]);
                    log::info("ennnnn",[$message_en]);

            if ($data['customer']['userprofile']['language'] == 'ar') {
                // Fetch Arabic message dynamically
                $message = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );

            } else {
                // Fetch English message dynamically
                $message = getTranslation(
                    'session_confirmation', // Translation key for English
                    'en', // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] =($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - Session confirmed";
            $sendData['subject_ar'] = "شغف - تم تأكيد الجلسة";
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            
            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
            
            // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $messageTrainer = "مرحبًا $trainer_name
            //     أكد العميل: $customer_name الجلسة التي قمت بتقديمها في $date / $time.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";
            // } else {
            //     $messageTrainer = "Hello $trainer_name, Client: $customer_name has confirm the session delivered by you on on $date at $time. Please contact Customer Care for futher assistance.";
            // }

            if ($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $messageTrainer = getTranslation(
                    'trainer_confirmation_message', // Arabic translation key
                    'ar', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );

            } else {
                $messageTrainer = getTranslation(
                    'trainer_confirmation_message', // English translation key
                    'en', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $messageTrainer = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $messageTrainer
                    );
            }

            
            
            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - Session confirmed";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
            
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function rejectSession(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // 🧠 Set locale based on user language
        app()->setLocale($user->userprofile->language === 'ar' ? 'ar' : 'en');

        // 🧾 Validation messages (optional custom Arabic)
        $messages = [];

        if (app()->getLocale() === 'ar') {
            $messages = [
                'note.required' => 'حقل الملاحظة مطلوب.',
                'slot_id.required' => 'حقل رقم الموعد مطلوب.',
                'slot_id.integer' => 'رقم الموعد يجب أن يكون رقمًا صحيحًا.',
                'image.image' => 'يجب أن يكون الملف صورة.',
                'image.max' => 'يجب ألا يزيد حجم الصورة عن 5 ميغابايت.',
            ];
        }

        $validator = Validator::make(
            $request->all(),
            [
                'slot_id' => 'required|integer',
                'note' => 'required',
                'image' => 'nullable|image|max:5120',
            ],
            $messages
        );

        if ($validator->fails()) {
            $firstError = $validator->errors()->first();
            return $this->sendError($firstError, $validator->errors());
        }
        $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->slot_id)->first();
        $data->status = "rejected";
        $data->user_id = $user->id;
        if ($request->note) {
            $data->note = $request->note;
        }
        if ($request->hasFile('image')) {
            // Delete old image if it exists
            if (!empty($data->image_path)) {
                $oldPath = str_replace('storage/', 'public/', $data->image_path); // convert to storage path
                if (Storage::exists($oldPath)) {
                    Storage::delete($oldPath);
                }
            }

            // Upload new image
            $image = $request->file('image');
            $imageName = 'rejection_' . time() . '.' . $image->getClientOriginalExtension();
            $imagePath = $image->storeAs('public/rejection_images', $imageName); // saves to storage/app/public/rejection_images

            // Save new image path
            $data->image_path = 'storage/rejection_images/' . $imageName;
        }


        $data->save();
        // dd($data);
        if ($data) {
            // dd($data);
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $customer_name = $data->customer && $data->customer->userprofile ? $data->customer->userprofile->name : 'N/A';

            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;

            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();

            // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $messageTrainer = "مرحبًا $trainer_name
            // رفض العميل: $customer_name الجلسة التي قمت بتقديمها في $date / $time.

            // يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            // ";
            // } else {
            //     $messageTrainer = "Hello $trainer_name, Client: $customer_name has Rejected the  session delivered by you on $date at $time. Please contact Customer Care for futher assistance.";
            // }

            if ($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $messageTrainer = getTranslation(
                    'trainer_rejection_message', // Arabic translation key
                    'ar', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",

                    ],
                    [
                        $customer_name,
                        $trainer_name,
                        $date,
                        $time,

                    ],
                    $messageTrainer
                );
            } else {
                $messageTrainer = getTranslation(
                    'trainer_rejection_message', // English translation key
                    'en', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",

                    ],
                    [
                        $customer_name,
                        $trainer_name,
                        $date,
                        $time,

                    ],
                    $messageTrainer
                );
            }


            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - Session confirmed";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);

            // send notification end

            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function rateSession12(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'rating' => 'required|integer',
            'comment' => 'nullable|string',
            'change_trainer' => 'nullable|in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $slot = ServiceProviderSlot::find($request->slot_id);

        if (!$slot) {
            return $this->sendNotOk('No Session available', '302');
        }

        // Update rating and comments
        $slot->rating = $request->rating;
        $slot->comments = $request->comment;
        $slot->change_trainer = $request->change_trainer ?? 'No';
        $slot->save();

        if ($request->change_trainer === 'yes') {
            $order = Order::find($slot->order_id);
            if ($order) {
                DB::beginTransaction();
                try {
                    Ticket::create([
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'session_id' =>  $request->slot_id,
                        'priority' =>  "normal",
                        'user_name' => $order->service_provider_id,
                        'title' => 'Request to Change Trainer for Invoice ID #' . $order->order_id,
                        'description' => $request->comment ?? 'Requested trainer change after rating session',
                        'status' => 'pending'
                    ]);
                    DB::commit();
                } catch (\Exception $e) {
                    Log::error('Error creating trainer change ticket', [$e->getMessage()]);
                    DB::rollBack();
                }
            }
        }
        return $this->sendOk($slot, 'Session rated successfully', '200');
    }

    public function rateSession(Request $request)

    {

        $request->merge([

            'rating' => $request->rating ?: null

        ]);

        log::info("rating new");

        $validator = Validator::make($request->all(), [

            'slot_id' => 'required|integer',

            'rating' => 'nullable|integer|min:1|max:5',

            'comment' => 'nullable|string',

            'change_trainer' => 'nullable|in:yes,no',

        ]);
 
        if ($validator->fails()) {

            return $this->sendError('Validation Failed', $validator->messages());

        }
 
        $user = JWTAuth::parseToken()->toUser();

        $slot = ServiceProviderSlot::find($request->slot_id);
 
        if (!$slot) {

            return $this->sendNotOk('No Session available', '302');

        }
 
        // Update rating and comments

        $slot->rating = $request->rating ?? 5;

        $slot->comments = $request->comment;

        $slot->change_trainer = $request->change_trainer ?? 'No';

        $slot->save();
 
        if ($request->change_trainer === 'yes') {

            $order = Order::find($slot->order_id);

            if ($order) {

                DB::beginTransaction();

                try {

                    Ticket::create([

                        'user_id' => $user->id,

                        'order_id' => $order->id,

                        'session_id' =>  $request->slot_id,

                        'priority' =>  "normal",

                        'user_name' => $order->service_provider_id,

                        'title' => 'Request to Change Trainer for Invoice ID #' . $order->order_id,

                        'description' => $request->comment ?? 'Requested trainer change after rating session',

                        'status' => 'pending'

                    ]);

                    DB::commit();

                } catch (\Exception $e) {

                    Log::error('Error creating trainer change ticket', [$e->getMessage()]);

                    DB::rollBack();

                }

            }

        }

        return $this->sendOk($slot, 'Session rated successfully', '200');

    }
 
    
 

    public function rateSessionteacher(Request $request)
    {
        $request->merge([

            'rating' => $request->rating ?: null

        ]);
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'rating' => 'required|integer',
            'comment' => 'nullable|string',
            'change_trainer' => 'nullable|in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $slot = TeacherSlot::find($request->slot_id);

        if (!$slot) {
            return $this->sendNotOk('No Session available', '302');
        }

        // Update rating and comments
        $slot->rating =  $request->rating ?? 5;
        $slot->comments = $request->comment;
        $slot->change_trainer = $request->change_trainer ?? 'No';
        $slot->save();

        if ($request->change_trainer === 'yes') {
            $order = Order::find($slot->order_id);
            if ($order) {
                DB::beginTransaction();
                try {
                    Ticket::create([
                        'user_id' => $user->id,
                        'order_id' => $order->id,
                        'session_id' =>  $request->slot_id,
                        'priority' =>  "normal",
                        'user_name' => $order->teacher_id,
                        'title' => 'Request to Change Teacher for Invoice ID #' . $order->order_id,
                        'description' => $request->comment ?? 'Requested Teacher change after rating session',
                        'status' => 'pending'
                    ]);
                    DB::commit();
                } catch (\Exception $e) {
                    Log::error('Error creating trainer change ticket', [$e->getMessage()]);
                    DB::rollBack();
                }
            }
        }
        return $this->sendOk($slot, 'Session rated successfully', '200');
    }
    public function confirmSessionteacher(Request $request) {
        log::info("confirm new api");
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $data = TeacherSlot::with('teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode')->where('id', $request->slot_id)->first();
        $data->status = "confirmed";
        $data->save();
        
        $order_details = Order::with('orderitems.product')->where('id', $data->order_id)->first();
        Log::info('order', [$order_details]);
        Log::info('confirm', [$order_details->orderitems]);
        $no_of_sessions = $order_details->orderitems[0]->product->sessions;
        $no_of_sessions_availed = TeacherSlot::where('order_id', $data->order_id)->whereIn('status',['confirmed', 'rejected'])->count();
        
        if($no_of_sessions == $no_of_sessions_availed) {
            $order_details->order_status_id = 5;
            $order_details->save();
        }

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $dob = $data['customer']['userprofile']['dob'];
            $trainer_name = $data['teacherdetail']['teacher']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";
            
            // if($data['customer']['userprofile']['language'] == 'ar') {
            //     $message = "مرحبًا " . $customer_name . "، شكرًا لتأكيدك الجلسة التي قدمها " . $trainer_name . " في " . $date . " و " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";

            // } else {
            //     $message = "Hello $customer_name , Thank you for confirming the session delivered by $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
            // }
            $message_ar = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message_ar
                    );



                    // for eng

                    $message_en = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'en', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message_en
                    );

                    log::info("rrrb",[$message_ar]);
                    log::info("ennnnn",[$message_en]);

            if ($data['customer']['userprofile']['language'] == 'ar') {
                // Fetch Arabic message dynamically
                $message = getTranslation(
                    'session_confirmation', // Translation key for Arabic
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,

                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );

            } else {
                // Fetch English message dynamically
                $message = getTranslation(
                    'session_confirmation', // Translation key for English
                    'en', // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = "active";
            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] =($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - Session confirmed";
            $sendData['subject_ar'] = "شغف - تم تأكيد الجلسة";
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            
            $sendDataTrainer['mobile'] = $data['teacherdetail']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
            
            // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $messageTrainer = "مرحبًا $trainer_name
            //     أكد العميل: $customer_name الجلسة التي قمت بتقديمها في $date / $time.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";
            // } else {
            //     $messageTrainer = "Hello $trainer_name, Client: $customer_name has confirm the session delivered by you on on $date at $time. Please contact Customer Care for futher assistance.";
            // }

            if ($data['teacherdetail']['teacher']['language'] == 'ar') {
                $messageTrainer = getTranslation(
                    'trainer_confirmation_message', // Arabic translation key
                    'ar', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $message
                    );

            } else {
                $messageTrainer = getTranslation(
                    'trainer_confirmation_message', // English translation key
                    'en', // Language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob' => $dob,
                    ]
                );

                $messageTrainer = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                           
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            
                        ],
                        $messageTrainer
                    );
            }

            
            
            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - Session confirmed";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
            
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function rateSession1(Request $request) {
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
    
    public function adminBookingsList1(Request $request) {
        $leader = auth()->user();


        $perPage = (int) $request->get('per_page', 20);


        // Fitness Query
        $fitnessQuery = ServiceProviderSlot::with([
            'order',
            'order.orderitems',
            'order.orderstatus',
            'order.user.userprofile',
            'order.user.countrycode',
            'order.paymentStatus',
            'order.orderitems.product',
            'order.orderitems.product.categories',
            'order.orderitems.product.addons',
            'serviceProvider',
            'serviceProvider.serviceProviderProfile',
            'order.sessions',
            'userAddress',
            'customerslotadmin',
        ])
        ->where('service_provider_slots.status', '<>', 'free')
        ->whereHas('order', function ($q) use ($request) {
        if (!empty($request->app_type)) {
            $q->where('app_type', $request->app_type); // fitness
        }
        });

        if ($leader->type == 24) {
            $ids = TrainerTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
            $fitnessQuery->whereIn('service_provider_id', $ids);
        }

        if (!empty($request->s_status)) {
            $fitnessQuery->whereIn('service_provider_slots.status', explode(',', $request->s_status));
        }

        // Education Query
        $educationQuery = TeacherSlot::with([
            'order',
            'order.orderitems',
            'order.orderstatus',
            'order.user.userprofile',
            'order.user.countrycode',
            'order.paymentStatus',
            'order.orderitems.product',
            'order.orderitems.product.categories',
            'order.orderitems.product.addons',
            'teacherdetail.teacher',
            'teacherdetail.demoSessionteacher',
            'order.sessionsteacher',
            'userAddress',
            'customerslotadminteacher'

        ])
        ->where('teacher_slot.status', '<>', 'free')
        ->whereHas('order', function ($q) use ($request) {
            if (!empty($request->app_type)) {
                $q->where('app_type', $request->app_type); // fitness
            }
        });


        if ($leader->type == 25) {
            $ids = TeacherTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
            $educationQuery->whereIn('teacher_id', $ids);
        }

        if (isset($request->s_status)) {
          $query->where('service_provider_slots.status', $request->s_status);
          }

        if (isset($request->s_customer_name)) {
            $fitnessQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
            $educationQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
           $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });

           $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }

        if (isset($request->s_customer_country_code_id)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }

        if (isset($request->s_customer_mobile)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }
        
        if (isset($request->s_customer_email)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', $request->s_customer_email);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', $request->s_customer_email);
            });
        }
        if (isset($request->s_customer_id)) {
            $fitnessQuery->where('user_id', $request->s_customer_id);
            $educationQuery->where('user_id', $request->s_customer_id);
        }
        
        if (isset($request->s_trainer_name)) {
            $fitnessQuery->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
            $educationQuery->whereHas('teacherdetail.teacher', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
        }
        if (isset($request->s_trainer_country_code_id) && isset($request->s_trainer_mobile)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
                $q->where('mobileno', $request->s_trainer_mobile);
            });

            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
                $q->where('mobileno', $request->s_trainer_mobile);
            });
        }

        if (isset($request->s_package_type)) {
            // filter by customer name
            $fitnessQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                if (!empty($request->s_customer_name)) {
                    $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
                }
            });

            $educationQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                if (!empty($request->s_customer_name)) {
                    $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
                }
            });

            if ($request->s_package_type === 'free') {
                $fitnessQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereIn('title', ['Free', 'Free trial (one session)']);
                });

                $educationQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereIn('title', ['Free', 'Free trial (one session)']);
                });
            } elseif ($request->s_package_type === 'paid') {
                $fitnessQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereNotIn('title', ['Free', 'Free trial (one session)']);
                });
                $educationQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereNotIn('title', ['Free', 'Free trial (one session)']);
                });
            }
            // if "all" → do nothing
        }




        if (isset($request->s_trainer_country_code_id)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
        }
        if (isset($request->s_trainer_mobile)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('mobileno', $request->s_trainer_mobile);
            });
            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('mobileno', $request->s_trainer_mobile);
            });
        }
        
        if (isset($request->s_trainer_email)) {
            $fitnessQuery->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_trainer_email}%");
            });

            $educationQuery->whereHas('teacherdetail.teacher', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_trainer_email}%");
            });
        }
        if (isset($request->s_trainer_id)) {
            $fitnessQuery->where('service_provider_id', $request->s_trainer_id);
            $educationQuery->where('teacher_id', $request->s_trainer_id);
        }


        
        if (isset($request->s_invoice_no)) {
            $fitnessQuery->whereHas('order', function ($q) use ($request) {
                $q->where('order_id', $request->s_invoice_no);
            });

             $educationQuery->whereHas('order', function ($q) use ($request) {
                $q->where('order_id', $request->s_invoice_no);
            });
        }
        if (isset($request->sort_by_invoice_no) && in_array($request->sort_by_invoice_no, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_invoice_no === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderByRaw("CASE WHEN orders.order_id IS NULL THEN 1 ELSE 0 END, orders.order_id $sortDirection")
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderByRaw("CASE WHEN orders.order_id IS NULL THEN 1 ELSE 0 END, orders.order_id $sortDirection")
                ->select('teacher_slot.*');
        }
        
        
        if (isset($request->sort_by_invoice_date) && in_array($request->sort_by_invoice_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_invoice_date === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.created_at', $sortDirection)
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.created_at', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_created_date) && in_array($request->sort_by_created_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_created_date === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->orderByRaw("
                      CASE 
                          WHEN orders.updated_at IS NULL THEN 2 
                          ELSE 1 
                      END, 
                      DATE(orders.updated_at) $sortDirection
                  ")
                  ->select('service_provider_slots.*'); // Ensure correct selection
             $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->orderByRaw("
                      CASE 
                          WHEN orders.updated_at IS NULL THEN 2 
                          ELSE 1 
                      END, 
                      DATE(orders.updated_at) $sortDirection
                  ")
                  ->select('teacher_slot.*');
        }

        if (isset($request->single_session_without_vat) && in_array($request->single_session_without_vat, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_session_without_vat === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('teacher_slot.*');
        }
        if (isset($request->single_vat) && in_array($request->single_vat, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_vat === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("orders.tax / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("orders.tax / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('teacher_slot.*');
        }
        if (isset($request->single_session) && in_array($request->single_session, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_session === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) $sortDirection")
                  ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) $sortDirection")
                  ->select('teacher_slot.*');
        }
        
        
        if (isset($request->sort_by_address) && in_array($request->sort_by_address, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_address === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.address_other_details', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.address_other_details', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_expiry_date) && in_array($request->sort_by_expiry_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_expiry_date === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.expiry_date', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.expiry_date', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_customer) && in_array($request->sort_by_customer, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_customer === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_trainee) && in_array($request->sort_by_trainee, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_trainee === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
             $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_trainer) && in_array($request->sort_by_trainer, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_trainer === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('users', 'users.id', '=', 'service_provider_slots.service_provider_id')
                ->join('service_provider_profiles', 'service_provider_profiles.service_provider_id', '=', 'users.id')
                ->orderBy('service_provider_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('users', 'users.id', '=', 'teacher_slot.teacher_id')
                ->join('teacherdetail', 'teacherdetail.teacher_id', '=', 'users.id')
                ->orderBy('teacherdetail.name', $sortDirection)
                ->select('teacher_slot.*');
        }

        if (isset($request->sort_by_category) && in_array($request->sort_by_category, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_category === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('order_items', 'order_items.order_id', '=', 'service_provider_slots.order_id') // Correcting join reference
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id') 
                ->join('product_product_categories', 'cakes.id', '=', 'product_product_categories.cake_id') 
                ->join('cake_categories', 'product_product_categories.cake_category_id', '=', 'cake_categories.id') 
                ->orderByRaw("
                    CASE 
                        WHEN cake_categories.title IS NULL THEN 1 
                        ELSE 0 
                    END, 
                    cake_categories.title $sortDirection
                ")
                ->select('service_provider_slots.*');

            $educationQuery->join('order_items', 'order_items.order_id', '=', 'teacher_slot.order_id') // Correcting join reference
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id') 
                ->join('product_product_categories', 'cakes.id', '=', 'product_product_categories.cake_id') 
                ->join('cake_categories', 'product_product_categories.cake_category_id', '=', 'cake_categories.id') 
                ->orderByRaw("
                    CASE 
                        WHEN cake_categories.title IS NULL THEN 1 
                        ELSE 0 
                    END, 
                    cake_categories.title $sortDirection
                ")
                ->select('teacher_slot.*');
        }
        
        

        if (isset($request->sort_by_session_id)) {
            if ($request->sort_by_session_id == 'sort_asc') {
                $fitnessQuery->orderBy('id', 'asc');
                $educationQuery->orderBy('id', 'asc');
            } elseif ($request->sort_by_session_id == 'sort_dsc') {
                $fitnessQuery->orderBy('id', 'desc');
                $educationQuery->orderBy('id', 'desc');
            }
        }
      
        if (isset($request->sort_by_eta)) {
            $sortDirection = $request->sort_by_eta == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN eta IS NULL OR TRIM(eta) = '' THEN 2 
                    ELSE 1 
                END, 
                STR_TO_DATE(eta, '%h:%i %p') $sortDirection
            ");
            $educationQuery->orderByRaw("
                CASE 
                    WHEN eta IS NULL OR TRIM(eta) = '' THEN 2 
                    ELSE 1 
                END, 
                STR_TO_DATE(eta, '%h:%i %p') $sortDirection
            ");
        }
        
    
        if (isset($request->sort_by_scheduled_date)) {
            $sortDirection = $request->sort_by_scheduled_date == 'sort_asc' ? 'ASC' : 'DESC';
            $fitnessQuery->orderByRaw("date IS NULL, date $sortDirection");
            $educationQuery->orderByRaw("date IS NULL, date $sortDirection");
        }
       
        if (isset($request->sort_by_comments)) {
            $sortDirection = $request->sort_by_comments == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN TRIM(comments) = '' OR comments IS NULL THEN 2 
                    ELSE 1 
                END, 
                comments $sortDirection
            ")
            ->select('service_provider_slots.*');

            $educationQuery->orderByRaw("
                CASE 
                    WHEN TRIM(comments) = '' OR comments IS NULL THEN 2 
                    ELSE 1 
                END, 
                comments $sortDirection
            ")
            ->select('teacher_slot.*');
        }
        
        if (isset($request->sort_by_rating)) {
            $sortDirection = $request->sort_by_rating == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN TRIM(rating) = '' OR rating IS NULL THEN 2 
                    ELSE 1 
                END, 
                rating $sortDirection
            ");

            $educationQuery->orderByRaw("
                CASE 
                    WHEN TRIM(rating) = '' OR rating IS NULL THEN 2 
                    ELSE 1 
                END, 
                rating $sortDirection
            ");
        }
        
        
        
        if (isset($request->sort_by_note)) {
            $sortDirection = $request->sort_by_note == 'sort_asc' ? 'ASC' : 'DESC';
            $fitnessQuery->orderByRaw("note IS NULL, note $sortDirection");
            $educationQuery->orderByRaw("note IS NULL, note $sortDirection");
        }
        
        if (isset($request->sort_by_package_name) && in_array($request->sort_by_package_name, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_package_name === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->orderBy('order_items.item_name', $sortDirection)
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->orderBy('order_items.item_name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_sessions) && in_array($request->sort_by_sessions, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_sessions === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.sessions', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.sessionsteacher', $sortDirection)
                ->select('teacher_slot.*');
        }

        if (isset($request->sort_by_se) && in_array($request->sort_by_se, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_se === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->select(
                    'service_provider_slots.*',
                    'cakes.sessions',
                    DB::raw('SUM(CASE WHEN service_provider_slots.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END) as active_order_count'),
                    DB::raw('(cakes.sessions - SUM(CASE WHEN orders.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END)) as remaining_sessions')
                )
                ->groupBy(
                    'service_provider_slots.id', 
                    'cakes.sessions', 
                    'service_provider_slots.order_id', 
                    'cakes.id'
                ) // Ensure all non-aggregated columns are grouped
                ->orderBy('remaining_sessions', $sortDirection);

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->select(
                    'teacher_slot.*',
                    'cakes.sessions',
                    DB::raw('SUM(CASE WHEN teacher_slot.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END) as active_order_count'),
                    DB::raw('(cakes.sessionsteacher - SUM(CASE WHEN orders.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END)) as remaining_sessions')
                )
                ->groupBy(
                    'teacher_slot.id', 
                    'cakes.sessions', 
                    'teacher_slot.order_id', 
                    'cakes.id'
                ) // Ensure all non-aggregated columns are grouped
                ->orderBy('remaining_sessions', $sortDirection);
        }
        if (isset($request->sort_by_remaning_session) && in_array($request->sort_by_remaning_session, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_remaning_session === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->leftJoin('service_provider_slots as filtered_slots', function ($join) {
                    $join->on('filtered_slots.order_id', '=', 'orders.id')
                        ->whereIn('filtered_slots.status', ['enroute', 'arrived', 'scheduled']);
                })
                ->selectRaw('service_provider_slots.*, cakes.sessions - COUNT(filtered_slots.id) AS remaining_sessions')
                ->groupBy('service_provider_slots.id', 'cakes.sessions')
                ->orderByRaw('remaining_sessions ' . $sortDirection);

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->leftJoin('teacher_slot as filtered_slots', function ($join) {
                    $join->on('filtered_slots.order_id', '=', 'orders.id')
                        ->whereIn('filtered_slots.status', ['enroute', 'arrived', 'scheduled']);
                })
                ->selectRaw('teacher_slot.*, cakes.sessionsteacher - COUNT(filtered_slots.id) AS remaining_sessions')
                ->groupBy('teacher_slot.id', 'cakes.sessions')
                ->orderByRaw('remaining_sessions ' . $sortDirection);
        }

        if (isset($request->sort_by_status)) {
            $sortDirection = $request->sort_by_status == 'sort_asc' ? 'asc' : 'desc';
            $fitnessQuery->orderBy('service_provider_slots.status', $sortDirection);
            $educationQuery->orderBy('teacher_slot.status', $sortDirection);
        }

        if (isset($request->s_invoice_date_from) && isset($request->s_invoice_date_to)) {
            $fitnessQuery->whereHas('order', function ($q) use ($request) {
                $q->whereBetween('date_of_purchase', [$request->s_invoice_date_from, $request->s_invoice_date_to]);
            });

             $educationQuery->whereHas('order', function ($q) use ($request) {
                $q->whereBetween('date_of_purchase', [$request->s_invoice_date_from, $request->s_invoice_date_to]);
            });
        }
        
        if (isset($request->s_created_date_from) && isset($request->s_created_date_to)) {
            $fitnessQuery->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
            $educationQuery->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
        }
        
        if (isset($request->s_scheduled_date_from) && isset($request->s_scheduled_date_to)) {
            $fitnessQuery->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
            $educationQuery->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
        }
        
        if (isset($request->s_slot_id)) {
            $query->where('id', $request->s_slot_id);
        }
        
        // if (isset($request->s_status) ) {
        //     $query->orderBy('service_provider_slots.updated_at', 'DESC')
        //     ->where('status',$request->s_status)
        //     ->orderBy('service_provider_slots.id', 'DESC'); 
        // }
        
        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
                $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
            } else if($request->s_sort == 'sort_2') {
                 $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
                 $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
            } else if($request->s_sort == 'sort_3') {
                $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });

                $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });
            } else if($request->s_sort == 'sort_4') {
               $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
               $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
            } else if($request->s_sort == 'sort_5') {
                $fitnessQuery->orderBy('rating', 'ASC');
                $educationQuery->orderBy('rating', 'ASC');
            } else if($request->s_sort == 'sort_6') {
                $fitnessQuery->orderBy('rating', 'DESC');
                $educationQuery->orderBy('rating', 'DESC');
            } else if($request->s_sort == 'sort_7') {
                $fitnessQuery->orderBy('date', 'ASC')->orderBy('time', 'ASC');
                $educationQuery->orderBy('date', 'ASC')->orderBy('time', 'ASC');
            } else if($request->s_sort == 'sort_8') {
                $fitnessQuery->orderBy('date', 'DESC')->orderBy('time', 'DESC');
                $educationQuery->orderBy('date', 'DESC')->orderBy('time', 'DESC');
            } 
            
        }

        if (isset($request->s_invoice_no)) {
            if($request->s_invoice_no == 'sort_asc') {
                $fitnessQuery->orderBy('order_id', 'ASC');
                $educationQuery->orderBy('order_id', 'ASC');
            }
            else if($request->s_invoice_no == 'sort_dsc') {
                $fitnessQuery->orderBy('order_id', 'DESC');
                $educationQuery->orderBy('order_id', 'DESC');
            }
        }

        if (isset($request->expiry_date)) {
            if($request->expiry_date == 'sort_asc') {
                $fitnessQuery->orderBy('expiry_date', 'ASC');
                $educationQuery->orderBy('expiry_date', 'ASC');
            }
            else if($request->expiry_date == 'sort_dsc') {
                $fitnessQuery->orderBy('expiry_date', 'DESC');
                $educationQuery->orderBy('expiry_date', 'DESC');
            }
        }

        if (isset($request->trainee_name)) {
            if($request->trainee_name == 'sort_asc') {
                $fitnessQuery->orderBy('name', 'ASC');
                $educationQuery->orderBy('name', 'ASC');
            }
            else if($request->trainee_name == 'sort_dsc') {
                $fitnessQuery->orderBy('name', 'DESC');
                $educationQuery->orderBy('name', 'DESC');
            }
        }
        if (isset($request->address)) {
            if($request->address == 'sort_asc') {
                $fitnessQuery->orderBy('address_other_details', 'ASC');
                $educationQuery->orderBy('address_other_details', 'ASC');
            }
            else if($request->address == 'sort_dsc') {
                $fitnessQuery->orderBy('address_other_details', 'DESC');
                $educationQuery->orderBy('address_other_details', 'DESC');
            }
        }

         if($request->export == 'yes') {
            $fitnessData   = $fitnessQuery->get();
            $educationData = $educationQuery->get();
            $orders = $fitnessData->merge($educationData)->sortByDesc('id')->values();

            $selectedColumns = $request->columns ? explode(',', $request->columns) : [];
            // Export
            return $this->downloadSessionsList($orders,$selectedColumns);
        }

        if (!isset($request->sort_by_invoice_no) && 
    !isset($request->sort_by_invoice_date) && 
    !isset($request->sort_by_created_date) &&
    !isset($request->sort_by_address) &&
    !isset($request->sort_by_expiry_date) &&
    !isset($request->sort_by_customer) &&
    !isset($request->sort_by_trainee) &&
    !isset($request->sort_by_trainer) &&
    !isset($request->sort_by_category) &&
    !isset($request->sort_by_session_id) &&
    !isset($request->sort_by_eta) &&
    !isset($request->sort_by_scheduled_date) &&
    !isset($request->sort_by_comments) &&
    !isset($request->sort_by_rating) &&
    !isset($request->sort_by_note) &&
    !isset($request->sort_by_package_name) &&
    !isset($request->sort_by_sessions) &&
    !isset($request->sort_by_se) &&
    !isset($request->sort_by_remaning_session) &&
    !isset($request->sort_by_status)
) {
    $fitnessQuery->orderBy('id', 'DESC');
    $educationQuery->orderBy('id', 'DESC');
}
        $fitnessData = $fitnessQuery->get();
        $educationData = $educationQuery->get();

    // Merge and sort
    $data = $fitnessData->merge($educationData)->sortByDesc('updated_at')->values();
            // First get paginated results

            // $paginatedSlots = $fitnessQuery->paginate($perPage);
            // $paginatedSlots = $educationQuery->paginate($perPage);
           

           $page = LengthAwarePaginator::resolveCurrentPage();

    // Slice the merged collection for the current page
    $currentPageItems = $data->slice(($page - 1) * $perPage, $perPage)->values();

    // Create paginator
    $paginatedSlots = new LengthAwarePaginator(
        $currentPageItems,       // items for current page
        $data->count(),          // total items
        $perPage,                // per page
        $page,                   // current page
        [
            'path' => request()->url(),
            'query' => request()->query() // preserve query params
        ]
    );
        // $paginatedSlots = $query->paginate(50);

        // Then transform the collection
        $paginatedSlots->getCollection()->transform(function ($slot) {
            if ($slot->order && $slot->order->orderitems->isNotEmpty()) {
                $product = $slot->order->orderitems->first()->product;
                $totalSessions = $product->sessions ?? 1;
        
                // Calculate remaining sessions
                $completedSessions = $slot->order->sessions->count();
                $remainingSessions = max(0, $totalSessions - $completedSessions);
                
                // Get current date
                $today = now()->format('Y-m-d');
        
                $slot->single_session_without_vat = round(($slot->order->actual_total - $slot->order->discount_price) / $totalSessions, 2);
                $slot->single_vat = round($slot->order->tax / $totalSessions, 2);
                $slot->total_vat = round($slot->order->tax, 2);
                // $addonsTotal = 0;
                // if ($product && $product->addons) {
                //     $addonsTotal = $product->addons->sum('price');
                // }
               
                // $slot->single_session =round($addonsTotal  / $totalSessions, 2);
                $slot->single_session = round($slot->order->total_price / $totalSessions, 2);
                $slot->total_exclude_vat = round($slot->order->actual_total-$slot->order->discount_price, 2);
                // $slot->total_package = round($addonsTotal, 2);
                $slot->total_package = round($slot->order->total_price, 2);
                $slot->discount_price = round($slot->order->discount_price, 2);

                // Apply multiplier if today > scheduled date
        if ($slot->date && $today > $slot->date) {
            $slot->remaining_single_session =  $slot->single_session;
            $slot->remaining_total_exclude_vat =  $slot->single_session_without_vat;
        }
        
        log::info("remaining ouside conf",[$remainingSessions]);
        log::info("remaining ouside conf sesssss",[$slot->single_session]);
        // Apply multiplier if today > expiry date
        if ($slot->order->expiry_date && $today > $slot->order->expiry_date) {
            log::info("remaining inside ",[$remainingSessions]);
        
            $slot->remaining_total = round(($remainingSessions * $slot->order->total_price) / $totalSessions, 2);
            log::info("remaining out ",[ $slot->remaining_total]);
        }
               
                // Calculate VAT percentage
                if ($slot->order->total_price > 0) { // Avoid division by zero
                    $slot->vat_percentage = round(($slot->order->tax / $slot->order->total_price) * 100, 2);
                } else {
                    $slot->vat_percentage = 0;
                }
               
            } else {
                $slot->single_session_without_vat = round(0, 2);
                $slot->single_vat = round(0, 2);
                $slot->single_session = round(0, 2);
                $slot->total_vat = round(0, 2);
                $slot->total_exclude_vat = round(0, 2);
                $slot->total_package = round(0, 2);
                $slot->discount_price = round(0, 2);
                $slot->remaining_single_session = round(0, 2);
                $slot->remaining_total_exclude_vat = round(0, 2);
                $slot->remaining_total = round(0, 2);
                $slot->vat_percentage = round(0, 2);
            }
            
            return $slot;
        });

        
       
        
       
        // $sql = $query->toSql();
        // $bindings = $query->getBindings();
        // Log:info('query', ['sql' => $sql, 'bindings' => $bindings]);
    //    $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();
    $data = $paginatedSlots->toArray();

        // $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }


    public function activesession(Request $request) 
    {
        $leader = auth()->user();
        $query = ServiceProviderSlot::with(
                'order', 
                'order.orderitems', 
                'order.orderstatus', 
                'order.user.userprofile', 
                'order.user.countrycode', 
                'order.paymentStatus', 
                'order.orderitems.product', 
                'order.orderitems.product.categories', 
                'serviceProvider', 
                'serviceProvider.serviceProviderProfile',
                'order.sessions',
                'userAddress'
            )
            ->whereIn('status', ['scheduled','enroute','arrived'])
            ->whereDate('date', '>=', now()); // Filter sessions with schedule date >= today

  if ($leader->type == 24) {
            $followerIds = TrainerTeam::where('leader_id', $leader->id)
                ->pluck('follower_id')
                ->toArray();

            $ids = array_merge([$leader->id], $followerIds);

            $query->whereIn('service_provider_id', $ids);
        }
         if (isset($request->s_customer_name)) {
            $query->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
           $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }

        if (isset($request->s_customer_country_code_id)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }

        if (isset($request->s_customer_mobile)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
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

        if (isset($request->s_trainer_country_code_id)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
        }
        if (isset($request->s_trainer_mobile)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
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
            $query->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
        }
        
        if (isset($request->s_scheduled_date_from) && isset($request->s_scheduled_date_to)) {
            $query->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
        }
        
        if (isset($request->s_slot_id)) {
            $query->where('id', $request->s_slot_id);
        }
        
        if (isset($request->s_status)) {
            $query->orderBy('service_provider_slots.updated_at', 'DESC')
            ->orderBy('service_provider_slots.id', 'DESC'); 
        }
        
        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $query->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
            } else if($request->s_sort == 'sort_2') {
                 $query->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
            } else if($request->s_sort == 'sort_3') {
                $query->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });
            } else if($request->s_sort == 'sort_4') {
               $query->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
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

        if (isset($request->s_invoice_no)) {
            if($request->s_invoice_no == 'sort_asc') {
                $query->orderBy('order_id', 'ASC');
            }
            else if($request->s_invoice_no == 'sort_dsc') {
                $query->orderBy('order_id', 'DESC');
            }
        }

        if (isset($request->expiry_date)) {
            if($request->expiry_date == 'sort_asc') {
                $query->orderBy('expiry_date', 'ASC');
            }
            else if($request->expiry_date == 'sort_dsc') {
                $query->orderBy('expiry_date', 'DESC');
            }
        }

        if (isset($request->trainee_name)) {
            if($request->trainee_name == 'sort_asc') {
                $query->orderBy('name', 'ASC');
            }
            else if($request->trainee_name == 'sort_dsc') {
                $query->orderBy('name', 'DESC');
            }
        }

        if (isset($request->category) && in_array($request->category, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->category === 'sort_asc') ? 'ASC' : 'DESC';

            $query->whereHas('orderitems.product.categories', function ($query) use ($sortDirection) {
                $query->orderBy('title', $sortDirection);
            });
        }

        if (isset($request->address)) {
            if($request->address == 'sort_asc') {
                $query->orderBy('address_other_details', 'ASC');
            }
            else if($request->address == 'sort_dsc') {
                $query->orderBy('address_other_details', 'DESC');
            }
        }

        if ($request->export == 'yes') {
            $orders = $query->get();
            return $this->downloadSessionsList($orders);
        }

        $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        if ($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function inactivesession(Request $request) 
    {
               $leader = auth()->user();
        $query = ServiceProviderSlot::with(
                'order', 
                'order.orderitems', 
                'order.orderstatus', 
                'order.user.userprofile', 
                'order.user.countrycode', 
                'order.paymentStatus', 
                'order.orderitems.product', 
                'order.orderitems.product.categories', 
                'serviceProvider', 
                'serviceProvider.serviceProviderProfile',
                'order.sessions',
                'userAddress'
            )
            ->where(function ($q) {
                $q->whereNotIn('status', ['scheduled', 'free'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'scheduled')
                            ->whereDate('date', '<', now()->toDateString());
                    });
            });
             if ($leader->type == 24) {
            $followerIds = TrainerTeam::where('leader_id', $leader->id)
                ->pluck('follower_id')
                ->toArray();

            $ids = array_merge([$leader->id], $followerIds);

            $query->whereIn('service_provider_id', $ids);
        }


         if (isset($request->s_customer_name)) {
            $query->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
           $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }

        if (isset($request->s_customer_country_code_id)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }

        if (isset($request->s_customer_mobile)) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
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

        if (isset($request->s_trainer_country_code_id)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
        }
        if (isset($request->s_trainer_mobile)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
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
            $query->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
        }
        
        if (isset($request->s_scheduled_date_from) && isset($request->s_scheduled_date_to)) {
            $query->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
        }
        
        if (isset($request->s_slot_id)) {
            $query->where('id', $request->s_slot_id);
        }
        
        if (isset($request->s_status)) {
            $query->orderBy('service_provider_slots.updated_at', 'DESC')
            ->orderBy('service_provider_slots.id', 'DESC'); 
        }
        
        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $query->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
            } else if($request->s_sort == 'sort_2') {
                 $query->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
            } else if($request->s_sort == 'sort_3') {
                $query->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });
            } else if($request->s_sort == 'sort_4') {
               $query->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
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

        if (isset($request->s_invoice_no)) {
            if($request->s_invoice_no == 'sort_asc') {
                $query->orderBy('order_id', 'ASC');
            }
            else if($request->s_invoice_no == 'sort_dsc') {
                $query->orderBy('order_id', 'DESC');
            }
        }

        if (isset($request->expiry_date)) {
            if($request->expiry_date == 'sort_asc') {
                $query->orderBy('expiry_date', 'ASC');
            }
            else if($request->expiry_date == 'sort_dsc') {
                $query->orderBy('expiry_date', 'DESC');
            }
        }

        if (isset($request->trainee_name)) {
            if($request->trainee_name == 'sort_asc') {
                $query->orderBy('name', 'ASC');
            }
            else if($request->trainee_name == 'sort_dsc') {
                $query->orderBy('name', 'DESC');
            }
        }

        if (isset($request->category) && in_array($request->category, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->category === 'sort_asc') ? 'ASC' : 'DESC';

            $query->whereHas('orderitems.product.categories', function ($query) use ($sortDirection) {
                $query->orderBy('title', $sortDirection);
            });
        }

        if (isset($request->address)) {
            if($request->address == 'sort_asc') {
                $query->orderBy('address_other_details', 'ASC');
            }
            else if($request->address == 'sort_dsc') {
                $query->orderBy('address_other_details', 'DESC');
            }
        }

        if ($request->export == 'yes') {
            $orders = $query->get();
            return $this->downloadSessionsList($orders);
        }

        $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        if ($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }


    public function adminBookingsList3(Request $request)
    {
        $leader = auth()->user();
        $perPage = (int) $request->get('per_page', 10);
        $page = LengthAwarePaginator::resolveCurrentPage();

        // Recursive filter helper
        $applyFilters = function ($query, $type) use ($request, $leader) {
            // Leader-specific filter
            if ($type === 'fitness' && $leader->type == 24) {
                $ids = TrainerTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
                $query->whereIn('service_provider_id', $ids);
            }
            if ($type === 'education' && $leader->type == 25) {
                $ids = TeacherTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
                $query->whereIn('teacher_id', $ids);
            }

            // Status filter
            if (!empty($request->s_status)) {
                $statusField = $type === 'fitness' ? 'service_provider_slots.status' : 'teacher_slot.status';
                $query->whereIn($statusField, explode(',', $request->s_status));
            }

            // Customer & Trainer filters
            $filters = [
                's_customer_id' => 'order.user.id',
                's_customer_name' => 'order.user.userprofile.name',
                's_customer_email' => 'order.user.email',
                's_customer_mobile' => 'order.user.mobileno',
                's_customer_country_code_id' => 'order.user.country_code_id',
                's_trainer_name' => $type === 'fitness' ? 'serviceProvider.serviceProviderProfile.name' : 'teacherdetail.teacher.name',
                's_trainer_id' => $type === 'fitness' ? 'serviceProvider.serviceProviderProfile.service_provider_id' : 'teacherdetail.teacher.teacher_id',
                's_trainer_email' => $type === 'fitness' ? 'serviceProvider.serviceProviderProfile.email' : 'teacherdetail.teacher.email',
                's_trainer_mobile' => $type === 'fitness' ? 'serviceProvider.mobileno' : 'teacherdetail.mobileno',
                's_trainer_country_code_id' => $type === 'fitness' ? 'serviceProvider.country_code_id' : 'teacherdetail.country_code_id',
            ];

            foreach ($filters as $requestField => $relationField) {
                if ($request->filled($requestField)) {
                    $value = $request->$requestField;
                    $relations = explode('.', $relationField);
                    $column = array_pop($relations);

                    $query->whereHas(array_shift($relations), function ($q) use ($relations, $column, $value) {
                        $current = $q;
                        foreach ($relations as $rel) {
                            $current->whereHas($rel, function ($q2) use (&$current) {
                                $current = $q2;
                            });
                        }
                        if (in_array($column, ['id', 'country_code_id'])) {
                            $current->where($column, $value);
                        } else {
                            $current->where($column, 'LIKE', "%{$value}%");
                        }
                    });
                }
            }

            // Package type filter
            if ($request->filled('s_package_type') && in_array($request->s_package_type, ['free', 'paid'])) {
                $query->whereHas('order.orderitems.product', function ($q) use ($request) {
                    $titles = ['Free', 'Free trial (one session)'];
                    if ($request->s_package_type === 'free') {
                        $q->whereIn('title', $titles);
                    } else {
                        $q->whereNotIn('title', $titles);
                    }
                });
            }

            return $query;
        };

        // Sorting helper
        $applySorting = function ($query, $type) {
            $slotTable = $type === 'fitness' ? 'service_provider_slots' : 'teacher_slot';
            return $query->orderBy("{$slotTable}.id", 'DESC');
        };

        // Fitness Query
        $fitnessQuery = ServiceProviderSlot::with([
            'order.orderitems.product.categories',
            'order.user.userprofile',
            'serviceProvider.serviceProviderProfile',
            'userAddress',
            'customerslotadmin'
        ])->where('service_provider_slots.status', '<>', 'free');

        $fitnessQuery = $applyFilters($fitnessQuery, 'fitness');
        $fitnessQuery = $applySorting($fitnessQuery, 'fitness');
        $fitnessPaginated = $fitnessQuery->paginate($perPage, ['*'], 'fitness_page', $page);

        // Education Query
        $educationQuery = TeacherSlot::with([
            'order.orderitems.product.categories',
            'order.user.userprofile',
            'teacherdetail.teacher',
            'userAddress',
            'customerslotadminteacher'
        ])->where('teacher_slot.status', '<>', 'free');

        $educationQuery = $applyFilters($educationQuery, 'education');
        $educationQuery = $applySorting($educationQuery, 'education');
        $educationPaginated = $educationQuery->paginate($perPage, ['*'], 'education_page', $page);

        // Merge collections from current page only
        $mergedData = $fitnessPaginated->getCollection()
            ->merge($educationPaginated->getCollection())
            ->sortByDesc('updated_at')
            ->values();

        // Manual pagination
        $paginatedSlots = new LengthAwarePaginator(
            $mergedData,
            $fitnessPaginated->total() + $educationPaginated->total(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // Transform data
        $paginatedSlots->getCollection()->transform(function ($slot) {
            if ($slot->order && $slot->order->orderitems->isNotEmpty()) {
                $product = $slot->order->orderitems->first()->product;
                $totalSessions = $product->sessions ?? 1;
                $completedSessions = $slot->order->sessions->count();
                $remainingSessions = max(0, $totalSessions - $completedSessions);
                $today = now()->format('Y-m-d');

                $slot->single_session_without_vat = round(($slot->order->actual_total - $slot->order->discount_price) / $totalSessions, 2);
                $slot->single_vat = round($slot->order->tax / $totalSessions, 2);
                $slot->total_vat = round($slot->order->tax, 2);
                $slot->single_session = round($slot->order->total_price / $totalSessions, 2);
                $slot->total_exclude_vat = round($slot->order->actual_total - $slot->order->discount_price, 2);
                $slot->total_package = round($slot->order->total_price, 2);
                $slot->discount_price = round($slot->order->discount_price, 2);
                $slot->remaining_total = ($slot->order->expiry_date && $today > $slot->order->expiry_date)
                    ? round(($remainingSessions * $slot->order->total_price) / $totalSessions, 2)
                    : 0;
                $slot->vat_percentage = $slot->order->total_price > 0
                    ? round(($slot->order->tax / $slot->order->total_price) * 100, 2)
                    : 0;
            } else {
                $slot->single_session_without_vat = $slot->single_vat = $slot->single_session = 0;
                $slot->total_vat = $slot->total_exclude_vat = $slot->total_package = 0;
                $slot->discount_price = $slot->remaining_total = $slot->vat_percentage = 0;
            }
            return $slot;
        });

        // Export
        if ($request->export == 'yes') {
            $fitnessData = $fitnessQuery->get();
            $educationData = $educationQuery->get();
            $orders = $fitnessData->merge($educationData)->sortByDesc('id')->values();
            $selectedColumns = $request->columns ? explode(',', $request->columns) : [];
            return $this->downloadSessionsList($orders, $selectedColumns);
        }

        $data = $paginatedSlots->toArray();

        return $data
            ? $this->sendOk($data, 'Sessions fetched Successfully', '302')
            : $this->sendNotOk('No Session available', '302');
    }

    public function adminBookingsList(Request $request)
    {
        $leader = auth()->user();
        $perPage = (int) $request->get('per_page', 20);
        $page = LengthAwarePaginator::resolveCurrentPage();

        // Recursive whereHas helper
        $applyNestedWhereHas = function ($query, $relations, $column, $value) use (&$applyNestedWhereHas) {
            $relation = array_shift($relations);

            $query->whereHas($relation, function ($q) use ($relations, $column, $value, $applyNestedWhereHas) {
                if (count($relations) > 0) {
                    $applyNestedWhereHas($q, $relations, $column, $value);
                } else {
                    in_array($column, ['id', 'country_code_id'])
                        ? $q->where($column, $value)
                        : $q->where($column, 'LIKE', "%{$value}%");
                }
            });
        };

        // MAIN FILTER + SORT HELPER
        $applyFilters = function ($query, $type) use ($request, $leader, $applyNestedWhereHas) {

            // Leader filter
            if ($type === 'fitness' && $leader->type == 24) {
                $ids = TrainerTeam::where('leader_id', $leader->id)
                    ->pluck('follower_id')->push($leader->id)->toArray();
                $query->whereIn('service_provider_id', $ids);
            }

            if ($type === 'education' && $leader->type == 25) {
                $ids = TeacherTeam::where('leader_id', $leader->id)
                    ->pluck('follower_id')->push($leader->id)->toArray();
                $query->whereIn('teacher_id', $ids);
            }

            // --------------------------
            // SIMPLE CUSTOMER FILTERS
            // --------------------------
            if ($request->filled('s_customer_name')) {
                $applyNestedWhereHas($query, ['order','user','userprofile'], 'name', $request->s_customer_name);
            }

            if ($request->filled('s_customer_email')) {
                $applyNestedWhereHas($query, ['order','user'], 'email', $request->s_customer_email);
            }

            if ($request->filled('s_customer_mobile')) {
                $applyNestedWhereHas($query, ['order','user'], 'mobileno', $request->s_customer_mobile);
            }

            if ($request->filled('s_customer_country_code_id')) {
                $applyNestedWhereHas($query, ['order','user'], 'country_code_id', $request->s_customer_country_code_id);
            }

            if ($request->filled('s_customer_id')) {
                $query->where('user_id', $request->s_customer_id);
            }

            // --------------------------
            // TRAINER FILTERS
            // --------------------------
            if ($request->filled('s_trainer_name')) {
                $relation = $type === 'fitness'
                    ? ['serviceProvider','serviceProviderProfile']
                    : ['teacherdetail','teacher'];

                $applyNestedWhereHas($query, $relation, 'name', $request->s_trainer_name);
            }
            if ($request->filled('s_slot_id')) {
                $query->where('id', $request->s_slot_id);
            }

            if ($request->filled('s_trainer_email')) {
                $relation = $type === 'fitness'
                    ? ['serviceProvider','serviceProviderProfile']
                    : ['teacherdetail','teacher'];

                $applyNestedWhereHas($query, $relation, 'email', $request->s_trainer_email);
            }

            if ($request->filled('s_trainer_mobile')) {
                $relation = $type === 'fitness'
                    ? ['serviceProvider']
                    : ['teacherdetail'];

                $applyNestedWhereHas($query, $relation, 'mobileno', $request->s_trainer_mobile);
            }

            if ($request->filled('s_trainer_country_code_id')) {
                $relation = $type === 'fitness'
                    ? ['serviceProvider']
                    : ['teacherdetail'];

                $applyNestedWhereHas($query, $relation, 'country_code_id', $request->s_trainer_country_code_id);
            }

            if ($request->filled('s_trainer_id')) {
                $type === 'fitness'
                    ? $query->where('service_provider_id', $request->s_trainer_id)
                    : $query->where('teacher_id', $request->s_trainer_id);
            }

            // --------------------------
            // PACKAGE FILTER
            // --------------------------
            if ($request->filled('s_package_type')) {
                $query->whereHas('order.orderitems.product', function ($q) use ($request) {
                    $titles = ['Free', 'Free trial (one session)'];

                    if ($request->s_package_type === 'free') {
                        $q->whereIn('title', $titles);
                    } elseif ($request->s_package_type === 'paid') {
                        $q->whereNotIn('title', $titles);
                    }
                });
            }

            // --------------------------
            // INVOICE FILTER
            // --------------------------
            if ($request->filled('s_invoice_no')) {
                $query->whereHas('order', function ($q) use ($request) {
                    $q->where('order_id', $request->s_invoice_no);
                });
            }

            // --------------------------
            // DATE FILTERS
            // --------------------------
            if ($request->filled('s_invoice_date_from') && $request->filled('s_invoice_date_to')) {
                $query->whereHas('order', function ($q) use ($request) {
                    $q->whereBetween('date_of_purchase', [
                        $request->s_invoice_date_from,
                        $request->s_invoice_date_to
                    ]);
                });
            }

            if ($request->filled('s_created_date_from') && $request->filled('s_created_date_to')) {
                $query->whereBetween('updated_at', [
                    $request->s_created_date_from,
                    $request->s_created_date_to
                ]);
            }

            if ($request->filled('s_scheduled_date_from') && $request->filled('s_scheduled_date_to')) {
                $query->whereBetween('date', [
                    $request->s_scheduled_date_from,
                    $request->s_scheduled_date_to
                ]);
            }

            // --------------------------
            // STATUS FILTER
            // --------------------------
            if ($request->filled('s_status')) {
                $statusField = $type === 'fitness'
                    ? 'service_provider_slots.status'
                    : 'teacher_slot.status';

                $query->whereIn($statusField, explode(',', $request->s_status));
            }

            // --------------------------
            // DEFAULT SORT
            // --------------------------
            $slotTable = $type === 'fitness'
                ? 'service_provider_slots'
                : 'teacher_slot';

            return $query->orderBy("{$slotTable}.id", 'DESC');
        };

        // --------------------------
        // QUERIES
        // --------------------------
        $fitnessQuery = ServiceProviderSlot::with([
            'order.orderitems.product.categories',
            'order.user.userprofile',
            'serviceProvider.serviceProviderProfile',
            'userAddress',
            'customerslotadmin'
        ])->where('service_provider_slots.status', '<>', 'free');

        $educationQuery = TeacherSlot::with([
            'order.orderitems.product.categories',
            'order.user.userprofile',
            'teacherdetail.teacher',
            'userAddress',
            'customerslotadminteacher'
        ])->where('teacher_slot.status', '<>', 'free');

        $fitnessQuery = $applyFilters($fitnessQuery, 'fitness');
        $educationQuery = $applyFilters($educationQuery, 'education');

//        $fitnessPaginated = $fitnessQuery->paginate($perPage, ['*'], 'fitness_page', $page);
//        $educationPaginated = $educationQuery->paginate($perPage, ['*'], 'education_page', $page);

        $fitnessPaginated = (clone $fitnessQuery)->paginate($perPage, ['*'], 'fitness_page', $page);
        $educationPaginated = (clone $educationQuery)->paginate($perPage, ['*'], 'education_page', $page);

        // --------------------------
        // MERGE + PAGINATION
        // --------------------------
        $mergedData = $fitnessPaginated->getCollection()
            ->merge($educationPaginated->getCollection())
            ->sortByDesc('updated_at')
            ->values();

        $paginatedSlots = new LengthAwarePaginator(
            $mergedData,
            $fitnessPaginated->total() + $educationPaginated->total(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

//        if ($request->export == 'yes') {
//            $fitnessData = $fitnessQuery->get();
//            $educationData = $educationQuery->get();
//            $orders = $fitnessData->merge($educationData)->sortByDesc('id')->values();
//            $selectedColumns = $request->columns ? explode(',', $request->columns) : [];
//            return $this->downloadSessionsList($orders, $selectedColumns);
//        }
        if ($request->export == 'yes') {
            $fitnessData = (clone $fitnessQuery)->get();
            $educationData = (clone $educationQuery)->get();

            $orders = $fitnessData->merge($educationData)->sortByDesc('id')->take($this->exportRowCap(1000))->values();

            $selectedColumns = $request->columns ? explode(',', $request->columns) : [];

            return $this->downloadSessionsList($orders, $selectedColumns);
        }

        return $this->sendOk($paginatedSlots->toArray(), 'Sessions fetched Successfully', '302');
    }



    public function adminBookingsList2(Request $request) {
        $leader = auth()->user();


        $perPage = (int) $request->get('per_page', 10);


        // Fitness Query
        $fitnessQuery = ServiceProviderSlot::with([
            'order',
            'order.orderitems',
            'order.orderstatus',
            'order.user.userprofile',
            'order.user.countrycode',
            'order.paymentStatus',
            'order.orderitems.product',
            'order.orderitems.product.categories',
            'order.orderitems.product.addons',
            'serviceProvider',
            'serviceProvider.serviceProviderProfile',
            'order.sessions',
            'userAddress',
            'customerslotadmin',
        ])
        ->where('service_provider_slots.status', '<>', 'free')
        ->whereHas('order', function ($q) use ($request) {
        if (!empty($request->app_type)) {
            $q->where('app_type', $request->app_type); // fitness
        }
        });

        if ($leader->type == 24) {
            $ids = TrainerTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
            $fitnessQuery->whereIn('service_provider_id', $ids);
        }

        if (!empty($request->s_status)) {
            $fitnessQuery->whereIn('service_provider_slots.status', explode(',', $request->s_status));
        }

        // Education Query
        $educationQuery = TeacherSlot::with([
            'order',
            'order.orderitems',
            'order.orderstatus',
            'order.user.userprofile',
            'order.user.countrycode',
            'order.paymentStatus',
            'order.orderitems.product',
            'order.orderitems.product.categories',
            'order.orderitems.product.addons',
            'teacherdetail.teacher',
            'teacherdetail.demoSessionteacher',
            'order.sessionsteacher',
            'userAddress',
            'customerslotadminteacher'

        ])
        ->where('teacher_slot.status', '<>', 'free')
        ->whereHas('order', function ($q) use ($request) {
            if (!empty($request->app_type)) {
                $q->where('app_type', $request->app_type); // fitness
            }
        });


        if ($leader->type == 25) {
            $ids = TeacherTeam::where('leader_id', $leader->id)->pluck('follower_id')->push($leader->id)->toArray();
            $educationQuery->whereIn('teacher_id', $ids);
        }

        if (!empty($request->s_status)) {
            $educationQuery->whereIn('teacher_slot.status', explode(',', $request->s_status));
        }
        

        if (isset($request->s_customer_name)) {
            $fitnessQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
            $educationQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
           $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });

           $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }

        if (isset($request->s_customer_country_code_id)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }

        if (isset($request->s_customer_mobile)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }
        
        if (isset($request->s_customer_email)) {
            $fitnessQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', $request->s_customer_email);
            });

            $educationQuery->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', $request->s_customer_email);
            });
        }
        if (isset($request->s_customer_id)) {
            $fitnessQuery->where('user_id', $request->s_customer_id);
            $educationQuery->where('user_id', $request->s_customer_id);
        }
        
        if (isset($request->s_trainer_name)) {
            $fitnessQuery->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
            $educationQuery->whereHas('teacherdetail.teacher', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
        }
        if (isset($request->s_trainer_country_code_id) && isset($request->s_trainer_mobile)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
                $q->where('mobileno', $request->s_trainer_mobile);
            });

            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
                $q->where('mobileno', $request->s_trainer_mobile);
            });
        }

        if (isset($request->s_package_type)) {
            // filter by customer name
            $fitnessQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                if (!empty($request->s_customer_name)) {
                    $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
                }
            });

            $educationQuery->whereHas('order.user.userprofile', function ($q) use ($request) {
                if (!empty($request->s_customer_name)) {
                    $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
                }
            });

            if ($request->s_package_type === 'free') {
                $fitnessQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereIn('title', ['Free', 'Free trial (one session)']);
                });

                $educationQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereIn('title', ['Free', 'Free trial (one session)']);
                });
            } elseif ($request->s_package_type === 'paid') {
                $fitnessQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereNotIn('title', ['Free', 'Free trial (one session)']);
                });
                $educationQuery->whereHas('order.orderitems.product', function ($q) {
                    $q->whereNotIn('title', ['Free', 'Free trial (one session)']);
                });
            }
            // if "all" → do nothing
        }




        if (isset($request->s_trainer_country_code_id)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
        }
        if (isset($request->s_trainer_mobile)) {
            $fitnessQuery->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('mobileno', $request->s_trainer_mobile);
            });
            $educationQuery->whereHas('teacherdetail', function ($q) use ($request) {
                $q->where('mobileno', $request->s_trainer_mobile);
            });
        }
        
        if (isset($request->s_trainer_email)) {
            $fitnessQuery->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_trainer_email}%");
            });

            $educationQuery->whereHas('teacherdetail.teacher', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_trainer_email}%");
            });
        }
        if (isset($request->s_trainer_id)) {
            $fitnessQuery->where('service_provider_id', $request->s_trainer_id);
            $educationQuery->where('teacher_id', $request->s_trainer_id);
        }


        
        if (isset($request->s_invoice_no)) {
            $fitnessQuery->whereHas('order', function ($q) use ($request) {
                $q->where('order_id', $request->s_invoice_no);
            });

             $educationQuery->whereHas('order', function ($q) use ($request) {
                $q->where('order_id', $request->s_invoice_no);
            });
        }
        if (isset($request->sort_by_invoice_no) && in_array($request->sort_by_invoice_no, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_invoice_no === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderByRaw("CASE WHEN orders.order_id IS NULL THEN 1 ELSE 0 END, orders.order_id $sortDirection")
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderByRaw("CASE WHEN orders.order_id IS NULL THEN 1 ELSE 0 END, orders.order_id $sortDirection")
                ->select('teacher_slot.*');
        }
        
        
        if (isset($request->sort_by_invoice_date) && in_array($request->sort_by_invoice_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_invoice_date === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.created_at', $sortDirection)
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.created_at', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_created_date) && in_array($request->sort_by_created_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_created_date === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->orderByRaw("
                      CASE 
                          WHEN orders.updated_at IS NULL THEN 2 
                          ELSE 1 
                      END, 
                      DATE(orders.updated_at) $sortDirection
                  ")
                  ->select('service_provider_slots.*'); // Ensure correct selection
             $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->orderByRaw("
                      CASE 
                          WHEN orders.updated_at IS NULL THEN 2 
                          ELSE 1 
                      END, 
                      DATE(orders.updated_at) $sortDirection
                  ")
                  ->select('teacher_slot.*');
        }

        if (isset($request->single_session_without_vat) && in_array($request->single_session_without_vat, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_session_without_vat === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('teacher_slot.*');
        }
        if (isset($request->single_vat) && in_array($request->single_vat, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_vat === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("orders.tax / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                  ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                  ->orderByRaw("orders.tax / NULLIF(cakes.sessions, 0) $sortDirection")
                  ->select('teacher_slot.*');
        }
        if (isset($request->single_session) && in_array($request->single_session, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->single_session === 'sort_asc') ? 'ASC' : 'DESC';
            
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) $sortDirection")
                  ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                  ->orderByRaw("(orders.actual_total - orders.discount_price) $sortDirection")
                  ->select('teacher_slot.*');
        }
        
        
        if (isset($request->sort_by_address) && in_array($request->sort_by_address, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_address === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.address_other_details', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.address_other_details', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_expiry_date) && in_array($request->sort_by_expiry_date, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_expiry_date === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->orderBy('orders.expiry_date', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->orderBy('orders.expiry_date', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_customer) && in_array($request->sort_by_customer, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_customer === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_trainee) && in_array($request->sort_by_trainee, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_trainee === 'sort_asc') ? 'ASC' : 'DESC';
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
             $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
                ->orderBy('user_profiles.name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_trainer) && in_array($request->sort_by_trainer, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_trainer === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('users', 'users.id', '=', 'service_provider_slots.service_provider_id')
                ->join('service_provider_profiles', 'service_provider_profiles.service_provider_id', '=', 'users.id')
                ->orderBy('service_provider_profiles.name', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('users', 'users.id', '=', 'teacher_slot.teacher_id')
                ->join('teacherdetail', 'teacherdetail.teacher_id', '=', 'users.id')
                ->orderBy('teacherdetail.name', $sortDirection)
                ->select('teacher_slot.*');
        }

        if (isset($request->sort_by_category) && in_array($request->sort_by_category, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_category === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('order_items', 'order_items.order_id', '=', 'service_provider_slots.order_id') // Correcting join reference
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id') 
                ->join('product_product_categories', 'cakes.id', '=', 'product_product_categories.cake_id') 
                ->join('cake_categories', 'product_product_categories.cake_category_id', '=', 'cake_categories.id') 
                ->orderByRaw("
                    CASE 
                        WHEN cake_categories.title IS NULL THEN 1 
                        ELSE 0 
                    END, 
                    cake_categories.title $sortDirection
                ")
                ->select('service_provider_slots.*');

            $educationQuery->join('order_items', 'order_items.order_id', '=', 'teacher_slot.order_id') // Correcting join reference
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id') 
                ->join('product_product_categories', 'cakes.id', '=', 'product_product_categories.cake_id') 
                ->join('cake_categories', 'product_product_categories.cake_category_id', '=', 'cake_categories.id') 
                ->orderByRaw("
                    CASE 
                        WHEN cake_categories.title IS NULL THEN 1 
                        ELSE 0 
                    END, 
                    cake_categories.title $sortDirection
                ")
                ->select('teacher_slot.*');
        }
        
        

        if (isset($request->sort_by_session_id)) {
            if ($request->sort_by_session_id == 'sort_asc') {
                $fitnessQuery->orderBy('id', 'asc');
                $educationQuery->orderBy('id', 'asc');
            } elseif ($request->sort_by_session_id == 'sort_dsc') {
                $fitnessQuery->orderBy('id', 'desc');
                $educationQuery->orderBy('id', 'desc');
            }
        }
      
        if (isset($request->sort_by_eta)) {
            $sortDirection = $request->sort_by_eta == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN eta IS NULL OR TRIM(eta) = '' THEN 2 
                    ELSE 1 
                END, 
                STR_TO_DATE(eta, '%h:%i %p') $sortDirection
            ");
            $educationQuery->orderByRaw("
                CASE 
                    WHEN eta IS NULL OR TRIM(eta) = '' THEN 2 
                    ELSE 1 
                END, 
                STR_TO_DATE(eta, '%h:%i %p') $sortDirection
            ");
        }
        
    
        if (isset($request->sort_by_scheduled_date)) {
            $sortDirection = $request->sort_by_scheduled_date == 'sort_asc' ? 'ASC' : 'DESC';
            $fitnessQuery->orderByRaw("date IS NULL, date $sortDirection");
            $educationQuery->orderByRaw("date IS NULL, date $sortDirection");
        }
       
        if (isset($request->sort_by_comments)) {
            $sortDirection = $request->sort_by_comments == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN TRIM(comments) = '' OR comments IS NULL THEN 2 
                    ELSE 1 
                END, 
                comments $sortDirection
            ")
            ->select('service_provider_slots.*');

            $educationQuery->orderByRaw("
                CASE 
                    WHEN TRIM(comments) = '' OR comments IS NULL THEN 2 
                    ELSE 1 
                END, 
                comments $sortDirection
            ")
            ->select('teacher_slot.*');
        }
        
        if (isset($request->sort_by_rating)) {
            $sortDirection = $request->sort_by_rating == 'sort_asc' ? 'ASC' : 'DESC';
        
            $fitnessQuery->orderByRaw("
                CASE 
                    WHEN TRIM(rating) = '' OR rating IS NULL THEN 2 
                    ELSE 1 
                END, 
                rating $sortDirection
            ");

            $educationQuery->orderByRaw("
                CASE 
                    WHEN TRIM(rating) = '' OR rating IS NULL THEN 2 
                    ELSE 1 
                END, 
                rating $sortDirection
            ");
        }
        
        
        
        if (isset($request->sort_by_note)) {
            $sortDirection = $request->sort_by_note == 'sort_asc' ? 'ASC' : 'DESC';
            $fitnessQuery->orderByRaw("note IS NULL, note $sortDirection");
            $educationQuery->orderByRaw("note IS NULL, note $sortDirection");
        }
        
        if (isset($request->sort_by_package_name) && in_array($request->sort_by_package_name, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_package_name === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->orderBy('order_items.item_name', $sortDirection)
                ->select('service_provider_slots.*');

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->orderBy('order_items.item_name', $sortDirection)
                ->select('teacher_slot.*');
        }
        if (isset($request->sort_by_sessions) && in_array($request->sort_by_sessions, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_sessions === 'sort_asc') ? 'ASC' : 'DESC';

            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.sessions', $sortDirection)
                ->select('service_provider_slots.*');
            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.sessionsteacher', $sortDirection)
                ->select('teacher_slot.*');
        }

        if (isset($request->sort_by_se) && in_array($request->sort_by_se, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_se === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->select(
                    'service_provider_slots.*',
                    'cakes.sessions',
                    DB::raw('SUM(CASE WHEN service_provider_slots.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END) as active_order_count'),
                    DB::raw('(cakes.sessions - SUM(CASE WHEN orders.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END)) as remaining_sessions')
                )
                ->groupBy(
                    'service_provider_slots.id', 
                    'cakes.sessions', 
                    'service_provider_slots.order_id', 
                    'cakes.id'
                ) // Ensure all non-aggregated columns are grouped
                ->orderBy('remaining_sessions', $sortDirection);

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->select(
                    'teacher_slot.*',
                    'cakes.sessions',
                    DB::raw('SUM(CASE WHEN teacher_slot.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END) as active_order_count'),
                    DB::raw('(cakes.sessionsteacher - SUM(CASE WHEN orders.status IN ("enroute", "arrived", "scheduled") THEN 1 ELSE 0 END)) as remaining_sessions')
                )
                ->groupBy(
                    'teacher_slot.id', 
                    'cakes.sessions', 
                    'teacher_slot.order_id', 
                    'cakes.id'
                ) // Ensure all non-aggregated columns are grouped
                ->orderBy('remaining_sessions', $sortDirection);
        }
        if (isset($request->sort_by_remaning_session) && in_array($request->sort_by_remaning_session, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sort_by_remaning_session === 'sort_asc') ? 'ASC' : 'DESC';
        
            $fitnessQuery->join('orders', 'orders.id', '=', 'service_provider_slots.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->leftJoin('service_provider_slots as filtered_slots', function ($join) {
                    $join->on('filtered_slots.order_id', '=', 'orders.id')
                        ->whereIn('filtered_slots.status', ['enroute', 'arrived', 'scheduled']);
                })
                ->selectRaw('service_provider_slots.*, cakes.sessions - COUNT(filtered_slots.id) AS remaining_sessions')
                ->groupBy('service_provider_slots.id', 'cakes.sessions')
                ->orderByRaw('remaining_sessions ' . $sortDirection);

            $educationQuery->join('orders', 'orders.id', '=', 'teacher_slot.order_id')
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->leftJoin('teacher_slot as filtered_slots', function ($join) {
                    $join->on('filtered_slots.order_id', '=', 'orders.id')
                        ->whereIn('filtered_slots.status', ['enroute', 'arrived', 'scheduled']);
                })
                ->selectRaw('teacher_slot.*, cakes.sessionsteacher - COUNT(filtered_slots.id) AS remaining_sessions')
                ->groupBy('teacher_slot.id', 'cakes.sessions')
                ->orderByRaw('remaining_sessions ' . $sortDirection);
        }

        if (isset($request->sort_by_status)) {
            $sortDirection = $request->sort_by_status == 'sort_asc' ? 'asc' : 'desc';
            $fitnessQuery->orderBy('service_provider_slots.status', $sortDirection);
            $educationQuery->orderBy('teacher_slot.status', $sortDirection);
        }

        if (isset($request->s_invoice_date_from) && isset($request->s_invoice_date_to)) {
            $fitnessQuery->whereHas('order', function ($q) use ($request) {
                $q->whereBetween('date_of_purchase', [$request->s_invoice_date_from, $request->s_invoice_date_to]);
            });

             $educationQuery->whereHas('order', function ($q) use ($request) {
                $q->whereBetween('date_of_purchase', [$request->s_invoice_date_from, $request->s_invoice_date_to]);
            });
        }
        
        if (isset($request->s_created_date_from) && isset($request->s_created_date_to)) {
            $fitnessQuery->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
            $educationQuery->whereBetween('updated_at', [$request->s_created_date_from, $request->s_created_date_to]);
        }
        
        if (isset($request->s_scheduled_date_from) && isset($request->s_scheduled_date_to)) {
            $fitnessQuery->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
            $educationQuery->whereBetween('date', [$request->s_scheduled_date_from, $request->s_scheduled_date_to]);
        }
        
        if (isset($request->s_slot_id)) {
            $query->where('id', $request->s_slot_id);
        }
        
        // if (isset($request->s_status) ) {
        //     $query->orderBy('service_provider_slots.updated_at', 'DESC')
        //     ->where('status',$request->s_status)
        //     ->orderBy('service_provider_slots.id', 'DESC'); 
        // }
        
        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
                $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'ASC');
                });
            } else if($request->s_sort == 'sort_2') {
                 $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
                 $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('date_of_purchase', 'DESC');
                });
            } else if($request->s_sort == 'sort_3') {
                $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });

                $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'ASC');
                });
            } else if($request->s_sort == 'sort_4') {
               $fitnessQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
               $educationQuery->whereHas('order', function ($q) {
                    $q->orderBy('expiry_date', 'DESC');
                });
            } else if($request->s_sort == 'sort_5') {
                $fitnessQuery->orderBy('rating', 'ASC');
                $educationQuery->orderBy('rating', 'ASC');
            } else if($request->s_sort == 'sort_6') {
                $fitnessQuery->orderBy('rating', 'DESC');
                $educationQuery->orderBy('rating', 'DESC');
            } else if($request->s_sort == 'sort_7') {
                $fitnessQuery->orderBy('date', 'ASC')->orderBy('time', 'ASC');
                $educationQuery->orderBy('date', 'ASC')->orderBy('time', 'ASC');
            } else if($request->s_sort == 'sort_8') {
                $fitnessQuery->orderBy('date', 'DESC')->orderBy('time', 'DESC');
                $educationQuery->orderBy('date', 'DESC')->orderBy('time', 'DESC');
            } 
            
        }

        if (isset($request->s_invoice_no)) {
            if($request->s_invoice_no == 'sort_asc') {
                $fitnessQuery->orderBy('order_id', 'ASC');
                $educationQuery->orderBy('order_id', 'ASC');
            }
            else if($request->s_invoice_no == 'sort_dsc') {
                $fitnessQuery->orderBy('order_id', 'DESC');
                $educationQuery->orderBy('order_id', 'DESC');
            }
        }

        if (isset($request->expiry_date)) {
            if($request->expiry_date == 'sort_asc') {
                $fitnessQuery->orderBy('expiry_date', 'ASC');
                $educationQuery->orderBy('expiry_date', 'ASC');
            }
            else if($request->expiry_date == 'sort_dsc') {
                $fitnessQuery->orderBy('expiry_date', 'DESC');
                $educationQuery->orderBy('expiry_date', 'DESC');
            }
        }

        if (isset($request->trainee_name)) {
            if($request->trainee_name == 'sort_asc') {
                $fitnessQuery->orderBy('name', 'ASC');
                $educationQuery->orderBy('name', 'ASC');
            }
            else if($request->trainee_name == 'sort_dsc') {
                $fitnessQuery->orderBy('name', 'DESC');
                $educationQuery->orderBy('name', 'DESC');
            }
        }
        if (isset($request->address)) {
            if($request->address == 'sort_asc') {
                $fitnessQuery->orderBy('address_other_details', 'ASC');
                $educationQuery->orderBy('address_other_details', 'ASC');
            }
            else if($request->address == 'sort_dsc') {
                $fitnessQuery->orderBy('address_other_details', 'DESC');
                $educationQuery->orderBy('address_other_details', 'DESC');
            }
        }

         if($request->export == 'yes') {
            $fitnessData   = $fitnessQuery->get();
            $educationData = $educationQuery->get();
            $orders = $fitnessData->merge($educationData)->sortByDesc('id')->values();

            $selectedColumns = $request->columns ? explode(',', $request->columns) : [];
            // Export
            return $this->downloadSessionsList($orders,$selectedColumns);
        }

        if (!isset($request->sort_by_invoice_no) && 
    !isset($request->sort_by_invoice_date) && 
    !isset($request->sort_by_created_date) &&
    !isset($request->sort_by_address) &&
    !isset($request->sort_by_expiry_date) &&
    !isset($request->sort_by_customer) &&
    !isset($request->sort_by_trainee) &&
    !isset($request->sort_by_trainer) &&
    !isset($request->sort_by_category) &&
    !isset($request->sort_by_session_id) &&
    !isset($request->sort_by_eta) &&
    !isset($request->sort_by_scheduled_date) &&
    !isset($request->sort_by_comments) &&
    !isset($request->sort_by_rating) &&
    !isset($request->sort_by_note) &&
    !isset($request->sort_by_package_name) &&
    !isset($request->sort_by_sessions) &&
    !isset($request->sort_by_se) &&
    !isset($request->sort_by_remaning_session) &&
    !isset($request->sort_by_status)
) {
    $fitnessQuery->orderBy('id', 'DESC');
    $educationQuery->orderBy('id', 'DESC');
}
        $fitnessData = $fitnessQuery->get();
        $educationData = $educationQuery->get();

    // Merge and sort
    $data = $fitnessData->merge($educationData)->sortByDesc('updated_at')->values();
            // First get paginated results

            // $paginatedSlots = $fitnessQuery->paginate($perPage);
            // $paginatedSlots = $educationQuery->paginate($perPage);
           

           $page = LengthAwarePaginator::resolveCurrentPage();

    // Slice the merged collection for the current page
    $currentPageItems = $data->slice(($page - 1) * $perPage, $perPage)->values();

    // Create paginator
    $paginatedSlots = new LengthAwarePaginator(
        $currentPageItems,       // items for current page
        $data->count(),          // total items
        $perPage,                // per page
        $page,                   // current page
        [
            'path' => request()->url(),
            'query' => request()->query() // preserve query params
        ]
    );
        // $paginatedSlots = $query->paginate(50);

        // Then transform the collection
        $paginatedSlots->getCollection()->transform(function ($slot) {
            if ($slot->order && $slot->order->orderitems->isNotEmpty()) {
                $product = $slot->order->orderitems->first()->product;
                $totalSessions = $product->sessions ?? 1;
        
                // Calculate remaining sessions
                $completedSessions = $slot->order->sessions->count();
                $remainingSessions = max(0, $totalSessions - $completedSessions);
                
                // Get current date
                $today = now()->format('Y-m-d');
        
                $slot->single_session_without_vat = round(($slot->order->actual_total - $slot->order->discount_price) / $totalSessions, 2);
                $slot->single_vat = round($slot->order->tax / $totalSessions, 2);
                $slot->total_vat = round($slot->order->tax, 2);
                // $addonsTotal = 0;
                // if ($product && $product->addons) {
                //     $addonsTotal = $product->addons->sum('price');
                // }
               
                // $slot->single_session =round($addonsTotal  / $totalSessions, 2);
                $slot->single_session = round($slot->order->total_price / $totalSessions, 2);
                $slot->total_exclude_vat = round($slot->order->actual_total-$slot->order->discount_price, 2);
                // $slot->total_package = round($addonsTotal, 2);
                $slot->total_package = round($slot->order->total_price, 2);
                $slot->discount_price = round($slot->order->discount_price, 2);

                // Apply multiplier if today > scheduled date
        if ($slot->date && $today > $slot->date) {
            $slot->remaining_single_session =  $slot->single_session;
            $slot->remaining_total_exclude_vat =  $slot->single_session_without_vat;
        }
        
        log::info("remaining ouside conf",[$remainingSessions]);
        log::info("remaining ouside conf sesssss",[$slot->single_session]);
        // Apply multiplier if today > expiry date
        if ($slot->order->expiry_date && $today > $slot->order->expiry_date) {
            log::info("remaining inside ",[$remainingSessions]);
        
            $slot->remaining_total = round(($remainingSessions * $slot->order->total_price) / $totalSessions, 2);
            log::info("remaining out ",[ $slot->remaining_total]);
        }
               
                // Calculate VAT percentage
                if ($slot->order->total_price > 0) { // Avoid division by zero
                    $slot->vat_percentage = round(($slot->order->tax / $slot->order->total_price) * 100, 2);
                } else {
                    $slot->vat_percentage = 0;
                }
               
            } else {
                $slot->single_session_without_vat = round(0, 2);
                $slot->single_vat = round(0, 2);
                $slot->single_session = round(0, 2);
                $slot->total_vat = round(0, 2);
                $slot->total_exclude_vat = round(0, 2);
                $slot->total_package = round(0, 2);
                $slot->discount_price = round(0, 2);
                $slot->remaining_single_session = round(0, 2);
                $slot->remaining_total_exclude_vat = round(0, 2);
                $slot->remaining_total = round(0, 2);
                $slot->vat_percentage = round(0, 2);
            }
            
            return $slot;
        });

        
       
        
       
        // $sql = $query->toSql();
        // $bindings = $query->getBindings();
        // Log:info('query', ['sql' => $sql, 'bindings' => $bindings]);
    //    $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();
    $data = $paginatedSlots->toArray();

        // $data = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function downloadSessionsList1($data)
    {
        
        //dd( $data);
        return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
            // Define header rows
            $headers = [
                'A1' => 'Session ID',
                'B1' => 'Customer Name',
                'C1' => 'Customer Mobile',
                'D1' => 'Customer Email',
                'E1' => 'Address',
                'F1' => 'Package',
                'G1' => 'Invoice No',
                'H1' => 'Category',
                'I1' => 'Trainee',
                'J1' => 'Expiry Date',
                'K1' => 'Trainer Name',
                'L1' => 'Trainer Mobile',
                'M1' => 'Trainer Email',
                'N1' => 'Invoice Date',
                'O1' => 'Created Date',
                'P1' => 'Scheduled Date',
                'Q1' => 'Total Sessions',
                'R1' => 'Remaining Sessions',
                'S1' => 'Session Price (Incl. Vat)',
                'T1' => 'Session Price (Excl. Vat) ',
                'U1' => 'VAT Price',
                'V1' => 'Package Price (Incl. Vat) ',
                'W1' => 'Status',
                'X1' => 'ETA',
                'Y1' => 'Rating',
                'Z1' => 'Comments',
                'AA1' => 'Session Duration',
                'AB1' => 'Travel Duration',
                
            ];
            
            // Add headers to the sheet
            foreach ($headers as $cell => $header) {
                $sheet->cell($cell, $header);
            }
            
            // Start adding data from row 2
            $row = 2;

            $sortedData = collect($data)->sortByDesc('id');


            
            // Iterate through each data item
            foreach ($sortedData as $value) {
                
                // Retrieve values using null coalescing operators
                $sessionId = $value->id ?? '';
                $customerName = $value->order->user->userprofile->name ?? '';
                $customerMobile = '+' . ($value->order->user->countrycode->country_code ?? '') . ($value->order->user->mobileno ?? '');
                $customerEmail = $value->order->user->email ?? '';
                $address = $value->order->address_other_details ?? '';
                $package = $value->order->orderitems[0]->item_name ?? '';
                $invoiceNo = $value->order->order_id ?? '';
                $category = $value->order->orderitems[0]->product->categories[0]->title ?? '';
                $traineeName = $value->order->user->userprofile->name ?? '';
                $expiryDate = $value->order->expiry_date ?? '';
                $trainerName = $value->serviceProvider->serviceProviderProfile->name ?? '';
                $trainerMobile = '+' . ($value->serviceProvider->countrycode->country_code ?? '') . ($value->serviceProvider->mobileno ?? '');
                $trainerEmail = $value->serviceProvider->email ?? '';
                $invoiceDate = $value->order->date_of_purchase ?? '';
                $createdDate = $value->created_at ?? '';
                $scheduledDate = $value->date . ' at ' . $value->time ?? '';
                $totalSessions = $value->order->orderitems[0]->product->sessions ?? '';
                $remainingSessions = ($value->order->orderitems[0]->product->sessions ?? 0) - count($value->order->sessions ?? []);
                $sessionPriceInclVat = $value->order && $value->order->orderitems->isNotEmpty()
                    ? round($value->order->total_price / $totalSessions, 2)
                    : 0.00;
                $sessionPriceExclVat = $value->order && $value->order->orderitems->isNotEmpty()
                    ? round(($value->order->actual_total - $value->order->discount_price) / $totalSessions, 2)
                    : 0.00;
                $vatPrice = $value->order && $value->order->orderitems->isNotEmpty()
                    ? round($value->order->tax / $totalSessions, 2)
                    : 0.00;
                $total_package = $value->order->total_price ?? '';
                $status = $value->status ?? '';
                $eta = 'NA';
                $rating = $value->rating ?? '';
                $comments = $value->comments ?? '';

                $session_duration = $value->session_duration_minutes !== null 
                                    ? $value->session_duration_minutes . " min" 
                                    : 'NA';

                $travel_duration = $value->travel_duration_minutes !== null 
                                    ? $value->travel_duration_minutes . " min" 
                                    : 'NA';

                
                // Fill in the sheet cells
                $sheet->cell('A' . $row, (string)$sessionId);
                $sheet->cell('B' . $row, (string)$customerName);
                $sheet->cell('C' . $row, (string)$customerMobile);
                $sheet->cell('D' . $row, (string)$customerEmail);
                $sheet->cell('E' . $row, (string)$address);
                $sheet->cell('F' . $row, (string)$package);
                $sheet->cell('G' . $row, (string)$invoiceNo);
                $sheet->cell('H' . $row, (string)$category);
                $sheet->cell('I' . $row, (string)$traineeName);
                $sheet->cell('J' . $row, (string)$expiryDate);
                $sheet->cell('K' . $row, (string)$trainerName);
                $sheet->cell('L' . $row, (string)$trainerMobile);
                $sheet->cell('M' . $row, (string)$trainerEmail);
                $sheet->cell('N' . $row, (string)$invoiceDate);
                $sheet->cell('O' . $row, (string)$createdDate);
                $sheet->cell('P' . $row, (string)$scheduledDate);
                $sheet->cell('Q' . $row, (string)$totalSessions);
                $sheet->cell('R' . $row, (string)$remainingSessions);
                $sheet->cell('S' . $row, (string)$sessionPriceInclVat);
                $sheet->cell('T' . $row, (string)$sessionPriceExclVat);
                $sheet->cell('U' . $row, (string)$vatPrice);
                $sheet->cell('V' . $row, (string)$total_package);
                $sheet->cell('W' . $row, (string)$status);
                $sheet->cell('X' . $row, (string)$eta);
                $sheet->cell('Y' . $row, (string)$rating);
                $sheet->cell('Z' . $row, (string)$comments);
                $sheet->cell('AA' . $row, (string)$session_duration);
                $sheet->cell('AB' . $row, (string)$travel_duration);
                
                // Increment the row counter
                $row++;
            }
        });

        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function downloadSessionsList($data, $selectedColumns = [])
    {
        // Helper to safely get nested values, including numeric array/collection indexes
        $getNested = function ($obj, $keys, $default = '') {
            foreach ($keys as $key) {
                if (is_object($obj)) {
                    if (isset($obj->$key)) {
                        $obj = $obj->$key;
                    } elseif (is_numeric($key) && isset($obj[$key])) {
                        $obj = $obj[$key];
                    } else {
                        return $default;
                    }
                } elseif (is_array($obj)) {
                    if (isset($obj[$key])) {
                        $obj = $obj[$key];
                    } else {
                        return $default;
                    }
                } else {
                    return $default;
                }
            }
            return $obj;
        };

        // Define all possible columns
        $allColumns = [
            'session_id' => ['label' => 'Session ID', 'callback' => fn($v) => $v->id ?? ''],
            'customer_name' => ['label' => 'Customer Name', 'callback' => fn($v) => $getNested($v, ['order','user','userprofile','name'])],
            'customer_mobile' => ['label' => 'Customer Mobile', 'callback' => fn($v) => ($code = $getNested($v, ['order','user','countrycode','country_code'])) && ($no = $getNested($v, ['order','user','mobileno'])) ? "+$code$no" : ''],
            'customer_email' => ['label' => 'Customer Email', 'callback' => fn($v) => $getNested($v, ['order','user','email'])],
            'address' => ['label' => 'Address', 'callback' => fn($v) => $getNested($v, ['order','address_other_details'])],
            'package' => ['label' => 'Package', 'callback' => fn($v) => $getNested($v, ['order','orderitems',0,'item_name'])],
            'invoice_no' => ['label' => 'Invoice No', 'callback' => fn($v) => $getNested($v, ['order','order_id'])],
            'category' => ['label' => 'Category', 'callback' => fn($v) => $getNested($v, ['order','orderitems',0,'product','categories',0,'title'])],
            'trainee_name' => ['label' => 'Trainee', 'callback' => fn($v) => $getNested($v, ['order','user','userprofile','name'])],
            'expiry_date' => ['label' => 'Expiry Date', 'callback' => fn($v) => $getNested($v, ['order','expiry_date'])],
            'trainer_name' => ['label' => 'Trainer Name', 'callback' => fn($v) => $getNested($v, ['serviceProvider','serviceProviderProfile','name'])],
            'trainer_mobile' => ['label' => 'Trainer Mobile', 'callback' => fn($v) => ($code = $getNested($v, ['serviceProvider','countrycode','country_code'])) && ($no = $getNested($v, ['serviceProvider','mobileno'])) ? "+$code$no" : ''],
            'trainer_email' => ['label' => 'Trainer Email', 'callback' => fn($v) => $getNested($v, ['serviceProvider','email'])],
            'invoice_date' => ['label' => 'Invoice Date', 'callback' => fn($v) => $getNested($v, ['order','date_of_purchase'])],
            'created_date' => ['label' => 'Created Date', 'callback' => fn($v) => $v->created_at ?? ''],
            'scheduled_date' => ['label' => 'Scheduled Date', 'callback' => fn($v) => ($v->date ?? '') . ' at ' . ($v->time ?? '')],
            'total_sessions' => ['label' => 'Total Sessions', 'callback' => fn($v) => $getNested($v, ['order','orderitems',0,'product','sessions'])],
            'remaining_sessions' => ['label' => 'Remaining Sessions', 'callback' => fn($v) => ($getNested($v, ['order','orderitems',0,'product','sessions'],0)) - count($getNested($v, ['order','sessions'],[]))],
            'session_price_incl_vat' => ['label' => 'Session Price (Incl. Vat)', 'callback' => fn($v) => ($total = $getNested($v, ['order','orderitems',0,'product','sessions'],1)) ? round($getNested($v, ['order','total_price'],0)/$total,2) : 0],
            'session_price_excl_vat' => ['label' => 'Session Price (Excl. Vat)', 'callback' => fn($v) => ($total = $getNested($v, ['order','orderitems',0,'product','sessions'],1)) ? round(($getNested($v, ['order','actual_total'],0)-$getNested($v, ['order','discount_price'],0))/$total,2) : 0],
            'vat_price' => ['label' => 'VAT Price', 'callback' => fn($v) => ($total = $getNested($v, ['order','orderitems',0,'product','sessions'],1)) ? round($getNested($v, ['order','tax'],0)/$total,2) : 0],
            'total_package' => ['label' => 'Package Price (Incl. Vat)', 'callback' => fn($v) => $getNested($v, ['order','total_price'])],
            'status' => ['label' => 'Status', 'callback' => fn($v) => $v->status ?? ''],
            'eta' => ['label' => 'ETA', 'callback' => fn($v) => 'NA'],
            'rating' => ['label' => 'Rating', 'callback' => fn($v) => $v->rating ?? ''],
            'comments' => ['label' => 'Comments', 'callback' => fn($v) => $v->comments ?? ''],
            'session_duration' => ['label' => 'Session Duration', 'callback' => fn($v) => $v->session_duration_minutes !== null ? $v->session_duration_minutes . ' min' : 'NA'],
            'travel_duration' => ['label' => 'Travel Duration', 'callback' => fn($v) => $v->travel_duration_minutes !== null ? $v->travel_duration_minutes . ' min' : 'NA'],
        ];

        // Expand 'customer' keyword
        $finalColumns = [];
        if (
            empty($selectedColumns) ||
            (count($selectedColumns) === 1 && $selectedColumns[0] === 'all')
        ) {
            $finalColumns = array_keys($allColumns);
        } else {
            $finalColumns = [];
            foreach ($selectedColumns as $col) {
                if ($col === 'customer') {
                    $finalColumns[] = 'customer_name';
                    $finalColumns[] = 'customer_mobile';
                    $finalColumns[] = 'customer_email';
                } elseif ($col === 'trainee') {
                    $finalColumns[] = 'trainee_name';
                } elseif ($col === 'trainer') {
                    $finalColumns[] = 'trainer_name';
                    $finalColumns[] = 'trainer_mobile';
                    $finalColumns[] = 'trainer_email';
                } else {
                    $finalColumns[] = $col;
                }
            }
        }


        // Helper to convert index to Excel letters
        function getExcelColumn($index) {
            $letters = '';
            while ($index >= 0) {
                $letters = chr($index % 26 + 65) . $letters;
                $index = intdiv($index, 26) - 1;
            }
            return $letters;
        }

        return Excel::create('bookings_export', function($excel) use ($data, $finalColumns, $allColumns) {
            $excel->sheet('Sheet1', function($sheet) use ($data, $finalColumns, $allColumns) {
                // Write headers
                foreach ($finalColumns as $i => $col) {
                    if (!isset($allColumns[$col])) continue;
                    $sheet->cell(getExcelColumn($i) . '1', $allColumns[$col]['label']);
                }

                $row = 2;
                $sortedData = collect($data)->sortByDesc('id');

                foreach ($sortedData as $item) {
                    foreach ($finalColumns as $i => $col) {
                        if (!isset($allColumns[$col])) continue;

                        // SAFELY CAST TO STRING
                        $value = $allColumns[$col]['callback']($item);
                        $sheet->cell(getExcelColumn($i) . $row, is_null($value) ? '' : (string)$value);
                    }
                    $row++;
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }





    
    public function adminServiceProviderSlots1(Request $request, $service_provider_id) {

        $query = ServiceProviderSlot::
                where('service_provider_id', $service_provider_id)
               ->whereIn('status', ['free', 'scheduled'])
                ->orderBy('date')
                ->orderBy('time');

        if ($request->date_from && $request->date_to) {
            $query->whereBetween('date', [$request->date_from, $request->date_to]);
        }

        if($request->type == "active")
        {
            $query->where('date', '>=', today());
             $data = $query->get();

        }
        if($request->type == "inactive")
        {

            $query->where('date', '<=',today());
             $data = $query->get();
             dd($data);
        }
        else
        {
            $data = $query->get();
        }

        if($data) {
            return $this->sendOk($data, 'Slots fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Slots available', '302');
        }
    }

    public function adminServiceProviderSlots(Request $request, $service_provider_id) {
        $today = Carbon::today()->format('Y-m-d');
        $query = ServiceProviderSlot::where('service_provider_id', $service_provider_id)
            ->whereIn('status', ['free', 'scheduled'])
            ->orderBy('date')
            ->orderBy('time');



        if ($request->date_from && $request->date_to) {
            $query->whereBetween('date', [
                Carbon::parse($request->date_from)->format('Y-m-d'),
                Carbon::parse($request->date_to)->format('Y-m-d')
            ]);
        }

        if ($request->type == "active") {
            $query->where('date', '>=', $today); // Active slots (today and future)
             $data = $query->get();
        } elseif ($request->type == "inactive") {
            $query->where('date', '<', $today); // Inactive slots (past only)
             $data = $query->get();
        }
        else
        {
             $data = $query->get();
        }

       

        if (!$data->isEmpty()) {
            return $this->sendOk($data, 'Slots fetched successfully', '302');
        } else {
            return $this->sendNotOk('No slots available', '302');
        }
    }


    public function adminServiceProvidersubscription(Request $request, $service_provider_id) {

        $query = Subscription::
                where('service_provider_id', $service_provider_id)
                ->orderBy('created_at');

        if ($request->name) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }  
        if ($request->user_id) {
            $query->where('user_id',$request->user_id);
        } 
        if ($request->email) {
            $query->where('email',$request->email);
        }      
        if ($request->date_from && $request->date_to) {
            $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
        }

        $data = $query->get();


        if($data) {
            return $this->sendOk($data, 'Subscription fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Subscription available', '302');
        }
    }
   
     
    
    

    public function adminServiceProviderAddSlot1(Request $request) 
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'trainer_id' => 'required|integer',
            // 'date_from' => ['required', 'date', 'after_or_equal:' . Carbon::today()->format('Y-m-d')],
            // 'date_to' => ['required', 'date', 'after_or_equal:' . Carbon::today()->format('Y-m-d')],
            'working_days' => 'required|array',
            'first_shift_start_time' => ['required', 'date_format:H:i'],
            'first_shift_end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->first_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->first_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The first shift end time must be after first shift start time.');
                    }
                }
            }],
            'second_shift_start_time' => ['nullable', 'date_format:H:i'],
            'second_shift_end_time' => ['nullable', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->second_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->second_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The second shift end time must be after second shift start time.');
                    }
                }
            }],
            'slot_gap' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        // Convert shift times to array
        $shifts = [];
        if (!empty($request->first_shift_start_time) && !empty($request->first_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->first_shift_start_time,
                'end_time' => $request->first_shift_end_time
            ];
        }

        if (!empty($request->second_shift_start_time) && !empty($request->second_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->second_shift_start_time,
                'end_time' => $request->second_shift_end_time
            ];
        }

        // If no valid shifts are provided, return an error
        if (empty($shifts)) {
            return $this->sendNotOk('No shift times provided', '400');
        }

        // Default slot duration and gap
        $slotDuration = 60; // Default slot duration (can be modified)
        $slotGap = $request->slot_gap ?? 0;
        $workingDays = $request->working_days;
        $period = CarbonPeriod::create($request->date_from, $request->date_to);

        // Check if at least one working day is available in the date range
        $validDaysExist = false;
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                $validDaysExist = true;
                break;
            }
        }

        if (!$validDaysExist) {
            return $this->sendNotOk('Your Selected working days are not available in your selected dates', '400');
        }

        $slotsAdded = false;

        // Iterate through the selected date range
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                foreach ($shifts as $shift) {
                    $time = Carbon::parse($shift['start_time']);
                    $endTime = Carbon::parse($shift['end_time']);

                    while ($time->lessThan($endTime)) {
                        // Check if slot already exists
                        $slotExist = ServiceProviderSlot::where([
                            ['service_provider_id', '=', $request->trainer_id],
                            ['date', '=', $date->format('Y-m-d')],
                            ['time', '=', $time->format('H:i')]
                        ])->exists();

                        if ($slotExist) {
                            return $this->sendNotOk("Slot already exists for date " . $date->format('Y-m-d'), '400');
                        }

                        // Add new slot
                        $data = new ServiceProviderSlot;
                        $data->service_provider_id = $request->trainer_id;
                        $data->date = $date->format('Y-m-d');
                        $data->time = $time->format('H:i');
                        $data->status = "free";
                        $data->save();
                        $slotsAdded = true;

                        // Move to the next slot, considering the gap time
                        $time->addMinutes($slotDuration + $slotGap);
                    }
                }
            }
        }

        return $slotsAdded 
            ? $this->sendOk('true', 'Slots added successfully', '302') 
            : $this->sendNotOk('Slots already exists', '302');
    }

    public function adminServiceProviderAddSlot(Request $request) 
    {
        // Define maximum boundary date (Exactly 4 months from today)
        $maxDateLimit = Carbon::today()->addMonths(4)->format('Y-m-d');
    
        // Validate input
        $validator = Validator::make($request->all(), [
            'trainer_id' => 'required|integer',
            'date_from' => [
                'required', 
                'date', 
                'after_or_equal:' . Carbon::today()->format('Y-m-d'),
                'before_or_equal:' . $maxDateLimit
            ],
            'date_to' => [
                'required', 
                'date', 
                'after_or_equal:date_from', // Must be equal to or after start date
                'before_or_equal:' . $maxDateLimit // Cannot exceed 4 months from today
            ],
            'working_days' => 'required|array',
            'first_shift_start_time' => ['required', 'date_format:H:i'],
            'first_shift_end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->first_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->first_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The first shift end time must be after first shift start time.');
                    }
                }
            }],
            'second_shift_start_time' => ['nullable', 'date_format:H:i'],
            'second_shift_end_time' => ['nullable', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->second_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->second_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The second shift end time must be after second shift start time.');
                    }
                }
            }],
            'slot_gap' => 'nullable|integer|min:0',
        ], [
            // Custom error messages informing the user about the rule restriction
            'date_from.before_or_equal' => "The starting date cannot exceed 4 months from today ($maxDateLimit).",
            'date_to.before_or_equal' => "The ending date cannot exceed 4 months from today ($maxDateLimit)."
        ]);
    
        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
    
        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype->name;
    
        // Retrieve user permissions
        $permission = Userpermission::where('user_type', $name)->where('section', 'trainers')->first();
    
        if ($permission) {
            $permissionsArray = json_decode($permission->permission, true);
        } else {
            $permissionsArray = [];
        }
        
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }
    
        // Convert shift times to array
        $shifts = [];
        if (!empty($request->first_shift_start_time) && !empty($request->first_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->first_shift_start_time,
                'end_time' => $request->first_shift_end_time
            ];
        }
    
        if (!empty($request->second_shift_start_time) && !empty($request->second_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->second_shift_start_time,
                'end_time' => $request->second_shift_end_time
            ];
        }
    
        if (empty($shifts)) {
            return $this->sendNotOk('No shift times provided', '400');
        }
    
        // Default slot duration and gap
        $slotDuration = 60; 
        $slotGap = $request->slot_gap ?? 0;
        $workingDays = $request->working_days;
        $period = CarbonPeriod::create($request->date_from, $request->date_to);
    
        // Check if at least one working day is available in the date range
        $validDaysExist = false;
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                $validDaysExist = true;
                break;
            }
        }
    
        if (!$validDaysExist) {
            return $this->sendNotOk('Your Selected working days are not available in your selected dates', '400');
        }
    
        $slotsAdded = false;
    
        // Iterate through the selected date range
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                foreach ($shifts as $shift) {
                    $time = Carbon::parse($shift['start_time']);
                    $endTime = Carbon::parse($shift['end_time']);
    
                    while ($time->lessThan($endTime)) {
                        // Check if an ACTIVE slot exists (ignoring cancelled slots)
                        $slotExist = ServiceProviderSlot::where([
                            ['service_provider_id', '=', $request->trainer_id],
                            ['date', '=', $date->format('Y-m-d')],
                            ['time', '=', $time->format('H:i')],
                            ['status', '!=', 'cancelled'] // Ignore cancelled slots
                        ])->exists();
    
                        if ($slotExist) {
                            return $this->sendNotOk("Slot already exists for date " . $date->format('Y-m-d') . " at " . $time->format('H:i'), '400');
                        }
    
                        // Add new slot
                        $data = new ServiceProviderSlot;
                        $data->service_provider_id = $request->trainer_id;
                        $data->date = $date->format('Y-m-d');
                        $data->time = $time->format('H:i');
                        $data->status = "free";
                        $data->save();
                        $slotsAdded = true;
    
                        // Move to the next slot, considering the gap time
                        $time->addMinutes($slotDuration + $slotGap);
                    }
                }
            }
        }
    
        return $slotsAdded 
            ? $this->sendOk('true', 'Slots added successfully', '302') 
            : $this->sendNotOk('Slots already exists', '302');
    }

    public function adminUpdateSessionStatus(Request $request) {
    $validator = Validator::make($request->all(), [
        'session_id' => 'required|integer',
        'status' => 'required|in:scheduled,enroute,completed,confirmed,cancelled,rejected',
        'status_description' => 'nullable|string|max:500',

    ]);

    if($validator->fails()) {
        return  $this->sendError('Validation Failed',$validator->messages());
    }
    
    $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
    Log::info('sendData', [$data]);
    if($request->status == 'completed')
        $data->completed_on = Carbon::now();
    $data->status = $request->status;
      if ($request->has('status_description')) {
          $data->status_description = $request->status_description;
      }

    $loginuser = JWTAuth::parseToken()->authenticate();

    $usertype = UserType::where('id',$loginuser->type)->first();
    
    $name = $usertype->name;

    // Retrieve user permissions (assuming $permission is assigned somewhere)
    $permission = Userpermission::where('user_type', $name)->where('section','sessions')->first();


    if ($permission) {
        $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
    } else {
        $permissionsArray = [];
    }
    if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
        return $this->sendNotOk("You don't have permission to access this module.",'302');;
    }
    
    if($data->save()) {
        // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
        $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
        
        $customer_name = $data['customer']['userprofile']['name'];
        $dob = $data['customer']['userprofile']['dob'];
        $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
        $date = $data->date;
        $time = $data->time;
        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";
        $sendData['subject'] = "Shagf - Session status updated";
        $sendData['subject_ar'] = "شغف - تم تحديث حالة الجلسة";
        
        // Initialize message variables for both languages
        $message_en = '';
        $message_ar = '';
        
        if($request->status == 'enroute') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_notification', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'package_name' => $package_name,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_notification', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'package_name' => $package_name,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        }

        elseif($request->status == 'scheduled') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_scheduled_message', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_scheduled_message', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;

            if ($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_messages', // Translation key for Arabic message
                    'ar', // Arabic language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );

            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_messages', // Translation key for English message
                    'en', // English language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['subject'] = "Shagf - Session scheduled";
        }

        elseif($request->status == 'confirmed') 
        {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_confirmation', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_confirmation', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        } 
        elseif($request->status == 'cancelled') {
            $new = new ServiceProviderSlot;
            $new->service_provider_id = $data->service_provider_id;
            $new->date = $data->date;
            $new->time = $data->time;
            $new->status = "free";

            $new->save();
            
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_cancelled', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_cancelled', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;

            if ($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_session_cancelled', // Translation key for Arabic message
                    'ar', // Arabic language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );

            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_session_cancelled', // Translation key for English message
                    'en', // English language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['subject'] = "Shagf - Session cancelled";
            
        } 

        elseif($request->status == 'completed') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_successful', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_successful', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        }
    
        if(isset($message)) {
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
        }
        
        if(isset($messageTrainer)) {
            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
            $sendDataTrainer['message'] = $messageTrainer;
            
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
        }
        
        // send notification end
        
        return $this->sendOk($data, 'Sessions updated Successfully', '302');
    } else {
        return $this->sendNotOk('Failed', '302');
    }
    
    }

    public function adminUpdateSessionStatusteacher(Request $request) {
    $validator = Validator::make($request->all(), [
        'session_id' => 'required|integer',
        'status' => 'required|in:scheduled,enroute,completed,confirmed,cancelled,rejected',
        'status_description' => 'nullable|string|max:500',

    ]);

    if($validator->fails()) {
        return  $this->sendError('Validation Failed',$validator->messages());
    }
    
    $data = TeacherSlot::with('teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
    Log::info('sendData', [$data]);
    if($request->status == 'completed')
        $data->completed_on = Carbon::now();
    $data->status = $request->status;
      if ($request->has('status_description')) {
          $data->status_description = $request->status_description;
      }

    $loginuser = JWTAuth::parseToken()->authenticate();

    $usertype = UserType::where('id',$loginuser->type)->first();
    
    $name = $usertype->name;

    // Retrieve user permissions (assuming $permission is assigned somewhere)
    $permission = Userpermission::where('user_type', $name)->where('section','sessions')->first();


    if ($permission) {
        $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
    } else {
        $permissionsArray = [];
    }
    if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
        return $this->sendNotOk("You don't have permission to access this module.",'302');;
    }
    
    if($data->save()) {
        // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
        $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
        
        $customer_name = $data['customer']['userprofile']['name'];
        $dob = $data['customer']['userprofile']['dob'];
        $trainer_name = $data['teacherdetail']['teacher']['name'];
        $date = $data->date;
        $time = $data->time;
        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";
        $sendData['subject'] = "Shagf - Session status updated";
        $sendData['subject_ar'] = "شغف - تم تحديث حالة الجلسة";
        
        // Initialize message variables for both languages
        $message_en = '';
        $message_ar = '';
        
        if($request->status == 'enroute') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_notification', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'package_name' => $package_name,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_notification', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'package_name' => $package_name,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        }

        elseif($request->status == 'scheduled') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_scheduled_message', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_scheduled_message', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;

            if ($data['teacherdetail']['teacher']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_messages', // Translation key for Arabic message
                    'ar', // Arabic language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );

            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_messages', // Translation key for English message
                    'en', // English language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['subject'] = "Shagf - Session scheduled";
        }

        elseif($request->status == 'confirmed') 
        {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_confirmation', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_confirmation', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        } 
        elseif($request->status == 'cancelled') {
            $new = new TeacherSlot;
            $new->teacher_id = $data->teacher_id;
            $new->date = $data->date;
            $new->time = $data->time;
            $new->status = "free";
            $new->save();
            
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_cancelled', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_cancelled', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;

            if ($data['teacherdetail']['teacher']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_session_cancelled', // Translation key for Arabic message
                    'ar', // Arabic language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );

            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];
                $messageTrainer = getTranslation(
                    'admin_trainer_session_cancelled', // Translation key for English message
                    'en', // English language
                    [
                        'trainer_name' => $trainer_name,
                        'customer_name' => $customer_name,
                        'date' => $date,
                        'time' => $time,
                        'package_name' => $package_name,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $messageTrainer = str_replace(
                    [
                        "{customer_name}", 
                        "{customer_dob}", 
                        "{package_name}", 
                        "{trainer_name}", 
                        "{session_schedule_date}", 
                        "{session_schedule_time}", 
                        "{session_delivery_date}", 
                        "{session_delivery_time}", 
                        "{customer_care_email}", 
                        "{package_expiry_date}", 
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name, 
                        $dob, 
                        $package_name, 
                        $trainer_name, 
                        $date, 
                        $time, 
                        $date, 
                        $time, 
                        $customer_care_email, 
                        $expiry_date, 
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['subject'] = "Shagf - Session cancelled";
            
        } 

        elseif($request->status == 'completed') {
            $package_name = $data['order']['orderitems'][0]['product']['title'];
            $expiry_date = $data['order']['expiry_date'];
            $purchase_date = $data['order']['date_of_purchase'];
            $message_en = getTranslation(
                'admin_customer_session_successful', // Translation key for English message
                'en', // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_en = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            
            $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            $message_ar = getTranslation(
                'admin_customer_session_successful', // Translation key for Arabic message
                'ar', // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'package_name' => $package_name,
                    'dob'=>$dob,
                    'expiry_date'=>$expiry_date,
                    'date_of_purchase'=> $purchase_date,
                    'customer_care_phone'=> $customer_care_phone,
                ]
            );
            $message_ar = str_replace(
                [
                    "{customer_name}", 
                    "{customer_dob}", 
                    "{package_name}", 
                    "{trainer_name}", 
                    "{session_schedule_date}", 
                    "{session_schedule_time}", 
                    "{session_delivery_date}", 
                    "{session_delivery_time}", 
                    "{customer_care_email}", 
                    "{package_expiry_date}", 
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name, 
                    $dob, 
                    $package_name, 
                    $trainer_name, 
                    $date, 
                    $time, 
                    $date, 
                    $time, 
                    $customer_care_email, 
                    $expiry_date, 
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
        }
    
        if(isset($message)) {
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
        }
        
        if(isset($messageTrainer)) {
            $sendDataTrainer['mobile'] = $data['teacherdetail']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
            $sendDataTrainer['message'] = $messageTrainer;
            
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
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

       
        $query  = ServiceProviderSlot::where('service_provider_id', $trainer_id)
                ->where('date', '>=', Carbon::today())
                ->where(function ($query) {
                    $query->where('date', '>', Carbon::today())
                          ->orWhere(function ($query) {
                              $query->where('date', '=', Carbon::today())
                                    ->where('time', '>', Carbon::now()->toTimeString());
                          });
                })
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
    
    public function adminRescheduleSession1(Request $request) {
        Log::info('reschedule request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'date' => 'required|date',
            'time' => 'required|',
        ]);

        
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $data_old = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
        
       
        
        $data_new = ServiceProviderSlot::where('id', $request->time)->first();
        if (!$data_new) {
            return $this->sendError('Time Field is required.', 404);
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        $username = User_profile::where('user_id',$loginuser->id)->first();

         $reschedule_name = $username ? $username->name : null;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }


        Log::info('reschedule data old', [$data_old]);
        Log::info('reschedule data new', [$data_new]);
        $current_trainer_id = $data_old->service_provider_id;
        $old_date = $data_old->date;
        $old_time = $data_old->time;
        // $data->service_provider_id = $request->trainer_id;
        $data_new->status = $data_old->status;
        $data_new->order_id = $data_old->order_id;
        $data_new->address_id = $data_old->address_id;
        $data_new->user_id = $data_old->user_id;
        $data_new->reschedule_name = $reschedule_name;
        $data_new->reschedule_count = $data_old->reschedule_count + 1;

        
         
        if($data_new->save()) {
            //Log::info('reschedule data saved', [$data]);
            $data_old->status = 'free';
            $data_old->order_id = null;
            $data_old->address_id = null;
            $data_old->user_id = $data_old->user_id ;
            $data_old->save();


            // Check if there are any waiting list entries for this slot
            $waitingListEntries = QueueBookedCustomer::where('service_provider_slot_id', $request->session_id)
                ->orderBy('created_at', 'asc')
                ->get();

            if ($waitingListEntries->isNotEmpty()) {
                foreach ($waitingListEntries as $waitingEntry) {
                    $waitingCustomer = User::with('userprofile', 'countrycode')
                        ->where('id', $waitingEntry->user_id)
                        ->first();

                    if ($waitingCustomer) {
                        $sendDataWaiting['customer_tokens'] = Device_token::where('user_id', $waitingCustomer->id)
                            ->pluck('token')->toArray();

                        $trainer_name = $data_old->serviceProvider->serviceProviderProfile->name;
                        $customer_name = $waitingCustomer->userprofile->name;
                        $date = $data_old->date;
                        $time = $data_old->time;
                        $customer_care_email = "info@shagfapp.com";
                        $customer_care_phone = "+966 55 130 9323";

                        if ($waitingCustomer->userprofile->language == 'ar') {
                            $message = getTranslation(
                                'slot_available',
                                'ar',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        } else {
                            $message = getTranslation(
                                'slot_available',
                                'en',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        }

                        $customerProfile = $waitingCustomer->userprofile;
                        $sendDataWaiting['sms'] = $customerProfile['sms_notify'];
                        $sendDataWaiting['email'] = $customerProfile['email_notify'];
                        $sendDataWaiting['push'] = "active";
                        $sendDataWaiting['customer'] = $waitingCustomer;
                        $sendDataWaiting['message'] = $message;
                        $sendDataWaiting['subject'] = "Shagf - Slot Available";
                        $sendDataWaiting['subject_ar'] = "شغف - فتحة متاحة";

                        log::info("waiting from admin",[$sendDataWaiting['message']]);

                        // Send notification
                        if ($sendDataWaiting['sms'] || $sendDataWaiting['email'] || $sendDataWaiting['push'] === "active") {
                            (new CommonController())->SendNotification($sendDataWaiting);
                        }

                        // Remove from waiting list after notification
                        $waitingEntry->delete();
                        break;
                    }
                }
            }
            // END: New functionality to notify waiting list customers

            $order = $data_old->order; // Get the associated order

            if ($order) {
                // Update the service_provider_id in the Order table to reflect the new trainer
                $order->service_provider_id = $request->trainer_id;
                $order->save(); // Save the order with the updated trainer ID
            }
           
            $data = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->time)->first();
           
            Log::info('reschedule data new updated', [$data]);
            
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session rescheduled, but no customer tokens found for notification.', '302');
            }
            

            
            $customer_name = $data['customer']['userprofile']['name'];
            $dob = $data['customer']['userprofile']['dob'];

            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $old_date_time = $old_date . '/' . $old_time;
            $new_date_time = $date . '/' . $time;
             
            
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            
           //  if($current_trainer_id == $request->trainer_id) {
           //      $sendData['subject'] = "Shagf - Resheduled";
           //      if($data['customer']['userprofile']['language'] == 'ar') {
           //          $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
           //          $message = "أهلاً " . $customer_name . "\n" .
           // "تمت اعادة جدولة جلستك للباقة " . $package_name . " المحددة مع المدرب " . $trainer_name . " في " . $old_date_time . " إلى " . $new_date_time . "\n\n" .
           // "لأي مساعدة يرجى التواصل معنا على " . $customer_care_email;

                    
           //      } else {
           //           $package_name = $data['order']['orderitems'][0]['product']['title'];
           //          $message = "Hello $customer_name, We have rescheduled your session for $package_name booked with $trainer_name on $old_date/$old_time to $date/$time. For any further assistance, please contact us at $customer_care_email";
                   
           //      }
           //  } else {
           //      $sendData['subject'] = "Shagf - Trainer and schedule updated";
           //      if($data['customer']['userprofile']['language'] == 'ar') {
           //          $package_name = $new_date_time;
           //          $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                    
           //      } else {
           //          $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your session $date at $time. For any further assistance, please contact us at $customer_care_email";
                    
           //      }
                
           //  }

            $message_en = '';
            $message_ar = '';

            if ($current_trainer_id == $request->trainer_id) {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Rescheduled";
                $sendData['subject_ar'] = "شغف - تم إعادة جدولته";

                   
                    // Set Arabic package name
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                     $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    
                    // Fetch the Arabic message dynamically
                    $message_ar = getTranslation(
                        'admin_rescheduled_session',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,

                        ]
                    );

                    $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{old_date_time}", 
                            "{session_schedule_date}", 
                            "{session_delivery_date}" ,
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $old_date_time, 
                            $new_date_time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message_ar
                    );
                   

                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    $message_en = getTranslation(
                        'admin_rescheduled_session',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                     $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{old_date_time}", 
                            "{session_schedule_date}",  
                            "{session_delivery_date}",  
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $old_date_time, 
                            $new_date_time, 
                            $new_date_time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message_en
                    );


                   $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en; 

                $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify']; 
                $sendData['email'] = $customerProfile['email_notify']; 
                $sendData['push'] = "active"; 
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }

               
            } else {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Trainer and schedule updated";
                $sendData['subject_ar'] = "Shagf - تم تحديث المدرب والجدول الزمني";

                    // Set Arabic package name (new date-time)
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                     $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                   
                    // Fetch the Arabic message dynamically
                    $message_ar = getTranslation(
                        'trainer_assigned',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                             'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message_ar
                    );
                    
                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                      
                    // Fetch the English message dynamically
                    $message_en = getTranslation(
                        'trainer_assigned',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone,
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob,
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message_en
                    );
                    

                $message = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;

                $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify']; 
                $sendData['email'] = $customerProfile['email_notify']; 
                $sendData['push'] = "active"; 
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                dd($sendData['message_en']);
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }
            }
           
            if(isset($message)) {
                // $sendData['sms'] = true;
                // $sendData['email'] = true;
                // $sendData['push'] = true;

                
                
                $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
                $sendDataTrainer['sms'] = true;
                $sendDataTrainer['email'] = false;
                $sendDataTrainer['push'] = true;
                $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
                
                // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                //     $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                //     $messageTrainer = "مرحبًا $trainer_name
                //     تم إعادة جدولة الجلسة المحجوزة مع $customer_name في $old_date/$old_time لباقة $package_name إلى $date/$time.

                //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
                //     ";
                    
                // } else {
                //     $package_name = $data['order']['orderitems'][0]['product']['title'];
                //     $messageTrainer = "Hello $trainer_name, A session booked with $customer_name on $old_date/$old_time for $package_name has been Rescheduled to $date/$time. Please contact Customer Care for futher assistance. ";
                    
                // }

                if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                     $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    $messageTrainer = getTranslation(
                        'admin_trainer_rescheduled_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                             'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{old_date_time}", 
                           "{session_schedule_date}",  
                           "{session_delivery_date}",  
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $old_date_time, 
                            $new_date_time, 
                            $new_date_time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $messageTrainer
                    );
                  
                     
                } else {
                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                     $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                   
                    $messageTrainer = getTranslation(
                        'admin_trainer_rescheduled_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                             'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $messageTrainer = getTranslation(
                        'admin_trainer_rescheduled_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                             'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{old_date_time}", 
                            "{session_schedule_date}", 
                            "{session_delivery_date}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob,
                            $package_name, 
                            $trainer_name, 
                            $old_date_time, 
                            $new_date_time, 
                            $new_date_time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $messageTrainer
                    );
                     
                }
                 
                $sendDataTrainer['message'] = $messageTrainer;
                $sendDataTrainer['subject'] = "Shagf - Session rescheduled";
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            }
            
            // send notification end
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }

     public function adminRescheduleSession(Request $request)
    {
        Log::info('Admin reschedule request', [$request->all()]);

        // Validation
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'date'       => 'required|date',
            'time'       => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // Fetch old session
        $data_old = ServiceProviderSlot::with([
            'serviceProvider.serviceProviderProfile',
            'customer.userprofile',
            'customer.countrycode',
            'order.orderitems.product'
        ])->find($request->session_id);

        if (!$data_old) {
            return $this->sendError('Session not found', 404);
        }

        // Fetch new session slot
        $data_new = ServiceProviderSlot::find($request->time);
        if (!$data_new) {
            return $this->sendError('New time slot not found', 404);
        }

        // Get logged-in user and permissions
        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::find($loginuser->type);
        $username = User_profile::where('user_id', $loginuser->id)->first();
        $reschedule_name = $username->name ?? null;

        $permission = Userpermission::where('user_type', $usertype->name ?? '')
            ->where('section', 'trainers')->first();
        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

        if (!($permissionsArray['edit'] ?? false)) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }

        // Backup old session info
        $old_date = $data_old->date;
        $old_time = $data_old->time;
        $current_trainer_id = $data_old->service_provider_id;

        // Assign old session details to new slot
        $data_new->status = $data_old->status;
        $data_new->order_id = $data_old->order_id;
        $data_new->address_id = $data_old->address_id;
        $data_new->user_id = $data_old->user_id;
        $data_new->reschedule_name = $reschedule_name;
        $data_new->reschedule_count = $data_old->reschedule_count + 1;

        if (!$data_new->save()) {
            return $this->sendNotOk('Failed to reschedule session', '302');
        }

        // Free old session
        $data_old->status = 'free';
        $data_old->order_id = null;
        $data_old->address_id = null;
        $data_old->save();

        // Notify waiting list customers
        $waitingListEntries = QueueBookedCustomer::where('service_provider_slot_id', $request->session_id)
            ->orderBy('created_at', 'asc')
            ->get();

        foreach ($waitingListEntries as $waitingEntry) {
            $waitingCustomer = User::with('userprofile', 'countrycode')->find($waitingEntry->user_id);
            if (!$waitingCustomer) continue;

            $sendDataWaiting['customer_tokens'] = Device_token::where('user_id', $waitingCustomer->id)->pluck('token')->toArray();

            $trainer_name = $data_old->serviceProvider->serviceProviderProfile->name;
            $customer_name = $waitingCustomer->userprofile->name;
            $date = $data_old->date;
            $time = $data_old->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            $message = getTranslation(
                'slot_available',
                $waitingCustomer->userprofile->language ?? 'en',
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'customer_care_phone' => $customer_care_phone
                ]
            );

            $customerProfile = $waitingCustomer->userprofile;
            $sendDataWaiting['sms'] = $customerProfile['sms_notify'];
            $sendDataWaiting['email'] = $customerProfile['email_notify'];
            $sendDataWaiting['push'] = 'active';
            $sendDataWaiting['customer'] = $waitingCustomer;
            $sendDataWaiting['message'] = $message;
            $sendDataWaiting['subject'] = $waitingCustomer->userprofile->language == 'ar' ? "شغف - فتحة متاحة" : "Shagf - Slot Available";

            if ($sendDataWaiting['sms'] || $sendDataWaiting['email'] || $sendDataWaiting['push']) {
                (new CommonController())->SendNotification($sendDataWaiting);
            }

            $waitingEntry->delete();
        }

        // Update order to new trainer if changed
        if ($data_old->order) {
            $data_old->order->service_provider_id = $request->trainer_id;
            $data_old->order->save();
        }

        // Fetch latest new slot data
        $data = ServiceProviderSlot::with([
            'serviceProvider.serviceProviderProfile',
            'customer.userprofile',
            'customer.countrycode',
            'order.orderitems.product'
        ])->find($request->time);

        // Safe order item access
        $orderItem = optional($data->order)->orderitems->first();
        $product = optional($orderItem)->product;
        $package_name_en = $product->title ?? '';
        $package_name_ar = $product->title_ar ?? '';

        $customer_name = $data->customer->userprofile->name;
        $dob = $data->customer->userprofile->dob;
        $trainer_name = $data->serviceProvider->serviceProviderProfile->name;
        $date = $data->date;
        $time = $data->time;
        $old_date_time = $old_date . '/' . $old_time;
        $new_date_time = $date . '/' . $time;
        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";

        // Prepare message
        if ($current_trainer_id == $request->trainer_id) {
            $message_ar = getTranslation('admin_rescheduled_session', 'ar', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'old_date_time' => $old_date_time,
                'new_date_time' => $new_date_time,
                'package_name' => $package_name_ar,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $message_en = getTranslation('admin_rescheduled_session', 'en', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'old_date_time' => $old_date_time,
                'new_date_time' => $new_date_time,
                'package_name' => $package_name_en,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $subject = "Shagf - Rescheduled";
            $subject_ar = "شغف - تم إعادة جدولته";
        } else {
            $message_ar = getTranslation('trainer_assigned', 'ar', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'date' => $date,
                'time' => $time,
                'package_name' => $package_name_ar,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $message_en = getTranslation('trainer_assigned', 'en', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'date' => $date,
                'time' => $time,
                'package_name' => $package_name_en,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);
            

            $subject = "Shagf - Trainer and schedule updated";
            $subject_ar = "شغف - تم تحديث المدرب والجدول الزمني";
        }

        // Send notification to customer
        $customerProfile = $data->customer->userprofile;
        $sendData = [
            'sms' => $customerProfile['sms_notify'],
            'email' => $customerProfile['email_notify'],
            'push' => 'active',
            'customer' => $data->customer,
            'message' => $data->customer->userprofile->language == 'ar' ? $message_ar : $message_en,
            'message_en' => $message_en,
            'message_ar' => $message_ar,
            'subject' => $subject,
            'subject_ar' => $subject_ar,
            'customer_tokens' => Device_token::where('user_id', $data->customer->id)->pluck('token')->toArray(),
        ];

        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
        }

        // Send notification to trainer
        $sendDataTrainer = [
            'mobile' => $data->serviceProvider->mobileno,
            'sms' => true,
            'email' => false,
            'push' => true,
            'trainer_tokens' => Device_token::where('user_id', $data->service_provider_id)->pluck('token')->toArray(),
            'message' => $data->customer->userprofile->language == 'ar' ? $message_ar : $message_en,
            'subject' => $subject,
        ];
        (new CommonController())->SendTrainerNotification($sendDataTrainer);

        return $this->sendOk($data, 'Session rescheduled successfully', '302');
    }

    public function adminscheduleSession(Request $request)
    {
        Log::info('schedule session request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
        ]);


        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $data_old = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->whereIn('status',['free','cancelled'])->first();
       
        

        $user = JWTAuth::parseToken()->toUser();
        log::info("new booking system",[$user]);
        $lang = $user->userprofile->language;

       
        $data['customer'] = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();


            $alreadyBooked = ServiceProviderSlot::where('service_provider_id', $request->trainer_id)
                ->where('date', $data_old->date)
                ->where('time', $data_old->time)
                ->whereIn('status', ['scheduled','confirmed','completed','rejected','enroute'])
                ->exists();

            if ($alreadyBooked) {
                return $this->sendError('This slot is already booked for the selected trainer');
            }
        
            $new = new ServiceProviderSlot();
            $new->status = "scheduled";
            $new->order_id = $request->order_id;
            $new->address_id = $request->address_id;
            $new->service_provider_id = $request->trainer_id;
            $new->user_id = $request->user_id;
            $new->date = $data_old->date;
            $new->time = $data_old->time;

            
            $saved = $new->save();    
       

      
        //return $data['order']['orderitems'][0]['item_name'];
        if ($saved) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session scheduled.', '302');
            }

            $slot = ServiceProviderSlot::with('serviceProvider.serviceProviderProfile', 'order.orderitems')->where('id', $request->slot_id)->first();


            $trainer_name =  $slot['serviceProvider']['serviceProviderProfile']['name'];

            $customer_name = $customer['userprofile']['name'];
            $dob = $customer['userprofile']['dob'];
            $date = $slot->date;
            $time = $slot->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            // if($customer['userprofile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     //$message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " في " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            //     $message = "مرحبًا " . $customer_name . "شكرًا لحجزك مع المدرب/ة " . $trainer_name . " في " . $date . " الساعة " . $time  . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     // $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            //     $message = "Hello $customer_name, Thank you for booking session with $trainer_name on $date at $time.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            // }

            $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the Arabic message dynamically using the getTranslation function
            $message_ar = getTranslation(
                'scheduled_message',  // Translation key
                'ar',  // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_ar = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );

            $package_name = $slot['order']['orderitems'][0]['product']['title'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the English message dynamically using the getTranslation function
            $message_en = getTranslation(
                'scheduled_message',  // Translation key
                'en',  // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_en = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            if ($customer['userprofile']['language'] == 'ar') {
                // Set Arabic package name
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the Arabic message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            } else {
                // Set English package name
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the English message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            }
            // $sendData['sms'] = true;
            // $sendData['email'] = true;
            // $sendData['push'] = true;
            // $sendData['customer'] = $customer;
            // $sendData['message'] = $message;
            // $sendData['subject'] = "Shagf - New session scheduled";
            // (new CommonController())->SendNotification($sendData);

            $customerProfile = $data['customer']['userprofile'];

            $sendData['sms'] = $customerProfile['sms_notify'];
            $sendData['email'] = $customerProfile['email_notify'];
            $sendData['push'] = "active";

            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - New session scheduled";
            $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
            // dd($sendData);
            // $data['notifications'] = (new CommonController())->SendNotification($sendData);

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }

            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $slot['service_provider_id'])->pluck('token')->toArray();

            // if($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     $messageTrainer = "مرحبًا $trainer_name 
            //     تم حجز جلسة لك مع العميل في $date / $time لباقة $package_name.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";

            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     $messageTrainer = "Hello $trainer_name , A session is booked for you with the Client: $customer_name on $date at $time for $package_name. Please contact Customer Care for any Further Assistance.";

            // }

            if ($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'ar', // Arabic language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            } else {
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch English message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'en', // English language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - New session scheduled";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);

            return $this->sendOk([], 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function adminRescheduleSessionteacher(Request $request)
    {
        Log::info('Admin reschedule request', [$request->all()]);

        // Validation
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'date'       => 'required|date',
            'time'       => 'required|integer',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // Fetch old session
        $data_old = TeacherSlot::with([
            'teacherdetail.teacher',
            'customer.userprofile',
            'customer.countrycode',
            'order.orderitems.product'
        ])->find($request->session_id);

        if (!$data_old) {
            return $this->sendError('Session not found', 404);
        }

        // Fetch new session slot
        $data_new = TeacherSlot::find($request->time);
        if (!$data_new) {
            return $this->sendError('New time slot not found', 404);
        }

        // Get logged-in user and permissions
        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::find($loginuser->type);
        $username = User_profile::where('user_id', $loginuser->id)->first();
        $reschedule_name = $username->name ?? null;

        $permission = Userpermission::where('user_type', $usertype->name ?? '')
            ->where('section', 'trainers')->first();
        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

        if (!($permissionsArray['edit'] ?? false)) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }

        // Backup old session info
        $old_date = $data_old->date;
        $old_time = $data_old->time;
        $current_trainer_id = $data_old->teacher_id;

        // Assign old session details to new slot
        $data_new->status = $data_old->status;
        $data_new->order_id = $data_old->order_id;
        $data_new->address_id = $data_old->address_id;
        $data_new->user_id = $data_old->user_id;
        $data_new->reschedule_name = $reschedule_name;
        $data_new->reschedule_count = $data_old->reschedule_count + 1;

        if (!$data_new->save()) {
            return $this->sendNotOk('Failed to reschedule session', '302');
        }

        // Free old session
        $data_old->status = 'free';
        $data_old->order_id = null;
        $data_old->address_id = null;
        $data_old->save();

        // Notify waiting list customers
        $waitingListEntries = QueueBookedTeacher::where('teacher_slot_id', $request->session_id)
            ->orderBy('created_at', 'asc')
            ->get();

        foreach ($waitingListEntries as $waitingEntry) {
            $waitingCustomer = User::with('userprofile', 'countrycode')->find($waitingEntry->user_id);
            if (!$waitingCustomer) continue;

            $sendDataWaiting['customer_tokens'] = Device_token::where('user_id', $waitingCustomer->id)->pluck('token')->toArray();

            $trainer_name = $data_old->teacherdetail->teacher->name;
            $customer_name = $waitingCustomer->userprofile->name;
            $date = $data_old->date;
            $time = $data_old->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            $message = getTranslation(
                'slot_available',
                $waitingCustomer->userprofile->language ?? 'en',
                [
                    'customer_name' => $customer_name,
                    'trainer_name' => $trainer_name,
                    'date' => $date,
                    'time' => $time,
                    'customer_care_email' => $customer_care_email,
                    'customer_care_phone' => $customer_care_phone
                ]
            );

            $customerProfile = $waitingCustomer->userprofile;
            $sendDataWaiting['sms'] = $customerProfile['sms_notify'];
            $sendDataWaiting['email'] = $customerProfile['email_notify'];
            $sendDataWaiting['push'] = 'active';
            $sendDataWaiting['customer'] = $waitingCustomer;
            $sendDataWaiting['message'] = $message;
            $sendDataWaiting['subject'] = $waitingCustomer->userprofile->language == 'ar' ? "شغف - فتحة متاحة" : "Shagf - Slot Available";

            if ($sendDataWaiting['sms'] || $sendDataWaiting['email'] || $sendDataWaiting['push']) {
                (new CommonController())->SendNotification($sendDataWaiting);
            }

            $waitingEntry->delete();
        }

        // Update order to new trainer if changed
        if ($data_old->order) {
            $data_old->order->service_provider_id = $request->trainer_id;
            $data_old->order->save();
        }

        // Fetch latest new slot data
        $data = TeacherSlot::with([
            'teacherdetail.teacher',
            'customer.userprofile',
            'customer.countrycode',
            'order.orderitems.product'
        ])->find($request->time);

        // Safe order item access
        $orderItem = optional($data->order)->orderitems->first();
        $product = optional($orderItem)->product;
        $package_name_en = $product->title ?? '';
        $package_name_ar = $product->title_ar ?? '';

        $customer_name = $data->customer->userprofile->name;
        $dob = $data->customer->userprofile->dob;
        $trainer_name = $data->teacherdetail->teacher->name;
        $date = $data->date;
        $time = $data->time;
        $old_date_time = $old_date . '/' . $old_time;
        $new_date_time = $date . '/' . $time;
        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";

        // Prepare message
        if ($current_trainer_id == $request->trainer_id) {
            $message_ar = getTranslation('admin_rescheduled_session', 'ar', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'old_date_time' => $old_date_time,
                'new_date_time' => $new_date_time,
                'package_name' => $package_name_ar,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $message_en = getTranslation('admin_rescheduled_session', 'en', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'old_date_time' => $old_date_time,
                'new_date_time' => $new_date_time,
                'package_name' => $package_name_en,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $subject = "Shagf - Rescheduled";
            $subject_ar = "شغف - تم إعادة جدولته";
        } else {
            $message_ar = getTranslation('trainer_assigned', 'ar', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'date' => $date,
                'time' => $time,
                'package_name' => $package_name_ar,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);

            $message_en = getTranslation('trainer_assigned', 'en', [
                'customer_name' => $customer_name,
                'trainer_name' => $trainer_name,
                'date' => $date,
                'time' => $time,
                'package_name' => $package_name_en,
                'customer_care_email' => $customer_care_email,
                'dob' => $dob,
                'customer_care_phone' => $customer_care_phone
            ]);
            

            $subject = "Shagf - Trainer and schedule updated";
            $subject_ar = "شغف - تم تحديث المدرب والجدول الزمني";
        }

        // Send notification to customer
        $customerProfile = $data->customer->userprofile;
        $sendData = [
            'sms' => $customerProfile['sms_notify'],
            'email' => $customerProfile['email_notify'],
            'push' => 'active',
            'customer' => $data->customer,
            'message' => $data->customer->userprofile->language == 'ar' ? $message_ar : $message_en,
            'message_en' => $message_en,
            'message_ar' => $message_ar,
            'subject' => $subject,
            'subject_ar' => $subject_ar,
            'customer_tokens' => Device_token::where('user_id', $data->customer->id)->pluck('token')->toArray(),
        ];

        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
        }

        // Send notification to trainer
        $sendDataTrainer = [
            'mobile' => $data->teacherdetail->mobileno,
            'sms' => true,
            'email' => false,
            'push' => true,
            'trainer_tokens' => Device_token::where('user_id', $data->teacher_id)->pluck('token')->toArray(),
            'message' => $data->customer->userprofile->language == 'ar' ? $message_ar : $message_en,
            'subject' => $subject,
        ];
        (new CommonController())->SendTrainerNotification($sendDataTrainer);

        return $this->sendOk($data, 'Session rescheduled successfully', '302');
    }

    public function adminscheduleSessionteacher(Request $request)
    {
        Log::info('schedule session request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'time' => 'required'
        ]);
 
        if($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $data_old = TeacherSlot::with('teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
        
       
        
        $data_new = TeacherSlot::where('id', $request->time)->first();
        if (!$data_new) {
            return $this->sendError('Time Field is required.', 404);
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }
        
        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        if($data->status != 'free') {
            return  $this->sendError('Slot already boooked',$validator->messages());
        }
        $data->time = $request->time;
        
        if($data->save()) {
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed to update slot', '302');
        }
    }
    

    public function session_status()
    {
        $data = SessionStatus::get();

        return $this->sendOk($data, 'Sessions Status fetched Successfully', '302');
    }

    public function adminServiceProviderUpdateSlot(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'trainer_id' => 'required|integer',
            'time' => 'required'
        ]);

        if($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype->name;

        $permission = Userpermission::where('user_type', $name)
                        ->where('section','trainers')->first();

        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }

        // Find the slot to update
        $slot = ServiceProviderSlot::where('id', $request->slot_id)->where('service_provider_id',$request->trainer_id)->first();
        if (!$slot) {
            return $this->sendNotOk('Slot not found', '302');
        }

        if ($slot->status != 'free') {
            return $this->sendError('Slot already booked', []);
        }

        // Check if the new time already exists in **another slot**
        $existingTimeSlot = ServiceProviderSlot::where('time', $request->time)->where('service_provider_id',$request->trainer_id)->where('id', '!=', $request->slot_id)->first();

        if ($existingTimeSlot) {
            return $this->sendNotOk('This time is already in use', '302');
        }

        // Update slot time
        $slot->time = $request->time;
        if ($slot->save()) {
            return $this->sendOk($slot, 'Session updated successfully', '302');
        } else {
            return $this->sendNotOk('Failed to update slot', '302');
        }
    }

    
    public function adminServiceProviderDeleteSlot($slot_id) { 
        $data = ServiceProviderSlot::where('id',$slot_id)->first();
        
        if($data->status != 'free') {
            return  $this->sendError('Slot already boooked');
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
        $data->delete();
        
        return $this->sendOk([], 'Session deleted Successfully', '302');
    }

    public function adminServiceProviderDeleteprofile($service_provider_id)
    {
        // Find the ServiceProviderProfile
        $serviceProviderProfile = ServiceProviderProfile::where('service_provider_id', $service_provider_id)->first();

        if ($serviceProviderProfile) {
            // Find the related User (assuming service_provider_id links to user_id)
            $user = User::find($service_provider_id); // Update if user_id is a different field

            try {
                // Start Transaction
                DB::beginTransaction();

                // Delete ServiceProviderProfile
                $serviceProviderProfile->delete();

                // Delete related User
                if ($user) {
                    $user->delete();
                }

                // Commit Transaction
                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Trainer deleted successfully.'
                ]);
            } catch (\Exception $e) {
                // Rollback Transaction
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete service provider. Error: ' . $e->getMessage(),
                ], 500);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Service provider profile not found.',
            ], 404);
        }
    }

    
    public function adminAddSession(Request $request) {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'address_id' =>'required|integer',
            'slot_id' => 'required|integer',
            'order_id' => 'required|integer',
            // 'service_provider_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $user = User_profile::where('user_id', $request->customer_id)->first();

        $data = ServiceProviderSlot::where('id', $request->slot_id)->first();
        $order = Order::where('id', $request->order_id)->first();
       
        $data->service_provider_id = $data->service_provider_id;
        $data->order_id = $request->order_id;
        $data->user_id = $request->customer_id;
        $data->address_id = $request->address_id;
        // $data->subscription = $user->id;

        $data->status = "scheduled";

        $order->service_provider_id = $data->service_provider_id;
        $order->save();

        // Staff booked this session with a chosen trainer via the admin panel.
        // Append-only audit records who did it (record() captures the acting user).
        \App\OrderTrainerAssignment::record($order->id, $order->service_provider_id, 'manual');

        if ($data->save()) {
            return $this->sendOk($data, 'Sessions added successfully', '302');
        }
        else {
            return $this->sendNotOk('Failed to save', '302');
        }

    }

    public function adminAddSessionteacher(Request $request) {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'address_id' =>'required|integer',
            'slot_id' => 'required|integer',
            'order_id' => 'required|integer',
            // 'service_provider_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $user = User_profile::where('user_id', $request->customer_id)->first();

        $data = TeacherSlot::where('id', $request->slot_id)->first();
        $order = Order::where('id', $request->order_id)->first();
       
        $data->teacher_id = $data->teacher_id;
        $data->order_id = $request->order_id;
        $data->user_id = $request->customer_id;
        $data->address_id = $request->address_id;
        // $data->subscription = $user->id;

        $data->status = "scheduled";

        $order->teacher_id = $data->teacher_id; 
        $order->save();

        if ($data->save()) {
            return $this->sendOk($data, 'Sessions added successfully', '302');
        }
        else {
            return $this->sendNotOk('Failed to save', '302');
        }

    }

    public function bulkdeleteslots(Request $request,$service_provider_id)
    {
        if ($request->input('select_all')) {
            $today = Carbon::today();
            $data =  ServiceProviderSlot::where('service_provider_id',$service_provider_id)->where('status','free')->whereDate('date', '>=', $today)->delete();
            return $this->sendOk([], 'ALL Slots deleted successfully', '200');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $ids = $request->input('ids');
        $data = ServiceProviderSlot::whereIn('id',$ids)->where('status','free')->delete();
        return $this->sendOk([], 'Selected Slots deleted successfully', '200');
    }
    
    public function spNextSession() {
        // Log::info('next session trainers');
        $user = JWTAuth::parseToken()->toUser();
        
        $data = ServiceProviderSlot::with('order.user.userprofile','userAddress',  'order.orderitems', 'order.orderitems.product','serviceProvider.countryCode', 'order.parq', 'order.user.userGoals.goal')
            ->where('service_provider_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'completed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today())
            ->orderBy('date')
            ->orderBy('time')
            ->first();

        if($data) {
            $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();
            $data['limit'] = $contact_trainer_restriction->attribute_value;


            if (isset($data->order) && isset($data->order->user) && isset($data->order->user->userprofile)) {

        

            if (empty($data->order->name)) {
                $data->order->name = $data->order->user->userprofile->name;
            }
            if (empty($data->order->mobile)) {
                $data->order->mobile = $data->order->user->mobileno;
            }
        }


            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }
    
    public function spSessions1(Request $request) {
        Log::info('sessions trainers', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();
       
        $query = ServiceProviderSlot::with('order.user.userprofile','userAddress',  'order.orderitems', 'order.orderitems.product','serviceProvider.countryCode', 'order.parq', 'order.user.userGoals.goal')
            ->where('service_provider_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'completed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today());
            
        if($request->date && $request->end_date) {
            // Given date string
            // $dateString = $request->date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString, $matches);
            
            // // Extract the timezone offset
            // $timezoneOffset = isset($matches[1]) ? $matches[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset, $dateString);
            
            // // Format the Carbon instance as required
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $dateString2 = $request->end_date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString2, $matches2);
            
            // // Extract the timezone offset
            // $timezoneOffset2 = isset($matches2[1]) ? $matches2[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate2 = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset2, $dateString2);
            
            // // Format the Carbon instance as required
            // $formattedDate2 = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date2', [$formattedDate2]);
            
            // $inputDate = Carbon::parse($formattedDate);
            // if ($inputDate->isToday()) {
            //     Log::info('today ' . Carbon::now()->format('Y-m-d'));
            //     $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            // } else {
            //     Log::info('not today ' . $inputDate->isToday());
            //     $query->whereBetween('date', [$dateString, $dateString2]);
            // }
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);
            if($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('today ' . Carbon::now()->format('Y-m-d'));
                $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            } else {
                Log::info('not today ' . $inputDate1->isToday() . ' to ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
            
        }
        $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();
        $data = $query->take(15)->orderBy('date')->orderBy('time')->get()->map(function ($item) use($contact_trainer_restriction) {
            $item['limit'] = $contact_trainer_restriction->attribute_value;

            if (isset($item->order) && isset($item->order->user) && isset($item->order->user->userprofile)) {
                if (empty($item->order->name)) {
                    $item->order->name = $item->order->user->userprofile->name;
                }
                if (empty($item->order->mobile)) {
                    $item->order->mobile = $item->order->user->mobileno;
                }
            }
            return $item;
        });

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }

    public function spSessions3(Request $request)
    {
        Log::info('sessions trainers', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::with([
            'order.user.userprofile',
            'userAddress',
            'order.orderitems',
            'order.orderitems.product',
            'serviceProvider.countryCode',
            'order.user.userGoals.goal'
        ])
        ->where('service_provider_id', $user->id)
        ->whereNotIn('status', ['free','cancelled','confirmed','completed','rejected'])
        ->where('date', '>=', Carbon::today());

        // Date filter
        if ($request->date && $request->end_date) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            } else {
                $query->whereBetween('date', [$inputDate1->format('Y-m-d'), $inputDate2->format('Y-m-d')]);
            }
        }

        // Pagination
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);

        $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();
        
        // Get paginated data
        $paginator = $query->orderBy('date')->orderBy('time')->paginate($perPage, ['*'], 'page', $page);

        // Map over collection safely
        $sessions = $paginator->getCollection()->transform(function ($item) use ($contact_trainer_restriction) {
            $item['limit'] = $contact_trainer_restriction->attribute_value ?? 0;

            if (isset($item->order) && isset($item->order->user) && isset($item->order->user->userprofile)) {
                if (empty($item->order->name)) {
                    $item->order->name = $item->order->user->userprofile->name;
                }
                if (empty($item->order->mobile)) {
                    $item->order->mobile = $item->order->user->mobileno;
                }
            }
            return $item;
        });

        if ($sessions->isEmpty()) {
            return $this->sendNotOk('No sessions', '302');
        }

        // Return only the sessions array
        return $this->sendOk($sessions->values(), 'Sessions fetched Successfully', '302');
    }

    public function spSessions(Request $request)
    {
        Log::info('sessions trainers', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::with([
            'order.user.userprofile',
            'userAddress',
            'order.orderitems',
            'order.orderitems.product',
            'serviceProvider.countryCode',
            'order.user.userGoals.goal'
        ])
        ->where('service_provider_id', $user->id)
        ->whereNotIn('status', ['free','cancelled','confirmed','completed','rejected'])
        ->where('date', '>=', Carbon::today());

        // Date filter
        if ($request->date && $request->end_date) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            } else {
                $query->whereBetween('date', [$inputDate1->format('Y-m-d'), $inputDate2->format('Y-m-d')]);
            }
        }

        // Pagination
        $perPage = $request->input('per_page', 15);
        $page = $request->input('page', 1);

        $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();

        $paginator = $query->orderBy('date')->orderBy('time')->paginate($perPage, ['*'], 'page', $page);

        // Transform sessions
        $sessions = $paginator->getCollection()->transform(function ($item) use ($contact_trainer_restriction) {
            $item['limit'] = $contact_trainer_restriction->attribute_value ?? 0;

            if (isset($item->order) && isset($item->order->user) && isset($item->order->user->userprofile)) {
                if (empty($item->order->name)) {
                    $item->order->name = $item->order->user->userprofile->name;
                }
                if (empty($item->order->mobile)) {
                    $item->order->mobile = $item->order->user->mobileno;
                }
            }
            return $item;
        });

        if ($sessions->isEmpty()) {
            return $this->sendNotOk('No sessions', '302');
        }

        // Return sessions array directly and pagination separately
        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Sessions fetched Successfully',
            'data' => $sessions->values(), // sessions array directly
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'next_page_url' => $paginator->nextPageUrl(),
                'prev_page_url' => $paginator->previousPageUrl()
            ]
        ]);
    }

    public function spSessions2(Request $request)
    {
        Log::info('sessions trainers', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        // Base query
        $query = ServiceProviderSlot::with([
            'order.user.userprofile',
            'userAddress',
            'order.orderitems.product',
            'serviceProvider.countryCode',
            'order.user.userGoals.goal'
            // 'order.parq' removed from eager load if you want to exclude
        ])
        ->where('service_provider_id', $user->id)
        ->whereNotIn('status', ['free','cancelled','confirmed','completed','rejected'])
        ->where('date', '>=', Carbon::today());

        // Date filter
        if ($request->filled('date') && $request->filled('end_date')) {
            $startDate = Carbon::parse($request->date)->format('Y-m-d');
            $endDate = Carbon::parse($request->end_date)->format('Y-m-d');

            $query->whereBetween('date', [$startDate, $endDate]);
        }

        // Optional: Search by customer name, email, or mobile
        if ($request->filled('s_customer_name')) {
            $query->whereHas('order.user.userprofile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
            });
        }
        if ($request->filled('s_customer_email')) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_customer_email}%");
            });
        }
        if ($request->filled('s_customer_mobile')) {
            $query->whereHas('order.user', function ($q) use ($request) {
                $q->where('mobileno', 'LIKE', "%{$request->s_customer_mobile}%");
            });
        }

        // Pagination
        $perPage = (int) $request->input('per_page', 15);
        $page = (int) $request->input('page', 1);

        $contact_trainer_restriction = Settings::where('attribute_name', 'contact_trainer_restriction')->first();

        $paginator = $query->orderBy('date')->orderBy('time')->paginate($perPage, ['*'], 'page', $page);

        // Transform results
        $paginator->getCollection()->transform(function ($slot) use ($contact_trainer_restriction) {
            $slot['limit'] = $contact_trainer_restriction->attribute_value ?? 0;

            if (isset($slot->order) && isset($slot->order->user) && isset($slot->order->user->userprofile)) {
                if (empty($slot->order->name)) {
                    $slot->order->name = $slot->order->user->userprofile->name;
                }
                if (empty($slot->order->mobile)) {
                    $slot->order->mobile = $slot->order->user->mobileno;
                }
            }

            // Remove unwanted data
            unset($slot->order->parq); // removes parq if you want

            return $slot;
        });

        if ($paginator->isEmpty()) {
            return $this->sendNotOk('No sessions', '302');
        }

        return $this->sendOk($paginator, 'Sessions fetched Successfully', '302');
    }
    
    public function spGetSlots(Request $request) {
        Log::info('trainer slots request', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::where('service_provider_id', $user->id);
        
        if($request->date && $request->end_date) {
            // Given date string
            // $dateString = $request->date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString, $matches);
            
            // // Extract the timezone offset
            // $timezoneOffset = isset($matches[1]) ? $matches[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset, $dateString);
            
            // // Format the Carbon instance as required
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $inputDate = Carbon::parse($formattedDate);
            
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);
            if($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('today ' . Carbon::now()->format('Y-m-d'));
                $query->whereBetween('date', [Carbon::now()->toDateString(), Carbon::now()->addDays(30)->toDateString()]);
            } else {
                Log::info('not today ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
            
            $data = $query
              ->orderBy('date')
              ->orderBy('time')
              ->get();

            if($data) {
                return $this->sendOk($data, 'slots fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No slots available', '302');
            }
            
        }
    }

    public function trainerLiveLocation(Request $request)
    {
        $trainer = JWTAuth::parseToken()->toUser();

        // Validation
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'latitude'   => 'required|numeric',
            'longitude'  => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first()
            ], 422);
        }

        $session = ServiceProviderSlot::find($request->session_id);
        $session->latitude  = $request->latitude;
        $session->longitude = $request->longitude;
        $session->save();

        if (
            !$session ||
            (int) $session->is_customer_connected !== 1
        ) {
            return response()->json([
                'status'  => true,
                'message' => 'Customer not connected. Broadcast skipped.'
            ]);
        }
        // Broadcast live location
        broadcast(new TrainerLocationUpdated(
            $trainer->id,
            $request->latitude,
            $request->longitude,
            $request->session_id
        ))->toOthers();

        return response()->json([
            'status'  => true,
            'message' => 'Live location broadcasted successfully'
        ]);
    }
    
    public function spUpdateSessionStatus1(Request $request) {
        Log::info('update status', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:enroute,arrived,completed'
        ]);
        
        $validator->sometimes('latlong', 'required', function ($input) {
            return $input->status == 'enroute';
        });
        
        $lang = $request->language ?? 'en';
        
        if($validator->fails()) {
            $error1 = $this->getTranslations($page_id = 'page32', $label = 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Status & Your Location are required', '302');
        }
        
        
        
        $data = ServiceProviderSlot::with('order','serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')->where('id', $request->session_id)->first();
        Log::info('sendData', [$data]);
        
        if ($request->latlong && !empty($data->order->latlng) && strpos($data->order->latlng, ',') !== false) {
            $fromLat = $request->latlong['coords']['latitude'];
            $fromLng = $request->latlong['coords']['longitude'];
            $toLocation = explode(',', $data->order->latlng);
            if (count($toLocation) >= 2)
            {
                $toLat = $toLocation[0];
                $toLng = $toLocation[1];
            }
            
            $travelTime = $this->distanceMatrixService->getTravelTime($fromLat, $fromLng, $toLat, $toLng);
            
            if($travelTime) {
                $data->eta = $travelTime;
                $data->save();
                Log::info('travel time', [$travelTime]);
            }
        }
        
        // if($data->status == 'completed') {
        //     $error2 = $this->getTranslations($page_id = 'page32', $label = 'error2', $lang);
        //     return $this->sendNotOk($error2 ?? 'You cant update completed session', '302');
        // }
        
        Log::info('time now ' . Carbon::now()->format('Y-m-d'));
        if($data->date > Carbon::now()->format('Y-m-d')) {
            $error3 = $this->getTranslations($page_id = 'page32', $label = 'error3', $lang);
            // return $this->sendNotOk($error3 ?? 'You can update status on scheduled date only', '302');
        }
        
        if($data->status == $request->status) {
            $error4 = $this->getTranslations($page_id = 'page32', $label = 'error4', $lang);
            return $this->sendNotOk($error4 ?? 'You cant update same status again', '302');
        }

        $now = Carbon::now();

        if ($request->status === 'enroute') {
            $data->enroute_at = $now;
        }

        if ($request->status === 'arrived') {
            $data->arrived_at = $now;
        }

        if ($request->status === 'completed') {
            $data->completed_at = $now;

            // Calculate travel time if enroute and arrived times exist
            if ($data->enroute_at && $data->arrived_at) {
                $data->travel_duration_minutes = Carbon::parse($data->arrived_at)->diffInMinutes(Carbon::parse($data->enroute_at));
            }

            // Calculate session time if arrived and completed times exist
            if ($data->arrived_at && $data->completed_at) {
                $data->session_duration_minutes = Carbon::parse($data->completed_at)->diffInMinutes(Carbon::parse($data->arrived_at));
            }
        }
            
        if($request->status == 'completed')
            $data->completed_on = Carbon::now();
        $data->status = $request->status;
        
        if($data->save()) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $trainer_phone = $data['serviceProvider']['mobileno'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "info@shagfapp.com";
            
            $package_name = "";
            
            if($request->status == 'enroute') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "أهلاً " . $customer_name . "، نبي نبلغك أن المدرب: " . $trainer_name . " جايك في الطريق على الموقع المحدد لاعطائك الجلسة المحجوزة في " . $date . " في " . $time . ". لطلب أي مساعدة، فضلاً تواصل معنا على $customer_care_email";
                // } else {
                //     $message = "Hello $customer_name, This to inform you that our  Trainer: $trainer_name is on the way to your choosen place to deliver the session booked on $date at $time. For any further assistance, please contact us at $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_enroute_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );

                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_enroute_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );
                }
                
                $sendData['subject'] = "Shagf - Trainer Enroute";
                
            } 
            elseif($request->status == 'arrived') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "مرحبا $customer_name,

                //     لقد وصل مدرب شغف $trainer_name/ $trainer_phone.
                //     للحصول على أي مساعدة إضافية، يرجى الاتصال بنا على $customer_care_email.";

                // } else {
                //     $message = "Hello $customer_name, Our Trainer $trainer_name / $trainer_phone has arrived at your address to deliver your session booked for session on $date at $time. For any further assistance, please contact us at $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_arrived_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'trainer_phone' => $trainer_phone,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );
                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{trainer_phone}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $trainer_phone, 
                           
                        ],
                        $message
                    );
                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_arrived_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'trainer_phone' => $trainer_phone,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{trainer_phone}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $trainer_phone, 
                           
                        ],
                        $message
                    );
                }
                
                $sendData['subject'] = "Shagf - Trainer Arrived";
                
            } 
            elseif($request->status == 'completed') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "مرحبًا " . $customer_name . "، تم إجراء الجلسة بنجاح من قبل مدربنا " . $trainer_name . " في " . $date . " و " . $time . ".";

                //     $message .= "لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";
                // } else {
                //     $message = "Hello $customer_name, Your session was successfully conducted by our trainer $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_completed_session_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );
                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );
                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_completed_session_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );


                }
                
                $sendData['subject'] = "Shagf - Trainer completed session";
                
            }
        
            if(isset($message)) {

                // $sendData['mobile'] = $data['serviceProvider']['mobileno'];
                // $sendData['sms'] = true;
                // $sendData['email'] = false;
                // $sendData['push'] = true;
                // $sendData['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
                //  $sendData['message'] = $message;
                // (new CommonController())->SendTrainerNotification($sendData);
                // $sendData['sms'] = true;
                // $sendData['email'] = true;
                // $sendData['push'] = true;
                // $sendData['customer'] = $data['customer'];
                // $sendData['message'] = $message;
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                 $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify']; 
                $sendData['email'] = $customerProfile['email_notify']; 
                $sendData['push'] = $customerProfile['push_notify']; 
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }
            }
            
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }

    public function spUpdateSessionStatus2(Request $request)
    {
        Log::info('update status', [$request->all()]);

        // ================= VALIDATION =================
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:enroute,arrived,completed'
        ]);

        $validator->sometimes('latlong', 'required', function ($input) {
            return $input->status == 'enroute';
        });

        $lang = $request->language ?? 'en';

        if ($validator->fails()) {
            $error1 = $this->getTranslations('page32', 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Status & Location required', '302');
        }

        // ================= FETCH DATA =================
        $data = ServiceProviderSlot::with(
            'order',
            'serviceProvider.serviceProviderProfile',
            'customer.userprofile',
            'customer.countrycode'
        )->where('id', $request->session_id)->first();

        if (!$data) {
            return $this->sendNotOk('Session not found', '404');
        }

        $customer = $data->customer;
        $profile = $customer->userprofile;

        // ================= ETA CALCULATION =================
        if (
            $request->latlong &&
            !empty($data->order->latlng) &&
            strpos($data->order->latlng, ',') !== false
        ) {
            [$toLat, $toLng] = array_pad(explode(',', $data->order->latlng), 2, null);

            if ($toLat && $toLng) {
                $travelTime = $this->distanceMatrixService->getTravelTime(
                    $request->latlong['coords']['latitude'],
                    $request->latlong['coords']['longitude'],
                    $toLat,
                    $toLng
                );

                if ($travelTime) {
                    $data->eta = $travelTime;
                }
            }
        }

        // ================= STATUS CHECK =================
        if ($data->status == $request->status) {
            $error4 = $this->getTranslations('page32', 'error4', $lang);
            return $this->sendNotOk($error4 ?? 'Same status not allowed', '302');
        }

        // ================= TIME TRACKING =================
        $now = Carbon::now();

        if ($request->status === 'enroute') {
            $data->enroute_at = $now;
        }

        if ($request->status === 'arrived') {
            $data->arrived_at = $now;
        }

        if ($request->status === 'completed') {
            $data->completed_at = $now;

            if ($data->enroute_at && $data->arrived_at) {
                $data->travel_duration_minutes =
                    Carbon::parse($data->arrived_at)
                        ->diffInMinutes(Carbon::parse($data->enroute_at));
            }

            if ($data->arrived_at && $data->completed_at) {
                $data->session_duration_minutes =
                    Carbon::parse($data->completed_at)
                        ->diffInMinutes(Carbon::parse($data->arrived_at));
            }

            $data->completed_on = $now;
        }

        $data->status = $request->status;
        $data->save();

        // ================= MESSAGE PREP =================
        $customer_name = $profile->name;
        $trainer_name = $data->serviceProvider->serviceProviderProfile->name;
        $trainer_phone = $data->serviceProvider->mobileno;

        $date = $data->date;
        $time = $data->time;



        $customer_care_email = "info@shagfapp.com";
        $language = $profile->language ?? 'en';

        $replaceFrom = [
            "{customer_name}",
            "{trainer_name}",
            "{trainer_phone}",
            "{date}",
            "{time}",
            "{customer_care_email}",
        ];

        $replaceTo = [
            $customer_name,
            $trainer_name,
            $trainer_phone,
            $date,
            $time,
            $customer_care_email,
        ];



        // ================= STATUS MESSAGES =================
        $message_en = '';
        $message_ar = '';
        $subject_en = '';
        $subject_ar = '';

        if ($request->status === 'enroute') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'en'));
             

            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'ar'));

            $subject_en = "Shagf - Trainer Enroute";
            $subject_ar = "شاجف - المدرب في الطريق";
        }

        elseif ($request->status === 'arrived') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'ar'));

            $subject_en = "Shagf - Trainer Arrived";
            $subject_ar = "شاجف - وصل المدرب";
        }

        elseif ($request->status === 'completed') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'ar'));

            $subject_en = "Shagf - Trainer Completed";
            $subject_ar = "شاجف - اكتملت الجلسة";
        }

        // ================= SEND NOTIFICATION =================
        if ($message_en && $message_ar) {

            $sendData = [
                'customer_tokens' => Device_token::where('user_id', $customer->id)
                    ->pluck('token')
                    ->toArray(),

                'sms' => $profile->sms_notify,
                'email' => $profile->email_notify,
                'push' => $profile->push_notify,

                // ✅ FIXED CUSTOMER STRUCTURE
                'customer' => [
                    'id' => $customer->id,
                    'mobileno' => $customer->mobileno,
                    'email' => $customer->email,
                    'userprofile' => [
                        'name' => $profile->name,
                    ],
                    'countrycode' => [
                        'country_code' => $customer->countrycode->country_code ?? null,
                        'sms_provider' => $customer->countrycode->sms_provider ?? null,
                    ],
                ],

                'message_en' => $message_en,
                'message_ar' => $message_ar,

                'message' => ($language === 'ar') ? $message_ar : $message_en,

                'subject_en' => $subject_en,
                'subject_ar' => $subject_ar,

                // ✅ IMPORTANT FOR DB SAVE INSIDE SENDNOTIFICATION
                'subject' => $subject_en,
            ];

            
            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                (new CommonController())->SendNotification($sendData);
            }
        }

        return $this->sendOk($data, 'Session updated successfully', '302');
    }

        public function spUpdateSessionnotes(Request $request)
    {
        Log::info('update status', [$request->all()]);
        
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'note' => 'required|string', // Ensure the note is a string, and optional
            'rating' => 'nullable|integer|min:1|max:5', // Added rating
        ]);
        
        $lang = $request->language ?? 'en';
        if ($validator->fails()) {
            $error1 = $this->getTranslations($page_id = 'page32', $label = 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Session ID & Note are required', '302');
        }
        
        // Retrieve session data
        $data = ServiceProviderSlot::where('id', $request->session_id)->first();
        
        if (!$data) {
            $error2 = $this->getTranslations($page_id = 'page32', $label = 'error2', $lang);
            return $this->sendNotOk($error2 ?? 'Session not found', '302');
        }

        // Only update the note if session exists
        $note = $request->note ?? '';  // Get note text from the request
        $data->note = $note;  // Update the note field
        $data->trainer_rating  = $request->rating ?? null;

        if ($data->save()) {
            // Return success response
            return $this->sendOk($data, 'Note updated successfully', '302');
        } else {
            return $this->sendNotOk('Failed to update note', '302');
        }
    }


    
    public function spSummary1(Request $request) {
        Log::info('summary trainer', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();
        
        
        $query = ServiceProviderSlot::select('status', DB::raw('count(*) as total'))
        ->where('service_provider_id', $user->id);
        
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);
            if($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('summary today ' . $inputDate1->isToday());
                $query->whereBetween('date', [Carbon::now()->startOfMonth()->toDateString(), Carbon::now()->toDateString()]);
            } else {
                Log::info('summary not today ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
                
            }
            
        $data1 = $query->groupBy('status')->get();
        $total = 0;
        foreach ($data1 as $item) {
            $data[$item->status] = $item->total;
            if ($item->status !== 'free') {
                $total += $item->total;
            }
        }
        
        $data['total'] = $total;

        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }
    public function spSummary(Request $request) {
        Log::info('summary trainer', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::select('status', DB::raw('count(*) as total'))
            ->where('service_provider_id', $user->id);

        //Only apply date filter if values are provided and not "null"
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('summary today ' . $inputDate1->isToday());
                $query->whereBetween('date', [
                    Carbon::now()->startOfMonth()->toDateString(),
                    Carbon::now()->toDateString()
                ]);
            } else {
                Log::info('summary not today ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
        }

        $data1 = $query->groupBy('status')->get();

        $total = 0;
        $data = [];
        foreach ($data1 as $item) {
            $data[$item->status] = $item->total;
            if ($item->status !== 'free') {
                $total += $item->total;
            }
        }

        $data['total'] = $total;

        if ($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }

    public function getSpSlotsByStatus1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // Validate status param
        $request->validate([
            'status' => 'required|in:scheduled,completed,confirmed,arrived,cancelled,enroute'
        ]);

        $query = ServiceProviderSlot::with([
            'customer' => function ($q) {
                $q->with('userprofile');
            },
            'serviceProviderProfile'
        ])
            ->where('service_provider_id', $user->id)
            ->where('status', $request->status)
            ->orderBy('date', 'desc');

        // Optional date filtering if frontend sends date range
        if ($request->has(['date', 'end_date'])) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No {$request->status} sessions found", 204);
        }

        return $this->sendOk($slots, ucfirst($request->status) . ' sessions fetched successfully', 200);
    }

    public function getSpSlotsByStatus(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // Validate status param
        $request->validate([
            'status' => 'required|in:scheduled,completed,confirmed,arrived,cancelled,enroute'
        ]);

        $query = ServiceProviderSlot::with([
            'customer' => function ($q) {
                $q->with('userprofile');
            },
            'serviceProviderProfile'
        ])
            ->where('service_provider_id', $user->id)
            ->where('status', $request->status)
            ->orderBy('date', 'desc');

        //Date filter only if valid values are provided
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                // if both are today, show from start of month till now
                $query->whereBetween('date', [
                    Carbon::now()->startOfMonth()->toDateString(),
                    Carbon::now()->toDateString()
                ]);
            } else {
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No {$request->status} sessions found", 204);
        }

        return $this->sendOk($slots, ucfirst($request->status) . ' sessions fetched successfully', 200);
    }



    public function getSpSlotsByStatusDetail1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // ✅ Validate status param
        $request->validate([
            'status' => 'required|in:scheduled,completed,confirmed,arrived,cancelled,enroute,rejected,all'
        ]);

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
        ->where('service_provider_id', $user->id);

        
        if ($request->status !== 'all') {
            $query->where('status', $request->status);
        }
        else
        {
            $query->whereIN('status', ['scheduled','enroute','arrived','completed','cancelled','rejected','confirmed']);
        }

    
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->orderBy('date', 'desc')->get();

       
        $message = $request->status === 'all'
            ? 'All sessions fetched successfully'
            : ucfirst($request->status) . ' sessions fetched successfully';

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No data found", 204);
        }

       
        $totalCustomers = $slots->pluck('user_id')->unique()->count();
        $totalOrders = $slots->pluck('order_id')->unique()->count();

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => $message,
            'total_customers' => $totalCustomers,
            'total_orders' => $totalOrders,
            'data' => $slots
        ], 200);
    }

    public function getSpSlotsByStatusDetail2(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // ✅ Validate status param
        $request->validate([
            'status' => 'required|in:scheduled,completed,confirmed,arrived,cancelled,enroute,rejected,all',
            'per_page' => 'sometimes|integer|min:1|max:100' // optional pagination size
        ]);

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
        ->where('service_provider_id', $user->id);

        if ($request->status !== 'all') {
            $query->where('status', $request->status);
        } else {
            $query->whereIn('status', ['scheduled','enroute','arrived','completed','cancelled','rejected','confirmed']);
        }

        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $perPage = $request->input('per_page', 10); // default 10 items per page
        $slots = $query->orderBy('date', 'desc')->paginate($perPage);

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No data found", 204);
        }

        $totalCustomers = $slots->pluck('user_id')->unique()->count();
        $totalOrders = $slots->pluck('order_id')->unique()->count();

        $message = $request->status === 'all'
            ? 'All sessions fetched successfully'
            : ucfirst($request->status) . ' sessions fetched successfully';

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => $message,
            'total_customers' => $totalCustomers,
            'total_orders' => $totalOrders,
            'data' => $slots->items(), // only current page data
            'pagination' => [
                'current_page' => $slots->currentPage(),
                'last_page' => $slots->lastPage(),
                'per_page' => $slots->perPage(),
                'total' => $slots->total(),
            ]
        ], 200);
    }

    public function getSpSlotsByStatusDetail(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // ✅ Validate status param
        $request->validate([
            'status' => 'required', // can be string "all" or array
            'status.*' => 'in:scheduled,completed,confirmed,arrived,cancelled,enroute,rejected,all',
            'per_page' => 'sometimes|integer|min:1|max:100'
        ]);

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
        ->where('service_provider_id', $user->id);

        // If status is 'all', get all predefined statuses
        if ($request->status === 'all') {
            $query->whereIn('status', ['scheduled','enroute','arrived','completed','cancelled','rejected','confirmed']);
        } 
        // If status is array, filter by provided statuses
        else if (is_array($request->status)) {
            $query->whereIn('status', $request->status);
        } 
        // If status is single string
        else {
            $query->where('status', $request->status);
        }

        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $perPage = $request->input('per_page', 10);
        $slots = $query->orderBy('date', 'desc')->paginate($perPage);

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No data found", 204);
        }

        $totalCustomers = $slots->pluck('user_id')->unique()->count();
        $totalOrders = $slots->pluck('order_id')->unique()->count();

        $message = 'Sessions fetched successfully';

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => $message,
            'total_customers' => $totalCustomers,
            'total_orders' => $totalOrders,
            'data' => $slots->items(),
            'pagination' => [
                'current_page' => $slots->currentPage(),
                'last_page' => $slots->lastPage(),
                'per_page' => $slots->perPage(),
                'total' => $slots->total(),
            ]
        ], 200);
    }

    public function getSpSlotsBymembershipDetail(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $user->id)
            ->orderBy('date', 'desc');

        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();
        $scheduledSessions = $slots->where('status', 'scheduled')->values();
        $scheduledSessionsCount = $scheduledSessions->count();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        $uniqueCustomerIds = $slots->pluck('user_id')->unique();
        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();

        $orders = \App\Order::with(['cakepackage:id,title'])
            ->whereIn('id', $uniqueOrderIds)
            ->get();

        $totalPackages = $orders->count();
        $activePackages = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        // Free & Paid Packages
        $freePackages = 0;
        $paidPackages = 0;
        $freePackagesList = [];
        $paidPackagesList = [];

        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                $packageData = [
                    'order_id'    => $order->id,
                    'user_id'     => $order->user_id,
                    'package_id'  => $item->product_id,
                    'package_name'=> optional($order->cakepackage)->title,
                    'expiry_date' => $order->expiry_date,
                ];
                if ($item->product_id == 384) {
                    $freePackages++;
                    $freePackagesList[] = $packageData;
                } else {
                    $paidPackages++;
                    $paidPackagesList[] = $packageData;

                }
            }
        }

        $activeCustomers = $orders->where('expiry_date', '>=', now())->pluck('user_id')->unique();
        $inactiveCustomers = $orders->where('expiry_date', '<', now())->pluck('user_id')->unique();

        // Fetch detailed active customers
        $activeCustomerDetails = User::with('userprofile')
            ->whereIn('id', $activeCustomers)
            ->get();

// Fetch detailed inactive customers
        $inactiveCustomerDetails = User::with('userprofile')
            ->whereIn('id', $inactiveCustomers)
            ->get();

        $customersWithNoSessions = \App\Order::whereNotIn('user_id', $uniqueCustomerIds)
            ->whereNotNull('package_id')
            ->pluck('user_id')
            ->unique();

        $inactiveCustomers = $inactiveCustomers->merge($customersWithNoSessions)->unique();

        $response = [
            'status'             => 'ok',
            'statuscode'         => 200,
            'message'            => 'Membership sessions fetched successfully',
            'total_customers'    => $uniqueCustomerIds->count(),
            'total_orders'       => $uniqueOrderIds->count(),
            'total_packages'     => $totalPackages,
            'active_packages'    => $activePackages,
            'inactive_packages'  => $inactivePackages,
            'free_packages'      => $freePackages,
            'paid_packages'      => $paidPackages,
            'free_packages_detail' => $freePackagesList,
            'paid_packages_detail' => $paidPackagesList,
            'active_customers'   => $activeCustomers->count(),
            'inactive_customers' => $inactiveCustomers->count(),
            'active_customers_detail'   => $activeCustomerDetails,
            'inactive_customers_detail' => $inactiveCustomerDetails,
            'orders'             => $orders,
            'data'               => $slots,
            'scheduled_sessions'        => $scheduledSessionsCount,
            'scheduled_sessions_detail' => $scheduledSessions,
        ];

        return response()->json($response, 200);
    }

    public function getSpSlotsBymembershipDetail22(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::with([
            'customer' => function ($q) {
                $q->with('userprofile');
            },
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $user->id)
            ->orderBy('date', 'desc');

        // Apply date filter only if both are provided and not "null"
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        // Unique customers
        $uniqueCustomerIds = $slots->pluck('user_id')->unique();

        // Get all related orders for those customers
        $orders = \App\Order::with('cakepackage:id,title')
            ->whereIn('user_id', $uniqueCustomerIds)
            ->get();

        $activeCustomers = $orders->where('expiry_date', '>=', now())->pluck('user_id')->unique();
        $inactiveCustomers = $orders->where('expiry_date', '<', now())->pluck('user_id')->unique();

        // Also include customers who bought package but have NO scheduled sessions (still inactive)
        $customersWithNoSessions = \App\Order::whereNotIn('user_id', $uniqueCustomerIds)
            ->whereNotNull('package_id')
            ->pluck('user_id')
            ->unique();

        $inactiveCustomers = $inactiveCustomers->merge($customersWithNoSessions)->unique();

        $totalCustomers = $uniqueCustomerIds->count();
        $totalOrders = $slots->pluck('order_id')->unique()->count();

        $response = [
            'status'            => 'ok',
            'statuscode'        => 200,
            'message'           => 'Membership sessions fetched successfully',
            'total_customers'   => $totalCustomers,
            'total_orders'      => $totalOrders,
            'active_customers'  => $activeCustomers->count(),
            'inactive_customers'=> $inactiveCustomers->count(),
            'data'              => $slots
        ];

        return response()->json($response, 200);
    }

    public function getSpSlotsBymembershipDetail1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $query = ServiceProviderSlot::with([
            'customer' => function ($q) {
                $q->with('userprofile');
            },
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $user->id)
            ->orderBy('date', 'desc');

        // Apply date filter only if both are provided and not "null"
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        // Unique customers from sessions
        $uniqueCustomerIds = $slots->pluck('user_id')->unique();

        // All related orders
        $orders = \App\Order::with('cakepackage:id,title')
            ->whereIn('user_id', $uniqueCustomerIds)
            ->get();

        // Active & inactive customers
        $activeCustomers = $orders->where('expiry_date', '>=', now())->pluck('user_id')->unique();
        $inactiveCustomers = $orders->where('expiry_date', '<', now())->pluck('user_id')->unique();

        // Customers who bought package but no scheduled sessions
        $customersWithNoSessions = \App\Order::whereNotIn('user_id', $uniqueCustomerIds)
            ->whereNotNull('package_id')
            ->pluck('user_id')
            ->unique();

        $inactiveCustomers = $inactiveCustomers->merge($customersWithNoSessions)->unique();

        $totalCustomers = $uniqueCustomerIds->count();
        $totalOrders = $slots->pluck('order_id')->unique()->count();

        $response = [
            'status'             => 'ok',
            'statuscode'         => 200,
            'message'            => 'Membership sessions fetched successfully',
            'total_customers'    => $totalCustomers,
            'total_orders'       => $totalOrders,
            'active_customers'   => [
                'count' => $activeCustomers->count(),
                'ids'   => $activeCustomers->values()  // return as array
            ],
            'inactive_customers' => [
                'count' => $inactiveCustomers->count(),
                'ids'   => $inactiveCustomers->values() // return as array
            ],
            'data'               => $slots
        ];

        return response()->json($response, 200);
    }




    public function saveUserLocation1(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'distance' => 'required|numeric',
            "notify"=>"string"
        ]);

        $user = JWTAuth::parseToken()->authenticate();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // Check if a record with the given user_id exists
        $existingLocation = UserLocation::where('user_id', $user->id)->first();

        if ($existingLocation) {
            // Update the existing record
            $existingLocation->latitude = $request->latitude;
            $existingLocation->longitude = $request->longitude;
            $existingLocation->distance = $request->distance;
            $existingLocation->updated_at = now();
            $existingLocation->save();
        } else {
            // Create a new record
            $existingLocation = UserLocation::create([
                'user_id' => $user->id,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'distance' => $request->distance,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $nearestGyms = Gymdetail::selectRaw("id, name, latitude, longitude,
                (6371000 * acos(cos(radians(?)) *
                cos(radians(latitude)) *
                cos(radians(longitude) - radians(?)) +
                sin(radians(?)) *
                sin(radians(latitude)))) AS distance",
                [$request->latitude, $request->longitude, $request->latitude])
            ->having("distance", "<", $request->distance)
            ->orderBy("distance")
            ->get();

        $gymDetails = [];
        if ($nearestGyms->isNotEmpty()) {
            foreach ($nearestGyms as $gym) {
                $gymDetails[] = [
                    'id' => $gym->id,
                    'name' => $gym->name,
                    'latitude' => $gym->latitude,
                    'longitude' => $gym->longitude,
                    'distance' => $gym->distance,
                ];
            }
        }

        if (!empty($gymDetails)) {
            $closestGym = $gymDetails[0];

              $data['customerprofile'] = User_profile::where('user_id',$existingLocation->user_id)->first();
                $data['customer'] = User::where('id',$existingLocation->user_id)->first();
                
            if ($data['customer']) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']->id)->pluck('token')->toArray();
                    $sendData['sms'] = $data['customerprofile']->sms_notify ?? false;
                    $sendData['email'] = $data['customerprofile']->email_notify ?? false;
                    $sendData['push'] = $data['customerprofile']->push_notify ?? false;
                    if (isset($closestGym['name'])) {
                        $sendData['message'] = "Exclusive Sale! Get up to 50% off at your favorite Gyms in " . $closestGym['name'] . ". Check it out!";
                    } else {
                        $sendData['message'] = "No gym name available.";
                    }
                    $sendData['subject'] = "Shagf Notification";
                    $sendData['customer'] = $data['customer']; // Ensure this is set

                    // Ensure that 'customer' exists in sendData before calling SendNotification
                    if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {

                     $data['notifications'] = (new CommonController())->SendNotificationcronjob($sendData);
                   
                    } else {
                        ;
                        Log::error('Customer data missing in sendData');
                    }
                }
        }

        return response()->json([
            'status' => true,
            'message' => 'User location saved successfully, and nearest gym details are provided.',
            'data' => [
                'user_location' => $existingLocation,
                'nearest_gyms' => $gymDetails,
            ],
        ]);
    }
    public function saveUserLocation(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'distance' => 'required|numeric',
            "notify" => "string"
        ]);

        $user = JWTAuth::parseToken()->authenticate();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'User not authenticated',
            ], 401);
        }

        // Check if a record with the given user_id exists
        $existingLocation = UserLocation::where('user_id', $user->id)->first();

        if ($existingLocation) {
            // Update the existing record
            $existingLocation->latitude = $request->latitude;
            $existingLocation->longitude = $request->longitude;
            $existingLocation->distance = $request->distance;
            $existingLocation->updated_at = now();
            $existingLocation->save();
        } else {
            // Create a new record
            $existingLocation = UserLocation::create([
                'user_id' => $user->id,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'distance' => $request->distance,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $nearestGyms = Gymdetail::selectRaw("id, name, latitude, longitude,
                (6371000 * acos(cos(radians(?)) *
                cos(radians(latitude)) *
                cos(radians(longitude) - radians(?)) +
                sin(radians(?)) *
                sin(radians(latitude)))) AS distance",
                [$request->latitude, $request->longitude, $request->latitude])
            ->having("distance", "<", $request->distance)
            ->orderBy("distance")
            ->get();

        $gymDetails = [];
        if ($nearestGyms->isNotEmpty()) {
            foreach ($nearestGyms as $gym) {
                $gymDetails[] = [
                    'id' => $gym->id,
                    'name' => $gym->name,
                    'latitude' => $gym->latitude,
                    'longitude' => $gym->longitude,
                    'distance' => $gym->distance,
                ];
            }
        }


        if (!empty($gymDetails)) {
            $closestGym = $gymDetails[0];

            // Check last notification sent date and gym name
            $lastNotificationDate = $existingLocation->last_notification_sent_date;
            $lastNotificationGymName = $existingLocation->last_notification_gym_name;
            $todayDate = now()->toDateString();

            if ($lastNotificationDate != $todayDate || $lastNotificationGymName != $closestGym['name']) {
                $data['customerprofile'] = User_profile::where('user_id', $existingLocation->user_id)->first();
                $data['customer'] = User::where('id', $existingLocation->user_id)->first();

                if ($data['customer']) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']->id)->pluck('token')->toArray();
                    $sendData['sms'] = $data['customerprofile']->sms_notify ?? false;
                    $sendData['email'] = $data['customerprofile']->email_notify ?? false;
                    $sendData['push'] = $data['customerprofile']->push_notify ?? false;

                    if (isset($closestGym['name'])) {
                        $sendData['message'] = "Exclusive Sale! Get up to 50% off at your favorite Gyms in " . $closestGym['name'] . ". Check it out!";
                    } else {
                        $sendData['message'] = "No gym name available.";
                    }
                    $sendData['subject'] = "Shagf Notification";
                    $sendData['customer'] = $data['customer'];

                    if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                        $data['notifications'] = (new CommonController())->SendNotificationcronjob($sendData);

                        // Update the last notification sent date and gym name
                        $existingLocation->last_notification_sent_date = $todayDate;
                        $existingLocation->last_notification_gym_name = $closestGym['name'];
                        $existingLocation->save();
                    }
                }
            }
        }

        return response()->json([
            'status' => true,
            'message' => 'User location saved successfully, and nearest gym details are provided.',
            'data' => [
                'user_location' => $existingLocation,
                'nearest_gyms' => $gymDetails,
            ],
        ]);
    }

    public function sessionTransfer(Request $request)
    {
        Log::info("Initiating session transfer");
        // Get authenticated user
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $user_id = $user->id;
        } catch (\Exception $e) {
            return $this->sendNotOk('Unauthorized', 401);
        }
        $lang = $user->userprofile->language;
        // Validate request payload
        $request->validate([
            'mobile_number' => 'required|numeric',
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $mobileNumber = $request->mobile_number;
        $orderId = $request->order_id;
        // Find recipient
        $recipient = User::where('mobileno', $mobileNumber)
            ->where('type', 6)
            ->first();
        if (!$recipient) {
            $invalidNumberMessage = $this->getTranslations($page_id = 'page61', $label = 'invalidNumber', $lang);
            return $this->sendNotOk($invalidNumberMessage, '302');
        }
         // Check if recipient is the same as the authenticated user
      if ($recipient->id === $user_id) {
           $cannotTransferToSelfMessage = $this->getTranslations($page_id = 'page61', $label = 'cannotTransferToSelf', $lang);
          return $this->sendNotOk($cannotTransferToSelfMessage, '302');
      }
        // Verify order belongs to the authenticated user
        $order = Order::where('id', $orderId)->where('user_id', $user_id)->first();

        $recipient_address_id= user_address::where('user_id', $recipient->id)->first();

        if (!$order) {
            $orderNotFoundMessage = $this->getTranslations($page_id = 'page61', $label = 'orderNotFound', $lang);
            return $this->sendNotOk($orderNotFoundMessage, '302');
        }
         // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $orderId)->first();
          if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotTranferMessage = $this->getTranslations($page_id = 'page61', $label = 'freePackageNotTranfer', $lang);
            return $this->sendNotOk($freePackageNotTranferMessage, '302');
            }

          // Check if the order has already been transferred
        if ($order->transfer_type === "transferred") {
            $alreadyTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'alreadyTransfer', $lang);
            return $this->sendNotOk($alreadyTransferMessage, '302');
        }
        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
            ->exists();
        if ($pendingSessions) {
            $needToCompletePendingSessionMessage = $this->getTranslations($page_id = 'page61', $label = 'needToCompletePendingSession', $lang);
            return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        }

         // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['completed'])
            ->exists();
        if($completeSessions) {
            $needToConfirmOrRejectSessionMessage = $this->getTranslations($page_id = 'page61', $label = 'needToConfirmOrRejectSession', $lang);
            return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
        }

        // Check if there are remaining non-completed sessions to transfer
         $scheduledSessions = ServiceProviderSlot::where('order_id', $orderId)
        ->whereIn('status', ['completed', 'rejected','confirmed'])
        ->get();

        // Perform transfer in a transaction
        try {
            DB::beginTransaction();
            $order->transfer_type = "transferred";
            $order->updated_at = now();
            $order->save();

            // Create new order (copy of original with new user_id)
            $newOrder = $order->replicate();
            $newOrder->user_id = $recipient->id;
            $newOrder->share_user_id = $user_id;
            $newOrder->transfer_type = "Recieved";
            $newOrder->created_at = now();
            $newOrder->updated_at = now();
            $newOrder->order_id = $order->order_id . '-T' . time(); // Unique order_id for new order
            $newOrder->save();
              // Copy order item
            $orderItem = Order_Item::where('order_id', $orderId)->first();
            if ($orderItem) {
                $newOrderItem = $orderItem->replicate();
                $newOrderItem->order_id = $newOrder->id;
                $newOrderItem->created_at = now();
                $newOrderItem->updated_at = now();
                $newOrderItem->save();
            } else {
            }

            // Copy service provider slots
         $newSlotCount = 0;
        if ($scheduledSessions->isNotEmpty()) {
                 foreach ($scheduledSessions as $slot) {
                           $newSlot = $slot->replicate();
                           $newSlot->order_id = $newOrder->id;
                           $newSlot->user_id = $recipient->id;
                           $newSlot->address_id = $recipient_address_id->id;
                           $newSlot->created_at = now();
                           $newSlot->updated_at = now();
                           $newSlot->save();
                           $newSlotCount++;
                      }
                    }
            DB::commit();

            $sendData['customer_tokens'] = Device_token::where('user_id', $recipient->id)->pluck('token')->toArray();
            $package_name = $orderItem->item_name ?? "";
            $customer_name= $user->userprofile->name;
               
                // Fetch the Arabic message dynamically using the getTranslation function
                $message_ar = getTranslation(
                    'session_transfer_message',  // Translation key
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'package_name'  => $package_name,
                        
                    ]
                );

                $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{package_name}", 
                           
                        ],
                        [
                            $customer_name, 
                            $package_name, 
                          
                        ],
                        $message_ar
                    );

                    //   $package_name = $slot['order']['orderitems'][0]['product']['title'];
                     $package_name = $orderItem->item_name ?? "";
                $customer_name= $user->userprofile->name;
                // Fetch the English message dynamically using the getTranslation function
                $message_en = getTranslation(
                    'session_transfer_message',  // Translation key
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'package_name'  => $package_name,
                       
                    ]
                );

                $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{package_name}", 
                        ],
                        [
                            $customer_name, 
                            $package_name, 
                    
                        ],
                        $message_en
                    );

        
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
//                $sendData['message'] = ($recipient->userprofile->language == 'ar') ? $message_ar : $message_en;
               $sendData['message'] = (optional($recipient->userprofile)->language == 'ar') ? $message_ar : $message_en;
                $sendData['subject'] = "Shagf Session Transfer";
                $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
         $sendData['customer'] = $recipient;
        //   $sendData['message'] = "Order #{$newOrder->order_id} has been transferred to you by {$user->userprofile->name}.";
         
            $sendData['sms'] =  false;
            $sendData['email'] =  false;
            $sendData['push'] =  true;


        $notificationResponse = (new CommonController())->SendNotification($sendData);
        Log::info("Notification sent to recipient", ['notification_response' => $notificationResponse]);
              // Prepare dynamic response
        $responseData = [
            'original_order_id' => $orderId,
            'new_order_id' => $newOrder->id,
            'recipient_id' => $recipient->id,
            'recipient_mobile' => $mobileNumber,
            'is_transfer' => true,
            'notifications' => $notificationResponse,
            // 'transferred_sessions' => $newSlotCount
        ];
        $successTransferPackageMessage = $this->getTranslations($page_id = 'page61', $label = 'successTransferPackage', $lang);
        return $this->sendOk($responseData, $successTransferPackageMessage, 200);
        } catch (\Exception $e) {
            log::info("error",[$e]);
            DB::rollBack();
            $failTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'failTransfer', $lang);
            return $this->sendNotOk($failTransferMessage, '302'); 
        }
    }

    public function adminTransferPackage(Request $request)
    {
        Log::info("Initiating session transfer (admin)");
        try {
            $admin = JWTAuth::parseToken()->authenticate();
        } catch (\Exception $e) {
            return $this->sendNotOk('Unauthorized', 401);
        }

        $lang = 'en';
        $request->validate([
            'mobile_number' => 'required|numeric',
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $mobileNumber = $request->mobile_number;
        $orderId = $request->order_id;

        // Find recipient (customer type 6)
        $recipient = User::where('mobileno', $mobileNumber)
            ->where('type', 6)
            ->first();
        if (!$recipient) {
            $invalidNumberMessage = $this->getTranslations($page_id = 'page61', $label = 'invalidNumber', $lang);
            return $this->sendNotOk($invalidNumberMessage, '302');
        }

        $order = Order::find($orderId);
        if (!$order) {
            $orderNotFoundMessage = $this->getTranslations($page_id = 'page61', $label = 'orderNotFound', $lang);
            return $this->sendNotOk($orderNotFoundMessage, '302');
        }

        // Prevent transferring to the same owner (original order user)
        if ($recipient->id === $order->user_id) {
            $cannotTransferToSelfMessage = $this->getTranslations($page_id = 'page61', $label = 'cannotTransferToSelf', $lang);
            return $this->sendNotOk($cannotTransferToSelfMessage, '302');
        }

        // Check if order item is Free trial (one session)
        $orderItem = Order_Item::where('order_id', $orderId)->first();
        if ($orderItem && $orderItem->item_name === 'Free trial (one session)') {
            $freePackageNotTranferMessage = $this->getTranslations($page_id = 'page61', $label = 'freePackageNotTranfer', $lang);
            return $this->sendNotOk($freePackageNotTranferMessage, '302');
        }

        // Check if the order has already been transferred
        if ($order->transfer_type === "transferred") {
            $alreadyTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'alreadyTransfer', $lang);
            return $this->sendNotOk($alreadyTransferMessage, '302');
        }

        // Check for pending sessions (scheduled, arrived, enroute)
        $pendingSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['scheduled', 'arrived', 'enroute'])
            ->exists();
        if ($pendingSessions) {
            $needToCompletePendingSessionMessage = $this->getTranslations($page_id = 'page61', $label = 'needToCompletePendingSession', $lang);
            return $this->sendNotOk($needToCompletePendingSessionMessage, '302');
        }

        // Check for complete sessions
        $completeSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['completed'])
            ->exists();
        if ($completeSessions) {
            $needToConfirmOrRejectSessionMessage = $this->getTranslations($page_id = 'page61', $label = 'needToConfirmOrRejectSession', $lang);
            return $this->sendNotOk($needToConfirmOrRejectSessionMessage, '302');
        }

        // Fetch non‑completed sessions to transfer (completed, rejected, confirmed)
        $scheduledSessions = ServiceProviderSlot::where('order_id', $orderId)
            ->whereIn('status', ['completed', 'rejected', 'confirmed'])
            ->get();

        // Get recipient's address (same as app, without validation)
        $recipient_address_id = user_address::where('user_id', $recipient->id)->first();

        try {
            DB::beginTransaction();

            $order->transfer_type = "transferred";
            $order->updated_at = now();
            $order->save();

            // Create new order (copy of original with new user_id)
            $newOrder = $order->replicate();
            $newOrder->user_id = $recipient->id;
            $newOrder->share_user_id = $order->user_id; // original owner (admin transfer)
            $newOrder->transfer_type = "Recieved";
            $newOrder->created_at = now();
            $newOrder->updated_at = now();
            $newOrder->order_id = $order->order_id . '-T' . time();
            $newOrder->save();

            // Copy order item
            if ($orderItem) {
                $newOrderItem = $orderItem->replicate();
                $newOrderItem->order_id = $newOrder->id;
                $newOrderItem->created_at = now();
                $newOrderItem->updated_at = now();
                $newOrderItem->save();
            }

            // Copy service provider slots
            $newSlotCount = 0;
            if ($scheduledSessions->isNotEmpty()) {
                foreach ($scheduledSessions as $slot) {
                    $newSlot = $slot->replicate();
                    $newSlot->order_id = $newOrder->id;
                    $newSlot->user_id = $recipient->id;
                    $newSlot->address_id = $recipient_address_id->id ?? null; // same as app
                    $newSlot->created_at = now();
                    $newSlot->updated_at = now();
                    $newSlot->save();
                    $newSlotCount++;
                }
            }

            DB::commit();

            // ---- Send notification to recipient ----
            $sendData['customer_tokens'] = Device_token::where('user_id', $recipient->id)->pluck('token')->toArray();
            $package_name = $orderItem->item_name ?? "";
            $customer_name = User::find($order->user_id)->userprofile->name ?? "Customer";

            // Arabic message
            $message_ar = getTranslation(
                'session_transfer_message',
                'ar',
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                ]
            );
            $message_ar = str_replace(
                ["{customer_name}", "{package_name}"],
                [$customer_name, $package_name],
                $message_ar
            );

            // English message
            $message_en = getTranslation(
                'session_transfer_message',
                'en',
                [
                    'customer_name' => $customer_name,
                    'package_name' => $package_name,
                ]
            );
            $message_en = str_replace(
                ["{customer_name}", "{package_name}"],
                [$customer_name, $package_name],
                $message_en
            );

            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = (optional($recipient->userprofile)->language == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf Session Transfer";
            $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
            $sendData['customer'] = $recipient;
            $sendData['sms'] = false;
            $sendData['email'] = false;
            $sendData['push'] = true;

            $notificationResponse = (new CommonController())->SendNotification($sendData);
            Log::info("Notification sent to recipient", ['notification_response' => $notificationResponse]);

            // Prepare response (same structure as app)
            $responseData = [
                'original_order_id' => $orderId,
                'new_order_id' => $newOrder->id,
                'recipient_id' => $recipient->id,
                'recipient_mobile' => $mobileNumber,
                'is_transfer' => true,
                'notifications' => $notificationResponse,
                // 'transferred_sessions' => $newSlotCount // (commented as in app)
            ];

            $successTransferPackageMessage = $this->getTranslations($page_id = 'page61', $label = 'successTransferPackage', $lang);
            return $this->sendOk($responseData, $successTransferPackageMessage, 200);

        } catch (\Exception $e) {
            Log::error("Admin transfer failed", ['error' => $e->getMessage()]);
            DB::rollBack();
            $failTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'failTransfer', $lang);
            return $this->sendNotOk($failTransferMessage, '302');
        }
    }

public function freesessionTransfer(Request $request)
    {
        Log::info("Initiating FREE session transfer");

        // 1️⃣ Authenticate user
        try {
            $user = JWTAuth::parseToken()->authenticate();
            $userId = $user->id;
        } catch (\Exception $e) {
            return $this->sendNotOk('Unauthorized', 401);
        }

        $lang = $user->userprofile->language ?? 'en';

        // 2️⃣ Validate request
        $request->validate([
            'order_id'      => 'required|integer|exists:orders,id',
            'mobile_number' => 'required|numeric',
            'gift_session'  => 'required|integer|min:1',
        ]);

        // 3️⃣ Recipient
        $recipient = User::where('mobileno', $request->mobile_number)
            ->where('type', 6)
            ->first();

        if (!$recipient) {
            return $this->sendNotOk(
                $this->getTranslations('page61', 'invalidNumber', $lang),
                302
            );
        }

        // 4️⃣ Order + Package
        $order = Order::where('id', $request->order_id)
            ->where('user_id', $userId)
            ->first();

        if (!$order) {
            return $this->sendNotOk(
                $this->getTranslations('page61', 'orderNotFound', $lang),
                302
            );
        }

        $cake = Cake::find($order->package_id);
        if (!$cake || $cake->free_sessions <= 0) {
            return $this->sendNotOk('No free sessions available', 302);
        }

        // 5️⃣ Check scheduled sessions from service provider slots
        $scheduledSessions = ServiceProviderSlot::where('order_id', $request->order_id)
                                ->whereIn('status', ['scheduled','confirmed','completed','enroute','arrived']) // adjust as per your DB
                                ->count();

        $totalSessions = $cake->sessions; // total paid + free sessions
        $freeSessions = $cake->free_sessions; // total free sessions

        // Scheduled sessions
        $scheduledSessions = ServiceProviderSlot::where('order_id', $request->order_id)
                                ->whereIn('status', ['scheduled','confirmed','completed','enroute','arrived'])
                                ->count();

        // Remaining sessions from total
        $remainingSessions = $totalSessions - $scheduledSessions;

        // Remaining free sessions
        $remainingFree = $freeSessions - max(0, $scheduledSessions - ($totalSessions - $freeSessions));

        if ($remainingFree != $freeSessions) {
            // Some free sessions already used
            return $this->sendNotOk('Some free sessions are already used. Transfer not allowed.', 302);
        }

        // 7️⃣ Ensure full-package transfer
        if ($request->gift_session != $cake->free_sessions) {
            return $this->sendNotOk(
                "You must transfer all {$cake->free_sessions} free sessions at once.",
                302
            );
        }

        $recipientAddress = user_address::where('user_id', $recipient->id)->first();
        $originalOrderItem = Order_Item::where('order_id', $order->id)->first();
        $originalAddons = $originalOrderItem
            ? OrderItemListAddon::where('order_item_id', $originalOrderItem->id)->get()
            : [];

        DB::beginTransaction();

        try {
            // 8️⃣ Deduct free sessions from original order
            $order->transferred_free = "Free Session Transfer";
            $order->remaining_sessions = max(0, $order->remaining_sessions - $request->gift_session);
            $order->transfer_type = "You have transferred {$request->gift_session} Free Session" . ($request->gift_session > 1 ? 's' : '') . ".";
            $order->transfer_type_ar = "لقد قمت بتحويل {$request->gift_session} " . ($request->gift_session > 1 ? 'جلسات مجانية' : 'جلسة مجانية') . ".";
            $order->save();

            // 9️⃣ Create new order for recipient
            $newOrder = new Order();
            $newOrder->user_id = $recipient->id;
            $newOrder->share_user_id = $userId;
            $newOrder->package_id = $cake->id;
            $newOrder->package_name = 'Gift: ' . $cake->title;
            $newOrder->package_ar = 'هدية: ' . $cake->title_ar;
            $newOrder->app_type = $order->app_type;
            $newOrder->order_status_id = $order->order_status_id;
            $newOrder->payment_status_id = $order->payment_status_id;
            $newOrder->order_id = $order->order_id . '-FREE-' . time();
            $newOrder->gift_session = $request->gift_session;
            $newOrder->payment_option = $order->payment_option;
            $newOrder->date_of_purchase = $order->date_of_purchase;
            $newOrder->expiry_date = $order->expiry_date;
            $newOrder->address_id = $recipientAddress->id ?? null;
            $newOrder->address_other_details = $recipientAddress->address ?? null;
            $newOrder->transfer_type = "You have received {$request->gift_session} Gift Session" . ($request->gift_session > 1 ? 's' : '') . ".";
            $newOrder->transfer_type_ar = "لقد تلقيت {$request->gift_session} " . ($request->gift_session > 1 ? 'جلسات هدية' : 'جلسة هدية') . ".";
            $newOrder->created_at = now();
            $newOrder->updated_at = now();
            $newOrder->save();

            // 10️⃣ Replicate order item + addons
            if ($originalOrderItem) {
                $newOrderItem = $originalOrderItem->replicate();
                $newOrderItem->order_id = $newOrder->id;
                $newOrderItem->item_name = $originalOrderItem->item_name . ' (Free)';
                $newOrderItem->created_at = now();
                $newOrderItem->updated_at = now();
                $newOrderItem->save();

                foreach ($originalAddons as $addon) {
                    OrderItemListAddon::create([
                        'order_item_id' => $newOrderItem->id,
                        'addon_title' => $addon->addon_title,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            DB::commit();

            // 11️⃣ Send notification
            $customerName = $user->userprofile->name;
            $packageName = $cake->title ?? 'Package';
            $recipientTokens = Device_token::where('user_id', $recipient->id)->pluck('token')->toArray();

            $message_en = getTranslation('free_session_transfer_message', 'en', [
                'customer_name' => $customerName,
                'sessions' => $request->gift_session,
                'package_name' => $packageName
            ]);

            $message_ar = getTranslation('free_session_transfer_message', 'ar', [
                'customer_name' => $customerName,
                'sessions' => $request->gift_session,
                'package_name' => $packageName
            ]);

            $sendData = [
                'customer' => $recipient,
                'customer_tokens' => $recipientTokens,
                'message' => $recipient->userprofile->language === 'ar' ? $message_ar : $message_en,
                'message_en' => $message_en,
                'message_ar' => $message_ar,
                'subject' => 'Shagf - Free Session Transfer',
                'subject_ar' => 'شغف - تحويل جلسات مجانية',
                'sms' => false,
                'email' => false,
                'push' => "active",
            ];

            $notificationResponse = (new CommonController())->SendNotification($sendData);

            return $this->sendOk([
                'original_order_id' => $order->id,
                'recipient_order_id' => $newOrder->id,
                'transferred_free' => $request->gift_session,
                'remaining_free_session' => $cake->free_sessions,
                'notifications' => $notificationResponse,
            ], 'Free sessions transferred successfully', 200);

        } catch (\Exception $e) {
            
            DB::rollBack();
            Log::error('Free session transfer failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->sendNotOk('Failed to transfer free sessions', 302);
        }
    }

public function getRecipientDetails(Request $request, $phone_number)
{
    Log::info("Fetching recipient details for session transfer");

    // Get authenticated user
    try {
        $user = JWTAuth::parseToken()->authenticate();
        Log::info("Authenticated user", [$user]);
        $user_id = $user->id;
    } catch (\Exception $e) {
        return $this->sendNotOk('Unauthorized', 401);
    }

        $lang = $user->userprofile->language ?? 'en';

    // Validate phone number format
    if (!is_numeric($phone_number)) {
        $invalidNumberMessage = $this->getTranslations('page61', 'invalidNumber', $lang);
        return $this->sendNotOk($invalidNumberMessage, 302);
    }

        // Find recipient by mobile number
        $recipient = User::where('mobileno', $phone_number)
            ->where('type', 6)
            ->first();

        if (!$recipient) {
            $invalidNumberMessage = $this->getTranslations('page61', 'invalidNumber', $lang);
            return $this->sendNotOk($invalidNumberMessage, 302);
        }

        $responseData = [
            'recipient_id'   => $recipient->id,
            'recipient_name' => optional($recipient->userprofile)->name,
        ];

    $successMessage = $this->getTranslations('page61', 'recipientDetailsFetched', $lang);
    return $this->sendOk($responseData, $successMessage, 200);
}


    public function getQueueCustomer(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer',
        ]);

        $userId = $request->input('user_id');

        $queueData = QueueBookedCustomer::with(['serviceProviderSlot','user.userprofile'])
            ->where('user_id', $userId)
            ->get();

        if ($queueData->isEmpty()) {
            return $this->sendNotOk('No queued bookings found for this user', '302');
        }
        return $this->sendOk($queueData, 'Queued bookings fetched successfully', '200');
    }

    public function spteammember()
    {
        $user = JWTAuth::parseToken()->toUser();

        if ($user->type != 24) {
            return $this->sendNotOk("Access denied. Only trainers can access this report.", 403);
        }

        $teammember = TrainerTeam::with('follower.serviceProviderProfile')->where('leader_id',$user->id)->get();

       return $this->sendOk($teammember, 'Team Member fetched successfully', '200');
    }


    public function singlereportview($followerId, Request $request)
    {
        $follower = User::with('userprofile')->find($followerId);

        if (!$follower) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 404,
                'message' => 'Follower not found'
            ], 404);
        }

        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );

        // fetch slots
        $slotQuery = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $followerId)
            ->orderBy('date', 'desc'); // latest sessions first

        if ($useDateFilter) {
            $slotQuery->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $slotQuery->get();

        // fetch orders (sorted by expiry_date latest first)
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->where('service_provider_id', $followerId)
            ->orderBy('expiry_date', 'desc'); // 👈 key change

        if ($useDateFilter) {
            $ordersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
        }

        $orders = $ordersQuery->get();

        // package stats
        $freePackages = 0;
        $paidPackages = 0;
        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        $activePackages   = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        // session stats
        $totalSessions     = $slots->count();
        $sessionsScheduled = $slots->where('status', 'scheduled')->count();
        $sessionsCompleted = $slots->where('status', 'completed')->count();
        $sessionsConfirmed = $slots->where('status', 'confirmed')->count();

        $response = [
            'status'            => 'ok',
            'statuscode'        => 200,
            'message'           => 'Trainer report fetched successfully',

            // follower info
            'follower_id'       => $follower->id,

            // package stats
            'total_packages'    => $orders->count(),
            'free_packages'     => $freePackages,
            'paid_packages'     => $paidPackages,
            'active_packages'   => $activePackages,
            'inactive_packages' => $inactivePackages,
            'total_customers'   => $orders->pluck('user_id')->unique()->count(),

            // session stats
            'total_session'     => $sessionsScheduled + $sessionsCompleted + $sessionsConfirmed,
            'scheduled_session' => $sessionsScheduled,
            'completed_session' => $sessionsCompleted,
            'confirmed_session' => $sessionsConfirmed,

            // raw data
            'orders'            => $orders, 
        ];

        return response()->json($response, 200);
    }





    public function teamleadreport1(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        if ($user->type != 24) {
            return $this->sendNotOk("Access denied. Only trainers can access this report.", 403);
        }

        $trainer = User::with('userprofile')->find($user->id);

        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $user->id)
            ->orderBy('date', 'desc');

        if ($useDateFilter) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();


        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->whereIn('id', $uniqueOrderIds);

        if ($useDateFilter) {
            $ordersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
        }

        $orders = $ordersQuery->get();

        $totalPackages    = $orders->count();
        $activePackages   = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        $freePackages = 0;
        $paidPackages = 0;
        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        
        $followers = TrainerTeam::with('follower')
            ->where('leader_id', $user->id)
            ->get();

        $followersCount = $followers->count();
        $followersDetail = [];

        // Global counters for all followers
        $followersTotalPackages    = 0;
        $followersFreePackages     = 0;
        $followersPaidPackages     = 0;
        $followersActivePackages   = 0;
        $followersInactivePackages = 0;

        foreach ($followers as $follower) {
            
            $followerOrdersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
                ->where('service_provider_id', $follower->follower_id);

            if ($useDateFilter) {
                $followerOrdersQuery->whereBetween('expiry_date', [$request->date, $request->end_date]);
            }

            $followerOrders = $followerOrdersQuery->get();

            $followerFreePackages = 0;
            $followerPaidPackages = 0;
            foreach ($followerOrders as $fOrder) {
                foreach ($fOrder->orderitems as $item) {
                    if ($item->product_id == 384) {
                        $followerFreePackages++;
                    } else {
                        $followerPaidPackages++;
                    }
                }
            }

            $followerActivePackages   = $followerOrders->where('expiry_date', '>=', now())->count();
            $followerInactivePackages = $followerOrders->where('expiry_date', '<', now())->count();

            if (!$useDateFilter) {
                $allFollowerOrders = Order::where('service_provider_id', $follower->follower_id)->get();
                $followerActivePackages   = $allFollowerOrders->where('expiry_date', '>=', now())->count();
                $followerInactivePackages = $allFollowerOrders->where('expiry_date', '<', now())->count();
            }

            // follower slots
            $followerSlotsQuery = ServiceProviderSlot::with([
                'customer.userprofile',
                'serviceProviderProfile',
                'order.cakepackage:id,title'
            ])
                ->where('service_provider_id', $follower->follower_id)
                ->orderBy('date', 'desc');

            if ($useDateFilter) {
                $followerSlotsQuery->whereBetween('date', [$request->date, $request->end_date]);
            }

            $followerSlots = $followerSlotsQuery->get();

            // update global counters
            $followersTotalPackages    += $followerOrders->count();
            $followersFreePackages     += $followerFreePackages;
            $followersPaidPackages     += $followerPaidPackages;
            $followersActivePackages   += $followerActivePackages;
            $followersInactivePackages += $followerInactivePackages;

            $followersDetail[] = [
                'follower_id'        => $follower->follower_id,
                'total_orders'       => $followerOrders->count(),
                'total_customers'    => $followerOrders->pluck('user_id')->unique()->count(),
                'total_packages'     => $followerOrders->count(),
                'free_packages'      => $followerFreePackages,
                'paid_packages'      => $followerPaidPackages,
                'active_packages'    => $followerActivePackages,
                'inactive_packages'  => $followerInactivePackages,
            ];
        }

        $response = [
            'status'                     => 'ok',
            'statuscode'                 => 200,
            'message'                    => 'Trainer Team Lead report fetched successfully',

            // // Trainer stats
            // 'trainer_total_packages'     => $totalPackages,
            // 'trainer_active_packages'    => $activePackages,
            // 'trainer_inactive_packages'  => $inactivePackages,
            // 'trainer_free_packages'      => $freePackages,
            // 'trainer_paid_packages'      => $paidPackages,

            // Followers summary
            'followers_count'            => $followersCount,
            'followers_total_packages'   => $followersTotalPackages,
            'followers_free_packages'    => $followersFreePackages,
            'followers_paid_packages'    => $followersPaidPackages,
            'followers_active_packages'  => $followersActivePackages,
            'followers_inactive_packages'=> $followersInactivePackages,
            'followers_detail'           => $followersDetail,

            // Raw trainer data
            'followerorders'   => $followerOrders,
            'followersessions' => $followerSlots,
        ];

        return response()->json($response, 200);
    }

    public function teamleadreport(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
    
        if ($user->type != 24) {
            return $this->sendNotOk("Access denied. Only trainers can access this report.", 403);
        }
    
        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );
    
        // 1. Fetch team followers with minimal column selection
        $followers = TrainerTeam::with([
            'follower' => function ($q) {
                $q->select('id')
                  ->with([
                      'userprofile:id,user_id,name',
                      'serviceProviderProfile:id,service_provider_id,name,name_ar'
                  ]);
            }
        ])
        ->where('leader_id', $user->id)
        ->get();
    
        $followerIds = $followers->pluck('follower_id')->filter()->unique()->toArray();
        $followersCount = count($followerIds);
    
        if (empty($followerIds)) {
            return response()->json([
                'status'                       => 'ok',
                'statuscode'                   => 200,
                'message'                      => 'Trainer Team Lead report fetched successfully',
                'followers_count'             => 0,
                'followers_total_packages'     => 0,
                'followers_total_sessions'     => 0,
                'followers_free_packages'      => 0,
                'followers_paid_packages'      => 0,
                'followers_active_packages'    => 0,
                'followers_inactive_packages'  => 0,
                'followers_detail'             => [],
                'followerorders'               => [],
                'followersessions'             => [],
            ], 200);
        }
    
        $now = now();
    
        // 2. Aggregate Order & Free/Paid metrics directly at the Database Level
        $orderStatsQuery = \DB::table('orders as o')
            ->leftJoin('order_items as oi', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.service_provider_id', $followerIds)
            ->select(
                'o.service_provider_id',
                \DB::raw('COUNT(DISTINCT o.id) as total_orders'),
                \DB::raw('COUNT(DISTINCT o.user_id) as total_customers'),
                \DB::raw('COUNT(CASE WHEN oi.product_id = 384 THEN 1 END) as free_packages'),
                \DB::raw('COUNT(CASE WHEN oi.product_id != 384 AND oi.product_id IS NOT NULL THEN 1 END) as paid_packages')
            );
    
        if ($useDateFilter) {
            $orderStatsQuery->whereBetween('o.expiry_date', [$request->date, $request->end_date]);
        }
    
        $orderStats = $orderStatsQuery->groupBy('o.service_provider_id')->get()->keyBy('service_provider_id');
    
        // 3. Aggregate Active / Inactive Package metrics
        $expiryStatsQuery = \DB::table('orders')
            ->whereIn('service_provider_id', $followerIds)
            ->select(
                'service_provider_id',
                \DB::raw("COUNT(CASE WHEN expiry_date >= '{$now}' THEN 1 END) as active_packages"),
                \DB::raw("COUNT(CASE WHEN expiry_date < '{$now}' THEN 1 END) as inactive_packages")
            );
    
        if ($useDateFilter) {
            $expiryStatsQuery->whereBetween('expiry_date', [$request->date, $request->end_date]);
        }
    
        $expiryStats = $expiryStatsQuery->groupBy('service_provider_id')->get()->keyBy('service_provider_id');
    
        // 4. Aggregate Session/Slot Counts at Database Level
        $sessionStatsQuery = \DB::table('service_provider_slots')
            ->whereIn('service_provider_id', $followerIds)
            ->select('service_provider_id', \DB::raw('COUNT(id) as total_sessions'));
    
        if ($useDateFilter) {
            $sessionStatsQuery->whereBetween('date', [$request->date, $request->end_date]);
        }
    
        $sessionStats = $sessionStatsQuery->groupBy('service_provider_id')->get()->keyBy('service_provider_id');
    
        // 5. Fetch Full Records efficiently for raw data response payload
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->whereIn('service_provider_id', $followerIds);
    
        if ($useDateFilter) {
            $ordersQuery->whereBetween('expiry_date', [$request->date, $request->end_date]);
        }
    
        $allFollowerOrders = $ordersQuery->get();
    
        $slotsQuery = ServiceProviderSlot::with([
            'customer.userprofile:id,user_id,name',
            'serviceProviderProfile:id,service_provider_id,name,name_ar',
            'order.cakepackage:id,title'
        ])
        ->whereIn('service_provider_id', $followerIds)
        ->orderBy('date', 'desc');
    
        if ($useDateFilter) {
            $slotsQuery->whereBetween('date', [$request->date, $request->end_date]);
        }
    
        $allFollowerSessions = $slotsQuery->get();
    
        // Map Name Overrides for Sessions batch
        $followerNameMap = [];
    
        // Counters for global summary
        $followersTotalPackages    = 0;
        $followersFreePackages     = 0;
        $followersPaidPackages     = 0;
        $followersActivePackages   = 0;
        $followersInactivePackages = 0;
        $followersTotalSessions    = 0;
        $followersDetail           = [];
    
        foreach ($followers as $follower) {
            $fId = $follower->follower_id;
            $followerUser = $follower->follower;
    
            if (!$followerUser) {
                continue;
            }
    
            // Resolve English Name
            $followerName = trim(($followerUser->first_name ?? '') . ' ' . ($followerUser->last_name ?? ''));
            if (empty($followerName)) {
                $followerName = $followerUser->name 
                    ?? $followerUser->serviceProviderProfile->name 
                    ?? $followerUser->userprofile->name 
                    ?? 'Unknown';
            }
    
            // Resolve Arabic Name
            $followerNameAr = $followerUser->name_ar 
                ?? $followerUser->serviceProviderProfile->name_ar 
                ?? $followerUser->userprofile->name_ar 
                ?? $followerName;
    
            $followerNameMap[$fId] = [
                'name'    => $followerName,
                'name_ar' => $followerNameAr,
            ];
    
            // Retrieve pre-computed Database stats
            $oStat = $orderStats->get($fId);
            $eStat = $expiryStats->get($fId);
            $sStat = $sessionStats->get($fId);
    
            $fTotalOrders     = $oStat->total_orders ?? 0;
            $fTotalCustomers  = $oStat->total_customers ?? 0;
            $fFreePackages    = $oStat->free_packages ?? 0;
            $fPaidPackages    = $oStat->paid_packages ?? 0;
            $fActivePackages  = $eStat->active_packages ?? 0;
            $fInactivePackages= $eStat->inactive_packages ?? 0;
            $fTotalSessions   = $sStat->total_sessions ?? 0;
    
            // Aggregate Global Counters
            $followersTotalPackages    += $fTotalOrders;
            $followersFreePackages     += $fFreePackages;
            $followersPaidPackages     += $fPaidPackages;
            $followersActivePackages   += $fActivePackages;
            $followersInactivePackages += $fInactivePackages;
            $followersTotalSessions    += $fTotalSessions;
    
            $followersDetail[] = [
                'follower_id'        => $fId,
                'follower_name'      => $followerName,
                'follower_name_ar'   => $followerNameAr,
                'total_orders'       => $fTotalOrders,
                'total_customers'    => $fTotalCustomers,
                'total_packages'     => $fTotalOrders,
                'total_sessions'     => $fTotalSessions,
                'free_packages'      => $fFreePackages,
                'paid_packages'      => $fPaidPackages,
                'active_packages'    => $fActivePackages,
                'inactive_packages'  => $fInactivePackages,
            ];
        }
    
        // Apply consistency transforms efficiently across raw sessions
        $allFollowerSessions->transform(function ($slot) use ($followerNameMap) {
            if (isset($followerNameMap[$slot->service_provider_id]) && $slot->serviceProviderProfile) {
                $slot->serviceProviderProfile->name    = $followerNameMap[$slot->service_provider_id]['name'];
                $slot->serviceProviderProfile->name_ar = $followerNameMap[$slot->service_provider_id]['name_ar'];
            }
            return $slot;
        });
    
        return response()->json([
            'status'                       => 'ok',
            'statuscode'                   => 200,
            'message'                      => 'Trainer Team Lead report fetched successfully',
            'followers_count'              => $followersCount,
            'followers_total_packages'     => $followersTotalPackages,
            'followers_total_sessions'     => $followersTotalSessions,
            'followers_free_packages'      => $followersFreePackages,
            'followers_paid_packages'      => $followersPaidPackages,
            'followers_active_packages'    => $followersActivePackages,
            'followers_inactive_packages'  => $followersInactivePackages,
            'followers_detail'             => $followersDetail,
            'followerorders'               => $allFollowerOrders,
            'followersessions'             => $allFollowerSessions,
        ], 200);
    }  
    public function viewteammember($id, Request $request)
    {
        $trainer = User::with('userprofile')->find($id);

        if (!$trainer || $trainer->type != 24) {
            return $this->sendNotOk("Invalid Team Lead ID or not a trainer.", 404);
        }

        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );

        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.cakepackage:id,title'
        ])
            ->where('service_provider_id', $trainer->id)
            ->orderBy('date', 'desc');

        if ($useDateFilter) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();

        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->whereIn('id', $uniqueOrderIds);

        if ($useDateFilter) {
            $ordersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
        }

        $orders = $ordersQuery->get();

        $totalPackages    = $orders->count();
        $activePackages   = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        $freePackages = 0;
        $paidPackages = 0;
        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        $followers = TrainerTeam::with('follower')
            ->where('leader_id', $trainer->id)
            ->get();

        $followersCount = $followers->count();
        $followersDetail = [];

        // Global counters
        $followersTotalPackages    = 0;
        $followersFreePackages     = 0;
        $followersPaidPackages     = 0;
        $followersActivePackages   = 0;
        $followersInactivePackages = 0;

        foreach ($followers as $follower) {
            // follower orders (filter by created_at)
            $followerOrdersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
                ->where('service_provider_id', $follower->follower_id);

            if ($useDateFilter) {
                $followerOrdersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
            }

            $followerOrders = $followerOrdersQuery->get();

            $followerFreePackages = 0;
            $followerPaidPackages = 0;
            foreach ($followerOrders as $fOrder) {
                foreach ($fOrder->orderitems as $item) {
                    if ($item->product_id == 384) {
                        $followerFreePackages++;
                    } else {
                        $followerPaidPackages++;
                    }
                }
            }

            $followerActivePackages   = $followerOrders->where('expiry_date', '>=', now())->count();
            $followerInactivePackages = $followerOrders->where('expiry_date', '<', now())->count();

            if (!$useDateFilter) {
                $allFollowerOrders = Order::where('service_provider_id', $follower->follower_id)->get();
                $followerActivePackages   = $allFollowerOrders->where('expiry_date', '>=', now())->count();
                $followerInactivePackages = $allFollowerOrders->where('expiry_date', '<', now())->count();
            }

            // follower slots
            $followerSlotsQuery = ServiceProviderSlot::with([
                'customer.userprofile',
                'serviceProviderProfile',
                'order.cakepackage:id,title'
            ])
                ->where('service_provider_id', $follower->follower_id)
                ->orderBy('date', 'desc');

            if ($useDateFilter) {
                $followerSlotsQuery->whereBetween('date', [$request->date, $request->end_date]);
            }

            $followerSlots = $followerSlotsQuery->get();

            // update global counters
            $followersTotalPackages    += $followerOrders->count();
            $followersFreePackages     += $followerFreePackages;
            $followersPaidPackages     += $followerPaidPackages;
            $followersActivePackages   += $followerActivePackages;
            $followersInactivePackages += $followerInactivePackages;

            $followersDetail[] = [
                'follower_id'        => $follower->follower_id,
                'total_orders'       => $followerOrders->count(),
                'total_customers'    => $followerOrders->pluck('user_id')->unique()->count(),
                'total_packages'     => $followerOrders->count(),
                'free_packages'      => $followerFreePackages,
                'paid_packages'      => $followerPaidPackages,
                'active_packages'    => $followerActivePackages,
                'inactive_packages'  => $followerInactivePackages,
            ];
        }

        $response = [
            'status'                     => 'ok',
            'statuscode'                 => 200,
            'message'                    => 'Team Member report fetched successfully',

            // // Trainer stats
            // 'trainer_id'                 => $trainer->id,
            // 'trainer_name'               => $trainer->userprofile->name ?? $trainer->name,
            // 'trainer_total_packages'     => $totalPackages,
            // 'trainer_active_packages'    => $activePackages,
            // 'trainer_inactive_packages'  => $inactivePackages,
            // 'trainer_free_packages'      => $freePackages,
            // 'trainer_paid_packages'      => $paidPackages,

            // Followers summary
            'followers_count'            => $followersCount,
            'followers_total_packages'   => $followersTotalPackages,
            'followers_free_packages'    => $followersFreePackages,
            'followers_paid_packages'    => $followersPaidPackages,
            'followers_active_packages'  => $followersActivePackages,
            'followers_inactive_packages'=> $followersInactivePackages,
            'followers_detail'           => $followersDetail,

            // Raw trainer data
            'followerorders'   => $followerOrders,
            'followersessions' => $followerSlots,
        ];

        return response()->json($response, 200);
    }
    public function coachClientDetail(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // Base query
        $query = ServiceProviderSlot::with([
            'customer.userprofile',
            'serviceProviderProfile',
            'order.orderitems.product'
        ])
            ->where('service_provider_id', $user->id)
            ->orderBy('date', 'desc');

        // Date filters
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            // Both start and end dates provided
            $query->whereBetween('date', [$request->date, $request->end_date]);
        } elseif (
            $request->filled('date') &&
            (empty($request->end_date) || strtolower($request->end_date) === 'null') &&
            strtolower($request->date) !== 'null'
        ) {
            // Only date provided → from that date onward
            $query->whereDate('date', '>=', $request->date);
        } elseif (
            $request->filled('end_date') &&
            (empty($request->date) || strtolower($request->date) === 'null') &&
            strtolower($request->end_date) !== 'null'
        ) {
            // Only end_date provided → up to that date
            $query->whereDate('date', '<=', $request->end_date);
        } else {
        }
        $slots = $query->get();


        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        $uniqueCustomerIds = $slots->pluck('user_id')->filter()->unique();
        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();

        // Load orders with user and userprofile
        $orders = \App\Order::with([
            'orderitems.product',
            'serviceProviderSlots',
            'user.userprofile'
        ])
            ->whereIn('id', $uniqueOrderIds)
            ->get();

        // Count unique orders
        $uniqueOrders = $orders->unique('id');
        $totalPackages    = $uniqueOrders->count();
        $activePackages   = $uniqueOrders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $uniqueOrders->where('expiry_date', '<', now())->count();

        $allCustomerIds = $uniqueCustomerIds->toArray();

        // Get all unique customers from orders
        $allCustomersWithOrders = \App\Order::whereIn('id', $uniqueOrderIds)
            ->pluck('user_id')
            ->unique()
            ->toArray();

        // Combine both sources and get unique customers
        $allUniqueCustomerIds = array_unique(array_merge($allCustomerIds, $allCustomersWithOrders));

        $activeCustomers = collect();
        $inactiveCustomers = collect();

        foreach ($allUniqueCustomerIds as $customerId) {
            $hasActiveOrder = \App\Order::where('user_id', $customerId)
                ->whereIn('id', $uniqueOrderIds)
                ->where('expiry_date', '>=', now())
                ->exists();

            if ($hasActiveOrder) {
                $activeCustomers->push($customerId);
            } else {
                $inactiveCustomers->push($customerId);
            }
        }

        $activeCustomers = $activeCustomers->filter()->unique();
        $inactiveCustomers = $inactiveCustomers->filter()->unique();

        // Free vs Paid Packages
        $freePackages = 0;
        $paidPackages = 0;

        foreach ($uniqueOrders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        // Session status counts
        $scheduledSessions = $slots->whereIn('status', ['scheduled', 'enroute', 'arrived'])->count();
        $completedSessions = $slots->where('status', 'completed')->count();
        $confirmedSessions = $slots->where('status', 'confirmed')->count();
        $cancelledSessions = $slots->where('status', 'cancelled')->count();
        $rejectedSessions = $slots->where('status', 'rejected')->count();

        // Calculate total sessions across all orders
        $totalAllSessions = 0;
        $totalTakenSessions = 0;
        $totalRemainingSessions = 0;

        $ordersWithSessionAndUserData = $orders->map(function ($order) use (&$totalAllSessions, &$totalRemainingSessions, $slots) {
            $totalSessions = 0;
            foreach ($order->orderitems as $item) {
                if ($item->product) {
                    if (isset($item->product->session)) {
                        $totalSessions += $item->product->session;
                    } elseif (isset($item->product->sessions)) {
                        $totalSessions += $item->product->sessions;
                    } elseif (isset($item->product->session_count)) {
                        $totalSessions += $item->product->session_count;
                    } elseif (isset($item->product->total_sessions)) {
                        $totalSessions += $item->product->total_sessions;
                    }
                }
            }

            $takenSessions = $slots->where('order_id', $order->id)
                ->whereIn('status', ['completed', 'confirmed', 'cancelled'])
                ->count();

            $remainingSessions = max($totalSessions - $takenSessions, 0);

            // Per-order breakdown for the trainer app: given = completed, scheduled = booked upcoming.
            $completedSessionsOrder = $slots->where('order_id', $order->id)->where('status', 'completed')->count();
            $scheduledSessionsOrder = $slots->where('order_id', $order->id)->whereIn('status', ['scheduled', 'enroute', 'arrived'])->count();

            $totalAllSessions += $totalSessions;
            $totalRemainingSessions += $remainingSessions;

            $order->taken_sessions = $takenSessions;
            $order->completed_sessions = $completedSessionsOrder;
            $order->scheduled_sessions = $scheduledSessionsOrder;
            $order->remaining_sessions = $remainingSessions;
            $order->total_sessions = $totalSessions;

            // keep user and userprofile only inside order_data
            $user = $order->user;
            $userprofile = $order->user && $order->user->userprofile ? $order->user->userprofile : null;

            // Remove relations to avoid nesting duplication
            unset($order->user);
            unset($order->service_provider_slots);

            return [
                'order_id'   => $order->id,
                'order_data' => array_merge(
                    $order->toArray(),
                    [
                        'user' => $user ? [
                            'id' => $user->id,
                            'mobileno' => $user->mobileno,
                            'status' => $user->status,
                        ] : null,
                        'userprofile' => $userprofile ? [
                            'name' => $userprofile->name,
                            'email' => $userprofile->email,
                            'dob' => $userprofile->dob,
                            'city' => $userprofile->city,
                            'nationality' => $userprofile->nationality,
                        ] : null,
                    ]
                ),
            ];
        })->filter(function ($item) {
            return $item['order_data']['user'] !== null;
        });


        $totalTakenSessions = $slots->whereIn('status', ['completed', 'confirmed', 'cancelled'])->count();

        $response = [
            'status'             => 'ok',
            'statuscode'         => 200,
            'message'            => 'Coach Client information fetched successfully',
            'total_customers'    => count($allUniqueCustomerIds),
            'total_orders'       => $uniqueOrderIds->count(),
            'total_packages'     => $totalPackages,
            'active_packages'    => $activePackages,
            'inactive_packages'  => $inactivePackages,
            'free_packages'      => $freePackages,
            'paid_packages'      => $paidPackages,
            'active_customers'   => $activeCustomers->count(),
            'inactive_customers' => $inactiveCustomers->count(),
            'total_sessions'     => $totalAllSessions,
            'taken_sessions'     => $totalTakenSessions,
            'remaining_sessions' => $totalRemainingSessions,
            'scheduled_sessions' => $scheduledSessions,
            'completed_sessions' => $completedSessions,
            'confirmed_sessions' => $confirmedSessions,
            'cancelled_sessions' => $cancelledSessions,
            'rejected_sessions' => $rejectedSessions,
            'orders'             => $ordersWithSessionAndUserData,
        ];

        return response()->json($response, 200);
    }

    public function adminAddSlotteacher1(Request $request) 
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'teacher_id' => 'required|integer',
            // 'date_from' => ['required', 'date', 'after_or_equal:' . Carbon::today()->format('Y-m-d')],
            // 'date_to' => ['required', 'date', 'after_or_equal:' . Carbon::today()->format('Y-m-d')],
            'working_days' => 'required|array',
            'first_shift_start_time' => ['required', 'date_format:H:i'],
            'first_shift_end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->first_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->first_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The first shift end time must be after first shift start time.');
                    }
                }
            }],
            'second_shift_start_time' => ['nullable', 'date_format:H:i'],
            'second_shift_end_time' => ['nullable', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->second_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->second_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The second shift end time must be after second shift start time.');
                    }
                }
            }],
            'slot_gap' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        // Convert shift times to array
        $shifts = [];
        if (!empty($request->first_shift_start_time) && !empty($request->first_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->first_shift_start_time,
                'end_time' => $request->first_shift_end_time
            ];
        }

        if (!empty($request->second_shift_start_time) && !empty($request->second_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->second_shift_start_time,
                'end_time' => $request->second_shift_end_time
            ];
        }

        // If no valid shifts are provided, return an error
        if (empty($shifts)) {
            return $this->sendNotOk('No shift times provided', '400');
        }

        // Default slot duration and gap
        $slotDuration = 60; // Default slot duration (can be modified)
        $slotGap = $request->slot_gap ?? 0;
        $workingDays = $request->working_days;
        $period = CarbonPeriod::create($request->date_from, $request->date_to);

        // Check if at least one working day is available in the date range
        $validDaysExist = false;
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                $validDaysExist = true;
                break;
            }
        }

        if (!$validDaysExist) {
            return $this->sendNotOk('Your Selected working days are not available in your selected dates', '400');
        }

        $slotsAdded = false;

        // Iterate through the selected date range
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                foreach ($shifts as $shift) {
                    $time = Carbon::parse($shift['start_time']);
                    $endTime = Carbon::parse($shift['end_time']);

                    while ($time->lessThan($endTime)) {
                        // Check if slot already exists
                        $slotExist = TeacherSlot::where([
                            ['teacher_id', '=', $request->teacher_id],
                            ['date', '=', $date->format('Y-m-d')],
                            ['time', '=', $time->format('H:i')]
                        ])->exists();

                        if ($slotExist) {
                            return $this->sendNotOk("Slot already exists for date " . $date->format('Y-m-d'), '400');
                        }

                        // Add new slot
                        $data = new TeacherSlot;
                        $data->teacher_id = $request->teacher_id;
                        $data->date = $date->format('Y-m-d');
                        $data->time = $time->format('H:i');
                        $data->status = "free";
                        $data->save();
                        $slotsAdded = true;

                        // Move to the next slot, considering the gap time
                        $time->addMinutes($slotDuration + $slotGap);
                    }
                }
            }
        }

        return $slotsAdded 
            ? $this->sendOk('true', 'Slots added successfully', '302') 
            : $this->sendNotOk('Slots already exists', '302');
    }

     public function adminAddSlotteacher(Request $request) 
    {
        // Define maximum boundary date (Exactly 4 months from today)
        $maxDateLimit = Carbon::today()->addMonths(4)->format('Y-m-d');

        // Validate input
        $validator = Validator::make($request->all(), [
            'teacher_id' => 'required|integer',
            'date_from' => [
                'required', 
                'date', 
                'after_or_equal:' . Carbon::today()->format('Y-m-d'),
                'before_or_equal:' . $maxDateLimit
            ],
            'date_to' => [
                'required', 
                'date', 
                'after_or_equal:date_from', // Must be equal to or after start date
                'before_or_equal:' . $maxDateLimit // Cannot exceed 4 months from today
            ],
            'working_days' => 'required|array',
            'first_shift_start_time' => ['required', 'date_format:H:i'],
            'first_shift_end_time' => ['required', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->first_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->first_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The first shift end time must be after first shift start time.');
                    }
                }
            }],
            'second_shift_start_time' => ['nullable', 'date_format:H:i'],
            'second_shift_end_time' => ['nullable', 'date_format:H:i', function ($attribute, $value, $fail) use ($request) {
                if (!empty($request->second_shift_start_time)) {
                    $start = Carbon::createFromFormat('H:i', $request->second_shift_start_time);
                    $end = Carbon::createFromFormat('H:i', $value);
                    if ($end->lessThanOrEqualTo($start)) {
                        $fail('The second shift end time must be after second shift start time.');
                    }
                }
            }],
            'slot_gap' => 'nullable|integer|min:0',
        ], [
            // Custom error messages informing the user about the 4-month restriction
            'date_from.before_or_equal' => "The starting date cannot exceed 4 months from today ($maxDateLimit).",
            'date_to.before_or_equal' => "The ending date cannot exceed 4 months from today ($maxDateLimit)."
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype->name;

        // Retrieve user permissions
        $permission = Userpermission::where('user_type', $name)->where('section', 'trainers')->first();

        if ($permission) {
            $permissionsArray = json_decode($permission->permission, true);
        } else {
            $permissionsArray = [];
        }
        
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }

        // Convert shift times to array
        $shifts = [];
        if (!empty($request->first_shift_start_time) && !empty($request->first_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->first_shift_start_time,
                'end_time' => $request->first_shift_end_time
            ];
        }

        if (!empty($request->second_shift_start_time) && !empty($request->second_shift_end_time)) {
            $shifts[] = [
                'start_time' => $request->second_shift_start_time,
                'end_time' => $request->second_shift_end_time
            ];
        }

        if (empty($shifts)) {
            return $this->sendNotOk('No shift times provided', '400');
        }

        // Default slot duration and gap
        $slotDuration = 60; 
        $slotGap = $request->slot_gap ?? 0;
        $workingDays = $request->working_days;
        $period = CarbonPeriod::create($request->date_from, $request->date_to);

        // Check if at least one working day is available in the date range
        $validDaysExist = false;
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                $validDaysExist = true;
                break;
            }
        }

        if (!$validDaysExist) {
            return $this->sendNotOk('Your Selected working days are not available in your selected dates', '400');
        }

        $slotsAdded = false;

        // Iterate through the selected date range
        foreach ($period as $date) {
            if (in_array($date->format('l'), $workingDays)) {
                foreach ($shifts as $shift) {
                    $time = Carbon::parse($shift['start_time']);
                    $endTime = Carbon::parse($shift['end_time']);

                    while ($time->lessThan($endTime)) {
                        // Check if slot already exists for this teacher
                        $slotExist = TeacherSlot::where([
                            ['teacher_id', '=', $request->teacher_id],
                            ['date', '=', $date->format('Y-m-d')],
                            ['time', '=', $time->format('H:i')]
                        ])->exists();

                        if ($slotExist) {
                            return $this->sendNotOk("Slot already exists for date " . $date->format('Y-m-d'), '400');
                        }

                        // Add new teacher slot record
                        $data = new TeacherSlot;
                        $data->teacher_id = $request->teacher_id;
                        $data->date = $date->format('Y-m-d');
                        $data->time = $time->format('H:i');
                        $data->status = "free";
                        $data->save();
                        $slotsAdded = true;

                        // Move to the next slot, considering the gap time
                        $time->addMinutes($slotDuration + $slotGap);
                    }
                }
            }
        }

        return $slotsAdded 
            ? $this->sendOk('true', 'Slots added successfully', '302') 
            : $this->sendNotOk('Slots already exists', '302');
    }

    public function adminupdateSlotteacher(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer',
            'time' => 'required'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
        $data = TeacherSlot::where('id', $request->slot_id)->first();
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

    public function adminslotsteacher(Request $request, $teacher_id) {

       
        $query  = TeacherSlot::where('teacher_id', $teacher_id)
                ->where('date', '>=', Carbon::today())
                ->where(function ($query) {
                    $query->where('date', '>', Carbon::today())
                          ->orWhere(function ($query) {
                              $query->where('date', '=', Carbon::today())
                                    ->where('time', '>', Carbon::now()->toTimeString());
                          });
                })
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

    public function adminDeleteSlotteacher($slot_id) { 
        $data = TeacherSlot::where('id',$slot_id)->first();
        
        if($data->status != 'free') {
            return  $this->sendError('Slot already boooked');
        }

         $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
        $data->delete();
        
        return $this->sendOk([], 'Session deleted Successfully', '302');
    }

    public function bulkdeleteslotsteacher(Request $request,$teacher_id)
    {
        if ($request->input('select_all')) {
            $today = Carbon::today();
            $data =  TeacherSlot::where('teacher_id',$teacher_id)->where('status','free')->whereDate('date', '>=', $today)->delete();
            return $this->sendOk([], 'ALL Slots deleted successfully', '200');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','trainers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $ids = $request->input('ids');
        $data = TeacherSlot::whereIn('id',$ids)->where('status','free')->delete();
        return $this->sendOk([], 'Selected Slots deleted successfully', '200');
    }

    public function adminteacherSlots(Request $request, $teacher_id) {
        $today = Carbon::today()->format('Y-m-d');
        $query = TeacherSlot::where('teacher_id', $teacher_id)
            ->whereIn('status', ['free', 'scheduled'])
            ->orderBy('date')
            ->orderBy('time');



        if ($request->date_from && $request->date_to) {
            $query->whereBetween('date', [
                Carbon::parse($request->date_from)->format('Y-m-d'),
                Carbon::parse($request->date_to)->format('Y-m-d')
            ]);
        }

        if ($request->type == "active") {
            $query->where('date', '>=', $today); // Active slots (today and future)
             $data = $query->get();
        } elseif ($request->type == "inactive") {
            $query->where('date', '<', $today); // Inactive slots (past only)
             $data = $query->get();
        }
        else
        {
             $data = $query->get();
        }

       

        if (!$data->isEmpty()) {
            return $this->sendOk($data, 'Slots fetched successfully', '302');
        } else {
            return $this->sendNotOk('No slots available', '302');
        }
    }


    public function getSessionsteacher(Request $request, $order_id) {
        $user = JWTAuth::parseToken()->authenticate();
        $lang = $user->userprofile->language;

       
        $alert = $request->input('alert', 'inactive'); 

        $order = Order::where('id', $order_id)->first();
        


        if (!$order) {
            $sessionmesg = $this->getTranslations('page43', 'sessionmesg', $lang);
            return $this->sendNotOk($sessionmesg, '204');
        }

        
        if ($alert === "active" && empty($order->teacher_id)) {
            $trainerNotAssignedMsg = $this->getTranslations('page43', 'trainer_not_assigned', $lang);
            return $this->sendNotOk($trainerNotAssignedMsg, '204');
        }

       $data = TeacherSlot::where('order_id', $order_id)
                ->whereNotIn('status', ['free', 'cancelled'])
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN 1 ELSE 2 END") // scheduled first
                ->orderByRaw("CASE WHEN status = 'scheduled' THEN date END DESC") // latest scheduled first
                ->orderBy('id', 'asc') // fallback ordering
                ->get();

        
        if ($alert === "inactive") {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        }

        // If no sessions exist, show session message
        if ($data->isEmpty()) {
            $sessionmesg = $this->getTranslations('page43', 'sessionmesgteacher', $lang);
            return $this->sendNotOk($sessionmesg, '204');
        }

        return $this->sendOk($data, 'Sessions fetched Successfully', '302');
    }



    public function getSessionDetailsteacher($session_id) {
        $data = TeacherSlot::with('teacherdetail.teacher', 'userAddress',  'order.orderitems.product' )
            ->where('id', $session_id)
            ->first();

        if($data) {
            if ($data->status === 'enroute' && $data->teacherdetail && $data->teacherdetail->teacher) {
                $data->teacherdetail->teacher->name .= ' (ETA : ' . $data->eta . ')';
                $data->teacherdetail->teacher->name_ar .= ' (' . $data->eta . ' : إيتا)';
            }
               
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function getSlotsteacher1($order_id, Request $request) {
        Log::info('sessions request', [$request->all(), $order_id]);

        $user = JWTAuth::parseToken()->authenticate(); 

        $order = Order::find($order_id);
        if (!$order) {
            return $this->sendNotOk('Order not found', '404');
        }

       
        $query = TeacherSlot::with(['customerslotteacher' => function($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->where('teacher_id', $order->teacher_id)
            ->where('date', '>', Carbon::today())
            ->whereIn('status', ['free', 'scheduled']);

        

        if ($request->date) {
            $query->where('date', $request->date);
            $slots = $query->orderBy('time')->take(15)->get();

            $filteredSlots = [];
            $futureTimeLimit = Carbon::now()->addHours(12);

            foreach ($slots as $slot) {
                $slotDateTime = Carbon::parse($request->date . ' ' . $slot->time);
                if ($slotDateTime->greaterThan($futureTimeLimit)) {
                    if ($slot->customerslot) {
                        $filteredSlots[] = $slot;
                    }
                }
            }

            if (!empty($filteredSlots)) {
                return $this->sendOk($filteredSlots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No Slots available', '302');
            }
        } else {
            
            $slots = $query->orderBy('date')->get();

            $slots = $slots->filter(function ($slot) {
                return $slot->customerslot !== null;
            });

            if ($slots->isNotEmpty()) {
                return $this->sendOk($slots, 'Sessions fetched Successfully', '302');
            } else {
                return $this->sendOk([], 'No Session available', '200');
            }
        }
    }
    public function getSlotsteacher($order_id, Request $request)
    {
        $user = JWTAuth::parseToken()->authenticate(); 

        $order = Order::find($order_id);
        if (!$order) {
            return $this->sendNotOk('Order not found', '404');
        }

        // Base query
        $query = TeacherSlot::with(['customerslotteacher' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }])
            ->where('teacher_id', $order->teacher_id)
            ->where('date', '>', Carbon::today())
            ->whereIn('status', ['free', 'scheduled']);

        // If specific date requested
            if ($request->date) {

                $futureTimeLimit = Carbon::now()->addHours(12);

                $slots = $query
                    ->where('date', $request->date)
                    ->orderBy('time')
                    ->take(15)
                    ->get()
                    ->filter(function ($slot) use ($request, $futureTimeLimit) {

                        $slotDateTime = Carbon::parse($request->date . ' ' . $slot->time);

                        // Only show slots after 12 hours from now
                        return $slotDateTime->greaterThan($futureTimeLimit);
                    })
                    ->values();

                if ($slots->isEmpty()) {
                    return $this->sendNotOk('No Slots available', '302');
                }

                return $this->sendOk($slots, 'Sessions fetched Successfully', '302');
            }

            else {
            
                $slots = $query->orderBy('date')->get();

                $slots = $slots->filter(function ($slot) {
                    return $slot->customerslot !== null;
                });
            }

        // No date filter → return all upcoming slots
        $slots = $query
            ->orderBy('date')
            ->orderBy('time')
            ->get();

        return $this->sendOk($slots, 'Sessions fetched Successfully', '302');
    }



    public function scheduleSessionteacher1(Request $request)
    {
        Log::info('schedule session request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'slot_id' => 'required|integer',
            'address_id' => 'required|integer'
        ]);


        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $orderId = $request->order_id;

        $user = JWTAuth::parseToken()->toUser();
        log::info("new booking system",[$user]);
        $lang = $user->userprofile->language;
        $session_status = Order::where('id', $request->order_id)->first();
        // dd($session_status);
       
        $customer = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();



        $today = Carbon::today();
        //   if ($data->order->freeze_end_date && Carbon::parse($data->order->freeze_end_date)->gte($today)) {
        //         $freezeMessage = $this->getTranslations($page_id = 'page24', $label = 'notSchFreezePeriod', $lang);
        //         return $this->sendNotOk($freezeMessage, '302');
        //   } 
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->first();
        // if($order && $order->freeze_session_status === "freeze"){
        //       $canotScheduleSessionFreezePeriodnMessage = $this->getTranslations($page_id = 'page63', $label = 'canotScheduleSessionFreezePeriod', $lang);
        //     return $this->sendNotOk($canotScheduleSessionFreezePeriodnMessage, '302');
        // }

        if ($order && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
            $canotScheduleSessionFreezePeriodnMessage = $this->getTranslations($page_id = 'page63', $label = 'canotScheduleSessionFreezePeriod', $lang);
            return $this->sendNotOk($canotScheduleSessionFreezePeriodnMessage, '302');
        }

        $data = TeacherSlot::with('teacherdetail.teacher','customer', 'order', 'order.orderitems')->findOrFail($request->slot_id);

        if ($session_status->starting_date) {
            $slotDate = Carbon::parse($data->date);
            $startingDate = Carbon::parse($session_status->starting_date);

            if ($slotDate->lt($startingDate)) {
                $cannotScheduleSession = $this->getTranslations($page_id = 'page43', $label = 'scheduleSessionStartingDate', $lang);
                return $this->sendNotOk($cannotScheduleSession, '403');
            }
        }
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->first();
        // Check if the order has been transferred

        if ($order && $order->transfer_type === 'transferred') {
            $failTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'canotScheduleTransfSes', $lang);
            return $this->sendNotOk($failTransferMessage, '302');
        }

        // $now = now(); // Current time

        // // Find the most recent session that was actually scheduled
        // $lastScheduledSession = ServiceProviderSlot::where('user_id', $user->id)
        //     ->where('status', 'scheduled') // Only check scheduled sessions
        //     ->orderBy('created_at', 'desc') // Get the most recent scheduled session
        //     ->first();

        // if ($lastScheduledSession) {
        //     $createdAt = $lastScheduledSession->created_at;
        //     $timeDiff = $createdAt->diffInHours($now);

        //     // Prevent scheduling if the last session was within 24 hours
        //     if ($timeDiff < 24) {
        //         return $this->sendNotOk('You cannot schedule another session within 24 hours of your last scheduled session.','302');
        //     }

        //     // Prevent multiple sessions on the same date
        //     if ($createdAt->toDateString() === $now->toDateString()) {
        //         return $this->sendNotOk('You can only schedule one session per day.','302');
        //     }
        // }
        $sessionDate = $data->date; // Requested session date (YYYY-MM-DD)
        $sessionTime = $data->time; // Requested session time (e.g., "12:00 PM")
        $currentDate = now()->format('Y-m-d'); // Today's date
        $currentTime = now()->format('H:i:s');

        // 1. Check if user has any scheduled session for TODAY
        $todaysSessions = TeacherSlot::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->where('date', $currentDate)
            ->orderBy('time', 'asc')
            ->get();

        // if ($todaysSessions->isNotEmpty()) {
        //     foreach ($todaysSessions as $session) {
        //         $sessionTime = Carbon::parse($session->time)->format('H:i:s'); // Convert to 24-hour format

        //         // If current time is AFTER the session's scheduled time → Block new scheduling
        //         if ($currentTime < $sessionTime) {
        //             $book_today_only_message = $this->getTranslations($page_id = 'page24', $label = 'book_today_only', $lang);
        //             return $this->sendNotOk($book_today_only_message, '302');
        //         }
        //     }
        // }

         if ($data->status !== 'free') {
            if ($data->status === 'scheduled') {
                $alreadyQueued = Bookteacher::where('teacher_slot_id', $request->slot_id)
                    ->where('user_id', $user->id)
                    ->first();
                if ($alreadyQueued) {
                    $alreadyQueueMessage = $this->getTranslations($page_id = 'page43', $label = 'alreadyQueue', $lang);
                    return $this->sendNotOk($alreadyQueueMessage, '302');
                }
                $waiting = new Bookteacher();
                $waiting->teacher_slot_id = $request->slot_id;
                $waiting->user_id = $user->id;
                $waiting->order_id = $request->order_id;
                $waiting->address_id = $request->address_id;
                $waiting->status = "Wishlist";
                $savedwaiting = $waiting->save();

                if ($savedwaiting) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                    log::info("notification start",[$sendData['customer_tokens']]);
                    if (empty($sendData['customer_tokens'])) {
                        return $this->sendOk([], 'Added to waiting list, but no customer tokens found for notification.', '302');
                    }

                    $trainer_name = $data['teacherdetail']['teacher']['name'];
                    $customer_name = $customer['userprofile']['name'];
                    $date = $data->date;
                    $time = $data->time;
                    $customer_care_email = "info@shagfapp.com";
                    $customer_care_phone = "+966 55 130 9323";

                    $message_ar = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_ar = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_ar
                    );

                    $message_en = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_en
                    );

                    if ($customer['userprofile']['language'] == 'ar') {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'ar',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    } else {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'en',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    }

                    $customerProfile = $customer['userprofile'];
                    $sendData['sms'] = $customerProfile['sms_notify'];
                    $sendData['email'] = $customerProfile['email_notify'];
                    $sendData['push'] = "active";
                    $sendData['customer'] = $customer;
                    $sendData['message'] = $message;
                    $sendData['subject'] = "Shagf - Added to Waiting List";
                    $sendData['subject_ar'] = "شغف - تمت الإضافة إلى قائمة الانتظار";
                    $sendData['message_en'] = $message_en;
                    $sendData['message_ar'] = $message_ar;
                    $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
                    log::info("subject",[$sendData['message']]);
                    log::info("subject1",[ $sendData['message_en']]);
                    log::info("subject11",[$sendData['message_ar']]);

                    if ($sendData['push'] === "active") {
                        (new CommonController())->SendNotification($sendData);
                    }

                    return $this->sendOk([], 'Slot added in queue', '200');
                } else {
                    return $this->sendNotOk('Failed to add to waiting list', '302');
                }
            } else {
                return $this->sendNotOk('Slot not available for scheduling', '302');
            }
        }

       
        $data->status = "scheduled";
        $data->order_id = $request->order_id;
        $data->address_id = $request->address_id;
        $data->user_id = $user->id;
        $saved = $data->save();
        //return $data['order']['orderitems'][0]['item_name'];
        if ($saved) {

            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['teacherdetail']['id']);
                return $this->sendOk($data, 'Session scheduled, but no customer tokens found for notification.', '302');
            }

            $slot = TeacherSlot::with('teacherdetail.teacher', 'order.orderitems')->where('id', $request->slot_id)->first();


            $trainer_name =  $slot['teacherdetail']['teacher']['name'];

            $customer_name = $customer['userprofile']['name'];
            $dob = $customer['userprofile']['dob'];
            $date = $slot->date;
            $time = $slot->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            // if($customer['userprofile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     //$message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " في " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            //     $message = "مرحبًا " . $customer_name . "شكرًا لحجزك مع المدرب/ة " . $trainer_name . " في " . $date . " الساعة " . $time  . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     // $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            //     $message = "Hello $customer_name, Thank you for booking session with $trainer_name on $date at $time.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            // }

            $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the Arabic message dynamically using the getTranslation function
            $message_ar = getTranslation(
                'scheduled_message',  // Translation key
                'ar',  // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_ar = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );

            $package_name = $slot['order']['orderitems'][0]['product']['title'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the English message dynamically using the getTranslation function
            $message_en = getTranslation(
                'scheduled_message',  // Translation key
                'en',  // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_en = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            if ($customer['userprofile']['language'] == 'ar') {
                // Set Arabic package name
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the Arabic message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            } else {
                // Set English package name
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the English message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            }
            // $sendData['sms'] = true;
            // $sendData['email'] = true;
            // $sendData['push'] = true;
            // $sendData['customer'] = $customer;
            // $sendData['message'] = $message;
            // $sendData['subject'] = "Shagf - New session scheduled";
            // (new CommonController())->SendNotification($sendData);

            $customerProfile = $customer['userprofile'];

            $sendData['sms'] = $customerProfile['sms_notify'];
            $sendData['email'] = $customerProfile['email_notify'];
            $sendData['push'] = $customerProfile['push_notify'];

            $sendData['customer'] = $customer;
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - New session scheduled";
            $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
            // dd($sendData);
            // $data['notifications'] = (new CommonController())->SendNotification($sendData);

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }

            $sendDataTrainer['mobile'] = $data['teacherdetail']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $slot['service_provider_id'])->pluck('token')->toArray();

            // if($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     $messageTrainer = "مرحبًا $trainer_name 
            //     تم حجز جلسة لك مع العميل في $date / $time لباقة $package_name.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";

            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     $messageTrainer = "Hello $trainer_name , A session is booked for you with the Client: $customer_name on $date at $time for $package_name. Please contact Customer Care for any Further Assistance.";

            // }

            if ($slot['teacherdetail']['teacher']['language'] == 'ar') {
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'ar', // Arabic language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            } else {
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch English message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'en', // English language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - New session scheduled";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);

            return $this->sendOk([], 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function scheduleSessionteacher(Request $request)
    {
        Log::info('schedule session request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'slot_id' => 'required|integer',
            'address_id' => 'required|integer'
        ]);


        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $orderId = $request->order_id;

        $user = JWTAuth::parseToken()->toUser();
        $registeredAt = \Carbon\Carbon::parse($user->created_at);
            $daysSinceRegister = $registeredAt->diffInDays(\Carbon\Carbon::now());
        log::info("new booking system",[$user]);
        $lang = $user->userprofile->language;
        $session_status = Order::where('id', $request->order_id)->first();
        // dd($session_status);
       
        $customer = User::with('userprofile', 'countrycode')->where('id', $user->id)->first();



        $today = Carbon::today();
        //   if ($data->order->freeze_end_date && Carbon::parse($data->order->freeze_end_date)->gte($today)) {
        //         $freezeMessage = $this->getTranslations($page_id = 'page24', $label = 'notSchFreezePeriod', $lang);
        //         return $this->sendNotOk($freezeMessage, '302');
        //   } 
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->where('expiry_date', '>=', Carbon::today())->first();

        if (!$order) {

            $expiryExceededMessage = $this->getTranslations(
                $page_id = 'page63',
                $label = 'expiryDateExceeded',
                $lang
            );
        
            return $this->sendNotOk($expiryExceededMessage, '302');
        }
        $productitem = ProductAddon::where('cake_id',$order->package_id)->first();
        
        
        if ($order && $order->freeze_end_date && Carbon::parse($order->freeze_end_date)->gte($today)) {
            $canotScheduleSessionFreezePeriodnMessage = $this->getTranslations($page_id = 'page63', $label = 'canotScheduleSessionFreezePeriod', $lang);
            return $this->sendNotOk($canotScheduleSessionFreezePeriodnMessage, '302');
        }

        $data = TeacherSlot::with('teacherdetail.teacher', 'order', 'order.orderitems')->findOrFail($request->slot_id);
        $requestedDate = Carbon::parse($data->date)->toDateString();

      // NEW RULE: check if user already has a session on SAME DATE (any status scheduled)
        $existingSessionOnDate = TeacherSlot::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->whereDate('date', $requestedDate)
            ->exists();

        if ($existingSessionOnDate) {
            $oneSessionDay = $this->getTranslations($page_id = 'page24', $label = 'oneSessionDay', $lang);
             return $this->sendNotOk($oneSessionDay, '302');
        }

        if ($session_status->starting_date) {
            $slotDate = Carbon::parse($data->date);
            $startingDate = Carbon::parse($session_status->starting_date);

            if ($slotDate->lt($startingDate)) {
                $cannotScheduleSession = $this->getTranslations($page_id = 'page43', $label = 'scheduleSessionStartingDate', $lang);
                return $this->sendNotOk($cannotScheduleSession, '403');
            }
        }
        $order = Order::where('id', $orderId)->where('user_id', $user->id)->first();
        // Check if the order has been transferred

        if ($order && $order->transfer_type === 'transferred') {
            $failTransferMessage = $this->getTranslations($page_id = 'page61', $label = 'canotScheduleTransfSes', $lang);
            return $this->sendNotOk($failTransferMessage, '302');
        }

        // $now = now(); // Current time

        // // Find the most recent session that was actually scheduled
        // $lastScheduledSession = ServiceProviderSlot::where('user_id', $user->id)
        //     ->where('status', 'scheduled') // Only check scheduled sessions
        //     ->orderBy('created_at', 'desc') // Get the most recent scheduled session
        //     ->first();

        // if ($lastScheduledSession) {
        //     $createdAt = $lastScheduledSession->created_at;
        //     $timeDiff = $createdAt->diffInHours($now);

        //     // Prevent scheduling if the last session was within 24 hours
        //     if ($timeDiff < 24) {
        //         return $this->sendNotOk('You cannot schedule another session within 24 hours of your last scheduled session.','302');
        //     }

        //     // Prevent multiple sessions on the same date
        //     if ($createdAt->toDateString() === $now->toDateString()) {
        //         return $this->sendNotOk('You can only schedule one session per day.','302');
        //     }
        // }
        $sessionDate = $data->date; // Requested session date (YYYY-MM-DD)
        $sessionTime = $data->time; // Requested session time (e.g., "12:00 PM")
        $currentDate = now()->format('Y-m-d'); // Today's date
        $currentTime = now()->format('H:i:s');

        // 1. Check if user has any scheduled session for TODAY
        $todaysSessions = TeacherSlot::where('user_id', $user->id)
            ->where('status', 'scheduled')
            ->where('date', $currentDate)
            ->orderBy('time', 'asc')
            ->get();

        // if ($todaysSessions->isNotEmpty()) {
        //     foreach ($todaysSessions as $session) {
        //         $sessionTime = Carbon::parse($session->time)->format('H:i:s'); // Convert to 24-hour format

        //         // If current time is AFTER the session's scheduled time → Block new scheduling
        //         if ($currentTime < $sessionTime) {
        //             $book_today_only_message = $this->getTranslations($page_id = 'page24', $label = 'book_today_only', $lang);
        //             return $this->sendNotOk($book_today_only_message, '302');
        //         }
        //     }
        // }

         if ($data->status !== 'free') {
            if ($data->status === 'scheduled') {
                $alreadyQueued = Bookteacher::where('teacher_slot_id', $request->slot_id)
                    ->where('user_id', $user->id)
                    ->first();
                if ($alreadyQueued) {
                    $alreadyQueueMessage = $this->getTranslations($page_id = 'page43', $label = 'alreadyQueue', $lang);
                    return $this->sendNotOk($alreadyQueueMessage, '302');
                }
                $waiting = new QueueBookedCustomer();
                $waiting->service_provider_slot_id = $request->slot_id;
                $waiting->user_id = $user->id;
                $waiting->order_id = $request->order_id;
                $waiting->address_id = $request->address_id;
                $waiting->status = "Wishlist";
                $savedwaiting = $waiting->save();

                if ($savedwaiting) {
                    $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();
                    log::info("notification start",[$sendData['customer_tokens']]);
                    if (empty($sendData['customer_tokens'])) {
                        return $this->sendOk([], 'Added to waiting list, but no customer tokens found for notification.', '302');
                    }

                    $trainer_name = $data['teacherdetail']['teacher']['name'];
                    $customer_name = $customer['userprofile']['name'];
                    $date = $data->date;
                    $time = $data->time;
                    $customer_care_email = "info@shagfapp.com";
                    $customer_care_phone = "+966 55 130 9323";

                    $message_ar = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_ar = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_ar
                    );

                    $message_en = getTranslation(
                        'reserved_for_booking',  // Translation key
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name' => $trainer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                            'customer_care_phone' => $customer_care_phone
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{trainer_name}",
                            "{date}",
                            "{time}",
                            "{customer_care_email}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $trainer_name,
                            $date,
                            $time,
                            $customer_care_email,
                            $customer_care_phone,
                        ],
                        $message_en
                    );

                    if ($customer['userprofile']['language'] == 'ar') {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'ar',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    } else {
                        $message = getTranslation(
                            'reserved_for_booking',
                            'en',
                            [
                                'customer_name' => $customer_name,
                                'trainer_name' => $trainer_name,
                                'date' => $date,
                                'time' => $time,
                                'customer_care_email' => $customer_care_email,
                                'customer_care_phone' => $customer_care_phone
                            ]
                        );
                    }

                    $customerProfile = $customer['userprofile'];
                    $sendData['sms'] = $customerProfile['sms_notify'];
                    $sendData['email'] = $customerProfile['email_notify'];
                    $sendData['push'] = "active";
                    $sendData['customer'] = $customer;
                    $sendData['message'] = $message;
                    $sendData['subject'] = "Shagf - Added to Waiting List";
                    $sendData['subject_ar'] = "شغف - تمت الإضافة إلى قائمة الانتظار";
                    $sendData['message_en'] = $message_en;
                    $sendData['message_ar'] = $message_ar;
                    $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
                    log::info("subject",[$sendData['message']]);
                    log::info("subject1",[ $sendData['message_en']]);
                    log::info("subject11",[$sendData['message_ar']]);

                    if ($sendData['push'] === "active") {
                        (new CommonController())->SendNotification($sendData);
                    }

                    return $this->sendOk([], 'Slot added in queue', '200');
                } else {
                    return $this->sendNotOk('Failed to add to waiting list', '302');
                }
            } else {
                return $this->sendNotOk('Slot not available for scheduling', '302');
            }
        }

        $data->status = "scheduled";
        $data->order_id = $request->order_id;
        $data->address_id = $request->address_id;
        $data->user_id = $user->id;

        if ($productitem && $productitem->cake_id == 384) {

            

            if ($daysSinceRegister <= 15) {
                
                $finalAmount = $productitem->price;
            } elseif ($daysSinceRegister <= 20) {
                
                $finalAmount = $productitem->price * 0.5;
            } else {
                
                $finalAmount = 0;
            }

            Log::info('Wallet calculation', [
                'days' => $daysSinceRegister,
                'price' => $productitem->price,
                'finalAmount' => $finalAmount
            ]);

            if ($finalAmount > 0) {
                

                DB::beginTransaction();

                try {

                    $wallet = Wallet::firstOrCreate(
                        ['user_id' => $user->id],
                        ['balance' => 0]
                    );

                    // Lock row properly
                    $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

                    $wallet->balance = $wallet->balance + $finalAmount;
                    $wallet->description = "Wallet Amount Added From Free Trial Package";
                    $wallet->type = "Credit";
                    

                    if (!$wallet->save()) {
                        throw new \Exception('Wallet not saved');
                    }

                    Transaction::create([
                        'user_id'        => $user->id,
                        'amount'         => $finalAmount,
                        'type'           => 'Credit',
                        'title'          => 'Free Trial',
                        'title_ar'       => 'تجربة مجانية',
                        'description'    => 'Wallet amount added based on registration days rule',
                        'description_ar' => 'تمت إضافة مبلغ المحفظة بناءً على قاعدة أيام التسجيل',
                        'status'         => 'Success',
                        'reference_id'   => 'TRX-' . time() . '-' . $user->id,
                    ]);

                    DB::commit();

                    Log::info('Wallet credited successfully', [
                        'user_id' => $user->id,
                        'amount' => $finalAmount
                    ]);

                } catch (\Exception $e) {
                    dd($e);
                    DB::rollBack();

                    Log::error('Wallet error', [
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        $saved = $data->save();
        //return $data['order']['orderitems'][0]['item_name'];
        if ($saved) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session scheduled, but no customer tokens found for notification.', '302');
            }

            $slot = TeacherSlot::with('teacherdetail.teacher', 'order.orderitems')->where('id', $request->slot_id)->first();


            $trainer_name =  $slot['teacherdetail']['teacher']['name'];

            $customer_name = $customer['userprofile']['name'];
            $dob = $customer['userprofile']['dob'];
            $date = $slot->date;
            $time = $slot->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";

            // if($customer['userprofile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     //$message = "مرحبًا " . $customer_name . "، شكرًا لحجزك جلسة " . $package_name . " مع " . $trainer_name . " في " . $date . " في " . $time . ". لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            //     $message = "مرحبًا " . $customer_name . "شكرًا لحجزك مع المدرب/ة " . $trainer_name . " في " . $date . " الساعة " . $time  . "\n\nنود التنوية بعدم امكانية إلغاء الجلسة قبل أقل من 24 ساعة من موعدها";
            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     // $message = "Hello $customer_name, Thank you for booking $package_name session with $trainer_name on $date at $time.  For any assistance, please contact $customer_care_email.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            //     $message = "Hello $customer_name, Thank you for booking session with $trainer_name on $date at $time.\n\nKindly note: Sessions cannot be canceled within 24 hours of the scheduled time.";
            // }

            $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the Arabic message dynamically using the getTranslation function
            $message_ar = getTranslation(
                'scheduled_message',  // Translation key
                'ar',  // Arabic language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_ar = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_ar
            );

            $package_name = $slot['order']['orderitems'][0]['product']['title'];
            $expiry_date = $slot['order']['expiry_date'];
            $purchase_date = $slot['order']['date_of_purchase'];
            // Fetch the English message dynamically using the getTranslation function
            $message_en = getTranslation(
                'scheduled_message',  // Translation key
                'en',  // English language
                [
                    'customer_name' => $customer_name,
                    'trainer_name'  => $trainer_name,
                    'date'          => $date,
                    'time'          => $time,
                    'package_name'  => $package_name,
                    'dob' => $dob,
                    'expiry_date' => $expiry_date,
                    'date_of_purchase' => $purchase_date,
                    'customer_care_phone' => $customer_care_phone,
                ]
            );

            $message_en = str_replace(
                [
                    "{customer_name}",
                    "{customer_dob}",  // Placeholder for customer_dob
                    "{package_name}",
                    "{trainer_name}",
                    "{session_schedule_date}",
                    "{session_schedule_time}",
                    "{session_delivery_date}",
                    "{session_delivery_time}",
                    "{customer_care_email}",
                    "{package_expiry_date}",
                    "{package_start_date}",
                    "{customer_care_phone}",
                ],
                [
                    $customer_name,
                    $dob,
                    $package_name,
                    $trainer_name,
                    $date,
                    $time,
                    $date,
                    $time,
                    $customer_care_email,
                    $expiry_date,
                    $purchase_date,
                    $customer_care_phone,
                ],
                $message_en
            );
            if ($customer['userprofile']['language'] == 'ar') {
                // Set Arabic package name
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the Arabic message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            } else {
                // Set English package name
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];
                // Fetch the English message dynamically using the getTranslation function
                $message = getTranslation(
                    'scheduled_message',  // Translation key
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $message = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $message
                );
            }
            // $sendData['sms'] = true;
            // $sendData['email'] = true;
            // $sendData['push'] = true;
            // $sendData['customer'] = $customer;
            // $sendData['message'] = $message;
            // $sendData['subject'] = "Shagf - New session scheduled";
            // (new CommonController())->SendNotification($sendData);

            $customerProfile = $data['customer']['userprofile'];

            $sendData['sms'] = $customerProfile['sms_notify'];
            $sendData['email'] = $customerProfile['email_notify'];
            $sendData['push'] = $customerProfile['push_notify'];

            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = ($customer['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - New session scheduled";
            $sendData['subject_ar'] = "شغف - تم جدولة جلسة جديدة";
            // dd($sendData);
            // $data['notifications'] = (new CommonController())->SendNotification($sendData);

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }

            $sendDataTrainer['mobile'] = $data['teacherdetail']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $slot['service_provider_id'])->pluck('token')->toArray();

            // if($slot['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
            //     $messageTrainer = "مرحبًا $trainer_name 
            //     تم حجز جلسة لك مع العميل في $date / $time لباقة $package_name.

            //     يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            //     ";

            // } else {
            //     $package_name = $slot['order']['orderitems'][0]['product']['title'];
            //     $messageTrainer = "Hello $trainer_name , A session is booked for you with the Client: $customer_name on $date at $time for $package_name. Please contact Customer Care for any Further Assistance.";

            // }

            if ($slot['teacherdetail']['teacher']['language'] == 'ar') {
                $package_name = $slot['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'ar', // Arabic language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            } else {
                $package_name = $slot['order']['orderitems'][0]['product']['title'];
                $expiry_date = $slot['order']['expiry_date'];
                $purchase_date = $slot['order']['date_of_purchase'];

                // Fetch English message dynamically
                $messageTrainer = getTranslation(
                    'trainer_messages', // Translation key
                    'en', // English language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'dob' => $dob,
                        'expiry_date' => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $messageTrainer = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $messageTrainer
                );
            }

            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - New session scheduled";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);

            return $this->sendOk([], 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function rescheduleSessionteacher(Request $request) {
        Log::info('reschedule request', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'teacher_id' => 'required|integer',
            'date' => 'required|date|after:' . Carbon::now(),
            'time' => 'required'
        ]);

        $user = JWTAuth::parseToken()->authenticate();

        $lang = $user->userprofile->language;

        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $logged_in_user_id = auth()->id();
        $data_old = TeacherSlot::with('teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->session_id)->first();
        if ($data_old->order->starting_date) {
            $slotDate = Carbon::parse($request->date);
            $startingDate = Carbon::parse($data_old->order->starting_date);

            if ($slotDate->lt($startingDate)) {
                $cannotScheduleSession = $this->getTranslations($page_id = 'page43', $label = 'rescheduleSessionStartingDate', $lang);
                return $this->sendNotOk('You cannot reschedule a session before the allowed starting date', '403');
            }
        }
        $today = Carbon::today();
        if ($data_old->order->freeze_end_date && Carbon::parse($data_old->order->freeze_end_date)->gte($today)) {
            $freezeMessage = $this->getTranslations($page_id = 'page24', $label = 'notReSchFreezePeriod', $lang);
            return $this->sendNotOk($freezeMessage, '302');
        }


        // Check if the session status is "complete" or "confirm"
        if (in_array($data_old->status, ['completed', 'confirmed','enroute','arrived','cancelled','rejected'])) {
            return $this->sendError('This session cannot be rescheduled.');
        }

        // Check if package has expired
        if ($data_old->order && $data_old->order->expiry_date) {
         $currentTime = Carbon::now();
         $expiryDate = Carbon::parse($data_old->order->expiry_date);
    
          if ($currentTime > $expiryDate) {
              $expirePackageReschedule = $this->getTranslations($page_id = 'page43', $label = 'expirePkgReschedule', $lang);
            return  $this->sendNotOk($expirePackageReschedule, '204');
         }
        }
        
        $data_new = TeacherSlot::where('id', $request->time)->first();
        Log::info('reschedule data old', [$data_old]);
        Log::info('reschedule data new', [$data_new]);

        // Check if the session has already been rescheduled
        if ($data_old->reschedule_count >= 1) {
          $reschedule = $this->getTranslations($page_id = 'page43', $label = 'onceReschedule', $lang);
          return  $this->sendNotOk($reschedule, '204');
        }

        

        // Calculate the combined reschedule count
        // $total_reschedule_count = $data_olds->reschedule_count + $data_new->reschedule_count;

        // // Check if the combined count exceeds the limit
        // if ($total_reschedule_count >= 5) {
        //     return $this->sendError('Rescheduling limit reached. You can reschedule up to only 5 times.');
        // }

        // $reschedule_count_logged_in_user = ServiceProviderSlot::where('user_id', $logged_in_user_id)
        //          ->sum('resche

        // $total_reschedule_count = $reschedule_count_logged_in_user;

        // if ($total_reschedule_count >= 5) {
        //     return $this->sendError('Rescheduling limit reached. You can reschedule up to only 5 times.');
        // }


        $current_trainer_id = $data_old->teacher_id;
        $old_date = $data_old->date;
        $old_time = $data_old->time;

        $currentTime = Carbon::now();
        $sessionTime = Carbon::parse($old_date . ' ' . $old_time);

        // Check if the session has already expired
        if ($currentTime > $sessionTime) {
            return $this->sendError('The session has already expired and cannot be rescheduled.');
        }

        $timeDifference = $currentTime->diffInHours($sessionTime);


        // Check if reschedule is within 12 hours
        if ($timeDifference < 12) {

            $reschedule = $this->getTranslations($page_id = 'page43', $label = 'reschedule', $lang);
            return  $this->sendNotOk($reschedule, '204');
            // return $this->sendError('Reschedule not allowed within 12 hours of the session.');
        }



        //$data->service_provider_id = $request->trainer_id;
        $data_new->status = $data_old->status;
        $data_new->order_id = $data_old->order_id;
        $data_new->address_id = $data_old->address_id;
        $data_new->user_id = $data_old->user_id;
        $data_new->reschedule_count = $data_old->reschedule_count + 1;
        $data_new->reschedule_app = "App";
        
        if($data_new->save()) {
            //Log::info('reschedule data saved', [$data]);
            $data_old->status = 'free';
            $data_old->order_id = null;
            $data_old->address_id = null;
            $data_old->user_id = $data_old->user_id;

            // $data_old->user_id = $data_old->user_id ;
            // $data_new->old = $data_old->reschedule_count + 1;
            $data_old->save();

            // Check if there are any waiting list entries for this slot
            //            $waitingListEntries = QueueBookedCustomer::where('service_provider_slot_id', $data_old->id)->get();
            $waitingListEntries = Bookteacher::where('teacher_slot_id', $request->session_id)
                ->orderBy('created_at', 'asc')
                ->get();

            if ($waitingListEntries->isNotEmpty()) {
                foreach ($waitingListEntries as $waitingEntry) {
                    $waitingCustomer = User::with('userprofile', 'countrycode')
                        ->where('id', $waitingEntry->user_id)
                        ->first();

                    if ($waitingCustomer) {
                        // Prepare notification data for waiting customer
                        $sendDataWaiting['customer_tokens'] = Device_token::where('user_id', $waitingCustomer->id)
                            ->pluck('token')->toArray();

                        $trainer_name = $data_old->teacherdetail->teacher->name;
                        $customer_name = $waitingCustomer->userprofile->name;
                        $date = $data_old->date;
                        $time = $data_old->time;
                        $customer_care_email = "info@shagfapp.com";
                        $customer_care_phone = "+966 55 130 9323";

                        if ($waitingCustomer->userprofile->language == 'ar') {
                            $message = getTranslation(
                                'slot_available',
                                'ar',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        } else {
                            $message = getTranslation(
                                'slot_available',
                                'en',
                                [
                                    'customer_name' => $customer_name,
                                    'trainer_name' => $trainer_name,
                                    'date' => $date,
                                    'time' => $time,
                                    'customer_care_email' => $customer_care_email,
                                    'customer_care_phone' => $customer_care_phone
                                ]
                            );
                        }

                        $customerProfile = $waitingCustomer->userprofile;
                        $sendDataWaiting['sms'] = $customerProfile['sms_notify'];
                        $sendDataWaiting['email'] = $customerProfile['email_notify'];
                        $sendDataWaiting['push'] = "active";
                        $sendDataWaiting['customer'] = $waitingCustomer;
                        $sendDataWaiting['message'] = $message;
                        $sendDataWaiting['subject'] = "Shagf - Slot Available";
                        $sendDataWaiting['subject_ar'] = "شغف - فتحة متاحة";

                        // Send notification
                        if ($sendDataWaiting['sms'] || $sendDataWaiting['email'] || $sendDataWaiting['push'] === "active") {
                            (new CommonController())->SendNotification($sendDataWaiting);
                        }

                        // Remove from waiting list after notification
                        $waitingEntry->delete();

                        // Break after notifying the first customer
                        break;
                    }
                }
            }

            $order = $data_old->order; // Get the associated order

            if ($order) {
                // Update the service_provider_id in the Order table to reflect the new trainer
                $order->teacher_id = $request->teacher_id;
                $order->save(); // Save the order with the updated trainer ID
            }


            $data = TeacherSlot::with('teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->time)->first();
           
           

            Log::info('reschedule data new updated', [$data]);

            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')

            $sendData['customer_tokens'] = Device_token::where('user_id', $user->id)->pluck('token')->toArray();


            if (empty($sendData['customer_tokens'])) {
                // If customer tokens are not found, log the message and skip sending notification
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Session rescheduled, but no customer tokens found for notification.', '302');
            }

            $customer_name = $data->customer->userprofile->name ?? null;
            $dob = $data->customer->userprofile->dob ?? null;
            $trainer_name = $data->teacherdetail->teacher->name ?? null;
            $date = $data->date;
            $time = $data->time;
            $old_date_time = $old_date . '/' . $old_time;
            $new_date_time = $date . '/' . $time;

            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";


            //  if($current_trainer_id == $request->trainer_id) {
            //      $sendData['subject'] = "Shagf - Resheduled";
            //      if($data['customer']['userprofile']['language'] == 'ar') {
            //          $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            //          $message = "أهلاً " . $customer_name . "\n" .
            // "تمت اعادة جدولة جلستك للباقة " . $package_name . " المحددة مع المدرب " . $trainer_name . " في " . $old_date_time . " إلى " . $new_date_time . "\n\n" .
            // "لأي مساعدة يرجى التواصل معنا على " . $customer_care_email;


            //      } else {
            //           $package_name = $data['order']['orderitems'][0]['product']['title'];
            //          $message = "Hello $customer_name, We have rescheduled your session for $package_name booked with $trainer_name on $old_date/$old_time to $date/$time. For any further assistance, please contact us at $customer_care_email";

            //      }
            //  } else {
            //      $sendData['subject'] = "Shagf - Trainer and schedule updated";
            //      if($data['customer']['userprofile']['language'] == 'ar') {
            //          $package_name = $new_date_time;
            //          $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;

            //      } else {
            //          $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your session $date at $time. For any further assistance, please contact us at $customer_care_email";

            //      }

            //  }

            if ($current_trainer_id == $request->teacher_id) {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Rescheduled";
                $sendData['subject_ar'] = "شغف - تم إعادة جدولته";
                $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                $expiry_date = $data['order']['expiry_date'] ?? '';
                $purchase_date = $data['order']['date_of_purchase'] ?? '';

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'rescheduled_session',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name ?? '',
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );


                $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                $expiry_date = $data['order']['expiry_date'] ?? '';
                $purchase_date = $data['order']['date_of_purchase'] ?? '';

                // Fetch the English message dynamically
                $message_en = getTranslation(
                    'rescheduled_session',  // Translation key for English message
                    'en',  // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message_en = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_en
                );


                //  $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                // $expiry_date = $data['order']['expiry_date'];
                // $purchase_date = $data['order']['date_of_purchase'];

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'rescheduled_session',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'old_date_time' => $old_date_time,
                        'new_date_time' => $new_date_time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );
                // Check if customer language is Arabic or English
                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Set Arabic package name
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];

                    // Fetch the Arabic message dynamically
                    $message = getTranslation(
                        'rescheduled_session',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                } else {

                    $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                    $expiry_date = $data['order']['expiry_date'] ?? '';
                    $purchase_date = $data['order']['date_of_purchase'] ?? '';

                    // Fetch the English message dynamically
                    $message_en = getTranslation(
                        'rescheduled_session',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message_en
                    );
                    // Set English package name
                    $package_name = $data['order']['orderitems'][0]['product']['title'] ?? '';
                    $expiry_date = $data['order']['expiry_date'] ?? '';
                    $purchase_date = $data['order']['date_of_purchase'] ?? '';

                    // Fetch the English message dynamically
                    $message = getTranslation(
                        'rescheduled_session',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                }
            } else {
                // Set subject for the email
                $sendData['subject'] = "Shagf - Trainer and schedule updated";
                $sendData['subject_ar'] = "شغف - تم تحديث المدرب والجدول";

                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch the Arabic message dynamically
                $message_ar = getTranslation(
                    'trainer_assigned',  // Translation key for Arabic message
                    'ar',  // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message_ar = str_replace(
                    [
                        "{customer_name}",
                        "{customer_dob}",  // Placeholder for customer_dob
                        "{package_name}",
                        "{trainer_name}",
                        "{old_date_time}",
                        "{session_schedule_date}",
                        "{session_delivery_date}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $customer_name,
                        $dob,
                        $package_name,
                        $trainer_name,
                        $old_date_time,
                        $new_date_time,
                        $new_date_time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone
                    ],
                    $message_ar
                );

                // Check if customer language is Arabic or English
                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Set Arabic package name (new date-time)
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];

                    // Fetch the Arabic message dynamically
                    $message = getTranslation(
                        'trainer_assigned',  // Translation key for Arabic message
                        'ar',  // Arabic language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                } else {

                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    // Fetch the English message dynamically
                    $message_en = getTranslation(
                        'trainer_assigned',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message_en = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message_en
                    );

                    $package_name = $data['order']['orderitems'][0]['product']['title'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    // Fetch the English message dynamically
                    $message = getTranslation(
                        'trainer_assigned',  // Translation key for English message
                        'en',  // English language
                        [
                            'customer_name' => $customer_name,
                            'trainer_name'  => $trainer_name,
                            'package_name'  => $package_name,
                            'customer_care_email' => $customer_care_email,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $message = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $message
                    );
                }
            }

            if(isset($message) || isset($message_en) || isset($message_ar)) {
                $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify'];
                $sendData['email'] = $customerProfile['email_notify'];
                $sendData['push'] = $customerProfile['push_notify'];
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                $sendData['message'] = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
                $sendData['customer'] = $data['customer'];
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }

                // $sendData['customer'] = $data['customer'];
                // $sendData['message'] = $message;
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                // if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                //     $data['notifications'] = (new CommonController())->SendNotification($sendData);
                // }

                $sendDataTrainer['mobile'] = $data->teacherdetail->mobileno ?? null;;
                $sendDataTrainer['sms'] = true;
                $sendDataTrainer['email'] = false;
                $sendDataTrainer['push'] = true;
                $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['teacher_id'])->pluck('token')->toArray();

                // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                //     $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                //     $messageTrainer = "مرحبًا $trainer_name
                // تم إعادة جدولة الجلسة المحجوزة مع $customer_name في $old_date/$old_time لباقة $package_name إلى $date/$time.

                // يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
                // ";

                // } else {
                //     $package_name = $data['order']['orderitems'][0]['product']['title'];
                //     $messageTrainer = "Hello $trainer_name, A session booked with $customer_name on $old_date/$old_time for $package_name has been Rescheduled to $date/$time. Please contact Customer Care for futher assistance. ";

                // }

              if (($data->teacherdetail->teacher->language ?? null) == 'ar'){
                    $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                    $expiry_date = $data['order']['expiry_date'];
                    $purchase_date = $data['order']['date_of_purchase'];
                    $messageTrainer = getTranslation(
                        'trainer_rescheduled_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $messageTrainer
                    );
                } else {
                    // $package_name = $data['order']['orderitems'][0]['product']['title'];
                    // $expiry_date = $data['order']['expiry_date'];
                    // $purchase_date = $data['order']['date_of_purchase'];
                    $messageTrainer = getTranslation(
                        'trainer_rescheduled_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'old_date_time' => $old_date_time,
                            'new_date_time' => $new_date_time,
                            'package_name' => $package_name,
                            'dob'=>$dob,
                            'expiry_date'=>$expiry_date,
                            'date_of_purchase'=> $purchase_date,
                            'customer_care_phone'=> $customer_care_phone,
                        ]
                    );
                    $messageTrainer = str_replace(
                        [
                            "{customer_name}",
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}",
                            "{trainer_name}",
                            "{old_date_time}",
                            "{session_schedule_date}",
                            "{session_delivery_date}",
                            "{customer_care_email}",
                            "{package_expiry_date}",
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name,
                            $dob,
                            $package_name,
                            $trainer_name,
                            $old_date_time,
                            $new_date_time,
                            $new_date_time,
                            $customer_care_email,
                            $expiry_date,
                            $purchase_date,
                            $customer_care_phone
                        ],
                        $messageTrainer
                    );
                }

                $sendDataTrainer['message'] = $messageTrainer;
                $sendDataTrainer['subject'] = "Shagf - Session rescheduled";
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            }

            // send notification end
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }

    }

    public function cancelSessionteacher1(Request $request) {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);
 
        if($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language ?? 'en';

        $data = TeacherSlot::with('Teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->slot_id)->first();
        $old_date = $data->date;
        $old_time = $data->time;
        $trainer_id = $data->teacher_id;
        if($data->status == "confirmed" || $data->status == "completed" || $data->status == "enroute" || $data->status == "rejected" || $data->status == "cancelled")
            return $this->sendNotOk('You cant cancel this session!', '302');
        // Convert $data->date to a Carbon instance
        $dateFromDB = Carbon::parse($data->date . ' ' . $data->time);
        
        // Subtract 24 hours from the date from the database
        $twentyFourHoursAgo = $dateFromDB->subHours(24);
        
        // Check if the given date is before or equal to 24 hours ago
        if (Carbon::now() >= $twentyFourHoursAgo) {
            $berror1 = $this->getTranslations($page_id = 'page24', $label = 'berror1', $lang);
            return $this->sendNotOk($berror1, '302');
        }

        $data->status = "cancelled";
        if($data->save()) {
            $new = new TeacherSlot;
            $new->teacher = $trainer_id;
            $new->date = $old_date;
            $new->time = $old_time;
            $new->status = "free";
            $new->save();
        }
        


        

        if($data) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();


            
            $customer_name = $data['customer']['userprofile']['name'];
            $dob = $data['customer']['userprofile']['dob'];
            $trainer_name = $data['serviceProvider']['serviceProviderProfile']['name'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "info@shagfapp.com";
            $customer_care_phone = "+966 55 130 9323";
            
            // if($data['customer']['userprofile']['language'] == 'ar') {
            //     $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            //     $message = "مرحبًا " . $customer_name . "، تم إلغاء جلسة التدريب الخاصة بك مع " . $trainer_name . " المحجوزة في " . $date . " و " . $time . ". للحصول على مزيد من المعلومات يرجى الاتصال بنا على " . $customer_care_email . ".";
                
            // } else {
            //     $package_name = $data['order']['orderitems'][0]['product']['title'];
            //     $message = "Hello $customer_name, Your training session with $trainer_name booked on $date at $time has been cancelled. For information please contact $customer_care_email";
                
            // }
              $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $message_ar = getTranslation(
                    'cancel_session_message', // Translation key
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message_ar = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message_ar
                    );


                    // for eng

                      $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $message_en = getTranslation(
                    'cancel_session_message', // Translation key
                    'en', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message_en = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message_en
                    );



            if ($data['customer']['userprofile']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch Arabic message dynamically
                $message = getTranslation(
                    'cancel_session_message', // Translation key
                    'ar', // Arabic language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message
                    );


            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                 $expiry_date = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Fetch English message dynamically
                $message = getTranslation(
                    'cancel_session_message', // Translation key
                    'en', // English language
                    [
                        'customer_name' => $customer_name,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message
                    );
            }
            
        
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $data['customer'];
            $sendData['message_en'] = $message_en;
            $sendData['message_ar'] = $message_ar;
            $sendData['message'] = ($data['customer']['userprofile']['language'] == 'ar') ? $message_ar : $message_en;
            $sendData['subject'] = "Shagf - Session cancelled";
            $sendData['subject_ar'] = "شغف - تم إلغاء الجلسة";
            $data['notifications'] = (new CommonController())->SendNotification($sendData);
            
            $sendDataTrainer['mobile'] = $data['serviceProvider']['mobileno'];
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
            
            // if($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
            //     $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
            //     $messageTrainer = "مرحبًا $trainer_name
            // تم إلغاء الجلسة المحجوزة مع {اسم العميل} في $date / $time لباقة $package_name.

            // يرجى الاتصال بخدمة العملاء للحصول على أي مساعدة إضافية.
            // ";
                
            // } else {
            //     $package_name = $data['order']['orderitems'][0]['product']['title'];
            //     $messageTrainer = "Hello $trainer_name, A session booked with $customer_name on $date at $time for $package_name has been cancelled. Please contact Customer Care for futher assistance.";
                
            // }

            if ($data['serviceProvider']['serviceProviderProfile']['language'] == 'ar') {
                $package_name = $data['order']['orderitems'][0]['product']['title_ar'];
                $messageTrainer = getTranslation(
                    'trainer_session_cancelled', // Translation key
                    'ar', // Arabic language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );
                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message
                    );
            } else {
                $package_name = $data['order']['orderitems'][0]['product']['title'];
                $messageTrainer = getTranslation(
                    'trainer_session_cancelled', // Translation key
                    'en', // English language
                    [
                        'trainer_name'  => $trainer_name,
                        'customer_name' => $customer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'=>$dob,
                        'expiry_date'=>$expiry_date,
                        'date_of_purchase'=> $purchase_date,
                        'customer_care_phone'=> $customer_care_phone,
                    ]
                );

                $message = str_replace(
                        [
                            "{customer_name}", 
                            "{customer_dob}",  // Placeholder for customer_dob
                            "{package_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                            "{package_expiry_date}", 
                            "{package_start_date}",
                            "{customer_care_phone}",
                        ],
                        [
                            $customer_name, 
                            $dob, 
                            $package_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $expiry_date, 
                            $purchase_date,
                            $customer_care_phone,
                        ],
                        $message
                    );
            }
            
            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - Session cancelled";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
            // send notification end
            

            $wishlistUsers = Bookteacher::with('user.userprofile')
                            ->where('teacher_slot_id', $request->slot_id)
                            ->get();

            foreach ($wishlistUsers as $wishlist) {
                $wishlistUser = $wishlist->user;
                if (!$wishlistUser) {
                    continue;
                }

                $wishlistUserName = $wishlistUser->userprofile->name ?? '';
                $wishlistLang     = $wishlistUser->userprofile->language ?? 'en';
                $wishlistDob      = $wishlistUser->userprofile->dob ?? '';

                $package_name = ($wishlistLang == 'ar')
                    ? $data['order']['orderitems'][0]['product']['title_ar']
                    : $data['order']['orderitems'][0]['product']['title'];

                $expiry_date   = $data['order']['expiry_date'];
                $purchase_date = $data['order']['date_of_purchase'];

                // Dynamic translation for wishlist user
                $wishlistMessage = getTranslation(
                    'wishlist_session_cancelled',   // create a new translation key for wishlist users
                    $wishlistLang,
                    [
                        'customer_name' => $customer_name,
                        'wishlist_user' => $wishlistUserName,
                        'trainer_name'  => $trainer_name,
                        'date'          => $date,
                        'time'          => $time,
                        'package_name'  => $package_name,
                        'customer_care_email' => $customer_care_email,
                        'dob'           => $wishlistDob,
                        'expiry_date'   => $expiry_date,
                        'date_of_purchase' => $purchase_date,
                        'customer_care_phone' => $customer_care_phone,
                    ]
                );

                $wishlistMessage = str_replace(
                    [
                        "{wishlist_user}",
                        "{customer_name}",
                        "{customer_dob}",
                        "{package_name}",
                        "{trainer_name}",
                        "{session_schedule_date}",
                        "{session_schedule_time}",
                        "{session_delivery_date}",
                        "{session_delivery_time}",
                        "{customer_care_email}",
                        "{package_expiry_date}",
                        "{package_start_date}",
                        "{customer_care_phone}",
                    ],
                    [
                        $wishlistUserName,
                        $customer_name,
                        $wishlistDob,
                        $package_name,
                        $trainer_name,
                        $date,
                        $time,
                        $date,
                        $time,
                        $customer_care_email,
                        $expiry_date,
                        $purchase_date,
                        $customer_care_phone,
                    ],
                    $wishlistMessage
                );



                $sendDataWishlist['sms'] = true;
                $sendDataWishlist['email'] = true;
                $sendDataWishlist['push'] = true;
                $sendDataWishlist['customer'] = $wishlistUser;
                $sendDataWishlist['customer_tokens'] = Device_token::where('user_id', $wishlistUser->id)->pluck('token')->toArray();
                $sendDataWishlist['message'] = $wishlistMessage;
                $sendDataWishlist['subject'] = ($wishlistLang == 'ar')
                    ? "شغف - تم إلغاء الجلسة"
                    : "Shagf - Session cancelled notify for wishlist user";
                    
                (new CommonController())->SendNotification($sendDataWishlist);

                return $this->sendOk($data, 'Sessions fetched Successfully', '302');
            }



        } else {
            return $this->sendNotOk('No Session available', '302');
        }
    }

    public function cancelSessionteacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'slot_id' => 'required|integer'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language ?? 'en';

       $data = TeacherSlot::with('Teacher', 'customer.userprofile', 'customer.countrycode', 'order', 'order.orderitems')->where('id', $request->slot_id)->first();

        if (!$data) {
            return $this->sendNotOk('Session not found', '302');
        }

        $old_date = $data->date;
        $old_time = $data->time;
        $trainer_id = $data->teacher_id;

        if (in_array($data->status, ["confirmed","completed","enroute","rejected","cancelled"])) {
            return $this->sendNotOk('You cant cancel this session!', '302');
        }

        $dateFromDB = Carbon::parse($data->date . ' ' . $data->time);
        $twentyFourHoursAgo = $dateFromDB->copy()->subHours(24);

        if (Carbon::now() >= $twentyFourHoursAgo) {
            $berror1 = $this->getTranslations('page24','berror1',$lang);
            return $this->sendNotOk($berror1,'302');
        }

        $data->status = "cancelled";

        if ($data->save()) {

            $new = new TeacherSlot();
            $new->teacher_id = $trainer_id;
            $new->date = $old_date;
            $new->time = $old_time;
            $new->status = "free";
            $new->save();
        }

        /* -----------------------------
           SAFE PRODUCT FETCH
        ------------------------------*/

        $orderItem = optional($data->order)->orderitems->first();
        $product = optional($orderItem)->product;

        $package_name_ar = $product->title_ar ?? '';
        $package_name_en = $product->title ?? '';

        $expiry_date = $data->order->expiry_date ?? '';
        $purchase_date = $data->order->date_of_purchase ?? '';

        /* -----------------------------
           COMMON VARIABLES
        ------------------------------*/

        $customer_name = $data->customer->userprofile->name ?? '';
        $dob = $data->customer->userprofile->dob ?? '';
        $trainer_name = $data->teacherdetail->teacher->name ?? '';

        $date = $data->date;
        $time = $data->time;

        $customer_care_email = "info@shagfapp.com";
        $customer_care_phone = "+966 55 130 9323";

        /* -----------------------------
           CUSTOMER MESSAGE
        ------------------------------*/

        $message_ar = getTranslation('cancel_session_message','ar',[
            'customer_name'=>$customer_name,
            'trainer_name'=>$trainer_name,
            'date'=>$date,
            'time'=>$time,
            'customer_care_email'=>$customer_care_email,
            'dob'=>$dob,
            'expiry_date'=>$expiry_date,
            'date_of_purchase'=>$purchase_date,
            'customer_care_phone'=>$customer_care_phone
        ]);

        $message_en = getTranslation('cancel_session_message','en',[
            'customer_name'=>$customer_name,
            'trainer_name'=>$trainer_name,
            'date'=>$date,
            'time'=>$time,
            'customer_care_email'=>$customer_care_email,
            'dob'=>$dob,
            'expiry_date'=>$expiry_date,
            'date_of_purchase'=>$purchase_date,
            'customer_care_phone'=>$customer_care_phone
        ]);

        $message_ar = str_replace(
            ["{customer_name}","{customer_dob}","{package_name}","{trainer_name}",
            "{session_schedule_date}","{session_schedule_time}",
            "{session_delivery_date}","{session_delivery_time}",
            "{customer_care_email}","{package_expiry_date}",
            "{package_start_date}","{customer_care_phone}"],
            [$customer_name,$dob,$package_name_ar,$trainer_name,
            $date,$time,$date,$time,$customer_care_email,
            $expiry_date,$purchase_date,$customer_care_phone],
            $message_ar
        );

        $message_en = str_replace(
            ["{customer_name}","{customer_dob}","{package_name}","{trainer_name}",
            "{session_schedule_date}","{session_schedule_time}",
            "{session_delivery_date}","{session_delivery_time}",
            "{customer_care_email}","{package_expiry_date}",
            "{package_start_date}","{customer_care_phone}"],
            [$customer_name,$dob,$package_name_en,$trainer_name,
            $date,$time,$date,$time,$customer_care_email,
            $expiry_date,$purchase_date,$customer_care_phone],
            $message_en
        );

        
        /* -----------------------------
           SEND CUSTOMER NOTIFICATION
        ------------------------------*/

        $sendData['customer_tokens'] = Device_token::where('user_id',$data->customer->id)->pluck('token')->toArray();
        $sendData['sms'] = "active";
        $sendData['email'] = "active";
        $sendData['push'] = "active";
        $sendData['customer'] = $data->customer;
        $sendData['message_en'] = $message_en;
        $sendData['message_ar'] = $message_ar;
        $sendData['message'] = ($data->customer->userprofile->language == 'ar') ? $message_ar : $message_en;
        $sendData['subject'] = "Shagf - Session cancelled";
        $sendData['subject_ar'] = "شغف - تم إلغاء الجلسة";

        (new CommonController())->SendNotification($sendData);

        /* -----------------------------
           TRAINER NOTIFICATION
        ------------------------------*/

        $trainerLang = $data->teacherdetail->teacher->language ?? 'en';

        $package_name = ($trainerLang == 'ar') ? $package_name_ar : $package_name_en;

        $messageTrainer = getTranslation(
            'trainer_session_cancelled',
            $trainerLang,
            [
                'trainer_name'=>$trainer_name,
                'customer_name'=>$customer_name,
                'date'=>$date,
                'time'=>$time,
                'package_name'=>$package_name,
                'customer_care_email'=>$customer_care_email
            ]
        );

        $sendDataTrainer['mobile'] = $data->teacherdetail->mobileno;
        $sendDataTrainer['sms'] = true;
        $sendDataTrainer['push'] = true;
        $sendDataTrainer['email'] = false;
        $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id',$trainer_id)->pluck('token')->toArray();
        $sendDataTrainer['message'] = $messageTrainer;
        $sendDataTrainer['subject'] = "Shagf - Session cancelled";

        (new CommonController())->SendTrainerNotification($sendDataTrainer);

        /* -----------------------------
           WISHLIST USERS
        ------------------------------*/


        $wishlistUsers = Bookteacher::with('user.userprofile')
                            ->where('teacher_slot_id', $request->slot_id)
                            ->get();

        foreach ($wishlistUsers as $wishlist) {

            $wishlistUser = $wishlist->user;

            if (!$wishlistUser) {
                continue;
            }

            $wishlistUserName = $wishlistUser->userprofile->name ?? '';
            $wishlistLang = $wishlistUser->userprofile->language ?? 'en';

            $package_name = ($wishlistLang == 'ar') ? $package_name_ar : $package_name_en;

            $wishlistMessage = getTranslation(
                'wishlist_session_cancelled',
                $wishlistLang,
                [
                    'wishlist_user'=>$wishlistUserName,
                    'customer_name'=>$customer_name,
                    'trainer_name'=>$trainer_name,
                    'date'=>$date,
                    'time'=>$time,
                    'package_name'=>$package_name
                ]
            );

            $sendDataWishlist['sms'] = "active";
            $sendDataWishlist['email'] = "active";
            $sendDataWishlist['push'] = "active";
            $sendDataWishlist['customer'] = $wishlistUser;
            $sendDataWishlist['customer_tokens'] = Device_token::where('user_id',$wishlistUser->id)->pluck('token')->toArray();
            $sendDataWishlist['message'] = $wishlistMessage;
            $sendDataWishlist['subject'] = ($wishlistLang == 'ar')
                ? "شغف - تم إلغاء الجلسة"
                : "Shagf - Session cancelled notify";

            (new CommonController())->SendNotification($sendDataWishlist);
        }

        return $this->sendOk($data,'Session cancelled successfully','302');
    }
    public function spNextSessionteacher() {
        // Log::info('next session trainers');
        $user = JWTAuth::parseToken()->toUser();
        
        $data = TeacherSlot::with('order.user.userprofile','userAddress',  'order.orderitems', 'order.orderitems.product', 'order.parq', 'order.user.userGoals.goal')
            ->where('teacher_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'completed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today())
            ->orderBy('date')
            ->orderBy('time')
            ->first();

        if($data) {
            $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();
            $data['limit'] = $contact_trainer_restriction->attribute_value;


            if (isset($data->order) && isset($data->order->user) && isset($data->order->user->userprofile)) {

        

            if (empty($data->order->name)) {
                $data->order->name = $data->order->user->userprofile->name;
            }
            if (empty($data->order->mobile)) {
                $data->order->mobile = $data->order->user->mobileno;
            }
        }


            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }

    public function getSpSlotsByStatusteacher(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // Validate status param
        $request->validate([
            'status' => 'required|in:scheduled,completed,confirmed,arrived,cancelled,enroute'
        ]);

        $query = TeacherSlot::with([
            'customer' => function ($q) {
                $q->with('userprofile');
            },
            'Teacher'
        ])
            ->where('teacher_id', $user->id)
            ->where('status', $request->status)
            ->orderBy('date', 'desc');

        //Date filter only if valid values are provided
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                // if both are today, show from start of month till now
                $query->whereBetween('date', [
                    Carbon::now()->startOfMonth()->toDateString(),
                    Carbon::now()->toDateString()
                ]);
            } else {
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No {$request->status} sessions found", 204);
        }

        return $this->sendOk($slots, ucfirst($request->status) . ' sessions fetched successfully', 200);
    }

    public function getSpSlotsByStatusDetailteacher(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
    
        // ✅ Validation
        $request->validate([
            'status' => 'required',
            'status.*' => 'in:scheduled,completed,confirmed,arrived,cancelled,enroute,rejected,all',
            'per_page' => 'sometimes|integer|min:1|max:100'
        ]);
    
        // Base query
        $query = TeacherSlot::with([
            'customer.userprofile',
            'teacherdetail.teacher',
            'order.cakepackage:id,title'
        ])->where('teacher_id', $user->id);
    
        // ✅ Normalize status input
        $statuses = $request->status;
    
        // convert to array if string
        if (!is_array($statuses)) {
            $statuses = [$statuses];
        }
    
        // handle "all"
        if (in_array('all', $statuses)) {
            $statuses = [
                'scheduled',
                'enroute',
                'arrived',
                'completed',
                'cancelled',
                'rejected',
                'confirmed'
            ];
        }
    
        // apply filter
        $query->whereIn('status', $statuses);
    
        // date filter
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }
    
        // pagination
        $perPage = $request->input('per_page', 10);
        $slots = $query->orderBy('date', 'desc')->paginate($perPage);
    
        // empty response
        if ($slots->isEmpty()) {
            return $this->sendNotOk("No data found", 204);
        }
    
        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Sessions fetched successfully',
            'total_customers' => $slots->pluck('user_id')->unique()->count(),
            'total_orders' => $slots->pluck('order_id')->unique()->count(),
            'data' => $slots->items(),
            'pagination' => [
                'current_page' => $slots->currentPage(),
                'last_page' => $slots->lastPage(),
                'per_page' => $slots->perPage(),
                'total' => $slots->total(),
            ]
        ], 200);
    }

    public function getSpSlotsBymembershipDetailteacher(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        $query = TeacherSlot::with([
            'customer.userprofile',
            'Teacher',
            'order.cakepackage:id,title'
        ])
            ->where('teacher_id', $user->id)
            ->orderBy('date', 'desc');

        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();

        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        $uniqueCustomerIds = $slots->pluck('user_id')->unique();
        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();

        $orders = \App\Order::with(['cakepackage:id,title'])
            ->whereIn('id', $uniqueOrderIds)
            ->get();

        $totalPackages = $orders->count();
        $activePackages = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        $freePackages = 0;
        $paidPackages = 0;

        $freePackagesList = [];
        $paidPackagesList = [];

        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {

                $packageData = [
                    'order_id'     => $order->id,
                    'user_id'      => $order->user_id,
                    'package_id'   => $item->product_id,
                    'package_name' => optional($order->cakepackage)->title,
                    'expiry_date'  => $order->expiry_date,
                ];

                if ($item->product_id == 384) {
                    $freePackages++;
                    $freePackagesList[] = $packageData;
                } else {
                    $paidPackages++;
                    $paidPackagesList[] = $packageData;
                }
            }
        }

        $activeCustomers = $orders->where('expiry_date', '>=', now())->pluck('user_id')->unique();
        $inactiveCustomers = $orders->where('expiry_date', '<', now())->pluck('user_id')->unique();

        $customersWithNoSessions = \App\Order::whereNotIn('user_id', $uniqueCustomerIds)
            ->whereNotNull('package_id')
            ->pluck('user_id')
            ->unique();

        $inactiveCustomers = $inactiveCustomers->merge($customersWithNoSessions)->unique();

        $activeCustomerDetails = User::with('userprofile')
            ->whereIn('id', $activeCustomers)
            ->get();

        $inactiveCustomerDetails = User::with('userprofile')
            ->whereIn('id', $inactiveCustomers)
            ->get();

        $scheduledSessions = $slots->where('status', 'scheduled')->values();
        $scheduledSessionsCount = $scheduledSessions->count();

        $response = [
            'status'             => 'ok',
            'statuscode'         => 200,
            'message'            => 'Membership sessions fetched successfully',
            'total_customers'    => $uniqueCustomerIds->count(),
            'total_orders'       => $uniqueOrderIds->count(),
            'total_packages'     => $totalPackages,
            'active_packages'    => $activePackages,
            'inactive_packages'  => $inactivePackages,
            'free_packages'      => $freePackages,
            'paid_packages'      => $paidPackages,
            'free_packages_detail' => $freePackagesList,
            'paid_packages_detail' => $paidPackagesList,
            'active_customers'   => $activeCustomers->count(),
            'inactive_customers' => $inactiveCustomers->count(),
            'active_customers_detail'   => $activeCustomerDetails,
            'inactive_customers_detail' => $inactiveCustomerDetails,
            'scheduled_sessions'        => $scheduledSessionsCount,
            'scheduled_sessions_detail' => $scheduledSessions,
            'orders' => $orders,
            'data'   => $slots,
        ];

        return response()->json($response, 200);
    }
    public function coachClientDetailteacher(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // Base query
        $query = TeacherSlot::with([
            'customer.userprofile',
            'Teacher',
            'order.orderitems.product'
        ])
            ->where('teacher_id', $user->id)
            ->orderBy('date', 'desc');

        // Date filters
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            // Both start and end dates provided
            $query->whereBetween('date', [$request->date, $request->end_date]);
        } elseif (
            $request->filled('date') &&
            (empty($request->end_date) || strtolower($request->end_date) === 'null') &&
            strtolower($request->date) !== 'null'
        ) {
            // Only date provided → from that date onward
            $query->whereDate('date', '>=', $request->date);
        } elseif (
            $request->filled('end_date') &&
            (empty($request->date) || strtolower($request->date) === 'null') &&
            strtolower($request->end_date) !== 'null'
        ) {
            // Only end_date provided → up to that date
            $query->whereDate('date', '<=', $request->end_date);
        } else {
        }
        $slots = $query->get();


        if ($slots->isEmpty()) {
            return $this->sendNotOk("No membership sessions found", 204);
        }

        $uniqueCustomerIds = $slots->pluck('user_id')->filter()->unique();
        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();

        // Load orders with user and userprofile
        $orders = Order::with([
            'orderitems.product',
            'teacherSlots',
            'user.userprofile'
        ])
            ->whereIn('id', $uniqueOrderIds)
            ->get();

        // Count unique orders
        $uniqueOrders = $orders->unique('id');
        $totalPackages    = $uniqueOrders->count();
        $activePackages   = $uniqueOrders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $uniqueOrders->where('expiry_date', '<', now())->count();

        $allCustomerIds = $uniqueCustomerIds->toArray();

        // Get all unique customers from orders
        $allCustomersWithOrders = \App\Order::whereIn('id', $uniqueOrderIds)
            ->pluck('user_id')
            ->unique()
            ->toArray();

        // Combine both sources and get unique customers
        $allUniqueCustomerIds = array_unique(array_merge($allCustomerIds, $allCustomersWithOrders));

        $activeCustomers = collect();
        $inactiveCustomers = collect();

        foreach ($allUniqueCustomerIds as $customerId) {
            $hasActiveOrder = \App\Order::where('user_id', $customerId)
                ->whereIn('id', $uniqueOrderIds)
                ->where('expiry_date', '>=', now())
                ->exists();

            if ($hasActiveOrder) {
                $activeCustomers->push($customerId);
            } else {
                $inactiveCustomers->push($customerId);
            }
        }

        $activeCustomers = $activeCustomers->filter()->unique();
        $inactiveCustomers = $inactiveCustomers->filter()->unique();

        // Free vs Paid Packages
        $freePackages = 0;
        $paidPackages = 0;

        foreach ($uniqueOrders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        // Session status counts
        $scheduledSessions = $slots->whereIn('status', ['scheduled', 'enroute', 'arrived'])->count();
        $completedSessions = $slots->where('status', 'completed')->count();
        $confirmedSessions = $slots->where('status', 'confirmed')->count();
        $cancelledSessions = $slots->where('status', 'cancelled')->count();
        $rejectedSessions = $slots->where('status', 'rejected')->count();

        // Calculate total sessions across all orders
        $totalAllSessions = 0;
        $totalTakenSessions = 0;
        $totalRemainingSessions = 0;

        $ordersWithSessionAndUserData = $orders->map(function ($order) use (&$totalAllSessions, &$totalRemainingSessions, $slots) {
            $totalSessions = 0;
            foreach ($order->orderitems as $item) {
                if ($item->product) {
                    if (isset($item->product->session)) {
                        $totalSessions += $item->product->session;
                    } elseif (isset($item->product->sessions)) {
                        $totalSessions += $item->product->sessions;
                    } elseif (isset($item->product->session_count)) {
                        $totalSessions += $item->product->session_count;
                    } elseif (isset($item->product->total_sessions)) {
                        $totalSessions += $item->product->total_sessions;
                    }
                }
            }

            $takenSessions = $slots->where('order_id', $order->id)
                ->whereIn('status', ['completed', 'confirmed', 'cancelled'])
                ->count();

            $remainingSessions = max($totalSessions - $takenSessions, 0);

            // Per-order breakdown for the trainer app: given = completed, scheduled = booked upcoming.
            $completedSessionsOrder = $slots->where('order_id', $order->id)->where('status', 'completed')->count();
            $scheduledSessionsOrder = $slots->where('order_id', $order->id)->whereIn('status', ['scheduled', 'enroute', 'arrived'])->count();

            $totalAllSessions += $totalSessions;
            $totalRemainingSessions += $remainingSessions;

            $order->taken_sessions = $takenSessions;
            $order->completed_sessions = $completedSessionsOrder;
            $order->scheduled_sessions = $scheduledSessionsOrder;
            $order->remaining_sessions = $remainingSessions;
            $order->total_sessions = $totalSessions;

            // keep user and userprofile only inside order_data
            $user = $order->user;
            $userprofile = $order->user && $order->user->userprofile ? $order->user->userprofile : null;

            // Remove relations to avoid nesting duplication
            unset($order->user);
            unset($order->service_provider_slots);

            return [
                'order_id'   => $order->id,
                'order_data' => array_merge(
                    $order->toArray(),
                    [
                        'user' => $user ? [
                            'id' => $user->id,
                            'mobileno' => $user->mobileno,
                            'status' => $user->status,
                        ] : null,
                        'userprofile' => $userprofile ? [
                            'name' => $userprofile->name,
                            'email' => $userprofile->email,
                            'dob' => $userprofile->dob,
                            'city' => $userprofile->city,
                            'nationality' => $userprofile->nationality,
                        ] : null,
                    ]
                ),
            ];
        })->filter(function ($item) {
            return $item['order_data']['user'] !== null;
        });


        $totalTakenSessions = $slots->whereIn('status', ['completed', 'confirmed', 'cancelled'])->count();

        $response = [
            'status'             => 'ok',
            'statuscode'         => 200,
            'message'            => 'Coach Client information fetched successfully',
            'total_customers'    => count($allUniqueCustomerIds),
            'total_orders'       => $uniqueOrderIds->count(),
            'total_packages'     => $totalPackages,
            'active_packages'    => $activePackages,
            'inactive_packages'  => $inactivePackages,
            'free_packages'      => $freePackages,
            'paid_packages'      => $paidPackages,
            'active_customers'   => $activeCustomers->count(),
            'inactive_customers' => $inactiveCustomers->count(),
            'total_sessions'     => $totalAllSessions,
            'taken_sessions'     => $totalTakenSessions,
            'remaining_sessions' => $totalRemainingSessions,
            'scheduled_sessions' => $scheduledSessions,
            'completed_sessions' => $completedSessions,
            'confirmed_sessions' => $confirmedSessions,
            'cancelled_sessions' => $cancelledSessions,
            'rejected_sessions' => $rejectedSessions,
            'orders'             => $ordersWithSessionAndUserData,
        ];

        return response()->json($response, 200);
    }

    public function spteammemberteacher()
    {
        $user = JWTAuth::parseToken()->toUser();

        if ($user->type != 24) {
            return $this->sendNotOk("Access denied. Only trainers can access this report.", 403);
        }

        $teammember = TeacherTeam::with('follower.Teacher')->where('leader_id',$user->id)->get();

       return $this->sendOk($teammember, 'Team Member fetched successfully', '200');
    }

    public function singlereportviewteacher($followerId, Request $request)
    {
        $follower = User::with('userprofile')->find($followerId);

        if (!$follower) {
            return response()->json([
                'status' => 'error',
                'statuscode' => 404,
                'message' => 'Follower not found'
            ], 404);
        }

        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );

        // fetch slots
        $slotQuery = TeacherSlot::with([
            'customer.userprofile',
            'Teacher',
            'order.cakepackage:id,title'
        ])
            ->where('teacher_id', $followerId)
            ->orderBy('date', 'desc'); // latest sessions first

        if ($useDateFilter) {
            $slotQuery->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $slotQuery->get();

        // fetch orders (sorted by expiry_date latest first)
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->where('teacher_id', $followerId)
            ->orderBy('expiry_date', 'desc'); // 👈 key change

        if ($useDateFilter) {
            $ordersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
        }

        $orders = $ordersQuery->get();

        // package stats
        $freePackages = 0;
        $paidPackages = 0;
        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        $activePackages   = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        // session stats
        $totalSessions     = $slots->count();
        $sessionsScheduled = $slots->where('status', 'scheduled')->count();
        $sessionsCompleted = $slots->where('status', 'completed')->count();
        $sessionsConfirmed = $slots->where('status', 'confirmed')->count();

        $response = [
            'status'            => 'ok',
            'statuscode'        => 200,
            'message'           => 'Trainer report fetched successfully',

            // follower info
            'follower_id'       => $follower->id,

            // package stats
            'total_packages'    => $orders->count(),
            'free_packages'     => $freePackages,
            'paid_packages'     => $paidPackages,
            'active_packages'   => $activePackages,
            'inactive_packages' => $inactivePackages,
            'total_customers'   => $orders->pluck('user_id')->unique()->count(),

            // session stats
            'total_session'     => $sessionsScheduled + $sessionsCompleted + $sessionsConfirmed,
            'scheduled_session' => $sessionsScheduled,
            'completed_session' => $sessionsCompleted,
            'confirmed_session' => $sessionsConfirmed,

            // raw data
            'orders'            => $orders, 
        ];

        return response()->json($response, 200);
    }


    public function teamleadreportteacher(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        if ($user->type != 24) {
            return $this->sendNotOk("Access denied. Only trainers can access this report.", 403);
        }

        $trainer = User::with('userprofile')->find($user->id);

        $useDateFilter = (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        );

        $query = TeacherSlot::with([
            'customer.userprofile',
            'Teacher',
            'order.cakepackage:id,title'
        ])
            ->where('teacher_id', $user->id)
            ->orderBy('date', 'desc');

        if ($useDateFilter) {
            $query->whereBetween('date', [$request->date, $request->end_date]);
        }

        $slots = $query->get();


        $uniqueOrderIds = $slots->pluck('order_id')->filter()->unique();
        $ordersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
            ->whereIn('id', $uniqueOrderIds);

        if ($useDateFilter) {
            $ordersQuery->whereBetween('created_at', [$request->date, $request->end_date]);
        }

        $orders = $ordersQuery->get();

        $totalPackages    = $orders->count();
        $activePackages   = $orders->where('expiry_date', '>=', now())->count();
        $inactivePackages = $orders->where('expiry_date', '<', now())->count();

        $freePackages = 0;
        $paidPackages = 0;
        foreach ($orders as $order) {
            foreach ($order->orderitems as $item) {
                if ($item->product_id == 384) {
                    $freePackages++;
                } else {
                    $paidPackages++;
                }
            }
        }

        
        $followers = TeacherTeam::with('follower')
            ->where('leader_id', $user->id)
            ->get();

        $followersCount = $followers->count();
        $followersDetail = [];

        // Global counters for all followers
        $followersTotalPackages    = 0;
        $followersFreePackages     = 0;
        $followersPaidPackages     = 0;
        $followersActivePackages   = 0;
        $followersInactivePackages = 0;

        foreach ($followers as $follower) {
            
            $followerOrdersQuery = Order::with(['cakepackage:id,title', 'orderitems'])
                ->where('teacher_id', $follower->follower_id);

            if ($useDateFilter) {
                $followerOrdersQuery->whereBetween('expiry_date', [$request->date, $request->end_date]);
            }

            $followerOrders = $followerOrdersQuery->get();

            $followerFreePackages = 0;
            $followerPaidPackages = 0;
            foreach ($followerOrders as $fOrder) {
                foreach ($fOrder->orderitems as $item) {
                    if ($item->product_id == 384) {
                        $followerFreePackages++;
                    } else {
                        $followerPaidPackages++;
                    }
                }
            }

            $followerActivePackages   = $followerOrders->where('expiry_date', '>=', now())->count();
            $followerInactivePackages = $followerOrders->where('expiry_date', '<', now())->count();

            if (!$useDateFilter) {
                $allFollowerOrders = Order::where('teacher_id', $follower->follower_id)->get();
                $followerActivePackages   = $allFollowerOrders->where('expiry_date', '>=', now())->count();
                $followerInactivePackages = $allFollowerOrders->where('expiry_date', '<', now())->count();
            }

            // follower slots
            $followerSlotsQuery = TeacherSlot::with([
                'customer.userprofile',
                'Teacher',
                'order.cakepackage:id,title'
            ])
                ->where('service_provider_id', $follower->follower_id)
                ->orderBy('date', 'desc');

            if ($useDateFilter) {
                $followerSlotsQuery->whereBetween('date', [$request->date, $request->end_date]);
            }

            $followerSlots = $followerSlotsQuery->get();

            // update global counters
            $followersTotalPackages    += $followerOrders->count();
            $followersFreePackages     += $followerFreePackages;
            $followersPaidPackages     += $followerPaidPackages;
            $followersActivePackages   += $followerActivePackages;
            $followersInactivePackages += $followerInactivePackages;

            $followersDetail[] = [
                'follower_id'        => $follower->follower_id,
                'total_orders'       => $followerOrders->count(),
                'total_customers'    => $followerOrders->pluck('user_id')->unique()->count(),
                'total_packages'     => $followerOrders->count(),
                'free_packages'      => $followerFreePackages,
                'paid_packages'      => $followerPaidPackages,
                'active_packages'    => $followerActivePackages,
                'inactive_packages'  => $followerInactivePackages,
            ];
        }

        $response = [
            'status'                     => 'ok',
            'statuscode'                 => 200,
            'message'                    => 'Trainer Team Lead report fetched successfully',

            // // Trainer stats
            // 'trainer_total_packages'     => $totalPackages,
            // 'trainer_active_packages'    => $activePackages,
            // 'trainer_inactive_packages'  => $inactivePackages,
            // 'trainer_free_packages'      => $freePackages,
            // 'trainer_paid_packages'      => $paidPackages,

            // Followers summary
            'followers_count'            => $followersCount,
            'followers_total_packages'   => $followersTotalPackages,
            'followers_free_packages'    => $followersFreePackages,
            'followers_paid_packages'    => $followersPaidPackages,
            'followers_active_packages'  => $followersActivePackages,
            'followers_inactive_packages'=> $followersInactivePackages,
            'followers_detail'           => $followersDetail,

            // Raw trainer data
            'followerorders'   => $followerOrders,
            'followersessions' => $followerSlots,
        ];

        return response()->json($response, 200);

    }

    public function spSessionsteacher(Request $request) {
        Log::info('sessions trainers', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();
       
        $query = TeacherSlot::with('order.user.userprofile','userAddress',  'order.orderitems', 'order.orderitems.product', 'order.parq', 'order.user.userGoals.goal')
            ->where('teacher_id', $user->id)
            ->where('status', '<>', 'free')
            ->where('status', '<>', 'cancelled')
            ->where('status', '<>', 'confirmed')
            ->where('status', '<>', 'completed')
            ->where('status', '<>', 'rejected')
            ->where('date', '>=', Carbon::today());

            
        if($request->date && $request->end_date) {
            // Given date string
            // $dateString = $request->date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString, $matches);
            
            // // Extract the timezone offset
            // $timezoneOffset = isset($matches[1]) ? $matches[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset, $dateString);
            
            // // Format the Carbon instance as required
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $dateString2 = $request->end_date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString2, $matches2);
            
            // // Extract the timezone offset
            // $timezoneOffset2 = isset($matches2[1]) ? $matches2[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate2 = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset2, $dateString2);
            
            // // Format the Carbon instance as required
            // $formattedDate2 = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date2', [$formattedDate2]);
            
            // $inputDate = Carbon::parse($formattedDate);
            // if ($inputDate->isToday()) {
            //     Log::info('today ' . Carbon::now()->format('Y-m-d'));
            //     $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            // } else {
            //     Log::info('not today ' . $inputDate->isToday());
            //     $query->whereBetween('date', [$dateString, $dateString2]);
            // }
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);
            if($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('today ' . Carbon::now()->format('Y-m-d'));
                $query->where('date', '>=', Carbon::now()->format('Y-m-d'));
            } else {
                Log::info('not today ' . $inputDate1->isToday() . ' to ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
            
        }
        $contact_trainer_restriction = Settings::where('attribute_name','contact_trainer_restriction')->first();
        $data = $query->take(15)->orderBy('date')->orderBy('time')->get()->map(function ($item) use($contact_trainer_restriction) {
            $item['limit'] = $contact_trainer_restriction->attribute_value;

            if (isset($item->order) && isset($item->order->user) && isset($item->order->user->userprofile)) {
                if (empty($item->order->name)) {
                    $item->order->name = $item->order->user->userprofile->name;
                }
                if (empty($item->order->mobile)) {
                    $item->order->mobile = $item->order->user->mobileno;
                }
            }
            return $item;
        });

        
        if($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }
    
    public function spGetSlotsteacher(Request $request) {
        Log::info('trainer slots request', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = TeacherSlot::where('teacher_id', $user->id);
        
        if($request->date && $request->end_date) {
            // Given date string
            // $dateString = $request->date;
            
            // // Regular expression pattern to match the timezone offset
            // $pattern = '/GMT\s(\d{4})$/';
            
            // // Perform the regular expression match
            // preg_match($pattern, $dateString, $matches);
            
            // // Extract the timezone offset
            // $timezoneOffset = isset($matches[1]) ? $matches[1] : '0300';
            
            // // Parse the date string into a Carbon instance
            // $carbonDate = Carbon::createFromFormat('D M d Y H:i:s e ' . $timezoneOffset, $dateString);
            
            // // Format the Carbon instance as required
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $formattedDate = $carbonDate->format('Y-m-d');
            // Log::info('trainer session date', [$formattedDate]);
            
            // $inputDate = Carbon::parse($formattedDate);
            
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);
            if($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('today ' . Carbon::now()->format('Y-m-d'));
                $query->whereBetween('date', [Carbon::now()->toDateString(), Carbon::now()->addDays(30)->toDateString()]);
            } else {
                Log::info('not today ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
            
            $data = $query
              ->orderBy('date')
              ->orderBy('time')
              ->get();

            if($data) {
                return $this->sendOk($data, 'slots fetched Successfully', '302');
            } else {
                return $this->sendNotOk('No slots available', '302');
            }
            
        }
    }

    public function spUpdateSessionStatus(Request $request)
    {
        Log::info('update status', [$request->all()]);

        // ================= VALIDATION =================
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:enroute,arrived,completed',
        ]);

        $validator->sometimes('latlong', 'required', function ($input) {
            return $input->status == 'enroute';
        });

        $lang = $request->language ?? 'en';

        if ($validator->fails()) {
            $error1 = $this->getTranslations('page32', 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Status & Location required', '302');
        }

        // ================= FETCH DATA =================
        $data = ServiceProviderSlot::with(
            'order',
            'serviceProvider.serviceProviderProfile',
            'customer.userprofile',
            'customer.countrycode'
        )->where('id', $request->session_id)->first();

        if (!$data) {
            return $this->sendNotOk('Session not found', '404');
        }

        $customer = $data->customer;
        $profile = $customer->userprofile;
        $trainer = $data->serviceProvider;
        $trainerProfile = $trainer->serviceProviderProfile;

        // ================= ETA CALCULATION =================
        if (
            $request->latlong &&
            !empty($data->order->latlng) &&
            strpos($data->order->latlng, ',') !== false
        ) {
            [$toLat, $toLng] = array_pad(explode(',', $data->order->latlng), 2, null);

            if ($toLat && $toLng) {
                $travelTime = $this->distanceMatrixService->getTravelTime(
                    $request->latlong['coords']['latitude'],
                    $request->latlong['coords']['longitude'],
                    $toLat,
                    $toLng
                );

                if ($travelTime) {
                    $data->eta = $travelTime;
                }
            }
        }

        // ================= STATUS CHECK =================
        if ($data->status == $request->status) {
            $error4 = $this->getTranslations('page32', 'error4', $lang);
            return $this->sendNotOk($error4 ?? 'Same status not allowed', '302');
        }

        // ================= TIME TRACKING =================
        $now = Carbon::now();

        if ($request->status === 'enroute') {
            $data->enroute_at = $now;
        }

        if ($request->status === 'arrived') {
            $data->arrived_at = $now;
        }

        if ($request->status === 'completed') {
            $data->completed_at = $now;

            if ($data->enroute_at && $data->arrived_at) {
                $data->travel_duration_minutes =
                    Carbon::parse($data->arrived_at)
                        ->diffInMinutes(Carbon::parse($data->enroute_at));
            }

            if ($data->arrived_at && $data->completed_at) {
                $data->session_duration_minutes =
                    Carbon::parse($data->completed_at)
                        ->diffInMinutes(Carbon::parse($data->arrived_at));
            }

            $data->completed_on = $now;
        }

        $data->status = $request->status;
        $data->save();

        // ================= MESSAGE PREP =================
        $customer_name = $profile->name;
        $trainer_name = $trainerProfile->name;
        $trainer_phone = $trainer->mobileno;

        $date = $data->date;
        $time = $data->time;

        $customer_care_email = "info@shagfapp.com";
        $language = $profile->language ?? 'en';
        $trainerLanguage = $trainerProfile->language ?? 'en'; // Fetch trainer's preferred language

        $replaceFrom = [
            "{customer_name}",
            "{trainer_name}",
            "{trainer_phone}",
            "{date}",
            "{time}",
            "{customer_care_email}",
        ];

        $replaceTo = [
            $customer_name,
            $trainer_name,
            $trainer_phone,
            $date,
            $time,
            $customer_care_email,
        ];

        // ================= STATUS MESSAGES (CUSTOMER) =================
        $message_en = '';
        $message_ar = '';
        $subject_en = '';
        $subject_ar = '';

        if ($request->status === 'enroute') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'ar'));
            $subject_en = "Shagf - Trainer Enroute";
            $subject_ar = "شاجف - المدرب في الطريق";
        } elseif ($request->status === 'arrived') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'ar'));
            $subject_en = "Shagf - Trainer Arrived";
            $subject_ar = "شاجف - وصل المدرب";
        } elseif ($request->status === 'completed') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'ar'));
            $subject_en = "Shagf - Trainer Completed";
            $subject_ar = "شاجف - اكتملت الجلسة";
        }

        // ================= SEND NOTIFICATION TO CUSTOMER =================
        if ($message_en && $message_ar) {
            $sendData = [
                'customer_tokens' => Device_token::where('user_id', $customer->id)->pluck('token')->toArray(),
                'sms' => $profile->sms_notify,
                'email' => $profile->email_notify,
                'push' => $profile->push_notify,
                'customer' => [
                    'id' => $customer->id,
                    'mobileno' => $customer->mobileno,
                    'email' => $customer->email,
                    'userprofile' => ['name' => $profile->name],
                    'countrycode' => [
                        'country_code' => $customer->countrycode->country_code ?? null,
                        'sms_provider' => $customer->countrycode->sms_provider ?? null,
                    ],
                ],
                'message_en' => $message_en,
                'message_ar' => $message_ar,
                'message' => ($language === 'ar') ? $message_ar : $message_en,
                'subject_en' => $subject_en,
                'subject_ar' => $subject_ar,
                'subject' => $subject_en,
            ];

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                (new CommonController())->SendNotification($sendData);
            }
        }

        // ================= ✅ NEW: SEND NOTIFICATION TO TRAINER =================
        $trainer_message_en = '';
        $trainer_message_ar = '';
        $trainer_subject_en = '';
        $trainer_subject_ar = '';

        // Define unique key strings for your trainer status confirmation messages
        if ($request->status === 'enroute') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_enroute', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_enroute', 'ar'));
            $trainer_subject_en = "Shagf - Your status is Enroute";
            $trainer_subject_ar = "شاجف - حالتك الآن: في الطريق";
        } elseif ($request->status === 'arrived') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_arrived', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_arrived', 'ar'));
            $trainer_subject_en = "Shagf - Your status is Arrived";
            $trainer_subject_ar = "شاجف - حالتك الآن: وصلت";
        } elseif ($request->status === 'completed') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_complete', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_complete', 'ar'));
            $trainer_subject_en = "Shagf - Session Completed Successfully";
            $trainer_subject_ar = "شاجف - تم إكمال الجلسة بنجاح";
        }

        if ($trainer_message_en && $trainer_message_ar) {
            $sendDataTrainer = [
                'mobile' => $trainer->mobileno,
                'sms' => true,   // Set to true or use trainer's preference flag if available
                'email' => false,
                'push' => true,  // Set to true or use trainer's preference flag if available
                'trainer_tokens' => Device_token::where('user_id', $trainer->id)->pluck('token')->toArray(),
                'message' => ($trainerLanguage === 'ar') ? $trainer_message_ar : $trainer_message_en,
                'subject' => ($trainerLanguage === 'ar') ? $trainer_subject_ar : $trainer_subject_en,
            ];


            // Trigger the method we fixed previously
            try {

                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            } catch (\Exception $e) {
                Log::error("Failed sending status confirmation to trainer: " . $e->getMessage());
            }
        }

        return $this->sendOk($data, 'Session updated successfully', '302');
    }

    public function spUpdateSessionStatusteacher1(Request $request) {
        Log::info('update status', [$request->all()]);
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:enroute,arrived,completed'
        ]);
        
        $validator->sometimes('latlong', 'required', function ($input) {
            return $input->status == 'enroute';
        });
        
        $lang = $request->language ?? 'en';
        
        if($validator->fails()) {
            $error1 = $this->getTranslations($page_id = 'page32', $label = 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Status & Your Location are required', '302');
        }
        
        
        
        $data = TeacherSlot::with('order','teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode')->where('id', $request->session_id)->first();
        Log::info('sendData', [$data]);
        
        if ($request->latlong && !empty($data->order->latlng) && strpos($data->order->latlng, ',') !== false) {
            $fromLat = $request->latlong['coords']['latitude'];
            $fromLng = $request->latlong['coords']['longitude'];
            $toLocation = explode(',', $data->order->latlng);
            if (count($toLocation) >= 2)
            {
                $toLat = $toLocation[0];
                $toLng = $toLocation[1];
            }
            
            $travelTime = $this->distanceMatrixService->getTravelTime($fromLat, $fromLng, $toLat, $toLng);
            
            if($travelTime) {
                $data->eta = $travelTime;
                $data->save();
                Log::info('travel time', [$travelTime]);
            }
        }
        
        // if($data->status == 'completed') {
        //     $error2 = $this->getTranslations($page_id = 'page32', $label = 'error2', $lang);
        //     return $this->sendNotOk($error2 ?? 'You cant update completed session', '302');
        // }
        
        Log::info('time now ' . Carbon::now()->format('Y-m-d'));
        if($data->date > Carbon::now()->format('Y-m-d')) {
            $error3 = $this->getTranslations($page_id = 'page32', $label = 'error3', $lang);
            // return $this->sendNotOk($error3 ?? 'You can update status on scheduled date only', '302');
        }
        
        if($data->status == $request->status) {
            $error4 = $this->getTranslations($page_id = 'page32', $label = 'error4', $lang);
            return $this->sendNotOk($error4 ?? 'You cant update same status again', '302');
        }

        $now = Carbon::now();

        if ($request->status === 'enroute') {
            $data->enroute_at = $now;
        }

        if ($request->status === 'arrived') {
            $data->arrived_at = $now;
        }

        if ($request->status === 'completed') {
            $data->completed_at = $now;

            // Calculate travel time if enroute and arrived times exist
            if ($data->enroute_at && $data->arrived_at) {
                $data->travel_duration_minutes = Carbon::parse($data->arrived_at)->diffInMinutes(Carbon::parse($data->enroute_at));
            }

            // Calculate session time if arrived and completed times exist
            if ($data->arrived_at && $data->completed_at) {
                $data->session_duration_minutes = Carbon::parse($data->completed_at)->diffInMinutes(Carbon::parse($data->arrived_at));
            }
        }
            
        if($request->status == 'completed')
            $data->completed_on = Carbon::now();
        $data->status = $request->status;
        
        if($data->save()) {
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
            $sendData['customer_tokens'] = Device_token::where('user_id', $data['customer']['id'])->pluck('token')->toArray();
            
            $customer_name = $data['customer']['userprofile']['name'];
            $trainer_name = $data['teacherdetail']['teacher']['name'];
            $trainer_phone = $data['teacherdetail']['mobileno'];
            $date = $data->date;
            $time = $data->time;
            $customer_care_email = "info@shagfapp.com";
            
            $package_name = "";
            
            if($request->status == 'enroute') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "أهلاً " . $customer_name . "، نبي نبلغك أن المدرب: " . $trainer_name . " جايك في الطريق على الموقع المحدد لاعطائك الجلسة المحجوزة في " . $date . " في " . $time . ". لطلب أي مساعدة، فضلاً تواصل معنا على $customer_care_email";
                // } else {
                //     $message = "Hello $customer_name, This to inform you that our  Trainer: $trainer_name is on the way to your choosen place to deliver the session booked on $date at $time. For any further assistance, please contact us at $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_enroute_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );

                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_enroute_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );
                }
                
                $sendData['subject'] = "Shagf - Trainer Enroute";
                
            } 
            elseif($request->status == 'arrived') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "مرحبا $customer_name,

                //     لقد وصل مدرب شغف $trainer_name/ $trainer_phone.
                //     للحصول على أي مساعدة إضافية، يرجى الاتصال بنا على $customer_care_email.";

                // } else {
                //     $message = "Hello $customer_name, Our Trainer $trainer_name / $trainer_phone has arrived at your address to deliver your session booked for session on $date at $time. For any further assistance, please contact us at $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_arrived_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'trainer_phone' => $trainer_phone,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );
                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{trainer_phone}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $trainer_phone, 
                           
                        ],
                        $message
                    );
                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_arrived_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'trainer_phone' => $trainer_phone,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{trainer_phone}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                            $trainer_phone, 
                           
                        ],
                        $message
                    );
                }
                
                $sendData['subject'] = "Shagf - Trainer Arrived";
                
            } 
            elseif($request->status == 'completed') {
                // if($data['customer']['userprofile']['language'] == 'ar') {
                //     $message = "مرحبًا " . $customer_name . "، تم إجراء الجلسة بنجاح من قبل مدربنا " . $trainer_name . " في " . $date . " و " . $time . ".";

                //     $message .= "لأي مساعدة، يرجى الاتصال بنا على " . $customer_care_email . ".";
                // } else {
                //     $message = "Hello $customer_name, Your session was successfully conducted by our trainer $trainer_name on $date at $time. For any assistance, please contact $customer_care_email";
                // }

                if ($data['customer']['userprofile']['language'] == 'ar') {
                    // Get Arabic message content using translation function
                    $message = getTranslation(
                        'trainer_completed_session_message', // Translation key for Arabic message
                        'ar', // Arabic language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );
                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );
                } else {
                    // Get English message content using translation function
                    $message = getTranslation(
                        'trainer_completed_session_message', // Translation key for English message
                        'en', // English language
                        [
                            'trainer_name' => $trainer_name,
                            'customer_name' => $customer_name,
                            'date' => $date,
                            'time' => $time,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                     $message = str_replace(
                        [
                            "{customer_name}", 
                            "{trainer_name}", 
                            "{session_schedule_date}", 
                            "{session_schedule_time}", 
                            "{session_delivery_date}", 
                            "{session_delivery_time}", 
                            "{customer_care_email}", 
                        
                        ],
                        [
                            $customer_name, 
                            $trainer_name, 
                            $date, 
                            $time, 
                            $date, 
                            $time, 
                            $customer_care_email, 
                           
                        ],
                        $message
                    );


                }
                
                $sendData['subject'] = "Shagf - Trainer completed session";
                
            }
        
            if(isset($message)) {

                // $sendData['mobile'] = $data['serviceProvider']['mobileno'];
                // $sendData['sms'] = true;
                // $sendData['email'] = false;
                // $sendData['push'] = true;
                // $sendData['trainer_tokens'] = Device_token::where('user_id', $data['service_provider_id'])->pluck('token')->toArray();
                //  $sendData['message'] = $message;
                // (new CommonController())->SendTrainerNotification($sendData);
                // $sendData['sms'] = true;
                // $sendData['email'] = true;
                // $sendData['push'] = true;
                // $sendData['customer'] = $data['customer'];
                // $sendData['message'] = $message;
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                 $customerProfile = $data['customer']['userprofile'];

                $sendData['sms'] = $customerProfile['sms_notify']; 
                $sendData['email'] = $customerProfile['email_notify']; 
                $sendData['push'] = $customerProfile['push_notify']; 
                $sendData['customer'] = $data['customer'];
                $sendData['message'] = $message;
                // dd($sendData);
                // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }
            }
            
            // send notification end
            
            return $this->sendOk($data, 'Sessions updated Successfully', '302');
        } else {
            return $this->sendNotOk('Failed', '302');
        }
        
    }

    public function spUpdateSessionStatusteacher2(Request $request)
    {
        Log::info('update status', [$request->all()]);

        // ================= VALIDATION =================
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'status' => 'required|in:enroute,arrived,completed'
        ]);

        $validator->sometimes('latlong', 'required', function ($input) {
            return $input->status == 'enroute';
        });

        $lang = $request->language ?? 'en';

        if ($validator->fails()) {
            $error1 = $this->getTranslations('page32', 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Status & Location required', '302');
        }

        // ================= FETCH DATA =================
        $data = TeacherSlot::with('order','teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode')->where('id', $request->session_id)->first();

        if (!$data) {
            return $this->sendNotOk('Session not found', '404');
        }

        $customer = $data->customer;
        $profile = $customer->userprofile;

        // ================= ETA CALCULATION =================
        if (
            $request->latlong &&
            !empty($data->order->latlng) &&
            strpos($data->order->latlng, ',') !== false
        ) {
            [$toLat, $toLng] = array_pad(explode(',', $data->order->latlng), 2, null);

            if ($toLat && $toLng) {
                $travelTime = $this->distanceMatrixService->getTravelTime(
                    $request->latlong['coords']['latitude'],
                    $request->latlong['coords']['longitude'],
                    $toLat,
                    $toLng
                );

                if ($travelTime) {
                    $data->eta = $travelTime;
                }
            }
        }

        // ================= STATUS CHECK =================
        if ($data->status == $request->status) {
            $error4 = $this->getTranslations('page32', 'error4', $lang);
            return $this->sendNotOk($error4 ?? 'Same status not allowed', '302');
        }

        // ================= TIME TRACKING =================
        $now = Carbon::now();

        if ($request->status === 'enroute') {
            $data->enroute_at = $now;
        }

        if ($request->status === 'arrived') {
            $data->arrived_at = $now;
        }

        if ($request->status === 'completed') {
            $data->completed_at = $now;

            if ($data->enroute_at && $data->arrived_at) {
                $data->travel_duration_minutes =
                    Carbon::parse($data->arrived_at)
                        ->diffInMinutes(Carbon::parse($data->enroute_at));
            }

            if ($data->arrived_at && $data->completed_at) {
                $data->session_duration_minutes =
                    Carbon::parse($data->completed_at)
                        ->diffInMinutes(Carbon::parse($data->arrived_at));
            }

            $data->completed_on = $now;
        }

        $data->status = $request->status;
        $data->save();

        // ================= MESSAGE PREP =================
        $customer_name = $profile->name;
        $trainer_name = $data->teacherdetail->teacher->name;
        $trainer_phone = $data->teacherdetail->mobileno;

        $date = $data->date;
        $time = $data->time;



        $customer_care_email = "info@shagfapp.com";
        $language = $profile->language ?? 'en';

        $replaceFrom = [
            "{customer_name}",
            "{trainer_name}",
            "{trainer_phone}",
            "{date}",
            "{time}",
            "{customer_care_email}",
        ];

        $replaceTo = [
            $customer_name,
            $trainer_name,
            $trainer_phone,
            $date,
            $time,
            $customer_care_email,
        ];



        // ================= STATUS MESSAGES =================
        $message_en = '';
        $message_ar = '';
        $subject_en = '';
        $subject_ar = '';

        if ($request->status === 'enroute') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'en'));
             

            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'ar'));

            $subject_en = "Shagf - Trainer Enroute";
            $subject_ar = "شاجف - المدرب في الطريق";
        }

        elseif ($request->status === 'arrived') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'ar'));

            $subject_en = "Shagf - Trainer Arrived";
            $subject_ar = "شاجف - وصل المدرب";
        }

        elseif ($request->status === 'completed') {
            $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'en'));
            $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'ar'));

            $subject_en = "Shagf - Trainer Completed";
            $subject_ar = "شاجف - اكتملت الجلسة";
        }

        // ================= SEND NOTIFICATION =================
        if ($message_en && $message_ar) {

            $sendData = [
                'customer_tokens' => Device_token::where('user_id', $customer->id)
                    ->pluck('token')
                    ->toArray(),

                'sms' => $profile->sms_notify,
                'email' => $profile->email_notify,
                'push' => $profile->push_notify,

                // ✅ FIXED CUSTOMER STRUCTURE
                'customer' => [
                    'id' => $customer->id,
                    'mobileno' => $customer->mobileno,
                    'email' => $customer->email,
                    'userprofile' => [
                        'name' => $profile->name,
                    ],
                    'countrycode' => [
                        'country_code' => $customer->countrycode->country_code ?? null,
                        'sms_provider' => $customer->countrycode->sms_provider ?? null,
                    ],
                ],

                'message_en' => $message_en,
                'message_ar' => $message_ar,

                'message' => ($language === 'ar') ? $message_ar : $message_en,

                'subject_en' => $subject_en,
                'subject_ar' => $subject_ar,

                // ✅ IMPORTANT FOR DB SAVE INSIDE SENDNOTIFICATION
                'subject' => $subject_en,
            ];

            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                (new CommonController())->SendNotification($sendData);
            }
        }

        return $this->sendOk($data, 'Session updated successfully', '302');
    }

     public function spUpdateSessionStatusteacher(Request $request)
{
    Log::info('update status', [$request->all()]);

    // ================= VALIDATION =================
    $validator = Validator::make($request->all(), [
        'session_id' => 'required|integer',
        'status'     => 'required|in:enroute,arrived,completed',
    ]);

    $validator->sometimes('latlong', 'required', function ($input) {
        return $input->status == 'enroute';
    });

    $lang = $request->language ?? 'en';

    if ($validator->fails()) {
        $error1 = $this->getTranslations('page32', 'error1', $lang);
        return $this->sendNotOk($error1 ?? 'Status & Location required', '302');
    }

    // ================= FETCH DATA =================
    $data = TeacherSlot::with('order', 'teacherdetail.teacher', 'customer.userprofile', 'customer.countrycode')
        ->where('id', $request->session_id)
        ->first();

    if (!$data) {
        return $this->sendNotOk('Session not found', '404');
    }

    $customer      = $data->customer;
    $profile       = $customer->userprofile;
    $teacherdetail = $data->teacherdetail;
    $trainer       = $teacherdetail ? $teacherdetail->teacher : null;

    $trainer_name  = $trainer->name ?? '';
    $trainer_phone = $teacherdetail->mobileno ?? '';

    // ================= ETA CALCULATION =================
    if (
        $request->latlong &&
        !empty($data->order->latlng) &&
        strpos($data->order->latlng, ',') !== false
    ) {
        [$toLat, $toLng] = array_pad(explode(',', $data->order->latlng), 2, null);

        if ($toLat && $toLng) {
            $travelTime = $this->distanceMatrixService->getTravelTime(
                $request->latlong['coords']['latitude'],
                $request->latlong['coords']['longitude'],
                $toLat,
                $toLng
            );

            if ($travelTime) {
                $data->eta = $travelTime;
            }
        }
    }

    // ================= STATUS CHECK =================
    if ($data->status == $request->status) {
        $error4 = $this->getTranslations('page32', 'error4', $lang);
        return $this->sendNotOk($error4 ?? 'Same status not allowed', '302');
    }

    // ================= TIME TRACKING =================
    $now = Carbon::now();

    if ($request->status === 'enroute') {
        $data->enroute_at = $now;
    }

    if ($request->status === 'arrived') {
        $data->arrived_at = $now;
    }

    if ($request->status === 'completed') {
        $data->completed_at = $now;

        if ($data->enroute_at && $data->arrived_at) {
            $data->travel_duration_minutes =
                Carbon::parse($data->arrived_at)
                    ->diffInMinutes(Carbon::parse($data->enroute_at));
        }

        if ($data->arrived_at && $data->completed_at) {
            $data->session_duration_minutes =
                Carbon::parse($data->completed_at)
                    ->diffInMinutes(Carbon::parse($data->arrived_at));
        }

        $data->completed_on = $now;
    }

    $data->status = $request->status;
    $data->save();

    // ================= MESSAGE PREP =================
    $customer_name = $profile->name ?? '';

    $date = $data->date;
    $time = $data->time;

    $customer_care_email = "info@shagfapp.com";
    $language            = $profile->language ?? 'en';
    $trainerLanguage     = $teacherdetail->language ?? 'en';

    $replaceFrom = [
        "{customer_name}",
        "{trainer_name}",
        "{trainer_phone}",
        "{date}",
        "{time}",
        "{customer_care_email}",
    ];

    $replaceTo = [
        $customer_name,
        $trainer_name,
        $trainer_phone,
        $date,
        $time,
        $customer_care_email,
    ];

    // ================= STATUS MESSAGES (CUSTOMER) =================
    $message_en = '';
    $message_ar = '';
    $subject_en = '';
    $subject_ar = '';

    if ($request->status === 'enroute') {
        $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'en'));
        $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_enroute_message', 'ar'));
        $subject_en = "Shagf - Trainer Enroute";
        $subject_ar = "شاجف - المدرب في الطريق";
    } elseif ($request->status === 'arrived') {
        $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'en'));
        $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_arrived_message', 'ar'));
        $subject_en = "Shagf - Trainer Arrived";
        $subject_ar = "شاجف - وصل المدرب";
    } elseif ($request->status === 'completed') {
        $message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'en'));
        $message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_completed_session_message', 'ar'));
        $subject_en = "Shagf - Trainer Completed";
        $subject_ar = "شاجف - اكتملت الجلسة";
    }

    // ================= SEND NOTIFICATION TO CUSTOMER =================
    if ($message_en && $message_ar) {
        $sendData = [
            'customer_tokens' => Device_token::where('user_id', $customer->id)->pluck('token')->toArray(),
            'sms'             => $profile->sms_notify,
            'email'           => $profile->email_notify,
            'push'            => $profile->push_notify,
            'customer'        => [
                'id'          => $customer->id,
                'mobileno'    => $customer->mobileno,
                'email'       => $customer->email,
                'userprofile' => ['name' => $profile->name ?? ''],
                'countrycode' => [
                    'country_code' => $customer->countrycode->country_code ?? null,
                    'sms_provider' => $customer->countrycode->sms_provider ?? null,
                ],
            ],
            'message_en'      => $message_en,
            'message_ar'      => $message_ar,
            'message'         => ($language === 'ar') ? $message_ar : $message_en,
            'subject_en'      => $subject_en,
            'subject_ar'      => $subject_ar,
            'subject'         => $subject_en,
        ];

        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
            (new CommonController())->SendNotification($sendData);
        }
    }

    // ================= SEND NOTIFICATION TO TRAINER =================
    if ($trainer) {
        $trainer_message_en = '';
        $trainer_message_ar = '';
        $trainer_subject_en = '';
        $trainer_subject_ar = '';

        if ($request->status === 'enroute') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_enroute', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_enroute', 'ar'));
            $trainer_subject_en = "Shagf - Your status is Enroute";
            $trainer_subject_ar = "شاجف - حالتك الآن: في الطريق";
        } elseif ($request->status === 'arrived') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_arrived', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_arrived', 'ar'));
            $trainer_subject_en = "Shagf - Your status is Arrived";
            $trainer_subject_ar = "شاجف - حالتك الآن: وصلت";
        } elseif ($request->status === 'completed') {
            $trainer_message_en = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_complete', 'en'));
            $trainer_message_ar = str_replace($replaceFrom, $replaceTo, getTranslation('trainer_message_complete', 'ar'));
            $trainer_subject_en = "Shagf - Session Completed Successfully";
            $trainer_subject_ar = "شاجف - تم إكمال الجلسة بنجاح";
        }

        if ($trainer_message_en && $trainer_message_ar) {
            $sendDataTrainer = [
                'mobile'         => $teacherdetail->mobileno ?? '',
                'sms'            => true,
                'email'          => false,
                'push'           => true,
                'trainer_tokens' => Device_token::where('user_id', $trainer->id)->pluck('token')->toArray(),
                'message'        => ($trainerLanguage === 'ar') ? $trainer_message_ar : $trainer_message_en,
                'subject'        => ($trainerLanguage === 'ar') ? $trainer_subject_ar : $trainer_subject_en,
            ];

            try {
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            } catch (\Exception $e) {
                Log::error("Failed sending status confirmation to trainer: " . $e->getMessage());
            }
        }
    }

    return $this->sendOk($data, 'Session updated successfully', '302');
}
    public function spUpdateSessionnotesteacher(Request $request)
    {
        Log::info('update status', [$request->all()]);
        
        // Validate the incoming request
        $validator = Validator::make($request->all(), [
            'session_id' => 'required|integer',
            'note' => 'nullable|string', // Ensure the note is a string, and optional
        ]);
        
        $lang = $request->language ?? 'en';
        if ($validator->fails()) {
            $error1 = $this->getTranslations($page_id = 'page32', $label = 'error1', $lang);
            return $this->sendNotOk($error1 ?? 'Session ID & Note are required', '302');
        }
        
        // Retrieve session data
        $data = TeacherSlot::where('id', $request->session_id)->first();
        
        if (!$data) {
            $error2 = $this->getTranslations($page_id = 'page32', $label = 'error2', $lang);
            return $this->sendNotOk($error2 ?? 'Session not found', '302');
        }

        // Only update the note if session exists
        $note = $request->note ?? '';  // Get note text from the request
        $data->note = $note;  // Update the note field

        if ($data->save()) {
            // Return success response
            return $this->sendOk($data, 'Note updated successfully', '302');
        } else {
            return $this->sendNotOk('Failed to update note', '302');
        }
    }

    public function spSummaryteacher(Request $request) {
        Log::info('summary trainer', [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();

        $query = TeacherSlot::select('status', DB::raw('count(*) as total'))
            ->where('teacher_id', $user->id);

        //Only apply date filter if values are provided and not "null"
        if (
            $request->filled('date') &&
            $request->filled('end_date') &&
            strtolower($request->date) !== 'null' &&
            strtolower($request->end_date) !== 'null'
        ) {
            $inputDate1 = Carbon::parse($request->date);
            $inputDate2 = Carbon::parse($request->end_date);

            if ($inputDate1->isToday() && $inputDate2->isToday()) {
                Log::info('summary today ' . $inputDate1->isToday());
                $query->whereBetween('date', [
                    Carbon::now()->startOfMonth()->toDateString(),
                    Carbon::now()->toDateString()
                ]);
            } else {
                Log::info('summary not today ' . $inputDate1->isToday());
                $query->whereBetween('date', [$request->date, $request->end_date]);
            }
        }

        $data1 = $query->groupBy('status')->get();

        $total = 0;
        $data = [];
        foreach ($data1 as $item) {
            $data[$item->status] = $item->total;
            if ($item->status !== 'free') {
                $total += $item->total;
            }
        }

        $data['total'] = $total;

        if ($data) {
            return $this->sendOk($data, 'Sessions fetched Successfully', '302');
        } else {
            return $this->sendNotOk('No sessions', '302');
        }
    }
    

    // ---- Trainer app: customer detail extra (age, goal, PARQ, sessions) ----
    public function getCustomerDetailExtra(Request $request)
    {
        $trainer = JWTAuth::parseToken()->toUser();
        $request->validate(['user_id' => 'required|integer']);
        $userId = $request->user_id;

        $profile = \DB::table('user_profiles')->where('user_id', $userId)->whereNull('deleted_at')->first();
        $age = null;
        if ($profile && !empty($profile->dob)) {
            try { $age = \Carbon\Carbon::parse($profile->dob)->age; } catch (\Exception $e) { $age = null; }
        }

        $goals = \DB::table('user_goals')
            ->leftJoin('goals', 'goals.id', '=', 'user_goals.goal_id')
            ->where('user_goals.user_id', $userId)
            ->whereNull('user_goals.deleted_at')
            ->select('goals.id', 'goals.title', 'goals.title_ar')
            ->get();

        $orderIds = \App\Order::where('user_id', $userId)->pluck('id')->all();
        $parq = empty($orderIds) ? null : \DB::table('order_parqs')
            ->whereIn('order_id', $orderIds)->whereNull('deleted_at')
            ->orderBy('id', 'desc')->first();

        $sessions = \DB::table('service_provider_slots')
            ->where('service_provider_id', $trainer->id)
            ->where('user_id', $userId)
            ->whereNull('deleted_at')
            ->orderBy('date', 'asc')->orderBy('time', 'asc')
            ->select('id', 'date', 'time', 'status', 'plan', 'order_id')
            ->get();

        return $this->sendOk([
            'dob'         => $profile->dob ?? null,
            'age'         => $age,
            'custom_goal' => $profile->custom_goal ?? null,
            'goals'       => $goals,
            'parq'        => $parq,
            'sessions'    => $sessions,
        ], 'Customer detail extra', '200');
    }

    // Trainer app: save/edit the free-text plan for one session (slot).
    public function updateSessionPlan(Request $request)
    {
        $trainer = JWTAuth::parseToken()->toUser();
        $request->validate(['session_id' => 'required|integer', 'plan' => 'nullable|string']);
        $updated = \DB::table('service_provider_slots')
            ->where('id', $request->session_id)
            ->where('service_provider_id', $trainer->id)
            ->update(['plan' => $request->plan, 'updated_at' => \Carbon\Carbon::now()]);
        if (!$updated) {
            return $this->sendNotOk('Session not found for this trainer', '404');
        }
        return $this->sendOk(['session_id' => (int)$request->session_id, 'plan' => $request->plan], 'Plan saved', '200');
    }

    // ---- Admin dashboard: per-session plans (legacy view) ----
    public function getCustomerPlansAdmin($userId)
    {
        $slots = ServiceProviderSlot::with(['order.orderitems.product'])
            ->where('user_id', $userId)
            ->whereNotNull('plan')->where('plan', '!=', '')
            ->whereNull('deleted_at')
            ->orderBy('date', 'desc')->orderBy('time', 'desc')
            ->get();
        $out = $slots->map(function ($s) {
            $pkg = null;
            if ($s->order && $s->order->orderitems && count($s->order->orderitems)) {
                $prod = isset($s->order->orderitems[0]->product) ? $s->order->orderitems[0]->product : null;
                $pkg = $prod ? ($prod->title ?? ($prod->title_ar ?? null)) : null;
            }
            return [
                'id' => $s->id, 'date' => $s->date, 'time' => $s->time, 'status' => $s->status,
                'plan' => $s->plan, 'order_id' => $s->order_id,
                'service_provider_id' => $s->service_provider_id, 'package' => $pkg,
            ];
        });
        return $this->sendOk($out, 'Customer plans', '200');
    }

    public function updateSessionPlanAdmin(Request $request)
    {
        $request->validate(['session_id' => 'required|integer', 'plan' => 'nullable|string']);
        $updated = \DB::table('service_provider_slots')->where('id', $request->session_id)
            ->update(['plan' => $request->plan, 'updated_at' => \Carbon\Carbon::now()]);
        if (!$updated) {
            return $this->sendNotOk('Session not found', '404');
        }
        return $this->sendOk(['session_id' => (int)$request->session_id, 'plan' => $request->plan], 'Plan updated', '200');
    }

    // ---- Package-based plan feature (trainer + admin) ----

    // Customer's ACTIVE PAID packages with session counts.
    // Active = not expired (matches coachClientDetail); paid = excludes Free trial (product 384).
    // Independent of bookings, so a package shows even before any session is booked.
    public function getCustomerPackages(Request $request)
    {
        $request->validate(['user_id' => 'required|integer']);
        // Trainer app sees only active (not-expired) packages; admin passes all=1 to
        // also see expired/renewed ones (their plans stay saved in the dashboard).
        $includeExpired = filter_var($request->input('all'), FILTER_VALIDATE_BOOLEAN);
        $query = \App\Order::with('orderitems.product')
            ->where('user_id', $request->user_id)
            ->whereIn('order_status_id', [1, 2, 3, 4, 5, 6]) // paid/valid only (matches the Packages tab; excludes unpaid invoices)
            ->orderBy('expiry_date', 'desc');
        if (!$includeExpired) {
            $query->whereNotNull('expiry_date')->where('expiry_date', '>=', \Carbon\Carbon::now());
        }
        // On the trainer route, restrict to packages that belong to THIS trainer:
        // either assigned to them (orders.service_provider_id) or ones they already
        // run sessions on for this customer. The admin route stays unfiltered.
        if (strpos($request->path(), 'service-provider') !== false) {
            try {
                $trainer = JWTAuth::parseToken()->toUser();
                if ($trainer) {
                    $trainerId = $trainer->id;
                    $slotOrderIds = \App\ServiceProviderSlot::where('service_provider_id', $trainerId)
                        ->where('user_id', $request->user_id)
                        ->whereNull('deleted_at')
                        ->pluck('order_id')->filter()->unique()->values()->all();
                    $query->where(function ($q) use ($trainerId, $slotOrderIds) {
                        $q->where('service_provider_id', $trainerId);
                        if (!empty($slotOrderIds)) {
                            $q->orWhereIn('id', $slotOrderIds);
                        }
                    });
                }
            } catch (\Exception $e) {
            }
        }
        $orders = $query->get();
        $now = \Carbon\Carbon::now();
        $out = [];
        foreach ($orders as $order) {
            $item = $order->orderitems->first();
            if (!$item || $item->product_id == 384) { continue; } // exclude free trial
            $prod = $item->product;
            $total = $prod ? (int) ($prod->sessions ?? 0) : 0;
            if ($total < 2) { continue; } // packages with fewer than 2 sessions have no plan
            $slots = \App\ServiceProviderSlot::where('order_id', $order->id)->whereNull('deleted_at')->get();
            $completed = $slots->where('status', 'completed')->count();
            $confirmed = $slots->where('status', 'confirmed')->count();
            $booked = $slots->whereNotIn('status', ['free', 'cancelled', 'rejected'])->count();
            $pending = max($booked - $completed - $confirmed, 0);
            $out[] = [
                'order_id'         => $order->id,
                'code'             => $order->order_id, // invoice/package number (SH-...)
                'package'          => $prod ? ($prod->title ?? null) : null,
                'package_ar'       => $prod ? ($prod->title_ar ?? null) : null,
                'total'            => $total,
                'booked'           => $booked,
                'completed'        => $completed,
                'confirmed'        => $confirmed,
                'pending'          => $pending,
                'date_of_purchase' => $order->date_of_purchase,
                'expiry_date'      => $order->expiry_date,
                'is_expired'       => ($order->expiry_date && \Carbon\Carbon::parse($order->expiry_date)->lt($now)),
            ];
        }
        return $this->sendOk($out, 'Customer packages', '200');
    }

    // Plan (day 1..N) for one package/order, with booked sessions mapped by sequence.
    public function getOrderPlan(Request $request)
    {
        $request->validate(['order_id' => 'required|integer']);
        $order = \App\Order::with('orderitems.product')->find($request->order_id);
        if (!$order) { return $this->sendNotOk('Order not found', '404'); }
        $item = $order->orderitems->first();
        $prod = $item ? $item->product : null;
        $total = $prod ? (int) ($prod->sessions ?? 0) : 0;
        $existing = \DB::table('order_plans')->where('order_id', $order->id)->pluck('plan_text', 'day_number');
        // Plan days map to sessions by appointment order. 'cancelled' is skipped (its
        // plan day moves to the next booked session); 'rejected' is consumed (counts).
        $slots = \App\ServiceProviderSlot::where('order_id', $order->id)
            ->whereNotIn('status', ['free', 'cancelled'])->whereNull('deleted_at')
            ->orderBy('date')->orderBy('time')->get()->values();
        $entries = [];
        $n = $total > 0 ? $total : max($slots->count(), 1);
        for ($i = 1; $i <= $n; $i++) {
            $slot = isset($slots[$i - 1]) ? $slots[$i - 1] : null;
            $entries[] = [
                'day_number' => $i,
                'plan_text'  => isset($existing[$i]) ? $existing[$i] : '',
                'session'    => $slot ? ['id' => $slot->id, 'date' => $slot->date, 'time' => $slot->time, 'status' => $slot->status] : null,
            ];
        }
        return $this->sendOk([
            'order_id' => $order->id,
            'package'  => $prod ? ($prod->title ?? null) : null,
            'total'    => $total,
            'entries'  => $entries,
        ], 'Order plan', '200');
    }

    // Save/upsert one day's plan text for a package/order.
    public function saveOrderPlan(Request $request)
    {
        $request->validate(['order_id' => 'required|integer', 'day_number' => 'required|integer', 'plan_text' => 'nullable|string']);
        $now = \Carbon\Carbon::now();
        $row = \DB::table('order_plans')->where('order_id', $request->order_id)->where('day_number', $request->day_number)->first();
        if ($row) {
            \DB::table('order_plans')->where('id', $row->id)->update(['plan_text' => $request->plan_text, 'updated_at' => $now]);
        } else {
            \DB::table('order_plans')->insert(['order_id' => $request->order_id, 'day_number' => $request->day_number, 'plan_text' => $request->plan_text, 'created_at' => $now, 'updated_at' => $now]);
        }
        return $this->sendOk(['order_id' => (int) $request->order_id, 'day_number' => (int) $request->day_number, 'plan_text' => $request->plan_text], 'Plan saved', '200');
    }

}
