<?php

namespace App\Http\Controllers;

use App\Base;
use App\Base_Price;
use App\Cake;
use App\Customization;
use App\Device_token;
use App\Helpers\FCM;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\ImageUpload;
use App\Notification;
use App\OnlinePayment;
use App\Order;
use App\OrderItemList;
use App\OrderItemListAddon;
use App\OrderItemListAttribute;
use App\OrderItemListAttributeValue;
use App\Order_item;
use App\Order_status;
use App\Order_status_track;
use App\ProductAddon;
use App\ProductItem;
use App\ProductItemAttribute;
use App\ProductItemAttributeValue;
use App\PromoCode;
use App\Coupontrack;
use App\Settings;
use App\Size;
use App\Topping;
use App\Topping_Price;
use App\TrainerAssignmentLog;
use App\User_address;
use App\ProductProductCategory;
use App\Cake_category;
use App\Branch;;
use App\CartGroup;
use App\Subscription;
use App\User;
use App\UserType;
use App\Userpermission;
use App\DriverProfile;
use App\User_profile;
use App\UserGoal;
use App\TeacherSlot;
use App\Assignzone;
use App\Trainerzone;
use App\ServiceProviderProfile;
use App\LoyaltyPointsLog;
use App\DeliveryArea;
use App\RedeemLog;
use App\Card;
use App\OrderBuddie;
use App\OrderParq;
use App\OrderChild;
use App\ColumnPref;
use App\ServiceProviderSlot;
use App\Http\Controllers\MyFatoorahController;
use App\Cakepromocodeproduct;

use Carbon\Carbon;
use DB;
use Excel;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use JWTAuth;
use Validator;
use PDF;
use Auth;
use Illuminate\Support\Facades\Log;
use App\Helpers\StripePayment;
use App\Helpers\RazorpaySdk;
use App\Helpers\NetworkPayment;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Helpers\MShastra;
use App\Mail\PaymentLinkEmail;
use Illuminate\Support\Facades\Mail;
use App\Helpers\TinyUrlHelper;
use App\TrainerTeam;
use App\Ticket;
use Illuminate\Support\Facades\Cache;

class OrderController extends ApiBaseController
{
    public function sellingPackage(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'package_id' => 'required|exists:cakes,id',
            'user_address_id' => 'required|exists:user_addresses,id',
            'payment_option' => 'required|string',
            'send_via' => 'nullable|in:email,sms', // Optional, defaults to 'sms'
            'store' => 'required|exists:branches,id', 
            'promo_code' => 'nullable|exists:promo_codes,code',
            'payment_status' => 'nullable|in:paid,unpaid',
            'discount_value' => 'nullable|numeric|min:0',
            'price_after_discount' => 'nullable|numeric|min:0',
        ]);
    
        if ($validator->fails()) {
            return response()->json(['error' => $validator->messages()], 400);
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','customers')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
    
        DB::beginTransaction();
        try {
            $payment_option = $request->payment_option;
            $customer = User::find($request->user_id);
            $cakeId = $request->package_id;
            $discount_value = $request->discount_value;
            $price_after_discount = $request->price_after_discount;
           
            $paymentStatus = $request->payment_status;
            if (!$customer) {
                Log::error("Customer not found for user_id: " . $request->user_id);
                return response()->json(['error' => 'Customer not found.'], 404);
            }

            $addess_id = $request->user_address_id;
            $user_id = $request->user_id;
            $trainer_id = $request->trainer_id;

            $store = Branch::with(['city', 'city.country'])->find($request->store);
            $default_address = user_address::with('country')->where('id', $addess_id)->first();
    
            if (!$store) {
                return $this->sendNotOk('Invalid Store', 54);
            }
    
            if ($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', 500);
            }

          //   promo code

          //end of pro codes 


            // log::info("test",[$discountValue]);
            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();
            $current_timestamp = Carbon::now()->timestamp;
            $created_at = Carbon::now()->setTimezone($store->city->country->time_zone);
            $generated_order_id = "SH-" . $current_timestamp . rand(100, 999);

             // Fetch product price
            $product_item = Cake::find($cakeId);
            $product_addon = ProductAddon::where('cake_id', $cakeId)->first();
            $app_type = $product_item->app_type ?? null;

            if ($store->city->country->tax_included == 'no') {
                $product_item = Cake::find($cakeId);
                $product_addon = ProductAddon::where('cake_id', $cakeId)->first();
                $tax = ($product_addon->price * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $product_addon->price + $tax;
            } else {

                $taxRate = $store->city->country->tax_percentage;

                if (isset($price_after_discount) && is_numeric($price_after_discount) && $price_after_discount >= 0) {
                    // Formula to calculate tax difference
                    $tax = round(($price_after_discount) * $taxRate / (100 + $taxRate),2);
                    
                } else {
                   
                    // Standard tax extraction formula
                    $tax = ($product_addon->price * $taxRate) / (100 + $taxRate);
                }
                
                // $original_amount = round($product_addon->price + $discount_value - $tax, 2);

                $original_amount = round($product_addon->price,2);
            }
            if (!$product_item || !$product_addon) {
                return response()->json(['status' => 'error', 'message' => 'Package or price not found.'], 404);
            }
    
            // Create the orderss
          
            $order = new Order();
            $order->user_id = $customer->id;
            $order->order_id = $generated_order_id;
            if ($payment_option == "cod") {
                $order->order_status_id = 1; // Paid (COD)
                $order->payment_status_id = "7"; // COD paid
                $order->payment_option = 'Free';
            } elseif (!empty($payment_option) && $paymentStatus == "paid") {
                 $order->order_status_id = 1; // Paid (COD)
                 $order->payment_status_id = "7"; // COD paid
                 $order->payment_option = $payment_option;
            }
            elseif ($payment_option == "online-payment") {
                $order->order_status_id = ($price_after_discount > 0 || $price_after_discount === null) ? 0 : (($price_after_discount == 0 || $price_after_discount !== null) ? 1 : $order->order_status_id);

                $order->payment_status_id = ($price_after_discount > 0 || $price_after_discount === null) ? 1 : (($price_after_discount == 0 || $price_after_discount !== null) ? 7 : $order->payment_status_id);
              
                $order->payment_option = (isset($price_after_discount) && is_numeric($price_after_discount) && $price_after_discount === 0)
                ? "Free" : "online-payment";
            }
            $order->total_price = (isset($price_after_discount) && is_numeric($price_after_discount) && $price_after_discount >= 0)
            ? $price_after_discount : $original_amount;
            $order->actual_total =$product_addon->price;
            $order->discount_price = $discount_value;
            $order->tax = $tax;
            $order->date_of_purchase = $date_of_purchase;
            // $order->payment_option = ($payment_option == 'cod') ? 'Free' : $payment_option;
            $order->address_other_details = $default_address->address ?? "";
            $order->store_id = $store->id;
            $order->store_name = $store->title;
            $order->discount_code = $request->promo_code;
            $order->outlet_code = $store->outlet_code;
            $order->expiry_date = Carbon::now()->addDays($product_item->validity_days);
            $order->created_at = $created_at;
            $order->package_id = $product_item->id;
            $order->remaining_sessions = $product_item->sessions;
            $order->address_id = $request->user_address_id;
            $order->app_type = $app_type;
            $order->mobile = $customer->countrycode->country_code . $customer->mobileno;


            $order->save();

            $createdOrderId = $order->id;


            if ($product_item->title === "Free trial (one session)") {
                log::info("auto assign function",[$product_item->title]);

                $this->autoAssignTrainerselling($createdOrderId, $request,$addess_id,$user_id);
            }
    
            // Create the order item
            $ordered_item = new Order_item();
            $ordered_item->item_name = $product_item->title;
            $ordered_item->item_name_ar = $product_item->title_ar;
            $ordered_item->code = $product_item->code;
            $ordered_item->product_id = $product_item->id;
            $ordered_item->description = $product_item->description;
            $ordered_item->price = $product_item->price;
            $ordered_item->image = $product_item->image;
            $order_item_save = $order->orderItems()->save($ordered_item);

            $lastInsertedOrderItemId = $order_item_save->id;
    
            if (!$order_item_save) {
                return $this->sendNotOk('Something went wrong', '30');
            }
            $ordered_addon = new OrderItemListAddon();
            $ordered_addon->order_item_id = $product_item->id;
            $ordered_addon->price = $product_addon->price;
            $ordered_addon->save();

           $order_item_save->addons()->create([
                'price' => $product_addon->price,
            ]);
    
            DB::commit();
            if ($payment_option == "cod") {
                return $this->processPackagePurchase($order);
            } elseif ($payment_option == "online-payment" && $paymentStatus == "unpaid") { 
                if ($price_after_discount === 0) {
                    return $this->processPackagePurchase($order);
                }
                $send_via = $request->input('send_via', 'sms');
                return $this->handleOnlinePayment($payment_option, $store, $customer, $order, $send_via);
            } elseif (!empty($payment_option) && $paymentStatus == "paid") {
                    return $this->processPackagePurchase($order);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error in sellingPackage: " . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function autoAssignTrainerselling($orderId, Request $request, $addess_id,$user_id)
    {
        $user = User::where("id",$user_id)->first();

        $userprofile = User_profile::select('id','gender','dob','zone_id','city_id')
            ->where('user_id', $user->id)
            ->first();

        // Validate user data
        if (!$userprofile) {
            return response()->json(['message' => 'User profile not found.'], 404);
        }

        $customerGender = $userprofile->gender;
        $customerCity = $userprofile->city_id;
        log::info("city customer", [$customerCity]);
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();

        // Get user address
//        $selectedAddress = User_address::where('user_id', $user->id)->find($address_id);
        $selectedAddress = User_address::select('id','latitude','longitude')
            ->where('user_id', $user->id)
            ->where('id', $addess_id)
            ->first();
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }

        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $userAge = \Carbon\Carbon::parse($userprofile->dob)->age;
        log::info("customer zone", [$userprofile->zone_id]);
        if ($userprofile->zone_id) {
            $customerZone = Trainerzone::where('id', $userprofile->zone_id)
                ->where('status', 'active')
                ->first();
        } else {
            $customerZone = $this->detectCustomerZone($userLat, $userLng);
            if ($customerZone) {
                User_profile::where('id', $userprofile->id)
                    ->update(['zone_id' => $customerZone->id]);
                $userprofile->zone_id = $customerZone->id;
            }
        }

        // Step 2: If no zone found → stop assignment
        if (!$customerZone) {
            Log::info("Customer outside all zones, cannot assign trainer");
            return response()->json(['message' => 'No service available in your area'], 404);
        }

        // First attempt - exclude trainers who already have this user in take_free_session_user_id
        $bestTrainer = $this->findBestTrainer(
            $user, $customerGender, $userGoals, $userLat, $userLng, $userAge,
            $customerCity, true, $customerZone
        );
        Log::info("First attempt", [$bestTrainer]);
        if ($bestTrainer) {
            return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
        }

        // Second attempt - include all trainers (even those who already have this user)
        $bestTrainer = $this->findBestTrainer(
            $user, $customerGender, $userGoals, $userLat, $userLng, $userAge,
            $customerCity, false, $customerZone
        );
        Log::info("Second attempt", [$bestTrainer]);
        if ($bestTrainer) {
            return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
        }

        // Third attempt - include ALL trainers regardless of assignment
        $bestTrainer = $this->findBestTrainer(
            $user, $customerGender, $userGoals, $userLat, $userLng, $userAge,
            $customerCity, null, $customerZone
        );
        Log::info("Third attempt", [$bestTrainer]);
        if ($bestTrainer) {
            return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
        }

        return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
    }

    private function findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge, $customerCity, $excludeAssigned = true, $customerZone)
    {
        Log::info("findBestTrainer start", ['excludeAssigned' => $excludeAssigned]);

        $past7Days = Carbon::now()->subDays(7)->toDateString();
        $next30days = Carbon::now()->addDays(30)->toDateString();

        // Last assigned trainer for this user
        $lastAssignedTrainerId = Order::where('user_id', $user->id)
            ->whereNotNull('service_provider_id')
            ->latest()
            ->value('service_provider_id');

        // Query active trainers matching gender and free session availability
        $query = ServiceProviderProfile::with(['serviceProviderGoals', 'trainercity'])
            ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
            ->join('assign_zone', 'assign_zone.service_provider_id', '=', 'service_provider_profiles.service_provider_id')
            ->select('service_provider_profiles.*')
            ->where('users.status', 'active')
            ->whereIn('users.type', [7, 24])
            ->where('service_provider_profiles.gender', $customerGender)
            ->where('service_provider_profiles.allow_free_session', 'active')
            ->where('assign_zone.zone_id', $customerZone->id)
            ->whereExists(function ($subQuery) use ($customerCity) {
                $subQuery->select(\Illuminate\Support\Facades\DB::raw(1))
                    ->from('assign_city')
                    ->whereColumn('assign_city.service_provider_id', 'service_provider_profiles.service_provider_id')
                    ->where('assign_city.city_id', $customerCity);
            });

        if ($excludeAssigned === true) {
            $query->where(function ($q) use ($user) {
                $q->where('service_provider_profiles.take_free_session_user_id', '!=', $user->id)
                    ->orWhereNull('service_provider_profiles.take_free_session_user_id');
            });
        } elseif ($excludeAssigned === false) {
            $query->where('service_provider_profiles.take_free_session_user_id', $user->id);
        }

        $trainers = $query->get();
        log::info("new trainer",[$trainers]);
        Log::info('Zone trainers fetched', [
            'count' => $trainers->count(),
            'ids' => $trainers->pluck('service_provider_id')->toArray()
        ]);

        if ($trainers->isEmpty()) {
            Log::info("No trainers found");
            return null;
        }

        $zoneTrainers = [];

        foreach ($trainers as $trainer) {
//            $distance = $this->getHaversineDistance(
//                $userLat,
//                $userLng,
//                $customerZone->latitude,
//                $customerZone->longitude
//            );
//
//            if ($distance > $customerZone->radius) {
//                continue; // skip if user is technically outside zone radius
//            }

            // Calculate percentages
            $locationPercentage = 50;
            $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray() ?? [];
            $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
            $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;
            $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

//            $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
//                ->whereBetween('created_at', [$past7Days, $next30days])
//                ->count();
//            $remainingCapacity = $totalSlots - ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
//                    ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
//                    ->whereBetween('created_at', [$past7Days, $next30days])
//                    ->count();

            $slots = ServiceProviderSlot::selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status IN ('scheduled','enroute','arrived') THEN 1 ELSE 0 END) as booked
                 ")
                ->where('service_provider_id', $trainer->service_provider_id)
                ->whereBetween('created_at', [$past7Days, $next30days])
                ->first();

            $totalSlots = $slots->total;
            $remainingCapacity = $totalSlots - $slots->booked;
            $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;

            $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

            $zoneId = $customerZone->id;
            if (!isset($zoneTrainers[$zoneId])) {
                $zoneTrainers[$zoneId] = [];
            }

//            $sevenDayAssignmentCount = TrainerAssignmentLog::where('service_provider_id', $trainer->service_provider_id)
//                ->where('created_at', '>=', Carbon::now()->subDays(7))
//                ->count();
            $sevenDayAssignments = TrainerAssignmentLog::select('service_provider_id', DB::raw('COUNT(*) as count'))
                ->whereIn('service_provider_id', $trainers->pluck('service_provider_id'))
                ->where('created_at', '>=', Carbon::now()->subDays(7))
                ->groupBy('service_provider_id')
                ->pluck('count','service_provider_id'); // associative array trainer_id => count
            $sevenDayAssignmentCount = $sevenDayAssignments[$trainer->service_provider_id] ?? 0;


            $trainerData = [
                'trainer' => $trainer,
                'total_percentage' => $totalPercentage,
                'distance' => null,
                'location_percentage' => $locationPercentage,
                'goal_percentage' => $goalPercentage,
                'age_percentage' => $agePercentage,
                'capacity_percentage' => $capacityPercentage,
                'remaining_capacity' => $remainingCapacity,
                'zone' => $customerZone,
                'last_assigned_at' => $this->getLastAssignmentTime($trainer->service_provider_id, $zoneId),
                'assignment_count' => $this->getAssignmentCount($trainer->service_provider_id, $zoneId),
                'seven_day_assignment_count' => $sevenDayAssignmentCount,
                'is_last_assigned' => ($trainer->service_provider_id == $lastAssignedTrainerId)
            ];

            $zoneTrainers[$zoneId][] = $trainerData;
        }

        // Select best trainer
        $bestTrainer = null;
        $highestPercentage = 0;

        foreach ($zoneTrainers as $zoneId => $trainersInZone) {
            $filteredTrainers = $excludeAssigned === true
                ? array_filter($trainersInZone, fn($t) => !$t['is_last_assigned'])
                : $trainersInZone;

            if (empty($filteredTrainers)) {
                continue;
            }

            // Sort trainers
            usort($filteredTrainers, function ($a, $b) {
                if ($a['is_last_assigned'] && !$b['is_last_assigned']) return 1;
                if (!$a['is_last_assigned'] && $b['is_last_assigned']) return -1;

                if (abs($a['total_percentage'] - $b['total_percentage']) <= 10) {
                    if ($a['seven_day_assignment_count'] == $b['seven_day_assignment_count']) {
                        return $a['last_assigned_at'] <=> $b['last_assigned_at'];
                    }
                    return $a['seven_day_assignment_count'] <=> $b['seven_day_assignment_count'];
                }

                if ($a['seven_day_assignment_count'] != $b['seven_day_assignment_count']) {
                    return $a['seven_day_assignment_count'] <=> $b['seven_day_assignment_count'];
                }

                return $b['total_percentage'] <=> $a['total_percentage'];
            });

            $zoneBestTrainer = $filteredTrainers[0];

            if ($zoneBestTrainer['total_percentage'] >= $highestPercentage ||
                ($zoneBestTrainer['total_percentage'] >= $highestPercentage - 10 &&
                    $zoneBestTrainer['seven_day_assignment_count'] < ($bestTrainer['seven_day_assignment_count'] ?? PHP_INT_MAX))) {
                $highestPercentage = $zoneBestTrainer['total_percentage'];
                $bestTrainer = $zoneBestTrainer;
            }
        }

        if ($bestTrainer) {
            Log::info("Best trainer selected", [
                'trainer_id' => $bestTrainer['trainer']->service_provider_id,
                'total_percentage' => $bestTrainer['total_percentage'],
                'seven_day_assignment_count' => $bestTrainer['seven_day_assignment_count']
            ]);
        } else {
            Log::info("No best trainer found");
        }

        return $bestTrainer;
    }

    private function assignTrainerToOrder($orderId, $bestTrainer, $user)
    {
        $order = Order::findOrFail($orderId);
        $order->service_provider_id = $bestTrainer['trainer']->service_provider_id;
        $order->location_percentage = $bestTrainer['location_percentage'];
        $order->goal_percentage = $bestTrainer['goal_percentage'];
        $order->age_percentage = $bestTrainer['age_percentage'];
        $order->capacity_percentage = $bestTrainer['capacity_percentage'];
        $order->remaining_capacity = $bestTrainer['remaining_capacity'];
        $order->distance = $bestTrainer['distance'];
        $order->zone_id = $bestTrainer['zone'] ? $bestTrainer['zone']->id : null;
        $order->save();

        if ($bestTrainer['trainer']->take_free_session_user_id != $user->id) {
            ServiceProviderProfile::where('service_provider_id', $bestTrainer['trainer']->service_provider_id)
                ->update(['take_free_session_user_id' => $user->id]);
        }

        if ($bestTrainer['zone']) {
            $this->recordAssignment($bestTrainer['trainer']->service_provider_id, $bestTrainer['zone']->id);
        }

        return response()->json([
            'message' => 'Trainer assigned successfully!',
            'order' => $order,
            'trainer' => $bestTrainer,
            'match_percentage' => $bestTrainer['total_percentage'],
        ], 200);
    }

    protected function getAssignmentCount($trainerId, $zoneId)
    {
        return DB::table('trainer_assignment_log')
            ->where('service_provider_id', $trainerId)
            ->where('zone_id', $zoneId)
            ->count();
    }


    // Helper function to record an assignment
    private function recordAssignment($trainerId, $zoneId)
    {
        TrainerAssignmentLog::create([
            'service_provider_id' => $trainerId,
            'zone_id' => $zoneId,
            'assigned_at' => now()
        ]);
    }

    // Helper function to get last assignment time for a trainer in a zone
    private function getLastAssignmentTime($trainerId, $zoneId)
    {
        $lastAssignment = TrainerAssignmentLog::where('service_provider_id', $trainerId)
            ->where('zone_id', $zoneId)
            ->orderBy('assigned_at', 'desc')
            ->first();

        return $lastAssignment ? $lastAssignment->assigned_at : 0;
    }

    private function detectCustomerZone($userLat, $userLng)
    {
        // Cache ALL active zones under a fixed key and filter in PHP per request.
        // NOTE: the cache key must NOT depend on the caller's coordinates. A location-
        // filtered query behind the fixed key 'active_zones' poisoned the cache for an
        // hour with the first customer's nearby zones (CACHE_DRIVER=file), so anyone in
        // a different area got "no zone" -> Not Assigned intermittently.
        $allZones = Cache::remember('active_zones_all', 3600, function () {
            return Trainerzone::where('status', 'active')->get();
        });
        $latRange = 0.1;
        $lngRange = 0.1;
        $zones = $allZones->filter(function ($zone) use ($userLat, $userLng, $latRange, $lngRange) {
            return $zone->latitude >= $userLat - $latRange
                && $zone->latitude <= $userLat + $latRange
                && $zone->longitude >= $userLng - $lngRange
                && $zone->longitude <= $userLng + $lngRange;
        });
        $bestZone = null;
        $minDistance = PHP_FLOAT_MAX;

        foreach ($zones as $zone) {
            $distance = $this->getHaversineDistance(
                $userLat,
                $userLng,
                $zone->latitude,
                $zone->longitude
            );

            if ($distance <= $zone->radius && $distance < $minDistance) {
                $minDistance = $distance;
                $bestZone = $zone;
            }
        }

        return $bestZone;   // null if outside all zones
    }

    private function getHaversineDistance($lat1, $lng1, $lat2, $lng2)
    {
        log::info("haver dis");
        $earthRadius = 6371; // km

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c; // km
    }
    private function getGoogleMapsDistance($originLat, $originLng, $destLat, $destLng)
    {
        $apiKey = "AIzaSyB_TEVr7wHtBaNxxtcnDCtepFK45hO-I-s"; // Keep your key secure

        $cacheKey = 'distance_' . md5("$originLat,$originLng|$destLat,$destLng");

        if (cache()->has($cacheKey)) {
            return cache()->get($cacheKey);
        }

        $client = new \GuzzleHttp\Client();
        $url = 'https://maps.googleapis.com/maps/api/distancematrix/json';

        try {
            $response = $client->request('GET', $url, [
                'query' => [
                    'origins' => "$originLat,$originLng",
                    'destinations' => "$destLat,$destLng",
                    'key' => $apiKey,
                ],
                'timeout' => 5,             // total request timeout
                'connect_timeout' => 2,     // time to connect to server
            ]);

            $body = json_decode($response->getBody(), true);

            if (
                isset($body['rows'][0]['elements'][0]['status']) &&
                $body['rows'][0]['elements'][0]['status'] === 'OK'
            ) {
                $distance = $body['rows'][0]['elements'][0]['distance']['value'] / 1000; // in KM

                // Cache the result
                cache()->put($cacheKey, $distance, now()->addMinutes(60));
                // cache()->put($cacheKey, $distances, now()->addHours(24));

                return $distance;
            }
        } catch (\Exception $e) {
            \Log::error('Google Distance API error: ' . $e->getMessage());
        }

        return null;
    }

    private function getPromocodeDiscount($code, $total, $cakeId = null)
    {
        // Fetch the active promo code
        $promocode = PromoCode::where('id', $code)
            ->where('status', 'active')
            ->first();
    
        // If no promo code is found, return null or an empty array
        if (!$promocode) {
            return $this->sendNotOk('Invalid promo code', '204');
        }
        // Check if the promo code is valid based on the date range
        $today = Carbon::now()->toDateString();
        $isValidFrom = $promocode->valid_from <= $today;
        $isValidTo = $today <= $promocode->valid_to;
    
        // Initialize discount value
        $discountValue = 0;
    
        // Check if the promo code is applicable to a specific product
        if ($promocode->product_id) {
            // If the promo code is for a specific product, check if the cakeId matches
            if ($cakeId && $cakeId == $promocode->product_id) {
                $discountValue = $this->calculateDiscount($promocode, $total);
            }
        } else {
            // If the promo code is not product-specific, calculate the discount
            if ($isValidFrom && $isValidTo) {
                $discountValue = $this->calculateDiscount($promocode, $total);
            }
        }
    
        // Ensure the discount does not exceed the total amount
        if ($discountValue > $total) {
            $discountValue = $total;
        }
    
        // Return the result
        return $discountValue;
    }
    

    private function calculateDiscount($promocode, $total)
    {
        if ($promocode->type == "flat") {
            return $promocode->value;
        } elseif ($promocode->type == "percentage") {
            return round(($total * $promocode->value) / 100, 2);
        }
    
        return 0;
    }
    private function processPackagePurchase($order)
    {
        $xmlgenerate = true;
        if ($xmlgenerate) {
            $data['customer'] = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();
            Log::info("Customer", [$order->order_id]);
            
            $pdf = (new OrderController())->downloadOrderPdf($order->order_id, true);
            $invoice_url = env('APP_URL') . $pdf;
            Log::info("Order", [$invoice_url]);
            
            // Fetch customer tokens for notifications
            $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
            Log::info("Customer Tokens", [$sendData['customer_tokens']]);
            
            if (empty($sendData['customer_tokens'])) {
                Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                return $this->sendOk($data, 'Package subscribed, but no customer tokens found for notification.', '302');
            }
            
            // Prepare notification message
            $package_name = $order['orderitems'][0]['item_name'];
            $customer_name = $data['customer']['userprofile']['name'];
            $invoice_no = $order->order_id;
            $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
            $customer_care_email = "info@shagfapp.com";
            
            $message = ($data['customer']['userprofile']['language'] == 'ar') ?
                "مرحبًا $customer_name. شكرًا لشرائك مجموعة $package_name. رقم الفاتورة الخاصة بك هو $invoice_no ($invoice_url_short). لأي مساعدة يرجى الاتصال بنا على $customer_care_email." :
                "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no. For any assistance please contact us at $customer_care_email.";
            
            // Prepare notification data
            $customerProfile = $data['customer']['userprofile'];
            $sendData['sms'] = $customerProfile['sms_notify'];
            $sendData['email'] = $customerProfile['email_notify'];
            $sendData['push'] = $customerProfile['push_notify'];
            $sendData['customer'] = $data['customer'];
            $sendData['message'] = $message;
            $sendData['subject'] = "Shagf - Package Subscribe";
            
            if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                $data['notifications'] = (new CommonController())->SendNotification($sendData);
            }
            
            // Send admin notification
            try {
                $user_id = $order->user_id;
                $customer_email = $data['customer']['email'];
                $customer_mobile = $data['customer']['mobileno'];
                $messageAdmin = "New package ($package_name) purchased by user ($user_id, $customer_name, $customer_email, $customer_mobile).";
                
                $sendDataAdmin['email'] = true;
                $sendDataAdmin['message'] = $messageAdmin;
                $sendDataAdmin['subject'] = "New Order";
                
                (new CommonController())->SendNotificationAdmin($sendDataAdmin);
            } catch (\Exception $e) {
                Log::error('Error sending notification to admin: ' . $e->getMessage());
            }
            
            return $this->sendOk($order, 'Order Added Successfully', '301');
        } else {
            return $this->sendNotOk('Something went wrong', '308');
        }
    }
    
    
    private function handleOnlinePayment($payment_option, $store, $customer, $order, $send_via = 'sms')
    {
        if ($payment_option == "online-payment" && $store->payment_gateway_id == 8) {
            // Check if the payment link is still valid
            if ($order->payment_link_expires_at && Carbon::now()->gt($order->payment_link_expires_at)) {
                return response()->json(['error' => 'Payment link has expired.'], 400);
            }
    
            $paymentLink = $this->generatePaymentLink($order);
    
            if ($send_via == 'email') {
                $this->sendPaymentLinkViaEmail($customer, $paymentLink);
            } elseif ($send_via == 'sms') {
                $this->sendPaymentLinkViaSms($customer, $paymentLink);
            } else {
                Log::error("Invalid send_via option: {$send_via}");
                throw new \Exception("Invalid send_via option. Use 'email' or 'sms'.");
            }
    
            // $this->logPaymentLink($paymentLink);
            return $this->sendPaymentPendingResponse($paymentLink);
            // return response()->json([
            //     'status' => 'pending',
            //     'statuscode' => '308',
            //     'message' => 'Order Added Successfully, Payment pending',
            // ]);
        }
    }
    
    private function generatePaymentLink($order)
    {
         // Generate the payment link

         log::info("payment fatoorah",[ $order->id]);
      $paymentLink = env("APP_URL", 'NULL') . 'myfatoorah?order_id=' . $order->id;
    //   $paymentLink = config('app.url') . '/myfatoorah?order_id=' . $order->id;
    $paymentLink = route('myfatoorah.pay', ['order_id' => $order->id]);

    // Set the expiration time to 48 hours from now
        $expiresAt = Carbon::now()->addHour();

    // Update the order with the expiration time
      $order->payment_link_expires_at = $expiresAt;
      $order->payment_link = $paymentLink;
      $order->save();

     return $paymentLink;
    }
    
    private function sendPaymentLinkViaSms($customer, $paymentLink)
    {
        $customerName = optional($customer->userprofile)->name ?? 'Customer';
        $smsMessage = "Dear {$customerName}, your order has been placed successfully. Please complete your payment using this link: {$paymentLink}. This link is valid for 1 hours.";
    
        $countryCode = optional($customer->countrycode)->country_code ?? '';
        $mobile = $customer->mobileno ?? '';
    
        Log::info('Sending SMS to customer', ['mobile' => $mobile, 'countryCode' => $countryCode, 'customerName' => $customerName]);
        Log::info('SMS Message', ['message' => $smsMessage]);
    
        $mshastra = new MShastra();
        $smsResponse = $mshastra->sendSMS($countryCode, $mobile, $smsMessage, 0);
    
        $this->logSmsResponse($smsResponse, $mobile);
    }
    
    private function sendPaymentLinkViaEmail($customer, $paymentLink)
    {
        $customerEmail = $customer->email ?? '';
        $customerName = optional($customer->userprofile)->name ?? 'Customer';
    
        if (empty($customerEmail)) {
            Log::error("Customer email is missing. Cannot send payment link via email.");
            throw new \Exception("Customer email is missing.");
        }
    
        $Subject = "Complete Your Payment";
        $message = "Dear {$customerName}, your order has been placed successfully. Please complete your payment using this link: {$paymentLink}. This link is valid for 1 hours.";
    
        Log::info('Sending email to customer', ['email' => $customerEmail, 'customerName' => $customerName]);
        Log::info('Email Body', ['body' => $message]);
    
        // Use your email service to send the email
        $emailSent = Mail::to($customerEmail)->send(new PaymentLinkEmail($customerEmail, $message));
    
        if ($emailSent) {
            Log::info("Email sent successfully to {$customerEmail}");
        } else {
            Log::error("Failed to send email to {$customerEmail}");
        }
    }
    private function handleExpiredPaymentLink($order)
    {
         // Regenerate the payment link if it has expired
         if ($order->payment_link_expires_at && Carbon::now()->gt($order->payment_link_expires_at)) {
              $newPaymentLink = $this->generatePaymentLink($order);
              return response()->json(['message' => 'Payment link has expired. A new link has been generated.', 'new_payment_link' => $newPaymentLink], 200);
      }

      return response()->json(['error' => 'Payment link is still valid.'], 400);
    }
    private function logSmsResponse($smsResponse, $mobile)
    {
        if (isset($smsResponse['sms']['err'])) {
            if (empty($smsResponse['sms']['err'])) {
                Log::info("SMS sent successfully to {$mobile}", $smsResponse);
            } else {
                Log::error("Failed to send SMS to {$mobile}", $smsResponse);
            }
        } else {
            Log::error("Invalid SMS response format for {$mobile}", $smsResponse);
        }
    }
    
    private function logPaymentLink($paymentLink)
    {
        Log::info('OrderStoreController - payment URL myfatoorah', ['url' => $paymentLink]);
    }
    
    private function sendPaymentPendingResponse($paymentLink)
    {
        return $this->sendStatus(
            'pending',
            $paymentLink,
            'Order Added Successfully, Payment pending',
            '308'
        );
    }

    public function SellingPackageApplyPromoCode(Request $request)
    {
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,id',
            'package_id' => 'required|exists:cakes,id',
            'promo_code' => 'required|string' // First validate it's a string
        ]);
    
        $userId = $validatedData['user_id'];
        $cakeId = $validatedData['package_id'];
        $promoCode = $validatedData['promo_code'];
    
        // Check if promo code exists AND is active
        $promocode = PromoCode::where('code', $promoCode)
                             ->where('status', 'active')
                             ->first();
    
        if (!$promocode) {
            return $this->sendNotOk('Invalid or inactive promo code.', 400);
        }
        // Validate promo code dates
        $today = Carbon::now()->toDateString();
        if ($promocode->valid_from > $today || $today > $promocode->valid_to) {
            // return response()->json(['status' => 'error', 'message' => 'Promo code is expired or not yet active.'], 304);
            return $this->sendNotOk('Promo code is expired or not yet active', 404);
        }

        // Check if promo code usage limit is exceeded
        $used_count = Order::where('user_id', $userId)
            ->where('discount_code', $promocode->code)
            ->where('order_status_id', '<>', 0)
            ->count();

        if ($used_count >= $promocode->no_of_times) {
            // return response()->json(['status' => 'error', 'message' => 'Promo code usage limit reached.'], 306);
            return $this->sendNotOk('Promo code usage limit reached', 404);
        }

        // Check if promo code is applicable to the package
        $isPromoApplicable = Cakepromocodeproduct::where('cake_id', $cakeId)
            ->where('promo_code_id', $promocode->id)
            ->exists();

        if (!$isPromoApplicable) {
            // return response()->json(['status' => 'error', 'message' => 'Promo code is not applicable for this package.'], 400);
            return $this->sendNotOk('Promo code is not applicable for this package', 404);
        }

        // Fetch product price
        $product_item = Cake::find($cakeId);
        $product_addon = ProductAddon::where('cake_id', $cakeId)->first();

        if (!$product_item || !$product_addon) {
            // return response()->json(['status' => 'error', 'message' => 'Package or price not found.'], 404);
            return $this->sendNotOk('Package or price not found', 204);
        }

        $total_amount = $product_addon->price;

       

        // Calculate discount
        $discountValue = $this->getPromocodeDiscount($promocode->id, $total_amount, $cakeId);
        Coupontrack::create([
            'user_id'       => $userId,
            'promo_code_id' => $promocode->id,
            'product_id'    => $cakeId,
        ]);

        // Return response with details
      return response()->json([
            'status' => 'success',
            'message' => 'Promo code applied successfully.',
            'data' => [
                'package_id' => $product_item->id,
                'package_name' => $product_item->title,
                'price_before_discount' => $total_amount,
                'discount_value' => $discountValue,
                'price_after_discount' => $total_amount - $discountValue,
                'promo_code' => $promocode->code,
            ]
        ]);


     
    }


    public function PendingSellingPackage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id'
        ]);
    
        // if ($validator->fails()) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Validation error',
        //         'errors' => null
        //     ], 400);
        // }
    
        $orders = Order::where('user_id', $request->user_id)
        ->where('order_status_id', 0)
        ->where('payment_status_id', 1)
        ->whereNotNull('payment_link')
        ->with('paymentStatus:id,title') 
        ->select([
            'id',
            'total_price',
            'payment_link',
            'payment_status_id',
        ])
        ->orderBy('created_at', 'desc')
        ->get();
    
    if ($orders->isEmpty()) {
        return response()->json([
            'success' => true,
            'message' => 'No pending selling packages found',
            'data' => []
        ]);
    }
    
    // Format data to include status name directly
    $formattedOrders = $orders->map(function ($order) {
        return [
            'payable_amount' => $order->total_price,
            'paymentLink' => $order->payment_link,
            'payment_status' => $order->paymentStatus ? $order->paymentStatus->title : null,
        ];
    });
    
    return response()->json([
        'success' => true,
        'message' => 'Pending selling packages retrieved successfully',
        'data' => $formattedOrders
    ]);
    
    }



    public function downloadExcel(Request $request,$date_check)
    {


        if( $date_check=='tomorrow'){
            $date=Carbon::tomorrow()->format('Y-m-d');
          }elseif($date_check=='yesterday'){
              $date=Carbon::yesterday()->format('Y-m-d');
  
          }else{
              $date=Carbon::now()->format('Y-m-d');
  
          }
        $data = Order::with('orderstatus', 'orderitems.order_item_addon_relation'
        , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')
        ->whereIn('orders.order_status_id', [1,2,3,4])
        // ->whereDate('created_at', '>=', $startDate)
       //  ->where('id', '=', 41)
        ->whereDate('schedule_date', $date)
        ->get();
            // ->map(function ($item) {
            //     return get_object_vars($item);
            // });

        return Excel::create('ODDS', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
                $sheet->cell('A1', function ($cell) {$cell->setValue('Order ID');});
                $sheet->cell('B1', function ($cell) {$cell->setValue('Order Date');});
                $sheet->cell('C1', function ($cell) {$cell->setValue('Payment Mode');});
                $sheet->cell('D1', function ($cell) {$cell->setValue('Schedule Date');});
                $sheet->cell('E1', function ($cell) {$cell->setValue('Schedule Time');});
                $sheet->cell('F1', function ($cell) {$cell->setValue('Status');});
                $sheet->cell('G1', function ($cell) {$cell->setValue('customer name');});
                $sheet->cell('H1', function ($cell) {$cell->setValue('customer mobile');});
                $sheet->cell('I1', function ($cell) {$cell->setValue('Area');});
                $sheet->cell('J1', function ($cell) {$cell->setValue('customer address');});
                $sheet->cell('K1', function ($cell) {$cell->setValue('Category');});
                $sheet->cell('L1', function ($cell) {$cell->setValue('Description');});
                $sheet->cell('M1', function ($cell) {$cell->setValue('Rate');});
                $sheet->cell('N1', function ($cell) {$cell->setValue('Unit');});
                $sheet->cell('O1', function ($cell) {$cell->setValue('Qty');});
                $sheet->cell('P1', function ($cell) {$cell->setValue('Amount');});
                $k=2;
                 if (!empty($data)) {
                    foreach ($data as $key => $value) {
                        foreach ($value->orderitems as $key1 => $orderitem){
                        foreach ($orderitem->order_item_addon_relation as $singleOption){
                          
                        $i=$k++;
                      //  Log::info($value['order_id']);
                     //  Log::info( $i );
                        $sheet->cell('A' . $i, $value['order_id']);
                        $sheet->cell('B' . $i, $value['date_of_purchase']);
                        $sheet->cell('C' . $i, $value['payment_option']);
                        $sheet->cell('D' . $i, $value['schedule_date']);
                        $sheet->cell('E' . $i, $value['schedule_from']);
                        $sheet->cell('F' . $i, ($value->orderstatus)?$value->orderstatus->title:'');
                        $sheet->cell('G' . $i, $value['name']);
                        $sheet->cell('H' . $i, $value['mobile']);
                        $sheet->cell('I' . $i,$this->userArea($value['user_id']));
                        $sheet->cell('J' . $i, $value['flat_name'].''.$value['building'].''.$value['landmark'].''.$value['mobile']);
                        $sheet->cell('K' . $i, $this->productCategory($orderitem->product_id));
                        $sheet->cell('L' . $i, $orderitem->item_name);
                        $sheet->cell('M' . $i, ($singleOption->qty!=0 &&$singleOption->price!=0)?$singleOption->price/$singleOption->qty:'');
                        $sheet->cell('N' . $i, $singleOption->title);
                        $sheet->cell('O' . $i, $singleOption->qty);
                        $sheet->cell('P' . $i, $singleOption->price);
                        
                    }
                }
            }
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function orderStoreWithCustomization(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'payment_option' => 'required',
            'transaction_type'                         => 'required|in:takeaway,delivery',
            // 'user_address_id'                         => 'required|integer',
            'total_price' => 'required|numeric',
            'schedule_date' => 'required_if:transaction_type,==,delivery',
            'schedule_from' => 'required_if:transaction_type,==,delivery',
            'schedule_to' => 'required_if:transaction_type,==,delivery',
            // 'order_items.*.quantity'                 => 'required',
            // 'order_items.*.product_id'                 => 'required|integer',
            // 'order_items.*.quantity'                 => 'required',

            'store' => 'required',


            'pick_up_time' => 'required_if:transaction_type,==,takeaway',
            'instant_delivery' => 'required|in:yes,no',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $total_price = round($request->total_price, 2);
        $attributeAmount = "0";
        $productQtyPrice = '0';
        $addonPriceQty = '0';
        $remarks = "";
        $data_array=array();
        if (isset($request->remarks)) {
            $remarks = $request->remarks;
        }
        $order_items = $request->order_items;
        $is_favorite = $request->is_favorite;
        $product_total = "0";
        $payment_option = $request->payment_option;
        $addess_id = $request->user_address_id;
        $discount_id = "0";
        $discount_value = "0";
        if ($request->promo_code_id) {
            $promo_code_id = $request->promo_code_id;
        }
        if ($request->promo_code_value) {
            $promo_code_value = round($request->promo_code_value, 2);
        }
        $instant_delivery_charge = "0";

        //  $delivery    =  Settings::where('attribute_name','Delivery Charge')->first();
        $user1 = JWTAuth::parseToken()->toUser();


        if ($request->transaction_type && $request->transaction_type == "takeaway") {
            $delivery_charge = "0";
        } else {
            $default_address = $user1->user_address->find($request->user_address_id);

            //  dump($default_address->areaDetails()->exists()) ;
            // if (!$default_address->areaDetails()->exists()) {
            //     return  $this->sendNotOk("Sorry, Delivery not available to your location", 606);
            // }
            $delivery_charge1 = $default_address->areaDetails;




            if (!$delivery_charge1) {
                $delivery_charge = "0";
            } else {
                $delivery_charge = $delivery_charge1->charge;
            }
        }



        // return $delivery_charge1;

        /* Loop for order items*/
        $addon_point_total=0;
        foreach ($order_items as $order_item) {
            $product_item = Cake::find($order_item['product_id']);
           // dd( $product_item );
           Log::info('order_item', [$order_item]);
           Log::info('product_item', [$product_item]);
           
           if($product_item) {
                $itermideateProductQtyPrice = $product_item->price * $order_item['quantity'];
            $productQtyPrice = $productQtyPrice + $itermideateProductQtyPrice;
            $order_item_lists = $order_item['order_item_list'];
            $order_item_addons = $order_item['order_item_addon'];

            /* Check for order addons*/
           
            if ($order_item_addons) {

                /* Loop for order addons*/
              //  Log::info( $addon_point_total);

                foreach ($order_item_addons as $order_item_addon) {
                    $addon = ProductAddon::find($order_item_addon['addon_id']);
                    $addonIntermediate = $addon->price * $order_item_addon['quantity'];
                    $addonPriceQty = $addonPriceQty + $addonIntermediate;
                    $addon_point_total=$addon_point_total+ $addon->points;
                    Log::info( $addon_point_total);
                }
          
             
            }  
           }
            

            /* Loop for order order item list*/

            foreach ($order_item_lists as $order_item_list) {
                $order_item_list_attributes = $order_item_list['order_item_list_attributes']; //return $order_item_list_attributes;
                if ($order_item_list_attributes) {

                    /* Loop for order order item list atttributes*/

                    foreach ($order_item_list_attributes as $order_item_list_attribute) {
                        $order_item_list_attribute_values = $order_item_list_attribute['order_item_list_attribute_values'];

                        /* Loop for order order item list atttribute values*/

                        foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                            $product_attribute_value = ProductItemAttributeValue::find($order_item_list_attribute_value['item_list_attribute_value_id']);
                            $intermediate = $order_item_list_attribute_value['quantity'] * $product_attribute_value->price;
                            $attributeAmount = $attributeAmount + $intermediate;

                        }

                    }

                }

            }

        }

        $product_total = $productQtyPrice + $attributeAmount + $addonPriceQty;
        if($product_total < 10) {
            return $this->sendNotOk('Minimum order amount should be 200', '305');
        }

        if ($payment_option == "cash on delivery") {
            $calculated_amount = round($product_total + $delivery_charge, 2);
        }
        if ($payment_option == "collect") {
            $calculated_amount = round($product_total, 2);
        }
        if ($payment_option == "online payment") {
            $calculated_amount = round($product_total + $delivery_charge, 2);
        }

        if ($payment_option == "online payment") {
            $calculated_amount = round($product_total + $delivery_charge, 2);
        }

        if ($request->instant_delivery == "yes") {
            $instant_delivery  =  Settings::where('attribute_name','instant_delivery_charge')->first();
            $instant_delivery_charge = $instant_delivery->attribute_value;
            $calculated_amount        = $calculated_amount + $instant_delivery_charge;
        }

        //  Promo code : added on 11/04/2019
        if ($request->promo_code_id) {
            $promocode = PromoCode::where('status', 'active')
                ->find($promo_code_id);
            if (!$promocode) {
                return $this->sendNotOk('Invalid promo code id', '412');
            }
            $to = Carbon::now();
            $today = $to->toDateString();
            $valid_from_result = $promocode->valid_from > $today;

            if ($valid_from_result) {
                return $this->sendNotOk('Invalid promo code', '304');
            }
            $valid_to_result = $today > $promocode->valid_to;
            if ($valid_to_result) {
                return $this->sendNotOk('Promo code expired', '305');
            }

            //      if($valid_to_result){
            //         return  $this->sendNotOk('Promo code expired','307');
            //  }
            $no_of_times = $promocode->no_of_times;
            $user1 = JWTAuth::parseToken()->toUser();
            $used_count = Order::where('user_id', $user1->id)
                ->where('discount_code', $promocode->code)
                ->where('order_status_id', '<>', 0)
                ->count();
            if ($used_count >= $no_of_times) {
                return $this->sendNotOk('Promo code has already been used', '306');
            }

            if ($promocode->type == "flat") {
                $discount_value = $promocode->value;
            }
            if ($promocode->type == "percentage") {
                $intermediate = $calculated_amount * $promocode->value;
                $discount_value = round($intermediate / 100, 2);
                // $discount_value = $intermediate/100;
            }
            
            

            if ($promo_code_value != $discount_value) {
                Log::info("discounted " . $promo_code_value . ' ' . $discount_value);
            }
            $calculated_amount = $calculated_amount - $discount_value;
            $discount_id = $promocode->code;
        }

       Log::info("total " . $calculated_amount . ' ' . $total_price);
        Log::debug("calc amount " . $calculated_amount);
        if($request->wallet=="YES"){
            $wallet_balance=0;
            $wallet_amount=User_profile::where('user_id',Auth::user()->id)->first();
            if($wallet_amount->wallet){
                $amount = round(( $wallet_amount->wallet > $calculated_amount )? $calculated_amount :$calculated_amount- $wallet_amount->wallet, 2);
                $wallet_balance = round(($wallet_amount->wallet < $calculated_amount )? 0 :$wallet_amount->wallet - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $wallet_balance);
                $calculated_amount = round(($wallet_amount->wallet > $calculated_amount )? 0 :$calculated_amount- $wallet_amount->wallet, 2);
                Log::debug("calc amount new " . $calculated_amount);
            }
          
        }
       
       //return $calculated_amount . ' ' . $total_price;
       ///VALUE CARD CHECK
       if($request->value_card=="YES"){
        $card_data=Card::where('user_id',Auth::user()->id)->first();
        
        $amount = round(($card_data->balance > $calculated_amount )? $calculated_amount :$calculated_amount- $card_data->balance, 2);;
        $card_balance = round(($card_data->balance < $calculated_amount )? 0 :$card_data->balance - $calculated_amount, 2);
        Log::debug("amounts " . $amount . " + " . $card_balance);
        $calculated_amount = round(($card_data->balance > $calculated_amount )? 0 :$calculated_amount- $card_data->balance, 2);
        Log::debug("calc amount new " . $calculated_amount);
        
      
    } Log::debug("req amount " . $total_price);
        if ($calculated_amount == $total_price) {
           Log::debug("price mismatch " . $total_price); 
        }
        //if ($calculated_amount == $total_price) {
            $user = JWTAuth::parseToken()->toUser();

            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();
            //  $user_address=User_address::find($addess_id);
            if ($request->transaction_type == "takeaway") {
                $address_flatname = '';
                $building = '';
                $street = '';

                $landmark = '';
                $other_details = '';
                $address_type = '';
            }else{
                if (!$default_address) {
                    return $this->sendNotOk('Invalid Address id', '309');
                }

                if ($default_address->user_id != $user->id) {
                    return $this->sendNotOk('No permission', '30');
                }

            $address_flatname = $default_address->flat_name;
            $building = $default_address->building;
            $street = $default_address->street;
            // $address_address = $default_address->address;
            $landmark = $default_address->landmark;
            $other_details = $default_address->other_details;
            $address_type = $default_address->type;
            // $address_mobile = $user_address->mobile;
            $space = " ";

            }





            //  $delivery_address= $address_flatname.$space. $address_address.$space.$landmark.$space. $other_details;

            $order = new Order;
            $order->remarks = $remarks;
            $order->instant_delivery = $request->instant_delivery;
            $order->instant_delivery_charge = $instant_delivery_charge;
            // $order->source = $request->source;
            $order->transaction_type = $request->transaction_type;
            if ($request->transaction_type=="takeaway") {
                $order->pick_up_time = $request->pick_up_time;
            } else {
                $order->schedule_date = $request->schedule_date;
                $order->schedule_from = $request->schedule_from;
                $order->schedule_to = $request->schedule_to;
            }
            if ($request->wallet=="YES") {
                $order->wallet ="YES";
            } else {
                $order->wallet = "NO";
               
            }

            if ($payment_option == "cash on delivery") {
                $order->order_status_id = 1;
            } elseif ($payment_option == "online payment") {
                $order->order_status_id = 0;
            }
            $current_timestamp = Carbon::now()->timestamp;
            $generated_order_id = "FS" . $current_timestamp . rand(100000, 999999);
            //  $generated_order_id = "AE".date("Ymdhs").rand(10,99);
            $order->order_id = $generated_order_id;
            $order->total_price = $calculated_amount;
            $order->actual_total = $calculated_amount + $discount_value;
            $order->payment_option = $payment_option;
            $order->address_type = $address_type;
            $order->is_favorite = $is_favorite;
            $order->date_of_purchase = $date_of_purchase;
            $order->name = $user1->userprofile->name;
            //  $delivery_charge    =  Settings::where('attribute_name','Delivery Charge')->first();
            $order->delivery_charge = $delivery_charge;
            // $order->address=$address_address;
            $order->landmark = $landmark;
            $order->building = $building;
            $order->street = $street;
            $order->address_other_details = $other_details;
            $order->flat_name = $address_flatname;
            $order->mobile = $user->countrycode->country_code . $user->mobileno;

            $store = Branch::find($request->store);
            if (!$store) {
                return   $this->sendNotOk('Invalid Store',54);
            }
            $order->store_id = $store->id;
            $order->store_name = $store->title;
            if ($payment_option == "cash on delivery") {
                $order->payment_status_id = "7";
            }

            if ($payment_option == "online payment") {
                $order->payment_status_id = "1";
            }
            $order->discount_code = $discount_id;
            $order->discount_price = $discount_value;
               /////////////07-03-2022------------value plus add card
               if($request->value_card =="YES"){
                //   $amount=0;
                //   $card_data=Card::where('user_id',Auth::user()->id)->first();
                //   $card_balance=$card_data->balance;//card balance in db
                //   if($card_balance< $total_price){
                          
                //       $card_balance=  (float)$total_price-$card_data->balance;
                //       $amount= $total_price-$card_balance;
                //       $card_balance=0;
                //   }
                //   else{
                //       $card_balance=  $card_balance- $total_price;//
                //       $amount=$total_price;
                //   }
                
            
                      $otp=$request->otp;
       
                      $user= User::find(Auth::user()->id);
                    
              
                    
                    //  $card_check=Card::where('card_no', $card_no)->where('card_uuid',$card_uuid)->first();
                   
                     
                    $otp_exist = (new \App\Helpers\Msg91)->verifyOtp($mobileno,$user->country_code_id ,$otp);

                    if ($otp_exist['status'] == "smserror") {
                        return $this->sendNotOk('Invalid OTP', '303');
                    }else{
        
                          
                       $card_data->balance= $card_balance;
                       $card_data->save();
                       $redeem_log=new RedeemLog();
                       $redeem_log->card_id= $card_data->id;
                       $redeem_log->amount=$amount;
                       $redeem_log->user_id=Auth::user()->id;
                       $redeem_log->outlet_code=($request->outlet_code)?$request->outlet_code:Null;
                       $redeem_log->created_on=Carbon::now();
                       $redeem_log->method='deduct';
                       $redeem_log->type='value_plus_card';
                       $redeem_log->mode=$request->source;
                       $redeem_log->invoice_no=$generated_order_id;
                       $redeem_log->save();
                      }
                   
               }
               if($request->value_card=="YES"){
                   $order->value_card_amount =$amount;
       
               }
       /////////////////////////////////////////// 
            // $order->total_price=$calculated_amount;
            if ($user->orders()->save($order)) {
                $data_array['points']= $addon_point_total;
                $data_array['id']=  $order->id;
                $data_array['order_id']= $order->order_id;
                if($request->wallet=="YES" && $payment_option == "cash on delivery"){
                    $user_profile_wallet=User_profile::where('user_id',Auth::user()->id)->first();
                    $point_log_amount=($user_profile_wallet->wallet>$wallet_balance)?$user_profile_wallet->wallet-$wallet_balance:$wallet_balance-$user_profile_wallet->wallet;
                    LoyaltyPointsLog::Create(
                        [
                            'user_id'           => Auth::user()->id,
                            'type'            => 'redeem',
                            'order_id'            => $order->id,
                            'points'  => "-".$point_log_amount,
                            'created_on'  => date("Y-m-d H:i:s")
                        ]
                    );   
                    
                    $user_profile_wallet->wallet= $wallet_balance;
                    $user_profile_wallet->save();
                  
                }
                if( $payment_option == "cash on delivery"){
                 LoyaltyPointsLog::Create(
                     [
                         'user_id'           => Auth::user()->id,
                         'type'            => 'purchase',
                         'order_id'            => $order->id,
                         'points'  => $addon_point_total,
                         'created_on'  => date("Y-m-d H:i:s")
                     ]
                 );
                 $user_profile=User_profile::where('user_id',Auth::user()->id)->first();

                $user_profile->wallet= $user_profile->wallet+$addon_point_total;
                $user_profile->save();
                }
                $st_track = new Order_status_track;
                $st_track->order_status_id = $order->order_status_id;
                $st_track->updated_user_id = $user1->id;
                $order->orderStatusTrack()->save($st_track);                

                foreach ($order_items as $order_item) {
                    $product_item = Cake::find($order_item['product_id']);
                    if($product_item) {
                    $ordered_item = new Order_item;
                    $ordered_item->item_name = $product_item->title;
                    $ordered_item->code = $product_item->code;
                    $ordered_item->product_id = $product_item->id;
                    $ordered_item->description = $product_item->description;
                    $ordered_item->qty = $order_item['quantity'];
                    $ordered_item->price = $order_item['quantity'] * $product_item->price;
                    $itemImage = $product_item->image;

                    $imageName = $product_item->image;

                    $ordered_item->image = $imageName;

                    $order_item_save = $order->orderitems()->save($ordered_item);

                    if (!$order_item_save) {
                        return $this->sendNotOk('Something went wrong', '30');
                    }

                    if ($order_item['order_item_addon']) {
                        $order_addons = $order_item['order_item_addon'];
                        foreach ($order_addons as $order_addon) {
                            $addon = ProductAddon::with('addon_details')
                                ->find($order_addon['addon_id']);
                            // return $addon;
                            $ordered_addon = new OrderItemListAddon;
                            $ordered_addon->title = $addon->addon_details->title;

                            // $ordered_addon->code =  $addon->addon_details->code;
                            $ordered_addon->code = $addon->code;
                            $ordered_addon->qty = $order_addon['quantity'];
                            $ordered_addon->price = $addon->price * $order_addon['quantity'];
                            $order_item_save->order_item_addon_relation()->save($ordered_addon);

                        }
                    }

                    if ($order_item['order_item_list']) {
                        $order_item_lists = $order_item['order_item_list'];
                        foreach ($order_item_lists as $order_item_list) {
                            $ordered_item_list = new OrderItemList;
                            $product_item_list = ProductItem::with('item_details')
                                ->find($order_item_list['item_list_id']);

                            $ordered_item_list->title = $product_item_list->item_details->title;
                            $ordered_item_list->code = $product_item_list->item_details->code;
                            $ordered_item_list->qty = $order_item_list['quantity'];
                            $order_item_list_save = $order_item_save->order_item_list_relation()->save($ordered_item_list);
                            if ($order_item_list['order_item_list_attributes']) {
                                $order_item_list_attributes = $order_item_list['order_item_list_attributes'];
                                foreach ($order_item_list_attributes as $order_item_list_attribute) {
                                    $product_item_list_attribute = ProductItemAttribute::with('attribute_details')
                                        ->find($order_item_list_attribute['item_list_attribute_id']);
                                    $ordered_item_list_attribute = new OrderItemListAttribute;
                                    $ordered_item_list_attribute->title = $product_item_list_attribute->attribute_details->title;
                                    $order_item_list_attribute_save = $order_item_list_save->order_item_list_attribute_relation()->save($ordered_item_list_attribute);

                                    if ($order_item_list_attribute['order_item_list_attribute_values']) {
                                        $order_item_list_attribute_values = $order_item_list_attribute['order_item_list_attribute_values'];
                                        foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                                            $ordered_item_list_attribute_value = new OrderItemListAttributeValue;
                                            $product_item_list_attribute_value = ProductItemAttributeValue::with('attribute_value_details')
                                                ->find($order_item_list_attribute_value['item_list_attribute_value_id']);
                                            $ordered_item_list_attribute_value->title = $product_item_list_attribute_value->attribute_value_details->title;
                                            $ordered_item_list_attribute_value->code = $product_item_list_attribute_value->attribute_value_details->code;
                                            $ordered_item_list_attribute_value->qty = $order_item_list_attribute_value['quantity'];
                                            $ordered_item_list_attribute_value->price = $product_item_list_attribute_value->price * $order_item_list_attribute_value['quantity'];
                                            $order_item_list_attribute_value_save = $order_item_list_attribute_save->order_item_list_attribute_value_relation()->save($ordered_item_list_attribute_value);

                                        }
                                    }

                                }

                            }

                        }

                    }
                    }

                }

                //Notification

                if ($order) {
                    if ($payment_option == "cash on delivery") {

                        //sms
                        // $fullMobNo = 9744536000;
                        // $mesg = "New order  ".$order->order_id ." is placed";
                        // $result = (new CommonController)->sendOrderSMS($fullMobNo, $mesg);
                        //  $xmlgenerate = true;
                        $NotTitle = 'Order Status';
                        $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been  Placed';

                        $notification = new Notification;
                        $notification->title = $NotTitle;
                        $notification->type = 'order';
                        $notification->common_id = $order->id;
                        $notification->description = $Notmessage;
                        $notification->date_of_notification = $date_of_purchase;
                        $notification->image = $imageName;

                        $notification->status = 'unread';
                        $notificationCreate = $user->notifications()->save($notification);

                        $androidTokens = Device_token::where('user_id', $user->id)
                            ->where('device', 'android')
                            ->first();

                        if ($androidTokens) {
                            $fields['registration_ids'][] = $androidTokens->token;
                            Log::info("Order Status", [$androidTokens->token]);

                            $fields['data']['title'] = $NotTitle;
                            $fields['data']['message'] = $Notmessage;
                            // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                            $fields['data']['type'] = 'order';
                            $fields['data']['id'] = $notificationCreate->id;
                            $fields['data']['order_id'] = $order->id;
                            $fields['data']['user_id'] = $user->id;

                            // dump($fields);

                            $url = 'https://fcm.googleapis.com/fcm/send';

                            //building headers for the request
                            $headers = array(
                                'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
                                'Content-Type:  application/json'
                            );

                            //Initializing curl to open a connection
                            $ch = curl_init();

                            //Setting the curl url
                            curl_setopt($ch, CURLOPT_URL, $url);

                            //setting the method as post
                            curl_setopt($ch, CURLOPT_POST, true);

                            //adding headers
                            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                            //disabling ssl support
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                            //adding the fields in json format
                            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

                            //finally executing the curl request
                            $result6 = curl_exec($ch);

                            // print_r($result6);

                            if ($result6 === false) {
                                $json['fcm'] = curl_error($ch);
                            }

                            //Now close the connection
                            curl_close($ch);
                        }

                        $iosTokens = Device_token::where('user_id', $user->id)
                            ->where('device', 'ios')
                            ->first();

                        if ($iosTokens) {
                            $iosfields['registration_ids'][] = $iosTokens->token;
                            Log::info("Order Status", [$iosTokens->token]);

                            $iosfields['notification']['body'] = $Notmessage;
                            $iosfields['notification']['title'] = $NotTitle;

                            $iosfields['data']['title'] = $NotTitle;
                            $iosfields['data']['message'] = $Notmessage;
                            $iosfields['data']['type'] = 'order';
                            $iosfields['data']['id'] = $notificationCreate->id;
                            $iosfields['data']['order_id'] = $order->id;
                            $iosfields['data']['user_id'] = $user->id;

                            $urlios = 'https://fcm.googleapis.com/fcm/send';

                            //for android

                            //building headers for the request
                            $headersios = array(
                                'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
                                'Content-Type:  application/json',
                            );

                            //Initializing curl to open a connection
                            $chios = curl_init();

                            //Setting the curl url
                            curl_setopt($chios, CURLOPT_URL, $urlios);

                            //setting the method as post
                            curl_setopt($chios, CURLOPT_POST, true);

                            //adding headers
                            curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
                            curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

                            //disabling ssl support
                            curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

                            //adding the fields in json format
                            curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

                            //finally executing the curl request
                            $result67 = curl_exec($chios);
                            //   print_r($result67);
                            if ($result67 === false) {
                                $json['fcm'] = curl_error($chios);
                            }

                            //Now close the connection
                            curl_close($chios);
                        }

                         $managerNotification = (new NotificationController)->sendNotificationToManager($order->id,$imageName);

                        // $xmlgenerate = (new CommonController)->xmlGenerate($order->id);
                        if (true) {
                            //  $urlfrom = Storage::url('/xml/'.$order->order_id.'.xml');
                            // $old_path = public_path().'/xml/'.$order->order_id.'.xml';
                            // $new_path = public_path().'/js/'.$order->order_id.'.xml';
                            // Storage::disk('videos')->move($old_path, $new_path);
                            // $move = File::move($old_path, $new_path);
                            $cartProducts=CartGroup::where('user_id',$user->id)->delete();
                            return $this->sendOk( $data_array, 'Order Added Successfully', '301');
                        } else {
                            return $this->sendNotOk('Something went Wrong', '308');
                        }
                    } else if ($payment_option == "online payment") {
                        if($user1->countrycode->paymentGatewayData->name =='stripe'){
                            return StripePayment::stripeIntent( $order->id,$user1);
                        }else if($user1->countrycode->paymentGatewayData->name =='razorpay'){

                            return RazorpaySdk::razorpayIntent( $order->id,$user1);

                        }else if($user1->countrycode->paymentGatewayData->name =='network_payment'){

                            return NetworkPayment::networkPaymentIntent( $order->id,$user1);

                        }
                        
                        else{

                            return $this->sendStatus('pending', $order->id, 'Order Added Successfully,Payment pending', '308');

                        }
                        //return redirect()->route('processPayment',$order->id);
                    }

                }

            }

        //}

        //return $this->sendNotOk('Total Price Mismatch', '303');

        // return $order_items['0'];

    }

    /**
     * List all orders of a purticular user
     * URL: http://localhost:8003/api/listOrders
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function listOrders()
    {
        $user = JWTAuth::parseToken()->toUser();

        $user_orders = Order::with('orderstatus:id,title',
            'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id',
            'orderitems.order_item_addon_relation:id,order_item_id,title,qty,price,code',
            'orderitems.order_item_list_relation:id,order_item_id,title,qty,code',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation:id,order_item_list_id,title',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation:id,order_item_list_attribute_id,title,qty,price,code')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'date_of_purchase', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total','schedule_date','schedule_from','schedule_to')
            ->where('user_id', $user->id)
            ->orderBy('id', 'DESC')
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }

    /**
     * Display a listing of the food banners
     *
     *
     * URL: http://localhost:8003/api/listOnGoingOrders
     *
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */

    public function listOnGoingOrders(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();

        // $user_orders =  Order::with('orderstatus')
        // ->where('user_id',$user->id)
        // ->where('order_status_id','!=','5')
        // ->orwhere('order_status_id','!=','6')

        // ->orderBy('id','DESC')
        // ->get();
        
       $lang = optional($user->userprofile)->language ?? 'en';

        // $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
        //     ->with('orderitems.product', 'orderitems.product.categories')
        //     ->with(['branch.city.country'])
        //     ->with('payment_details')
        //     ->where('user_id', '=', $user->id)->whereIn('order_status_id', [1,3, 4,2])
        //     ->whereNull('refund_status')
        //     ->where('expiry_date', '>=', Carbon::today())
        //     ->orderBy('id', 'DESC')
        //     ->get();

       $user_orders = Order::with([
                'orderstatus:id,title',
                'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id',
                'orderitems.product',
                'orderitems.product.categories',
                'branch.city.country',
                'payment_details'
            ])
            ->where('user_id', $user->id)
            ->whereNull('refund_status')
            ->where('expiry_date', '>=', Carbon::today())
            ->whereIn('order_status_id', [1, 2, 3, 4])
            ->whereIn('payment_status_id', [2, 7])
            ->orderBy('id', 'DESC')
            ->get();

        if ($user_orders->isEmpty()) {
            $berror1 = $this->getTranslations($page_id = 'page16', $label = 'berror1', $lang);
            return $this->sendOk([],$berror1, '200');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }
/**
 * Display a listing of the food banners
 *
 *
 * URL: http://localhost:8003/api/listPastOrders
 *
 * METHOD: GET
 *
 * @return \Illuminate\Http\Response
 */

    public function listPastOrders()
    {
        $user = JWTAuth::parseToken()->toUser();

        // $user_orders =  Order::with('orderstatus')
        // ->where('user_id',$user->id)
        // ->where('order_status_id','!=','5')
        // ->orwhere('order_status_id','!=','6')

        // ->orderBy('id','DESC')
        // ->get();
        
        $lang = $user->userprofile->language;

        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            // ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'date_of_purchase', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at','schedule_date','schedule_from','schedule_to')
            ->with(['branch.city.country'])
            ->with('orderitems.product', 'orderitems.product.categories')
            ->where('user_id', '=', $user->id)->whereIn('order_status_id', [1,2,3,4,5,6])
            ->where('expiry_date', '<=', Carbon::today())
            ->orderBy('id', 'DESC')
            ->get();
        if ($user_orders->isEmpty()) {
            $berror1 = $this->getTranslations($page_id = 'page16', $label = 'berror1', $lang);
            return $this->sendOk([],$berror1, '200');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }

/**
 * Display a listing of the food banners
 *
 *
 * URL: http://localhost:8003/api/listFavoriteOrders
 *
 * METHOD: GET
 *
 * @return \Illuminate\Http\Response
 */

    public function listFavoriteOrders()
    {
        $user = JWTAuth::parseToken()->toUser();

        // $user_orders =  Order::with('orderstatus')
        // ->where('user_id',$user->id)
        // ->where('order_status_id','!=','5')
        // ->orwhere('order_status_id','!=','6')

        // ->orderBy('id','DESC')
        // ->get();

        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'date_of_purchase', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at','schedule_date','schedule_from','schedule_to')
            ->where('user_id', '=', $user->id)->where('is_favorite', 'yes')
            ->whereIn('order_status_id', [1, 4, 5, 6])
            ->orderBy('id', 'DESC')
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }

    /**
     * List an orders of a purticular user
     * URL: http://localhost:8003/api/listOrderbyID/{id}
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function listOrderbyID($id)
    {
        $user = JWTAuth::parseToken()->toUser();

        $user_orders = Order::with('orderstatus:id,title', 'branch:id,title,currency',
            'serviceProvider.serviceProviderProfile','teacher.teacher',
            'orderitems',
            'singleSession',
            'orderitems.product',
            'orderitems.product.categories',
            'orderitems.order_item_addon_relation:id,order_item_id,title,qty,price,code',
            'orderitems.order_item_list_relation:id,order_item_id,title,qty,code',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation:id,order_item_list_id,title',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_WithSelected:id,order_item_list_attribute_id,title,qty,price,code',
            'user:id,mobileno', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute','orderitems.order_return_item','orderReturn')
            ->with(['branch.city.country'])
            // ->where('user_id', $user->id)

            // ->select('id', 'user_id', 'order_status_id','orders.assigned_to', 'total_price', 'payment_option', 'date_of_purchase', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'building', 'street', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at','schedule_date','schedule_from','schedule_to', 'transaction_type')
            ->find($id);
            // dd($user_orders);

            // NEW: Calculate freeze_days_count dynamically if order is frozen
            if ($user_orders && $user_orders->freeze_session_status === 'freeze' && $user_orders->freeze_end_date) {
                $today = Carbon::today();
                $freezeEndDate = Carbon::parse($user_orders->freeze_end_date);
                $user_orders->freeze_days_count = $freezeEndDate->gte($today) ? $today->diffInDays($freezeEndDate) : 0;
                $user_orders->save();
            }
           
            $new_date =  Carbon::parse($user_orders->created_at);
    
           
            
            if(!empty($user_orders->orderReturn)){
        

                    $user_orders->return_value = true;
    
            }else{
                if(!$new_date->addDay()->gte(Carbon::now())){

                    $user_orders->return_value = true;
    
                }
                else{
                    $user_orders->return_value = false;
                }
            }
            
            // $user_orders->created_at = Carbon::createFromFormat('Y-m-d H:i:s', $user_orders->created_at)->setTimezone('Asia/Dubai');

           
        if (!$user_orders) {
            return $this->sendNotOk('There is no such orders', '303');
        }
    //    dd($user_orders->orderstatus->title);
    
  
        if ($user_orders->orderstatus) {
            $delivery_boy_details=array();
            if($user_orders->orderstatus->title=="Intransit"){
                $profile = DriverProfile::where('driver_id',$user_orders->assigned_to)->first();
                if(  $profile){
                    $mobile=User::find($user_orders->assigned_to);
                    $delivery_boy_details['name']= $profile->name; 
                    $delivery_boy_details['mobile']= $mobile->mobileno; 
                    $delivery_boy_details['photo']= $profile->photo;
                    $delivery_boy_details['vaccinated']= $profile->vaccinated; 
                    $delivery_boy_details['temperature']= $profile->temperature; 
                    $user_orders->delivery_boy_details=$delivery_boy_details;
                 //   array_push((array)  $user_orders,$delivery_boy_details);
                }
           
            }
        }
       
        if ($user->id != $user_orders->user_id) {
            return $this->sendNotOk('No permission', '301');
        }
        // Calculate remaining days till starting_date if it's in the future
        if (!empty($user_orders->starting_date)) {
            $startingDate = Carbon::parse($user_orders->starting_date);
            $today = Carbon::today();
        
            if ($startingDate->greaterThan($today)) {
                $user_orders->remaining_days_to_start = $today->diffInDays($startingDate);
            } else {
                $user_orders->remaining_days_to_start = 0;
            }
        }

        // $datas=json_encode($user_orders);
        // $data_array=json_decode($datas);
        //  $data_array->new_stuff = $delivery_boy_details;
        //  dd($data_array);
        // array_push( (array)$data_array,$delivery_boy_details);
      
      //  dd($response);
        $user_orders->freeze_days_count = $user_orders->freeze_days_count ?? 0;
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }
    // Track order status
    public function getOrderStatusbyID($id)
    {
        $user = JWTAuth::parseToken()->toUser();

        $user_order_statuses = DB::table('order_status_tracks as ost')
        ->where('ost.order_id', $id)
        ->leftJoin('order_statuses as os', 'os.id', '=', 'ost.order_status_id')
        ->leftJoin('orders as o', 'o.id', '=', 'ost.order_id') 
        ->select('os.title as order_status',
        'o.user_id as user_id',
        'ost.created_at as order_status_updated_at'
        )
        ->get();
        if (!$user_order_statuses) {
            return $this->sendNotOk('There is no such orders', '303');
        }

        if ($user->id != $user_order_statuses[0]->user_id) {
            return $this->sendNotOk('No permission', '301');
        }

        return $this->sendOk($user_order_statuses, 'Order Statuses Fetched Successfully', '302');

    }    

    public function orderItemShow($id)
    {

        $order_details = Order_item::with('options')->find($id);

        if (!$order_details) {
            return $this->sendNotOk('There is no such orders', '303');
        }
        return $this->sendOk($order_details, 'Order Fetched Successfully', '302');

    }

    /**
     * Display a listing of the resource. - Orders
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/orderList
     * METHOD: GET
     *
     */
    public function orderLists()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('order_status_id', [0])
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function ordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('order_status_id', [0])
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function orderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('order_status_id', [0])
            ->orderBy('id', 'DESC')
            ->get();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pendingorderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 0)
            ->where('payment_status_id', 1)
            ->orderBy('id', 'DESC')
            ->get();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pendingorderLists()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 0)
            ->where('payment_status_id', 1)
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pendingordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 0)
            ->where('payment_status_id', 1)
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function cancelledorderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 6)
            ->orderBy('id', 'DESC')
            ->get();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function cancelledorderLists()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 6)
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function cancelledordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 6)
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function ongoingorderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus', 'paymentDetails')
            ->whereIn('order_status_id', [1, 2, 3, 4])
            ->orderBy('id', 'DESC')
            ->get();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function ongoingorderLists(Request $request)
    {
        // $query = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus', 'orderitems.product', 'orderitems.product.categories', 'serviceProvider', 'serviceProvider.serviceProviderProfile', 'paymentDetails','sessions')
        //     ->whereIn('order_status_id', [1, 2, 3, 4, 5]);
        
        $leader = auth()->user();

        // $query = Order::with(
        //     'orderitems',
        //     'orderstatus',
        //     'user.userprofile',
        //     'user.countrycode',
        //     'paymentStatus',
        //     'orderitems.product',
        //     'orderitems.product.categories',
        //     'serviceProvider',
        //     'serviceProvider.serviceProviderProfile',
        //     'paymentDetails',
        //     'sessions'
        // )
        //     ->whereIn('order_status_id', [1, 2, 3, 4, 5]);

       // $query = Order::with(
       //          'orderitems',
       //          'orderstatus',
       //          'user.userprofile',
       //          'user.countrycode',
       //          'paymentStatus',
       //          'orderitems.product',
       //          'orderitems.product.categories',
       //          'serviceProvider',
       //          'serviceProvider.serviceProviderProfile',
       //          'paymentDetails',
       //          'sessions',
       //          'teacherdetail',
       //          'teacher',
       //          'freesessions'
       //      )
       //      ->whereIn('order_status_id', [1, 2, 3, 4, 5])
       //      ->whereIn('payment_status_id', [2, 7]);

        $query = Order::with(
                'orderitems',
                'orderstatus',
                'user.userprofile',
                'user.countrycode',
                'paymentStatus',
                'orderitems.product',
                'orderitems.product.categories',
                'serviceProvider',
                'serviceProvider.serviceProviderProfile',
                'assignedByUser.userprofile',
                'latestTrainerAssignment.assignedByUser.userprofile',
                'paymentDetails',
                'sessions',
                'teacherdetail',
                'teacher',
                'freesessions'
            )
            ->whereIn('order_status_id', [1, 2, 3, 4, 5])
            ->whereIn('payment_status_id', [2, 7])
            ->when($request->filled('app_type'), function ($q) use ($request) {
                $q->where('app_type', $request->app_type);
            });;

        if ($leader->type == 24) {
            $followerIds = TrainerTeam::where('leader_id', $leader->id)
                ->pluck('follower_id')
                ->toArray();

            $ids = array_merge([$leader->id], $followerIds);

            $query->whereIn('service_provider_id', $ids);
        }

        $perPage = (int) $request->get('per_page', 20);



        if (isset($request->s_customer_name)) {
            $query->where('name', 'LIKE', "%{$request->s_customer_name}%");
        }
         
        if (isset($request->s_customer_country_code_id) && isset($request->s_customer_mobile)) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
                 $q->where('mobileno', $request->s_customer_mobile);
            });
        }


        if (isset($request->s_customer_country_code_id)) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_customer_country_code_id);
            });
        }

        if (isset($request->s_customer_mobile)) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('mobileno', $request->s_customer_mobile);
            });
        }

         if (isset($request->s_customer_id)) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('id', $request->s_customer_id);
            });
        }
        
        if (isset($request->s_customer_email)) {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('email', 'LIKE', "%{$request->s_customer_email}%");
            });
        }
        if (isset($request->customer_id)) {
            if ($request->customer_id == 'sort_asc') {
                $query->orderBy('user_id', 'asc');
            } elseif ($request->customer_id == 'sort_dsc') {
                $query->orderBy('user_id', 'desc');
            }
        }
        
        if (isset($request->s_trainer_name)) {
            $query->whereHas('serviceProvider.serviceProviderProfile', function ($q) use ($request) {
                $q->where('name', 'LIKE', "%{$request->s_trainer_name}%");
            });
        }
        if (isset($request->s_trainer_country_code_id)) {
            $query->whereHas('serviceProvider', function ($q) use ($request) {
                $q->where('country_code_id', $request->s_trainer_country_code_id);
            });
        }

        if ( isset($request->s_trainer_mobile)) {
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
         
                $query->where('order_id', $request->s_invoice_no);
            }

         if (isset($request->invoice_no)) {
            if($request->invoice_no == 'sort_asc') {
                    $query->orderBy('order_id', 'ASC');
                    }
            else if($request->invoice_no == 'sort_dsc') {
                        $query->orderBy('order_id', 'DESC');
                    }
        }

        if (isset($request->address)) {
            if($request->address == 'sort_asc') {
                $query->orderBy('address_other_details', 'ASC');
            }
            else if($request->address == 'sort_dsc') {
                $query->orderBy('address_other_details', 'DESC');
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
        if (isset($request->discount_price)) {
            if($request->discount_price == 'sort_asc') {
                $query->orderBy('discount_price', 'ASC');
            }
            else if($request->discount_price == 'sort_dsc') {
                $query->orderBy('discount_price', 'DESC');
            }
        }
        if (isset($request->payment_option)) {
            if($request->payment_option == 'sort_asc') {
                $query->orderBy('payment_option', 'ASC');
            }
            else if($request->payment_option == 'sort_dsc') {
                $query->orderBy('payment_option', 'DESC');
            }
        }
        if (isset($request->total_price)) {
            if($request->total_price == 'sort_asc') {
                $query->orderBy('total_price', 'ASC');
            }
            else if($request->total_price == 'sort_dsc') {
                $query->orderBy('total_price', 'DESC');
            }
        }
        if (isset($request->mop_gateway)) {
            if($request->mop_gateway == 'sort_asc') {
                $query->orderBy('total_price', 'ASC');
            }
            else if($request->mop_gateway == 'sort_dsc') {
                $query->orderBy('total_price', 'DESC');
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
        if (isset($request->coupon_code)) {
            if($request->coupon_code == 'sort_asc') {
                $query->orderBy('discount_code', 'ASC');
            }
            else if($request->coupon_code == 'sort_dsc') {
                $query->orderBy('discount_code', 'DESC');
            }
        }
        if (isset($request->s_package_type)) {
            if (!empty($request->s_customer_name)) {
                $query->whereHas('user.userprofile', function ($q) use ($request) {
                    $q->where('name', 'LIKE', "%{$request->s_customer_name}%");
                });
            }

            if ($request->s_package_type === 'free') {
                $query->whereHas('orderitems.product', function ($q) {
                    $q->whereIn('title', ['Free', 'Free trial (one session)']);
                });
            } elseif ($request->s_package_type === 'paid') {

                $query->whereHas('orderitems.product', function ($q) {
                    $q->whereNotIn('title', ['Free', 'Free trial (one session)']);
                });

                $query->where(function ($q) {
                    $q->whereNull('payment_option')
                        ->orWhere('payment_option', '!=', 'Free');
                });
            }
            elseif ($request->s_package_type === 'gift') {
                // Only orders where gift_session is not null and greater than 0
                $query->whereNotNull('gift_session')
                      ->where('gift_session', '>', 0);
            }
        }


        if (isset($request->date_of_purchase)) {
            if($request->date_of_purchase == 'sort_asc') {
                $query->orderBy('date_of_purchase', 'ASC');
            }
            else if($request->date_of_purchase == 'sort_dsc') {
                $query->orderBy('date_of_purchase', 'DESC');
            }
        }
        if (isset($request->sort_order) && in_array($request->sort_order, ['sort_asc', 'sort_dsc'])) {
            $query->whereHas('orderitems', function ($q) use ($request) {
                $q->orderBy('item_name', $request->sort_order);
            });
        }
        if (isset($request->payment_reference) && in_array($request->payment_reference, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->payment_reference === 'sort_asc') ? 'ASC' : 'DESC';
            $query->whereHas('paymentDetails', function ($q) use ($sortDirection) {
                $q->orderBy('tracking_id', $sortDirection);
            });
        }
        if (isset($request->trainer) && in_array($request->trainer, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->trainer === 'sort_asc') ? 'ASC' : 'DESC';
            $query->whereHas('serviceProvider.serviceProviderProfile')
                ->orderBy('name', $sortDirection);
        }

        if (isset($request->category) && in_array($request->category, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->category === 'sort_asc') ? 'ASC' : 'DESC';

            $query->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->join('product_product_categories', 'cakes.id', '=', 'product_product_categories.cake_id')
                ->join('cake_categories', 'product_product_categories.cake_category_id', '=', 'cake_categories.id')
                ->orderBy('cake_categories.title', $sortDirection)
                ->select('orders.*')
                ->distinct();
        }

        if (isset($request->sessions) && in_array($request->sessions, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->sessions === 'sort_asc') ? 'ASC' : 'DESC';
            $query->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.sessions', $sortDirection)
                ->select('orders.*');
        }

        if (isset($request->item_bought) && in_array($request->item_bought, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->item_bought === 'sort_asc') ? 'ASC' : 'DESC';

            $query->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->orderBy('order_items.item_name', $sortDirection)
                ->select('orders.*');
        }
        if (isset($request->vat) && in_array($request->vat, ['sort_asc', 'sort_dsc'])) {
            $sortDirection = ($request->vat === 'sort_asc') ? 'ASC' : 'DESC';
            $query->join('order_items', 'orders.id', '=', 'order_items.order_id')
                ->join('cakes', 'order_items.product_id', '=', 'cakes.id')
                ->orderBy('cakes.vat', $sortDirection)
                ->select('orders.*');
        }
        if (isset($request->s_invoice_date_from) && isset($request->s_invoice_date_to)) {
            $startDate = $request->s_invoice_date_from;
            $endDate = $request->s_invoice_date_to;
    
            $query->whereBetween('date_of_purchase', [$startDate, $endDate]);
        }
        
        // if (isset($request->s_sales_type) && $request->s_sales_type == 'wallet') {
        //     $query->where('wallet', "YES");
        // }
        
        // if (isset($request->s_payment_mode) && $request->s_payment_mode <> 'gateway') {
        //     $query->where('wallet', "YES");
        // }
        
        if (isset($request->s_coupon_applied)) {
            if($request->s_coupon_applied == 'yes') {
                $query->where('discount_code', "<>", "0");
            } elseif($request->s_coupon_applied == 'no') {
                $query->where('discount_code', "0");
            }
        }
        
        // if (isset($request->s_refund_status)) {
        //     $query->where('refund_status', $request->s_refund_status);
        // }

        if (!empty($request->s_expiry_date_from) && !empty($request->s_expiry_date_to)) {
            if ($request->s_sort === 'sort_3') {
                // Apply ascending order if s_sort is 'sort_3'
                $query->whereBetween('expiry_date', [$request->s_expiry_date_from, $request->s_expiry_date_to])
                      ->orderBy('expiry_date', 'asc');
            } else {
                // Default to descending order
                $query->whereBetween('expiry_date', [$request->s_expiry_date_from, $request->s_expiry_date_to])
                      ->orderBy('expiry_date', 'desc');
            }
        }


        if (isset($request->s_sort)) {
            if($request->s_sort == 'sort_1') {
                $query->orderBy('date_of_purchase', 'ASC');
            } else if($request->s_sort == 'sort_2') {
                $query->orderBy('date_of_purchase', 'DESC');
            } else if($request->s_sort == 'sort_3') {
                $query->orderBy('expiry_date', 'ASC');
            } else if($request->s_sort == 'sort_4') {
                $query->orderBy('expiry_date', 'DESC');
            }
            
        }
        

        if ($request->export == 'yes') {


            $orders = $query->orderBy('id', 'desc')
                    ->limit($this->exportRowCap(500))
                    ->get();

            return $this->downloadOrderList($orders);
//            $orders = $query->get();


          // $selectedColumns = [];

          //  if ($request->has('columns')) {
          //      $selectedColumns = explode(',', $request->columns);
          //  } elseif ($request->has('cloumns')) { // 👈 typo support
          //      $selectedColumns = explode(',', $request->cloumns);
          //  }
          //  return $this->downloadOrderList($orders,$selectedColumns);
        }

        $orders = $query
                ->orderBy('id', 'DESC')
                ->paginate($perPage);
       
       // $orders = $query->orderBy('id', 'DESC')->paginate(50)->toArray();
        // dd($orders);
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function saveColumnPreferences(Request $request)
    {
        $user = auth()->user();

        $request->validate([
            'type' => 'required|string',
            'selected_columns' => 'required|array'
        ]);

        $pref = ColumnPref::updateOrCreate(
            ['user_id' => $user->id, 'type' => $request->type],
            ['selected_columns' => $request->selected_columns]
        );

        return $this->sendOk($pref, 'Cloumn Pref saved successfully', '304');
    }

    public function getSelectedColumns(Request $request)
    {
        $user = auth()->user();

        // Get saved preferences for this user & type
        $pref = ColumnPref::where('user_id', $user->id)
            ->where('type', $request->type)
            ->first();

        if (!$pref) {
            return response()->json([
                'status' => 'Data not found',
                'selected_columns' => []
            ]);
        }


        return response()->json([
            'status' => 'Data Fetched Successfuly',
            'selected_columns' => $pref
        ]);
    }


    public function activesubscrption(Request $request)
    {
        $leader = auth()->user();
        $query = Order::whereHas('serviceProviderSlots', function ($query) {
                $query->whereIn('status', ['scheduled', 'enroute', 'arrived', 'free']);
            })
            ->whereHas('orderitems.product', function ($query) {
                $query->where('cakes.title', '!=', 'Free trial (one session)'); // Exclude "Free trial (one session)"
            })
            ->whereDate('expiry_date', '>=', now()) // Ensure expiry date is today or in the future
            ->with([
                'orderitems',
                'orderstatus',
                'user.userprofile',
                'user.countrycode',
                'paymentStatus',
                'orderitems.product',
                'orderitems.product.categories',
                'serviceProvider',
                'serviceProvider.serviceProviderProfile',
                'paymentDetails',
                'sessions',
                'serviceProviderSlots'
            ]);
        if ($leader->type == 24) {
            $followerIds = TrainerTeam::where('leader_id', $leader->id)
                ->pluck('follower_id')
                ->toArray();

            $ids = array_merge([$leader->id], $followerIds);

            $query->whereIn('service_provider_id', $ids);
        }

        $orders = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');
    }



    public function inactivesubscrption(Request $request)
    {
        $leader = auth()->user();
       $query = Order::whereHas('serviceProviderSlots', function ($query) {
                $query->whereNotIn('status', ['scheduled','free']);
            })
            ->whereHas('orderitems.product', function ($query) {
                $query->where('cakes.title', '!=', 'Free trial (one session)'); // Exclude "Free trial (one session)"
            })
            ->whereDate('expiry_date', '<=', now()) // Ensure expiry date is today or in the future
            ->with([
                'orderitems',
                'orderstatus',
                'user.userprofile',
                'user.countrycode',
                'paymentStatus',
                'orderitems.product',
                'orderitems.product.categories',
                'serviceProvider',
                'serviceProvider.serviceProviderProfile',
                'paymentDetails',
                'sessions',
                'serviceProviderSlots'
            ]);
    if ($leader->type == 24) {
            $followerIds = TrainerTeam::where('leader_id', $leader->id)
                ->pluck('follower_id')
                ->toArray();

            $ids = array_merge([$leader->id], $followerIds);

            $query->whereIn('service_provider_id', $ids);
        }

        $orders = $query->orderBy('id', 'DESC')->paginate(50)->toArray();

        return $this->sendOk($orders, 'Orders fetched Successfully', '304');
    }
    public function downloadOrderList($data,$selectedColumns = [])
    {
        return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
                // Define the header row
                $sheet->cell('A1', 'Invoice No');
                $sheet->cell('B1', 'Customer Name');
                $sheet->cell('C1', 'Customer Mobile');
                $sheet->cell('D1', 'Customer Email');
                $sheet->cell('E1', 'Address');
                $sheet->cell('F1', 'Item Bought');
                $sheet->cell('G1', 'Sales Type');
                $sheet->cell('H1', 'Category');
                $sheet->cell('I1', 'Trainee');
                $sheet->cell('J1', 'Expiry Date');
                $sheet->cell('K1', 'Trainer Name');
                $sheet->cell('L1', 'Trainer Mobile');
                $sheet->cell('M1', 'Trainer Email');
                $sheet->cell('N1', 'Sessions');
                $sheet->cell('O1', 'Purchase Date');
                $sheet->cell('P1', 'Package Price');
                $sheet->cell('Q1', 'Discount Amount');
                $sheet->cell('R1', 'Coupon Code');
                $sheet->cell('S1', 'Invoice Amount');
                $sheet->cell('T1', 'Tax');
                $sheet->cell('U1', 'Subtotal');
                $sheet->cell('V1', 'Paid Amount');
                $sheet->cell('W1', 'Payment Mode');
                $sheet->cell('X1', 'Active Sessions');
                $sheet->cell('Y1', 'Remaining Sessions');
                $sheet->cell('Z1', 'Used Sessions');
                $sheet->cell('AA1', 'Scheduled Sessions');
                $sheet->cell('AB1', 'Subscription Status');
                $sheet->cell('AC1', 'Subscription Type');
                $sheet->cell('AD1', 'Previous Subscription Type');
                $sheet->cell('AE1', 'Latitude');
                $sheet->cell('AF1', 'Longitude');

                $rowIndex = 2;
                $today = now()->format('Y-m-d'); // Get today's date

                // Sorting by ID descending
                $sortedData = collect($data)->sortByDesc('id');

                foreach ($sortedData as $value) {
                    $orderItems = $value->orderitems[0] ?? null;
                    $product = $orderItems->product ?? null;
                    $activeSessions = ServiceProviderSlot::where('order_id', $value->id)->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                    ->count();

                    $scheduleSession = ServiceProviderSlot::where('order_id', $value->id)
                        ->whereIn('status', ['confirmed', 'completed', 'rejected'])->count();

                    $totalSessions = isset($product) && is_numeric($product->sessions) ? (int) $product->sessions : 0;
                    $remainingSessions = $totalSessions - $scheduleSession;

                    $orderItems = $value->orderitem()->with('product')->first();
                    $productId  = $orderItems->product_id ?? null;

                    // if ($productId) {
                    //     if ($productId == 384) {
                    //         $subscriptionType = '';
                    //     } else {
                    //         $previousOrder = Order::where('user_id', $value->user_id)
                    //             ->where('id', '<', $value->id)
                    //             ->where('order_status_id', 1)
                    //             ->whereHas('orderitem', function ($q) {
                    //                 $q->where('product_id', '!=', 384);
                    //             })
                    //             ->orderBy('id', 'desc')
                    //             ->first();

                    //         if ($previousOrder) {
                    //             $previousEndDate = Carbon::parse($previousOrder->expiry_date);
                    //             $newStartDate    = Carbon::parse($value->date_of_purchase);

                    //             if ($newStartDate->lte($previousEndDate)) {
                    //                 $subscriptionType = 'Renewal';
                    //             } else {
                    //                 $daysDiff = $previousEndDate->diffInDays($newStartDate, false);

                    //                 if ($daysDiff <= 30) {
                    //                     $subscriptionType = 'Renewal';
                    //                 } else {
                    //                     $subscriptionType = 'New';
                    //                 }
                    //             }
                    //         } else {
                    //             $subscriptionType = 'New';
                    //         }
                    //     }
                    // } else {
                    //     $subscriptionType = 'New';
                    // }


                    if ($productId && $productId != 384) {

                        $previousOrder = Order::where('user_id', $value->user_id)
                            ->where('id', '<', $value->id)
                            ->whereIn('order_status_id', [1,2,3,4,5,6])
                            ->whereHas('orderitems', function ($q) {
                                $q->where('product_id', '!=', 384);
                            })
                            ->orderBy('id', 'desc')
                            ->first();

                        if (!$previousOrder) {
                            $subscriptionType = 'New';
                        } else {
                            $previousEndDate = Carbon::parse($previousOrder->expiry_date);
                            $newStartDate    = Carbon::parse($value->date_of_purchase);

                            $gapDays = $previousEndDate->diffInDays($newStartDate, false);

                            $subscriptionType =
                                ($newStartDate->lte($previousEndDate) || $gapDays <= 20)
                                    ? 'Renewal'
                                    : 'New';
                        }

                    } else {
                        $subscriptionType = $productId == 384 ? '' : 'New';
                    }



                    $previousOrder = Order::where('user_id', $value->user_id)->where('id', '<', $value->id)->orderBy('id', 'desc')->first();
                    $previousSubscriptionType = $previousOrder ? (Order::where('user_id', $value->user_id)->where('id', '<=', $previousOrder->id)->count() > 1 ? 'Renewal' : 'New') : 'NA';

                   // Get previous package name
                    $previousOrder = Order::with(['orderitems.product'])->where('user_id', $value->user_id)
                         ->where('id', '<', $value->id)->orderBy('id', 'desc')->first();
                    $previousPackageType = 'NA';
                    if ($previousOrder && $previousOrder->orderitems->isNotEmpty()) {
                     $previousProduct = $previousOrder->orderitems[0]->product ?? null;
                      if ($previousProduct) {
                            $previousPackageType = $previousProduct->title ?? $previousProduct->title ?? 'NA';
                         }
                    }

                    $totalPrice = $value->total_price ?? 0.0; // Package Price
                    $discountPrice = $value->discount_price ?? 0.0; // Discount Amount

                    $pacakgeprice =  $totalPrice + $discountPrice;
                    $tax = $value->tax ?? 0.0; // Tax
                    $invoiceAmount = abs($pacakgeprice - $discountPrice); // Invoice Amount
                    $subtotal = abs($invoiceAmount - $tax); // Subtotal
                    //                     $subscriptionStatus = ($value->expiry_date && now()->startOfDay()->lessThanOrEqualTo($value->expiry_date)) ? 'Active' : 'Inactive';
                    //                    $hasScheduledSession = ServiceProviderSlot::where('order_id', $value->id)
                    //                        ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                    //                        ->exists();

                    $subscriptionStatus = ($value->expiry_date && now()->startOfDay()->lessThanOrEqualTo($value->expiry_date) && ServiceProviderSlot::where('order_id', $value->id)
                            ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                            ->exists()) ? 'Active' : 'Inactive';

                    $sheet->cell('A' . $rowIndex, (string)($value->order_id ?? ''));
                    $sheet->cell('B' . $rowIndex, (string)($value->user->userprofile->name ?? ''));
                    $sheet->cell('C' . $rowIndex, '+' . ($value->user->countrycode->country_code ?? '') . ($value->user->mobileno ?? ''));
                    $sheet->cell('D' . $rowIndex, (string)($value->user->email ?? ''));
                    $sheet->cell('E' . $rowIndex, (string)($value->address_other_details ?? ''));
                    $sheet->cell('F' . $rowIndex, (string)($orderItems->item_name ?? ''));
                    $sheet->cell('G' . $rowIndex, 'Package');
                    $sheet->cell('H' . $rowIndex, (string)($product->categories[0]->title ?? ''));
                    $sheet->cell('I' . $rowIndex, (string)($value->user->userprofile->name ?? ''));
                    $sheet->cell('J' . $rowIndex, (string)($value->expiry_date ?? ''));
                    $sheet->cell('K' . $rowIndex, (string)($value->serviceProvider->serviceProviderProfile->name ?? ''));
                    $sheet->cell('L' . $rowIndex, '+' . ($value->serviceProvider->countrycode->country_code ?? '') . ($value->serviceProvider->mobileno ?? ''));
                    $sheet->cell('M' . $rowIndex, (string)($value->serviceProvider->email ?? ''));
                    $sheet->cell('N' . $rowIndex, (string)($totalSessions));
                    $sheet->cell('O' . $rowIndex, (string)($value->created_at ?? ''));
                    $sheet->cell('P' . $rowIndex, number_format($pacakgeprice, 2, '.', '')); // Package Price
                    $sheet->cell('Q' . $rowIndex, number_format($discountPrice, 2, '.', '')); // Discount Amount
                    $sheet->cell('R' . $rowIndex, $value->discount_code == '0' ? 'NA' : (string)$value->discount_code);
                    $sheet->cell('S' . $rowIndex, number_format($invoiceAmount, 2, '.', '')); // Invoice Amount
                    $sheet->cell('T' . $rowIndex, number_format($tax, 2, '.', '')); // Tax
                    $sheet->cell('U' . $rowIndex, number_format($subtotal, 2, '.', '')); // Subtotal
                    $sheet->cell('V' . $rowIndex, number_format($invoiceAmount, 2, '.', '')); // Paid Amount
                    $sheet->cell('W' . $rowIndex, $this->paymentMethodLabel($value->payment_option));
                    $sheet->cell('X' . $rowIndex, (string)$activeSessions);
                    $sheet->cell('Y' . $rowIndex, (string)$remainingSessions);
                    $sheet->cell('Z' . $rowIndex, (string)$scheduleSession);
                    $sheet->cell('AA' . $rowIndex, (string)$activeSessions);
                    $sheet->cell('AB' . $rowIndex, $subscriptionStatus); // Active/Inactive status
                    $sheet->cell('AC' . $rowIndex, $subscriptionType); 
                    $sheet->cell('AD' . $rowIndex, $previousPackageType); 
                    $sheet->cell('AE' . $rowIndex, (string)($value->user->userprofile->latitude ?? '')); 
                    $sheet->cell('AF' . $rowIndex, (string)($value->user->userprofile->longitude ?? '')); 

                    $rowIndex++;
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function downloadOrderList1($data, $selectedColumns = [])
    {
        // Safe nested getter
        $get = function ($obj, $keys, $default = '') {
            foreach ($keys as $key) {
                if (is_object($obj) && isset($obj->$key)) {
                    $obj = $obj->$key;
                } elseif (is_array($obj) && isset($obj[$key])) {
                    $obj = $obj[$key];
                } else {
                    return $default;
                }
            }
            return $obj;
        };



        // Excel column helper
        function excelCol($i) {
            $s = '';
            while ($i >= 0) {
                $s = chr($i % 26 + 65) . $s;
                $i = intdiv($i, 26) - 1;
            }
            return $s;
        }


        
        $allColumns1 = [
            'invoice_no' => ['Invoice No', fn($v) => $v->order_id ?? ''],
            'customer_name' => ['Customer Name', fn($v) => $get($v, ['user','userprofile','name'])],
            'customer_mobile' => ['Customer Mobile', fn($v) =>
                ($c=$get($v,['user','countrycode','country_code'])) &&
                ($m=$get($v,['user','mobileno'])) ? "+$c$m" : ''
            ],
            'customer_email' => ['Customer Email', fn($v) => $get($v,['user','email'])],
            'address' => ['Address', fn($v) => $v->address_other_details ?? ''],
            'item' => ['Item Bought', fn($v) => $get($v,['orderitems',0,'item_name'])],
            'sales_type' => ['Sales Type', fn() => 'Package'],
            'category' => ['Category', fn($v) => $get($v,['orderitems',0,'product','categories',0,'title'])],
            
            'trainee' => ['Trainee', fn($v) => $get($v,['user','userprofile','name'])],
            'expiry_date' => ['Expiry Date', fn($v) => $v->expiry_date ?? ''],
            'trainer_name' => ['Trainer Name', fn($v) => $get($v,['serviceProvider','serviceProviderProfile','name'])],
            'trainer_mobile' => ['Trainer Mobile', fn($v) =>
                ($c=$get($v,['serviceProvider','countrycode','country_code'])) &&
                ($m=$get($v,['serviceProvider','mobileno'])) ? "+$c$m" : ''
            ],
            'trainer_email' => ['Trainer Email', fn($v) => $get($v,['serviceProvider','email'])],
            'remaining_sessions' => ['Sessions', fn($v) => $v->remaining_sessions ?? ''],
            'date_of_purchase' => ['Purchase Date', fn($v) => $v->date_of_purchase ?? ''],
            'actual_total' => ['Invoice Amount', fn($v) => number_format(($v->actual_total ?? 0) + ($v->discount_price ?? 0), 2)],
            'discount_price' => ['Discount Amount', fn($v) => number_format($v->discount_price ?? 0, 2)],
            'coupon' => ['Coupon Code', fn($v) => $v->discount_code == '0' ? 'NA' : $v->discount_code],
            'tax' => ['Tax', fn($v) => number_format($v->tax ?? 0, 2)],
            'payment_mode' => ['Payment Mode', fn($v) => $this->paymentMethodLabel($v->payment_option)],
            'active_sessions' => ['Active Sessions', fn($v) =>
                ServiceProviderSlot::where('order_id',$v->id)->whereIn('status',['scheduled','enroute','arrived'])->count()
            ],
            'remaining_sessions' => ['Remaining Sessions', fn($v) =>
                max((int)$get($v,['orderitems',0,'product','sessions'],0) -
                    ServiceProviderSlot::where('order_id',$v->id)
                        ->whereIn('status',['confirmed','completed','rejected'])->count(), 0)
            ],
            'subscription_status' => ['Subscription Status', fn($v) =>
                ($v->expiry_date && now()->startOfDay()->lte($v->expiry_date) &&
                 ServiceProviderSlot::where('order_id',$v->id)->whereIn('status',['scheduled','enroute','arrived'])->exists())
                 ? 'Active' : 'Inactive'
            ],
            'subscription_type' => ['Subscription Type', function($v) {
                $orderItem = $v->orderitems[0] ?? null;
                $productId = $orderItem->product_id ?? null;

                if ($productId && $productId != 384) {
                    $previousOrder = Order::where('user_id', $v->user_id)
                        ->where('id','<',$v->id)
                        ->whereIn('order_status_id',[1,2,3,4,5,6])
                        ->whereHas('orderitems', function($q){ $q->where('product_id','!=',384); })
                        ->orderBy('id','desc')
                        ->first();

                    if (!$previousOrder) return 'New';

                    $prevEnd = Carbon::parse($previousOrder->expiry_date);
                    $start   = Carbon::parse($v->date_of_purchase);
                    $gap     = $prevEnd->diffInDays($start,false);

                    return ($start->lte($prevEnd) || $gap <= 20) ? 'Renewal' : 'New';
                }

                return $productId == 384 ? '' : 'New';
            }],
            'previous_package' => ['Previous Subscription Type', function($v){
                $prevOrder = Order::with('orderitems.product')
                    ->where('user_id',$v->user_id)
                    ->where('id','<',$v->id)
                    ->orderBy('id','desc')
                    ->first();

                if (!$prevOrder) return 'NA';
                $prevProduct = $prevOrder->orderitems[0]->product ?? null;
                return $prevProduct->title ?? 'NA';
            }],
        ];

      $abc = ['Item Bought', fn($v) => $get($v,['orderitems',0,'item_name'])];
     
        $allColumns = [
            'invoice_no' => ['Invoice No', fn($v) => $v->order_id ?? ''],
            'customer_name' => ['Customer Name', fn($v) => $get($v, ['user','userprofile','name'])],
            'customer_mobile' => ['Customer Mobile', fn($v) =>
                ($c=$get($v,['user','countrycode','country_code'])) &&
                ($m=$get($v,['user','mobileno'])) ? "+$c$m" : ''
            ],
            'customer_email' => ['Customer Email', fn($v) => $get($v,['user','email'])],
            'address' => ['Address', fn($v) => $v->address_other_details ?? ''],
            'item' => ['Item Bought', fn($v) => $get($v,['orderitems',0,'item_name'])],
            'sales_type' => ['Sales Type', fn() => 'Package'],
            'category' => ['Category', fn($v) => $get($v,['orderitems',0,'product','categories',0,'title'])],
            
            'trainee' => ['Trainee', fn($v) => $get($v,['user','userprofile','name'])],
            'expiry_date' => ['Expiry Date', fn($v) => $v->expiry_date ?? ''],
            'trainer_name' => ['Trainer Name', fn($v) => $get($v,['serviceProvider','serviceProviderProfile','name'])],
            'trainer_mobile' => ['Trainer Mobile', fn($v) =>
                ($c=$get($v,['serviceProvider','countrycode','country_code'])) &&
                ($m=$get($v,['serviceProvider','mobileno'])) ? "+$c$m" : ''
            ],
            'trainer_email' => ['Trainer Email', fn($v) => $get($v,['serviceProvider','email'])],
            'sessions' => ['Sessions', fn($v) => $v->remaining_sessions ?? ''],
            'date_of_purchase' => ['Purchase Date', fn($v) => $v->date_of_purchase ?? ''],
            'total_price' => ['Invoice Amount', fn($v) => number_format($v->total_price ?? 0, 2)],
           'discount_code' => ['Coupon Code', fn($v) => $v->discount_code ?? ''],
            'vat' => ['Tax', fn($v) => number_format($v->tax ?? 0, 2)],
            'vat' => ['Tax', fn($v) => number_format($v->tax ?? 0, 2)],
            'paid_amount' => ['Paid Amount', fn($v) => $v->total_price ?? ''],
            'active_sessions' => ['Active Sessions', fn($v) =>
                ServiceProviderSlot::where('order_id',$v->id)->whereIn('status',['scheduled','enroute','arrived'])->count()
            ],
            'remaining_sessions' => ['Remaining Sessions', fn($v) =>
                max((int)$get($v,['orderitems',0,'product','sessions'],0) -
                    ServiceProviderSlot::where('order_id',$v->id)
                        ->whereIn('status',['confirmed','completed','rejected'])->count(), 0)
            ],
            'subscription_status' => ['Subscription Status', fn($v) =>
                ($v->expiry_date && now()->startOfDay()->lte($v->expiry_date) &&
                 ServiceProviderSlot::where('order_id',$v->id)->whereIn('status',['scheduled','enroute','arrived'])->exists())
                 ? 'Active' : 'Inactive'
            ],
            'subscription_type' => ['Subscription Type', function($v) {
                $orderItem = $v->orderitems[0] ?? null;
                $productId = $orderItem->product_id ?? null;

                if ($productId && $productId != 384) {
                    $previousOrder = Order::where('user_id', $v->user_id)
                        ->where('id','<',$v->id)
                        ->whereIn('order_status_id',[1,2,3,4,5,6])
                        ->whereHas('orderitems', function($q){ $q->where('product_id','!=',384); })
                        ->orderBy('id','desc')
                        ->first();

                    if (!$previousOrder) return 'New';

                    $prevEnd = Carbon::parse($previousOrder->expiry_date);
                    $start   = Carbon::parse($v->date_of_purchase);
                    $gap     = $prevEnd->diffInDays($start,false);

                    return ($start->lte($prevEnd) || $gap <= 20) ? 'Renewal' : 'New';
                }

                return $productId == 384 ? '' : 'New';
            }],
            'previous_package' => ['Previous Subscription Type', function($v){
                $prevOrder = Order::with('orderitems.product')
                    ->where('user_id',$v->user_id)
                    ->where('id','<',$v->id)
                    ->orderBy('id','desc')
                    ->first();

                if (!$prevOrder) return 'NA';
                $prevProduct = $prevOrder->orderitems[0]->product ?? null;
                return $prevProduct->title ?? 'NA';
            }],
        ];


        // Determine final columns based on selected
        if (empty($selectedColumns) || in_array('all', $selectedColumns)) {
            $finalColumns = array_keys($allColumns);
        } else {
            $finalColumns = [];
            foreach ($selectedColumns as $col) {
                if ($col === 'customer') {
                    $finalColumns = array_merge($finalColumns, ['customer_name','customer_mobile','customer_email']);
                } elseif ($col === 'trainer') {
                    $finalColumns = array_merge($finalColumns, ['trainer_name','trainer_mobile','trainer_email']);
                } elseif (isset($allColumns[$col])) {
                    $finalColumns[] = $col;
                }
            }
            $finalColumns = array_values(array_unique($finalColumns));
        }



        // Export
        return Excel::create('orders_export', function($excel) use($data, $finalColumns, $allColumns){
            $excel->sheet('Sheet1', function($sheet) use($data, $finalColumns, $allColumns){
                // Headers
                foreach($finalColumns as $i => $key){
                    $sheet->cell(excelCol($i).'1', $allColumns[$key][0]);
                }

                // Rows
                $rowIndex = 2;
                foreach(collect($data)->sortByDesc('id') as $item){

                    foreach($finalColumns as $i => $key){
                      $abc =  $sheet->cell(excelCol($i).$rowIndex, (string)($allColumns[$key][1])($item));

                    }
                    $rowIndex++;


                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }




    public function ongoingordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereIn('order_status_id', [1, 2, 3, 4])
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pastorderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 5)
            ->orderBy('id', 'DESC')
            ->get();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pastorderLists()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 5)
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function pastordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->where('order_status_id', 5)
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function paymentfailedorderList()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('payment_status_id', [1, 2, 7])
            ->orderBy('id', 'DESC')
            ->get();
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function paymentfailedorderLists()
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('payment_status_id', [1, 2, 7])
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    public function paymentfailedordersearchLists($id)
    {

        $orders = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus')
            ->whereNotIn('payment_status_id', [1, 2, 7])
            ->where('order_id', 'LIKE', '%' . $id . '%')
            ->orderBy('id', 'DESC')
            ->paginate(20)->toArray();
        return $this->sendOk($orders, 'Orders fetched Successfully', '304');

    }

    /*
     *order status update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/orderStatusUpdate/{id}
     * METHOD: GET
     *JSON INPUT FORMAT

    {

    "status": "active",
    "order_status_id" : 1
    }

     */
    public function orderStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $order = Order::with('orderitems')->find($id);

        if (!$order) {
            return $this->sendNotOk('Invalid ID', '304');
        }
        $image1 = $order->orderitems->last()->image;
        $order_status = Order_status::find($request->status);
        $order->orderstatus()->associate($order_status);
        $saved = $order->save();

        //notification
        $user = JWTAuth::parseToken()->toUser();

        $update_status_arr = [
            'status'=>0,
        ];
        $update_status = Order_status_track::where('order_id', $id)->update($update_status_arr);
        // $update_status->status = 0;
        // $update_status->save();

        $track = new Order_status_track;
        $track->order_id = $id;
        $track->order_status_id = $request->status;
        $track->updated_user_id = $user->id;
        $save_track = $track->save();

        if ($saved) {
            $NotTitle = 'Order Status';

            if ($order_status->title === "Intransit") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' is in transit and will arrive shortly.';
            } else if ($order_status->title === "Placed") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been placed successfully.';
            } else if ($order_status->title === "Confirmed") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been Confirmed.';
            } else if ($order_status->title === "Packed") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has packed and will arrive shortly..';
            } else if ($order_status->title === "Delivered") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
            } else if ($order_status->title === "Delivered") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been delivered successfully..';
            } else if ($order_status->title === "Cancelled") {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' has been cancelled..';
            } else {
                $Notmessage = 'Your Order with Order No : ' . $order->order_id . ' is ' . $order_status->title;
            }

            $notification = new Notification;
            $notification->title = $NotTitle;
            $to = Carbon::now();
            $today = $to->toDateString();
            $notification->date_of_notification = $today;
            $notification->type = 'order';
            $notification->common_id = $order->id;
            $notification->description = $Notmessage;
            $notification->image = $image1;
            $notification->status = 'unread';
            $notificationCreate = $user->notifications()->save($notification);

            $androidTokens = Device_token::where('user_id', $order->user_id)
                ->where('device', 'android')
                ->first();

            if ($androidTokens) {
                $fields['registration_ids'][] = $androidTokens->token;

                $fields['data']['title'] = $NotTitle;
                $fields['data']['message'] = $Notmessage;
                // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                $fields['data']['type'] = 'order';
                $fields['data']['id'] = $notificationCreate->id;
                $fields['data']['order_id'] = $order->id;
                $fields['data']['user_id'] = $order->user_id;

                // dd($fields);

                $url = 'https://fcm.googleapis.com/fcm/send';

                //building headers for the request
                $headers = array(
                    'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
                    'Content-Type:  application/json',
                );

                //Initializing curl to open a connection
                $ch = curl_init();

                //Setting the curl url
                curl_setopt($ch, CURLOPT_URL, $url);

                //setting the method as post
                curl_setopt($ch, CURLOPT_POST, true);

                //adding headers
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                //disabling ssl support
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                //adding the fields in json format
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

                //finally executing the curl request
                $result6 = curl_exec($ch);

                // print_r($result6);

                if ($result6 === false) {
                    $json['fcm'] = curl_error($ch);
                }

                //Now close the connection
                curl_close($ch);
            }

            $iosTokens = Device_token::where('user_id', $order->user_id)
                ->where('device', 'ios')
                ->first();

            if ($iosTokens) {
                $iosfields['registration_ids'][] = $iosTokens->token;

                $iosfields['notification']['body'] = $Notmessage;
                $iosfields['notification']['title'] = $NotTitle;

                $iosfields['data']['title'] = $NotTitle;
                $iosfields['data']['message'] = $Notmessage;
                $iosfields['data']['type'] = 'order';
                $iosfields['data']['id'] = $notificationCreate->id;
                $iosfields['data']['order_id'] = $order->id;
                $iosfields['data']['user_id'] = $order->user_id;

                $urlios = 'https://fcm.googleapis.com/fcm/send';

                //for android

                //building headers for the request
                $headersios = array(
                    'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
                    'Content-Type:  application/json',
                );

                //Initializing curl to open a connection
                $chios = curl_init();

                //Setting the curl url
                curl_setopt($chios, CURLOPT_URL, $urlios);

                //setting the method as post
                curl_setopt($chios, CURLOPT_POST, true);

                //adding headers
                curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
                curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

                //disabling ssl support
                curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

                //adding the fields in json format
                curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

                //finally executing the curl request
                $result67 = curl_exec($chios);

                if ($result67 === false) {
                    $json['fcm'] = curl_error($chios);
                }

                //Now close the connection
                curl_close($chios);
            }

            return $this->sendOk($order, 'Order status Updated Successfully', '309');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');

    }

    public function updateScheduledDateTime(Request $request, $id)
    {
        $order = Order::find($id);
        if($request->date_scheduled != "undefined"){
            $order->schedule_date = $request->date_scheduled;
        }
        if($request->scheduled_from != "undefined"){
            $order->schedule_from = $request->scheduled_from;
        }
        if($request->scheduled_to != "undefined"){
            $order->schedule_to = $request->scheduled_to;
        } 
        if($order){
            $update = $order->save();
            return $this->sendOk($update, 'Order Schedule Updated Successfully', '309');
        }else{
            return $this->sendNotOk('We Cannot Process Your Request', '308');
        }               
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Order  $order
     * @return \Illuminate\Http\Response
     */
    public function orderView($id)
    {

        $orders = Order::with('orderstatus', 'orderitems.options', 'user.userprofile')->find($id);

        if (!$orders) {
            return $this->sendNotOk('There is no such orders', '303');
        }
        return $this->sendOk($orders, 'Order Fetched Successfully', '302');

    }
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Order  $order
     * @return \Illuminate\Http\Response
     */
    public function orderStatusList()
    {
        $status = Order_status::all();
        return $this->sendOk($status->take(6), 'Orders status fetched Successfully', '304');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Order  $order
     * @return \Illuminate\Http\Response
     */
    public function orderDestroy($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        if ($order->delete()) {
            return $this->sendResponse('Order deleted Successfully', '309');
        }
    }

    public function DisplayOrderbyID($id)
    {
        //  $user = JWTAuth::parseToken()->toUser();

        $user_orders = Order::with('orderstatus', 'orderitems.order_item_addon_relation'
            , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')->find($id);
        if (!$user_orders) {
            return $this->sendNotOk('There is no such orders', '303');
        }

        // if($user->id!=$user_orders->user_id)
        // {
        //     return  $this->sendNotOk('No permission','301');
        // }

        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }

    public function orderStatusTesting()
    {
        // $current_time = Carbon::now();
        // $current_date = $current_time->toDateString();

        // $datetime_from = (new Carbon($current_time))->subMinutes(23)->toTimeString();
        //         $orders = Order::with(['orderstatus' => function ($query) {
        //             $query->where('title','Placed');
        //             }])
        //          //   ->where('created_at', '<', Carbon::now()->subMinutes(20)->toDateTimeString())
        // //          ->whereBetween('created_at',[ Carbon::now()->subMinutes(17)->toDateTimeString(), Carbon::now()->subMinutes(13)->toDateTimeString()])
        // //    // ->orWhere('created_at', '>', Carbon::now()->subMinutes(25)->toDateTimeString())
        // //             ->where('order_status_id','1')
        // //           //  ->get();
        //             ->update(['order_status_id' => 2]);

        // $time =Carbon::now()->subMinutes(1)->toDateTimeString();
        $placedOrders = Order::with('orderstatus')
            ->where('order_status_id', 1)
            ->where('created_at', '<', Carbon::now()->subMinutes(15)->toDateTimeString())
            ->get();
        if ($placedOrders->isNotEmpty()) {
            foreach ($placedOrders as $placedOrder) {
                $NotTitle = 'Order Status';
                $Notmessage = 'Your Order with Order No : ' . $placedOrder->order_id . ' is in transit and will arrive shortly.';

                $notification = new Notification;
                $notification->title = $NotTitle;
                $to = Carbon::now();
                $today = $to->toDateString();
                $notification->date_of_notification = $today;
                $notification->type = 'order';
                $notification->common_id = $placedOrder->id;
                $notification->description = $Notmessage;
                $notification->image = 'sample.jpg';
                $notification->status = 'unread';
                $notification->user_id = $placedOrder->user_id;
                $notificationCreate = $notification->save();

                $androidTokens = Device_token::where('user_id', $placedOrder->user_id)
                    ->where('device', 'android')
                    ->first();

                if ($androidTokens) {
                    $fields['registration_ids'][] = $androidTokens->token;

                    $fields['data']['title'] = $NotTitle;
                    $fields['data']['message'] = $Notmessage;
                    // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                    $fields['data']['type'] = 'order';
                    $fields['data']['id'] = $notification->id;
                    $fields['data']['order_id'] = $placedOrder->id;
                    $fields['data']['user_id'] = $placedOrder->user_id;

                    // dd($fields);

                    $url = 'https://fcm.googleapis.com/fcm/send';

                    //building headers for the request
                    $headers = array(
                        'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
                        'Content-Type:  application/json',
                    );

                    //Initializing curl to open a connection
                    $ch = curl_init();

                    //Setting the curl url
                    curl_setopt($ch, CURLOPT_URL, $url);

                    //setting the method as post
                    curl_setopt($ch, CURLOPT_POST, true);

                    //adding headers
                    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                    //disabling ssl support
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                    //adding the fields in json format
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

                    //finally executing the curl request
                    $result6 = curl_exec($ch);

                    // print_r($result6);

                    if ($result6 === false) {
                        $json['fcm'] = curl_error($ch);
                    }

                    //Now close the connection
                    curl_close($ch);
                }

                $iosTokens = Device_token::where('user_id', $placedOrder->user_id)
                    ->where('device', 'ios')
                    ->first();

                if ($iosTokens) {
                    $iosfields['registration_ids'][] = $iosTokens->token;

                    $iosfields['notification']['body'] = $Notmessage;
                    $iosfields['notification']['title'] = $NotTitle;

                    $iosfields['data']['title'] = $NotTitle;
                    $iosfields['data']['message'] = $Notmessage;
                    $iosfields['data']['type'] = 'order';
                    $iosfields['data']['id'] = $notification->id;
                    $iosfields['data']['order_id'] = $placedOrder->id;
                    $iosfields['data']['user_id'] = $placedOrder->user_id;

                    $urlios = 'https://fcm.googleapis.com/fcm/send';

                    //for android

                    //building headers for the request
                    $headersios = array(
                        'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
                        'Content-Type:  application/json',
                    );

                    //Initializing curl to open a connection
                    $chios = curl_init();

                    //Setting the curl url
                    curl_setopt($chios, CURLOPT_URL, $urlios);

                    //setting the method as post
                    curl_setopt($chios, CURLOPT_POST, true);

                    //adding headers
                    curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
                    curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

                    //disabling ssl support
                    curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

                    //adding the fields in json format
                    curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

                    //finally executing the curl request
                    $result67 = curl_exec($chios);

                    if ($result67 === false) {
                        $json['fcm'] = curl_error($chios);
                    }

                    //Now close the connection
                    curl_close($chios);
                }

            }
        }
        // return $order;

    }

    // public function changePaymentStatus(Request $request)
    // {
    //   $order = Order::find($request->id);
    //   if(!$order){
    //     return  $this->sendNotOk('There is no such orders','303');
    //   }

    //   $order->order_status_id = "7";
    //   if($order->save()){
    //    // return  $this->sendOk($order,'Order Status changed Successfully','302');

    //    return redirect()->route('/PaymentStatus/success');
    //   }

    //   return redirect()->route('/PaymentStatus/failed');

    // }

    public function getPaymentStatus($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return $this->sendNotOk('There is no such orders', '303');
        }
        $user = JWTAuth::parseToken()->toUser();

        if ($order->user_id == $user->id) {
            return $this->sendOk($order->paymentStatus, 'Payment Status Fetched Successfully', '304');

        } else {
            return $this->sendNotOk('Unauthorized', '403');
        }

    }

    public function listAllPaymentStatus($id)
    {

        $order = Order::find($id);
        if (!$order) {
            return $this->sendNotOk('There is no such orders', '303');
        }
        $paymentDetails = OnlinePayment::with('order')
            ->where('order_id', $order->id)
            ->orderBy('id', 'DESC')
            ->get();
        if ($paymentDetails->isEmpty()) {
            return $this->sendNotOk('There is no Payment Details', '308');
        }

        return $this->sendOk($paymentDetails, 'Payment Details fetched successfully', '304');

    }

    public function orderStoreWithAttributes(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'payment_option' => 'required',
            'user_address_id' => 'required|integer',
            'total_price' => 'required|numeric',
            // 'order_items.*.product_id'                 => 'required|integer',
            // 'order_items.*.quantity'                 => 'required',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $total_price = round($request->total_price, 2);
        $attributeAmount = "0";
        $productQtyPrice = '0';
        $addonPriceQty = '0';
        $remarks = "";
        if (isset($request->remarks)) {
            $remarks = $request->remarks;
        }
        $order_items = $request->order_items;
        $is_favorite = $request->is_favorite;
        $product_total = "0";
        $payment_option = $request->payment_option;
        $addess_id = $request->user_address_id;
        $discount_id = "0";
        $discount_value = "0";
        if ($request->promo_code_id) {
            $promo_code_id = $request->promo_code_id;
        }
        if ($request->promo_code_value) {
            $promo_code_value = round($request->promo_code_value, 2);
        }

        //  $delivery    =  Settings::where('attribute_name','Delivery Charge')->first();
        $user1 = JWTAuth::parseToken()->toUser();
        $default_address = $user1->user_address->find($request->user_address_id);

        //  dump($default_address->areaDetails()->exists()) ;
        if (!$default_address->areaDetails()->exists()) {
            return $this->sendNotOk("Sorry,Delivery not available to your location", 606);
        }
        $delivery_charge1 = $default_address->areaDetails;

        if (!$delivery_charge1) {
            $delivery_charge = "0";
        } else {
            $delivery_charge = $delivery_charge1->charge;
        }

        // return $delivery_charge1;

        /* Loop for order items*/

        foreach ($order_items as $order_item) {
            $product_item = Cake::find($order_item['product_id']);
            $itermideateProductQtyPrice = $product_item->price * $order_item['quantity'];
            $productQtyPrice = $productQtyPrice + $itermideateProductQtyPrice;
            //  $order_item_lists= $order_item['order_item_list'];
            $order_item_addons = $order_item['order_item_addon'];

            /* Check for order addons*/

            if ($order_item_addons) {

                /* Loop for order addons*/

                foreach ($order_item_addons as $order_item_addon) {
                    $addon = ProductAddon::find($order_item_addon['addon_id']);
                    $addonIntermediate = $addon->price * $order_item_addon['quantity'];
                    $addonPriceQty = $addonPriceQty + $addonIntermediate;

                }

            }

            /* Loop for order order item list*/

            // foreach ($order_item_lists as $order_item_list) {
            //     $order_item_list_attributes= $order_item_list['order_item_list_attributes'];
            //     if($order_item_list_attributes){

            //         /* Loop for order order item list atttributes*/

            //         foreach ($order_item_list_attributes as $order_item_list_attribute) {
            //             $order_item_list_attribute_values= $order_item_list_attribute['order_item_list_attribute_values'];

            //              /* Loop for order order item list atttribute values*/

            //             foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
            //                 $product_attribute_value = ProductItemAttributeValue::find($order_item_list_attribute_value['item_list_attribute_value_id']);
            //                 $intermediate = $order_item_list_attribute_value['quantity']*$product_attribute_value->price;
            //                 $attributeAmount =$attributeAmount+ $intermediate;

            //             }

            //         }

            //     }

            // }

            //     if($value['customized']=="yes"){
            //         $custom_options =  $value['custom_options'];
            //         $size_id = $custom_options['0']['size_id'];
            //         $base_price_id = $custom_options['0']['base_price_id'];
            //         $topping_price_id = $custom_options['0']['topping_price_id'];

            //         $design_setting = Settings::where('attribute_name','design_charge')->first();
            //         $design_charge = $design_setting->attribute_value;
            //         $size = Size::find($size_id);
            //         if(!$size){
            //             return  $this->sendNotOk('Invalid size','801');
            //         }
            //         $size_price = $size->price;
            //         $base_price_full = Base_Price::find($base_price_id);
            //         if(!$base_price_full){
            //             return  $this->sendNotOk('Invalid Base','802');
            //         }
            //         $base_price = $base_price_full->price;

            //         $topping_price_full = Topping_Price::find($topping_price_id);
            //         if(!$topping_price_full){
            //             return  $this->sendNotOk('Invalid Topping','803');
            //         }
            //         $topping_price = $topping_price_full->price;
            //         $custom_total =  $design_charge+$topping_price+$base_price+$size_price;
            //         $product_total= $product_total+$custom_total;

            //     }
            //    else {
            //     $product_item=Cake::find($value['product_id']);

            //     $product_attributes = $product_item->cake_attributes->where('qty',$value['quantity'] )->first();
            //     if(!$product_attributes){
            //         return  $this->sendNotOk('Invalid Qty','303');
            //     }
            //     $product_price = $product_attributes->price;
            //     $product_qty = $product_attributes->qty;
            //     $product_total= $product_total+$product_price;
            //    }

        }

        $product_total = $productQtyPrice + $attributeAmount + $addonPriceQty;

        //  return $product_total;

        if ($payment_option == "cash on delivery") {
            $calculated_amount = round($product_total + $delivery_charge, 2);
        }
        if ($payment_option == "collect") {
            $calculated_amount = round($product_total, 2);
        }
        if ($payment_option == "online payment") {
            $calculated_amount = round($product_total + $delivery_charge, 2);
        }
        //return $calculated_amount;

        //  Promo code : added on 11/04/2019
        if ($request->promo_code_id) {
            $promocode = PromoCode::where('status', 'active')
                ->find($promo_code_id);
            if (!$promocode) {
                return $this->sendNotOk('Invalid promo code id', '412');
            }
            $to = Carbon::now();
            $today = $to->toDateString();
            $valid_from_result = $promocode->valid_from > $today;

            if ($valid_from_result) {
                return $this->sendNotOk('Invalid promo code', '304');
            }
            $valid_to_result = $today > $promocode->valid_to;
            if ($valid_to_result) {
                return $this->sendNotOk('Promo code expired', '305');
            }

            //      if($valid_to_result){
            //         return  $this->sendNotOk('Promo code expired','307');
            //  }
            $no_of_times = $promocode->no_of_times;
            $user1 = JWTAuth::parseToken()->toUser();
            $used_count = Order::where('user_id', $user1->id)
                ->where('discount_code', $promocode->code)
                ->where('order_status_id', '<>', 0)
                ->count();
            if ($used_count >= $no_of_times) {
                return $this->sendNotOk('Promo code has already been used', '306');
            }

            if ($promocode->type == "flat") {
                $discount_value = $promocode->value;
            }
            if ($promocode->type == "percentage") {
                $intermediate = $calculated_amount * $promocode->value;
                $discount_value = round($intermediate / 100, 2);
                // $discount_value = $intermediate/100;
            }

            if ($promo_code_value != $discount_value) {
                Log::info("discounted " . $promo_code_value . ' ' . $discount_value);
                //return $this->sendNotOk('Discount Amount mismatch', '3408');
            }
            $discount_id = $promocode->code;
        }

        if ($calculated_amount == $total_price) {
            $user = JWTAuth::parseToken()->toUser();

            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();
            //  $user_address=User_address::find($addess_id);

            if (!$default_address) {
                return $this->sendNotOk('Invalid Address id', '309');
            }

            if ($default_address->user_id != $user->id) {
                return $this->sendNotOk('No permission', '30');
            }

            $address_flatname = $default_address->flat_name;
            $building = $default_address->building;
            $street = $default_address->street;
            // $address_address = $default_address->address;
            $landmark = $default_address->landmark;
            $other_details = $default_address->other_details;
            $address_type = $default_address->type;
            // $address_mobile = $user_address->mobile;
            $space = " ";

            //  $delivery_address= $address_flatname.$space. $address_address.$space.$landmark.$space. $other_details;

            $order = new Order;
            $order->remarks = $remarks;
            if ($payment_option == "cash on delivery") {
                $order->order_status_id = 1;
            } elseif ($payment_option == "online payment") {
                $order->order_status_id = 0;
            }
            $current_timestamp = Carbon::now()->timestamp;
            $generated_order_id = "FS" . $current_timestamp . rand(100000, 999999);
            //  $generated_order_id = "AE".date("Ymdhs").rand(10,99);
            $order->order_id = $generated_order_id;
            $order->total_price = $calculated_amount - $discount_value;
            $order->actual_total = $calculated_amount;
            $order->payment_option = $payment_option;
            $order->address_type = $address_type;
            $order->is_favorite = $is_favorite;
            $order->date_of_purchase = $date_of_purchase;
            // $order->name=$address_name;
            $delivery_charge = Settings::where('attribute_name', 'Delivery Charge')->first();
            $order->delivery_charge = $delivery_charge1->charge;
            // $order->address=$address_address;
            $order->landmark = $landmark;
            $order->building = $building;
            $order->street = $street;
            $order->address_other_details = $other_details;
            $order->flat_name = $address_flatname;
            $order->mobile = $user->countrycode->country_code . $user->mobile;
            $order->area_code = $delivery_charge1->code;
            $order->area_name = $delivery_charge1->name;
            if ($payment_option == "cash on delivery") {
                $order->payment_status_id = "7";
            }

            if ($payment_option == "online payment") {
                $order->payment_status_id = "1";
            }
            $order->discount_code = $discount_id;
            $order->discount_price = $discount_value;

            // $order->total_price=$calculated_amount;
            if ($user->orders()->save($order)) {

                foreach ($order_items as $order_item) {
                    $product_item = Cake::find($order_item['product_id']);

                    $ordered_item = new Order_item;
                    $ordered_item->item_name = $product_item->title;
                    $ordered_item->code = $product_item->code;
                    $ordered_item->product_id = $product_item->id;
                    $ordered_item->description = $product_item->description;
                    $ordered_item->qty = $order_item['quantity'];
                    $ordered_item->price = $order_item['quantity'] * $product_item->price;
                    $itemImage = $product_item->image;

                    $folder_name = "cakes";
                    $save_folder_name = "ordered_items";
                    $extension = File::extension($itemImage);
                    $source_directory = public_path('images/' . $folder_name . '/' . $itemImage);
                    if (File::exists($source_directory)) {
                        $four_digit_random_number = mt_rand(1000, 9999);
                        $imageName = date("Ymdhis") . '_' . time() . $four_digit_random_number . '.' . $extension;
                        $detination_directory = public_path('images/' . $save_folder_name . '/' . $imageName);

                        if (File::exists($detination_directory)) {
                            $status = [
                                'status' => 'notok',
                                'statuscode' => '4000',
                                'message' => 'error',
                                'data' => 'File Name Already Exist.',
                            ];
                            return response()->json($status);
                        }

                        $success = File::copy($source_directory, $detination_directory);

                    }
                    $ordered_item->image = $imageName;
                    $order_item_save = $order->orderitems()->save($ordered_item);

                    if (!$order_item_save) {
                        return $this->sendNotOk('Something went wrong', '30');
                    }

                    if ($order_item['order_item_addon']) {
                        $order_addons = $order_item['order_item_addon'];
                        foreach ($order_addons as $order_addon) {
                            $addon = ProductAddon::with('addon_details')
                                ->find($order_addon['addon_id']);
                            $ordered_addon = new OrderItemListAddon;
                            $ordered_addon->title = $addon->addon_details->title;
                            $ordered_addon->code = $addon->addon_details->code;
                            $ordered_addon->qty = $order_addon['quantity'];
                            $ordered_addon->price = $addon->price * $order_addon['quantity'];
                            $order_item_save->order_item_addon_relation()->save($ordered_addon);

                        }
                    }

                    //  if($order_item['order_item_list']){
                    //     $order_item_lists = $order_item['order_item_list'];
                    //     foreach ($order_item_lists as $order_item_list) {
                    //        $ordered_item_list=new OrderItemList;
                    //        $product_item_list = ProductItem::with('item_details')
                    //        ->find($order_item_list['item_list_id']);

                    //        $ordered_item_list->title=$product_item_list->item_details->title;
                    //        $ordered_item_list->code=$product_item_list->item_details->code;
                    //        $ordered_item_list->qty=$order_item_list['quantity'];
                    //        $order_item_list_save = $order_item_save->order_item_list_relation()->save($ordered_item_list);
                    //        if($order_item_list['order_item_list_attributes']){
                    //             $order_item_list_attributes = $order_item_list['order_item_list_attributes'];
                    //            foreach ($order_item_list_attributes as $order_item_list_attribute) {
                    //             $product_item_list_attribute = ProductItemAttribute::with('attribute_details')
                    //             ->find($order_item_list_attribute['item_list_attribute_id']);
                    //             $ordered_item_list_attribute=new OrderItemListAttribute;
                    //             $ordered_item_list_attribute->title= $product_item_list_attribute->attribute_details->title;
                    //             $order_item_list_attribute_save=$order_item_list_save->order_item_list_attribute_relation()->save($ordered_item_list_attribute);

                    //             if($order_item_list_attribute['order_item_list_attribute_values']){
                    //                 $order_item_list_attribute_values=$order_item_list_attribute['order_item_list_attribute_values'];
                    //                 foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                    //                     $ordered_item_list_attribute_value=new OrderItemListAttributeValue;
                    //                     $product_item_list_attribute_value = ProductItemAttributeValue::with('attribute_value_details')
                    //                     ->find($order_item_list_attribute_value['item_list_attribute_value_id']);
                    //                     $ordered_item_list_attribute_value->title =  $product_item_list_attribute_value->attribute_value_details->title;
                    //                     $ordered_item_list_attribute_value->code =  $product_item_list_attribute_value->attribute_value_details->code;
                    //                     $ordered_item_list_attribute_value->qty =  $order_item_list_attribute_value['quantity'];
                    //                     $ordered_item_list_attribute_value->price = $product_item_list_attribute_value->price* $order_item_list_attribute_value['quantity'];
                    //                     $order_item_list_attribute_value_save=$order_item_list_attribute_save->order_item_list_attribute_value_relation()->save($ordered_item_list_attribute_value);

                    //                 }
                    //             }

                    //            }

                    //        }

                    //     }

                    //  }

                }

                //    foreach ($order_items as $key => $value) {

                //     if($value['customized']=="yes"){

                //         $order_item = new Order_item;
                //         $custom_options =  $value['custom_options'];
                //         $base_price_id = $custom_options['0']['base_price_id'];
                //          $topping_price_id = $custom_options['0']['topping_price_id'];
                //         $base_id= $custom_options['0']['base_id'];
                //         $topping_id= $custom_options['0']['topping_id'];
                //         $size1_id= $custom_options['0']['size_id'];
                //         $edited_image= $custom_options['0']['edited_image'];
                //         $base = Base::find($base_id);
                //         $top = Topping::find($topping_id);
                //         $size = Size::find($size1_id);
                //         $size_price = $size->price;

                //         $order_item->item_name = $top->title;
                //         $order_item->customized = "yes";
                //         $order_item->qty = $size->size;

                //         // $order_item->price = $top->price;
                //         $base_price_full = Base_Price::find($base_price_id);

                //          $base_price = $base_price_full->price;

                //          $topping_price_full = Topping_Price::find($topping_price_id);

                //          $topping_price = $topping_price_full->price;
                //          $custom_total =  $design_charge+$topping_price+$base_price+$size_price;
                //          $order_item->price = $custom_total;

                //         $image_name = ImageUpload::find($edited_image);

                //          $folder_name="designs";
                //          $save_folder_name="ordered_items";
                //          $extension = File::extension($image_name->image);
                //          $source_directory = public_path('images/'.$folder_name.'/'.$image_name->image);
                //          if(File::exists($source_directory))
                //          {
                //            $four_digit_random_number = mt_rand(1000, 9999);
                //            $imageName = date("Ymdhis").'_'.time().$four_digit_random_number.'.'.$extension;
                //            $detination_directory = public_path('images/'.$save_folder_name.'/'.$imageName);

                //            if(File::exists($detination_directory))
                //            {
                //                $status = [
                //                    'status'=>'notok',
                //                    'statuscode'=>'4000',
                //                    'message'=>'error',
                //                    'data' => 'File Name Already Exist.'
                //                ];
                //                return response()->json($status);
                //             }

                //                $success = File::copy($source_directory,$detination_directory);

                //        }

                //          $order_item->image = $imageName;
                //          $order_item_save = $order->orderitems()->save($order_item);
                //          if( !$order_item_save){
                //             return  $this->sendNotOk('Something went wrong','30');
                //          }

                //         $custom = new Customization;
                //         $custom->shape=$custom_options['0']['shape'];
                //         $custom->type=$custom_options['0']['type'];
                //         $original_image= $custom_options['0']['original_image'];
                //         $custom->topping_name=$top->title;
                //         $custom->base_name=$base->title;
                //         $custom->topping_price=$topping_price;
                //         $custom->base_price=$base_price;
                //         $custom->design_price=$design_charge;
                //         $custom->size_price=$size_price;
                //          $topping_image = $top->image;
                //          $base_image = $base->image;
                //         $foldertp_name="toppings";
                //         $save_folder_name="customization";

                //         $extension = File::extension($topping_image);
                //         $source_directory = public_path('images/'.$foldertp_name.'/'. $topping_image);
                //         if(File::exists($source_directory))
                //         {
                //           $four_digit_random_number = mt_rand(1000, 9999);
                //           $topping_img = date("Ymdhis").'_'.time().$four_digit_random_number.'.'.$extension;
                //           $detination_directory = public_path('images/'.$save_folder_name.'/'.$topping_img);

                //           if(File::exists($detination_directory))
                //           {
                //               $status = [
                //                   'status'=>'notok',
                //                   'statuscode'=>'4000',
                //                   'message'=>'error',
                //                   'data' => 'File Name Already Exist.'
                //               ];
                //               return response()->json($status);
                //            }

                //               $success = File::copy($source_directory,$detination_directory);

                //       }

                //      $custom->topping_image=$topping_img;

                //       $folderbase_name="bases";
                //         $save_folder_name="customization";
                //         $extension = File::extension($base_image);
                //         $source_directory = public_path('images/'.$folderbase_name.'/'. $base_image);
                //         if(File::exists($source_directory))
                //         {
                //           $four_digit_random_number = mt_rand(1000, 9999);
                //           $base_img = date("Ymdhis").'_'.time().$four_digit_random_number.'.'.$extension;
                //           $detination_directory = public_path('images/'.$save_folder_name.'/'.$base_img);

                //           if(File::exists($detination_directory))
                //           {
                //               $status = [
                //                   'status'=>'notok',
                //                   'statuscode'=>'4000',
                //                   'message'=>'error',
                //                   'data' => 'File Name Already Exist.'
                //               ];
                //               return response()->json($status);
                //            }

                //               $success = File::copy($source_directory,$detination_directory);

                //       }

                //         $custom->base_image=$base_img;
                //         $image_name = ImageUpload::find($original_image);
                //         $folderdesign_name="designs";
                //         $save_folder_name="customization";
                //         $extension = File::extension($base_image);
                //         $source_directory = public_path('images/'.$folderdesign_name.'/'. $image_name->image);
                //         if(File::exists($source_directory))
                //         {
                //           $four_digit_random_number = mt_rand(1000, 9999);
                //           $design_img = date("Ymdhis").'_'.time().$four_digit_random_number.'.'.$extension;
                //           $detination_directory = public_path('images/'.$save_folder_name.'/'.$design_img);

                //           if(File::exists($detination_directory))
                //           {
                //               $status = [
                //                   'status'=>'notok',
                //                   'statuscode'=>'4000',
                //                   'message'=>'error',
                //                   'data' => 'File Name Already Exist.'
                //               ];
                //               return response()->json($status);
                //            }

                //               $success = File::copy($source_directory,$detination_directory);

                //       }

                //         $custom->design_image=$design_img;

                //         $custom_item_save = $order_item->options()->save($custom);

                //     }
                //     else{
                //         $product_details=Cake::find($value['product_id']);
                //       $order_item = new Order_item;
                //       $order_item->item_name = $product_details->title;
                //       $order_item->customized = "no";
                //       $folder_name="cakes";
                //       $save_folder_name="ordered_items";
                //       $extension = File::extension($product_details->image);
                //       $source_directory = public_path('images/'.$folder_name.'/'.$product_details->image);
                //       if(File::exists($source_directory))
                //       {
                //         $four_digit_random_number = mt_rand(1000, 9999);
                //         $imageName = date("Ymdhis").'_'.time().$four_digit_random_number.'.'.$extension;
                //         $detination_directory = public_path('images/'.$save_folder_name.'/'.$imageName);

                //         if(File::exists($detination_directory))
                //         {
                //             $status = [
                //                 'status'=>'notok',
                //                 'statuscode'=>'4000',
                //                 'message'=>'error',
                //                 'data' => 'File Name Already Exist.'
                //             ];
                //             return response()->json($status);
                //          }

                //             $success = File::copy($source_directory,$detination_directory);

                //     }
                //     $order_item->image = $imageName;
                //       $product_attib = $product_details->cake_attributes->where('qty',$value['quantity'] )->first();
                //       $order_item->qty = $product_attib->qty;
                //       $order_item->price = $product_attib->price;
                //      $order_item_save = $order->orderitems()->save($order_item);
                //      if( !$order_item_save){
                //         return  $this->sendNotOk('Something went wrong','30');
                //      }

                //     }

                //    }

                //Notification

                if ($order) {
                    if ($payment_option == "cash on delivery") {
                        //  $xmlgenerate = true;
                        //     $NotTitle = 'Order Status';
                        //     $Notmessage =  'Your Order with Order No : '. $order->order_id . ' has been  Placed';

                        //     $notification = new Notification;
                        //     $notification->title = $NotTitle;
                        //     $notification->type = 'order';
                        //     $notification->common_id = $order->id;
                        //     $notification->description = $Notmessage;
                        //     $notification->date_of_notification = $date_of_purchase;
                        //     $notification->image = $imageName;

                        //     $notification->status = 'unread';
                        //    $notificationCreate = $user->notifications()->save($notification);

                        //     $androidTokens = Device_token::where('user_id', $user->id)
                        //     ->where('device','android')
                        //     ->first();

                        //         if($androidTokens)
                        //         {
                        //             $fields['registration_ids'][] = $androidTokens->token;

                        //             $fields['data']['title'] = $NotTitle;
                        //             $fields['data']['message'] = $Notmessage;
                        //             // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
                        //             $fields['data']['type'] = 'order';
                        //             $fields['data']['id'] = $notificationCreate->id;
                        //             $fields['data']['order_id'] = $order->id;
                        //             $fields['data']['user_id'] = $user->id;

                        //            // dump($fields);

                        //             $url = 'https://fcm.googleapis.com/fcm/send';

                        //             //building headers for the request
                        //             $headers = array(
                        //                 'Authorization: key ='. config('constants.ChickingAndroid.apiKey'),
                        //                 'Content-Type:  application/json'
                        //             );

                        //             //Initializing curl to open a connection
                        //             $ch = curl_init();

                        //             //Setting the curl url
                        //             curl_setopt($ch, CURLOPT_URL, $url);

                        //             //setting the method as post
                        //             curl_setopt($ch, CURLOPT_POST, true);

                        //             //adding headers
                        //             curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
                        //             curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                        //             //disabling ssl support
                        //             curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

                        //             //adding the fields in json format
                        //             curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

                        //             //finally executing the curl request
                        //             $result6 = curl_exec($ch);

                        //             // print_r($result6);

                        //             if ($result6 === FALSE) {
                        //                 $json['fcm'] = curl_error($ch);
                        //             }

                        //             //Now close the connection
                        //             curl_close($ch);
                        //         }

                        //         $iosTokens = Device_token::where('user_id', $user->id)
                        //          ->where('device','ios')
                        //         ->first();

                        //         if($iosTokens)
                        //         {
                        //             $iosfields['registration_ids'][] = $iosTokens->token;

                        //             $iosfields['notification']['body'] =   $Notmessage;
                        //             $iosfields['notification']['title'] = $NotTitle;

                        //             $iosfields['data']['title'] = $NotTitle;
                        //             $iosfields['data']['message'] = $Notmessage;
                        //             $iosfields['data']['type'] = 'order';
                        //             $iosfields['data']['id'] = $notificationCreate->id;
                        //             $iosfields['data']['order_id'] = $order->id;
                        //             $iosfields['data']['user_id'] = $user->id;

                        //             $urlios = 'https://fcm.googleapis.com/fcm/send';

                        //             //for android

                        //             //building headers for the request
                        //             $headersios = array(
                        //                 'Authorization: key ='. config('constants.ChickingIOS.apiKey'),
                        //                 'Content-Type:  application/json'
                        //             );

                        //             //Initializing curl to open a connection
                        //             $chios = curl_init();

                        //             //Setting the curl url
                        //             curl_setopt($chios, CURLOPT_URL, $urlios);

                        //             //setting the method as post
                        //             curl_setopt($chios, CURLOPT_POST, true);

                        //             //adding headers
                        //             curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
                        //             curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

                        //             //disabling ssl support
                        //             curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

                        //             //adding the fields in json format
                        //             curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

                        //             //finally executing the curl request
                        //             $result67 = curl_exec($chios);
                        //           //   print_r($result67);
                        //             if ($result67 === FALSE) {
                        //                 $json['fcm'] = curl_error($chios);
                        //             }

                        //             //Now close the connection
                        //             curl_close($chios);
                        //         }

                        //      $xmlgenerate = (new CommonController)->xmlGenerate($order->id);
                        if (true) {
                            //  $urlfrom = Storage::url('/xml/'.$order->order_id.'.xml');
                            // $old_path = public_path().'/xml/'.$order->order_id.'.xml';
                            // $new_path = public_path().'/js/'.$order->order_id.'.xml';
                            // Storage::disk('videos')->move($old_path, $new_path);
                            // $move = File::move($old_path, $new_path);
                          //  $order->points= $addon_point_total;
                            return $this->sendOk($order, 'Order Added Successfully', '301');
                        } else {
                            return $this->sendNotOk('Something went Wrong', '308');
                        }
                    } else if ($payment_option == "online payment") {
                        return $this->sendStatus('pending', $order->id, 'Order Added Successfully,Payment pending', '308');
                        //return redirect()->route('processPayment',$order->id);
                    }

                }

            }

        }

        return $this->sendNotOk('Total Price Mismatch', '303');

        // return $order_items['0'];

    }

    public function cancelOrder($id)
    {
        $order = Order::find($id);
        if (!$order) {
            return $this->sendNotOk('Invalid order ID', '454');
        }

        // if ($order->payment_option == "online payment") {
        //     return $this->sendNotOk('Cancellation not available for prepaid orders, To cancel this order please Contact us', '458');
        // }

        if ($order->order_status_id == "1" || $order->order_status_id == "2" || $order->order_status_id == "6") {
            $order->order_status_id = 6;
            if ($order->save()) {
                return $this->sendResponse('Your order has been cancelled', 787);
            }
        }

        return $this->sendNotOk('Your order now being processed and can no longer be cancelled', 54);

    }

    public function downloadOrderPdf1($id, $return = false)
    {
        $items = Order::with('orderstatus', 'orderitems.order_item_addon_relation'
        , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute', 'orderitems.product', 'paymentDetails')
        ->where('order_id', $id)
        ->get();
        foreach($items as $item) {
            $orders[] = $item;
        }
        //Log::info("pdf order", [$order]);
        $qr = $this->generateZATCAQRCode($orders);

        // Generate PDF
        //$pdf = PDF::loadView('pdf.order', compact('orders', 'qr'));
        
        $data = [
            'orders' => $orders,
            'qr' => $qr
        ];
        $html = view('pdf.order', $data)->render();
    
        // Set the directory path
        $directoryPath = 'app/public/customers/';

    
        // Save PDF to storage folder
        $pdfFileName = $orders[0]->order_id . '.pdf';
        $savePath = storage_path($directoryPath . '/' . $pdfFileName);
        $tmpHtml = storage_path('app/inv_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $pdfFileName) . '.html');
        file_put_contents($tmpHtml, $html);
        shell_exec('wkhtmltopdf --encoding utf-8 --enable-local-file-access --print-media-type --dpi 150 --margin-top 0 --margin-bottom 0 --margin-left 0 --margin-right 0 ' . escapeshellarg($tmpHtml) . ' ' . escapeshellarg($savePath) . ' 2>&1');
        @unlink($tmpHtml);
    
        // Optionally, you can also save the file path in the database or return the path for further use.
        foreach($items as $item) {
            $item->invoice = 'storage/customers/' . $pdfFileName;
            $item->save();
        }
        
        if($return) {
            return $item->invoice;
        } else {
             return $pdf->stream('invoice.pdf');
        }
       
    }

    public function downloadOrderPdf($id, $return = false)
    {
        $items = Order::with(
            'orderstatus',
            'orderitems.order_item_addon_relation',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected',
            'user.userprofile',
            'user.countrycode',
            'order_rating.rating_food_attribute',
            'order_rating.rating_delivery_attribute',
            'orderitems.product',
            'paymentDetails'
        )
        ->where('order_id', $id)
        ->get();

        $orders = [];

        foreach ($items as $item) {
            $orders[] = $item;
        }

        if (empty($orders)) {
            return response()->json(['error' => 'Order not found or invalid order ID'], 404);
        }

        // Generate QR Code
        $qr = $this->generateZATCAQRCode($orders);

        // Generate PDF
        $data = [
            'orders' => $orders,
            'qr' => $qr
        ];
        $html = view('pdf.order', $data)->render();

        
        $directoryPath = 'app/public/customers/';
        $pdfFileName = $orders[0]->order_id . '.pdf';

       
        $savePath = storage_path($directoryPath . '/' . $pdfFileName);
        $tmpHtml = storage_path('app/inv_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $pdfFileName) . '.html');
        file_put_contents($tmpHtml, $html);
        shell_exec('wkhtmltopdf --encoding utf-8 --enable-local-file-access --print-media-type --dpi 150 --margin-top 0 --margin-bottom 0 --margin-left 0 --margin-right 0 ' . escapeshellarg($tmpHtml) . ' ' . escapeshellarg($savePath) . ' 2>&1');
        @unlink($tmpHtml);

        // Save invoice path
        foreach ($items as $item) {
            $item->invoice = 'storage/customers/' . $pdfFileName;
            $item->save();
        }

        if ($return) {
            return $item->invoice;
        } else {
            return response()->download(storage_path($directoryPath . '/' . $pdfFileName));
        }
    }

    

    public function store_listPendingOrders()
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at', 'schedule_date as date_of_purchase')
            ->has('orderitems')
            ->whereIn('order_status_id', [1])
            ->orderBy('schedule_date', 'ASC')
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }

    public function listpendingOrdersByDate(Request $request)
    {
        $validator = Validator::make($request->all(), [
                'date' => 'required',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at', 'schedule_date as date_of_purchase')
            ->has('orderitems')
            ->whereIn('order_status_id', [1])
            ->orderBy('schedule_date', 'ASC')
            ->whereDate('schedule_date', '=', $request->date)
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }


    public function store_listIntransitOrders()
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at', 'schedule_date as date_of_purchase')
            ->where('store_id', '=', $user->user_store->store->id)->whereIn('order_status_id', [4])
            ->orderBy('schedule_date', 'ASC')
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }


    public function store_listScheduledOrders()
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_orders = Order::with('orderstatus:id,title', 'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id')
            ->select('id', 'user_id', 'order_status_id', 'total_price', 'payment_option', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at', 'schedule_date as date_of_purchase')
            ->where('store_id', '=', $user->user_store->store->id)
            ->whereIn('order_status_id', [2,3])
            ->orderBy('schedule_date', 'ASC')
            ->get();
        if ($user_orders->isEmpty()) {
            return $this->sendNotOk('There is no orders', '301');
        }
        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }


    public function store_getOrderbyID($id)
    {
        $user = JWTAuth::parseToken()->toUser();

        $user_orders = Order::with('orderstatus:id,title',
            'orderitems:id,item_name,image,qty,price,order_id,description,code,product_id',
            'orderitems.order_item_addon_relation:id,order_item_id,title,qty,price,code',
            'orderitems.order_item_list_relation:id,order_item_id,title,qty,code',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation:id,order_item_list_id,title',
            'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_WithSelected:id,order_item_list_attribute_id,title,qty,price,code',
            'user:id,mobileno', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')
            ->select('id', 'user_id', 'order_status_id','transaction_type','total_price', 'payment_option', 'date_of_purchase', 'name', 'address', 'mobile', 'invoice', 'order_id', 'discount_code', 'discount_price', 'delivery_charge', 'address_type', 'is_favorite', 'remarks', 'flat_name', 'building', 'street', 'landmark', 'address_other_details', 'area_code', 'area_name', 'payment_status_id', 'actual_total', 'created_at','store_id','schedule_date','schedule_from','schedule_to')
            ->find($id);
        if (!$user_orders) {
            return $this->sendNotOk('There is no such orders', '303');
        }

        // if ($user->id != $user_orders->user_id) {
        //     return $this->sendNotOk('No permission', '301');
        // }
        //  return $user_orders->store_id;


        if ($user->user_store->store->id != $user_orders->store_id) {
            return $this->sendNotOk('No permission', '301');
        }

        return $this->sendOk($user_orders, 'Order Fetched Successfully', '302');

    }


    public function store_getAllOrderStatus()
    {
        $fullStatus = Order_status::all();

        return $this->sendOk($fullStatus->take(6), 'Order Statuses Successfully', '302');

    }


    public function store_changeOrderStatus(Request $request,$id)
    {

        $user = JWTAuth::parseToken()->toUser();

        $validator = Validator::make($request->all(), [


            'status_id' => 'required|in:2,3,4,5,6',


        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }


        $order = Order::where('id',$id)->where('store_id',$user->user_store->store->id)->first();

        if (!$order) {
            return $this->sendNotOk('Invalid ID', '301');
        }

       // return $order;

        if ($order->order_status_id<$request->status_id) {
            $order->order_status_id = $request->status_id;


            if ($order->save()) {

                $update_status_arr = [
                    'status'=>0,
                ];
                $update_status = Order_status_track::where('order_id', $id)->update($update_status_arr);
                // $update_status->status = 0;
                // $update_status->save();
        
                $track = new Order_status_track;
                $track->order_id = $id;
                $track->order_status_id = $request->status_id;
                $track->updated_user_id = $user->id;
                $save_track = $track->save();

               $notification   = (new NotificationController)->orderStatusChangeNotification($order->id);
                return $this->sendOk($order, 'Order Status changed Successfully', '302');
            }
        }


        return $this->sendNotOk('Something went wrong', '301');






    }
    
    public function getRewards()
    {
        $user = JWTAuth::parseToken()->toUser();
       
        $log_datas=LoyaltyPointsLog::where('user_id',$user->id)->latest()->take(10)->get();
        // ->where('type','purchase')->where('type','referrals')->
        // where('type','visit')->get();
        //  $visit=$purchase=$referrals=$total_wallet=0;
        $total_wallet=0;
          $loyalty_data=array();
          //dd(count( $log_datas));
         if(count( $log_datas)>0){
            $user_profile=User_profile::where('user_id',$user->id)->first();

            if(empty($user_profile->referral_code)){

                $user_profile->referral_code = (new UserProfileController)->generateRandomString(6);
                $user_profile->save();

            }

          foreach( $log_datas as  $log_data){
        //     if($log_data->type=='visit'){
        //         $visit=1;
        //     }if($log_data->type=='purchase'){
        //         $purchase=1;
        //    }if($log_data->type=='referrals'){
        //          $referrals= 1;
        //    }
           $transaction['date']=date('d-m-Y', strtotime($log_data->created_on));
           $transaction['order_id']=$log_data->order_id;
           $transaction['type']=$log_data->type;
           $transaction['value']=$log_data->points;
           array_push($loyalty_data,  $transaction);
          $total_wallet+=$log_data->points;
        }

       // $total_count=$visit+$purchase+$referrals;
      //  if(  $total_count==3){
            // $user_profile=User_profile::where('user_id',$user->id)->first();

            // $user_profile->wallet= $total_wallet;
            // $user_profile->save();

            
            $referral_sum = LoyaltyPointsLog::where(['user_id'=> $user->id,'type'=>'referrals'])->sum('points');
            $visit_sum = LoyaltyPointsLog::where(['user_id'=> $user->id,'type'=>'visit'])->sum('points');
            $purchase_sum = LoyaltyPointsLog::where(['user_id'=> $user->id,'type'=>'purchase'])->sum('points');


            $data = array (
                'ref_url' => route('signup',['ref'=>$user_profile->referral_code]),
                'wallet_balance' => $user_profile->wallet,
                'wallet_history' => $loyalty_data,
                'referral_code' => $user_profile->referral_code,
                'wallet_type' =>
                                [
                                'visit' => $visit_sum,
                                'purchase' => $purchase_sum,
                                'referral' => $referral_sum
                                ]

                
            );
            return $this->sendOk($data, 'wallet data Fetched Successfully', '302');

        //}

      //  dd( $loyalty_data);
        }
       // dd($log_data);
        // $data = array (
        //     'total_rewards' => 20,
        //     'reward_history' => array(
        //         array(
        //             'date' => '21-12-2021',
        //             'order_id' => 'AE1232231122121',
        //             'type' => 'add',
        //             'value' => 10,
        //         ),
        //         array(
        //             'date' => '21-12-2021',
        //             'order_id' => 'AE154455343434',
        //             'type' => 'add',
        //             'value' => 10,
        //         ),
        //         array(
        //             'date' => '21-12-2021',
        //             'order_id' => 'AE152232323232',
        //             'type' => 'deduct',
        //             'value' => 10,
        //         ),
        //     )
        // );
        return $this->sendNotOk('wallet data not found', '301');

    }

    public  function generateRandomString($length = 20) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    public  function walletBalance(Request $request) {
        $user = JWTAuth::parseToken()->toUser();
        $user_profile=User_profile::where('user_id',$user->id)->first();
        $data = array (
            'wallet_balance' => $user_profile->wallet,
                   
        );
        return $this->sendOk($data, 'wallet balance Fetched Successfully', '302');

    }

    public  function bulkStatusUpdate(Request $request) {
        $validator = Validator::make($request->all(), [

           'status_id' => 'required|exists:order_statuses,id',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $Notmessage="";
        if(
            count($request->orders) >0
        ){

            foreach($request->orders as $order){


                if( Order::find($order['order_id'])){
                    $status_check=Order_status_track::where('order_id',$order['order_id'])->where('order_status_id',$request->status_id)->first();
                    if(!$status_check){
                    $order_status=Order::find($order['order_id']);
                    $order_status->order_status_id = $request->status_id;
                    $order_status->save();

                    $track = new Order_status_track;
                    $track->order_id = $order_status->id;
                    $track->order_status_id = $request->status_id;
                    $track->updated_user_id = $order_status->user_id;
                    $save_track = $track->save();
        
                    $NotTitle = 'Order Status';
        
                    if ($request->status_id == 2) {
                        $NotTitle = 'Order Confirmed';
                        $Notmessage = 'Order confirmed! Thank you for choosing Chicking.';
                    } else if ($request->status_id == 3) {
                        $NotTitle = 'Order Preparing';
                        $Notmessage = "Order preparing! We're working on getting your delicious meal ready.";
                    } else if ($request->status_id == 4) {
                        $NotTitle = 'Order Despatched';
                        $Notmessage = 'Order dispatched! Your mouthwatering meal is on its way to you.';
                    } else if ($request->status_id == 5) {
                        $NotTitle = 'Order Delivered';
                        $Notmessage = "Order delivered! Enjoy your meal from Chicking. Thank you for choosing us!";
                    } else if ($request->status_id == 6) {
                        $NotTitle = 'Order Cancelled';
                        $Notmessage = "Order cancelled. We apologize for any inconvenience caused. If you have paid in advance, please note that the refund will be processed within 7 working days. If you have any questions or need further assistance, please contact our customer support.Thank you.";
                    }else if ($request->status_id == 1) {
                        $NotTitle = 'Order Placed';
                        $Notmessage = 'Thank you for choosing Chicking! Order placed successfully.';
                    } else if ($request->status_id == 7) {
                        $Notmessage = 'your order payment is success';
                    }   
        //dd( $Notmessage);
                   $this->fcmUpdate( $order_status,$NotTitle,$Notmessage);
                }
                }
            }
        }
       // dd(count($request->orders));
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'orders status updated Successfully',
    
        ]);   

    }
    
    public  function posBulkStatusUpdate(Request $request) {
        $validator = Validator::make($request->all(), [

           'status_id' => 'required|exists:order_statuses,id',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $Notmessage="";
        if(
            count($request->orders) >0
        ){

            foreach($request->orders as $order){


                if( Order::find($order['order_id'])){
                    $status_check=Order_status_track::where('order_id',$order['order_id'])->where('order_status_id',$request->status_id)->first();
                    if(!$status_check){
                    $order_status=Order::find($order['order_id']);
                    $order_status->order_status_id = $request->status_id;
                    $order_status->save();

                    $track = new Order_status_track;
                    $track->order_id = $order_status->id;
                    $track->order_status_id = $request->status_id;
                    $track->updated_user_id = $order_status->user_id;
                    $save_track = $track->save();
        
                    $NotTitle = 'Order Status';
        
                    if ($request->status_id == 2) {
                        $NotTitle = 'Order Confirmed';
                        $Notmessage = 'Order confirmed! Thank you for choosing Chicking.';
                        
                    } else if ($request->status_id == 3) {
                        $NotTitle = 'Order Preparing';
                        $Notmessage = "Order preparing! We're working on getting your delicious meal ready.";
                    } else if ($request->status_id == 4) {
                        $NotTitle = 'Order Despatched';
                        $Notmessage = 'Order dispatched! Your mouthwatering meal is on its way to you.';
                    } else if ($request->status_id == 5) {
                        $NotTitle = 'Order Delivered';
                        $Notmessage = "Order delivered! Enjoy your meal from Chicking. Thank you for choosing us!";
                    } else if ($request->status_id == 6) {
                        $NotTitle = 'Order Cancelled';
                        $Notmessage = "Order cancelled. We apologize for any inconvenience caused. If you have paid in advance, please note that the refund will be processed within 7 working days. If you have any questions or need further assistance, please contact our customer support.Thank you.";
                    }else if ($request->status_id == 1) {
                        $NotTitle = 'Order Placed';
                        $Notmessage = 'Thank you for choosing Chicking! Order placed successfully.';
                    } else if ($request->status_id == 7) {
                        $Notmessage = 'your order payment is success';
                    }  
        //dd( $Notmessage);
                    $fcm = new FCM;
                    $fcm->sendFCM('order', $NotTitle, $Notmessage, $order_status);
                }
                }
            }
        }
       // dd(count($request->orders));
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '302',
            'message' => 'orders status updated Successfully',
    
        ]);   

    }

    public  function fcmUpdate($order,$NotTitle,$Notmessage){

        $notification = new Notification;
        $notification->title = $NotTitle;
        $to = Carbon::now();
        $today = $to->toDateString();
        $notification->date_of_notification = $today;
        $notification->type = 'order';
        $notification->common_id = $order->id;
        $notification->description = $Notmessage;
        $notification->image =  $order->orderitems->last()->image;
        $notification->status = 'unread';
        $notification->user_id = $order->user_id;

      //  $user=User::find($order->user_id);
        //$notificationCreate = $user->notifications()->save($notification);
        $notification->save(); 

        $androidTokens = Device_token::where('user_id', $order->user_id)
            ->where('device', 'android')
            ->first();

        if ($androidTokens) {
            $fields['registration_ids'][] = $androidTokens->token;

            $fields['data']['title'] = $NotTitle;
            $fields['data']['message'] = $Notmessage;
            // $fields['data']['image'] = "http://www.cgtindia.in/au/api/public/files/catalog/alloy_1.png";
            $fields['data']['type'] = 'order';
            $fields['data']['id'] = $notification->id;
            $fields['data']['order_id'] = $order->id;
            $fields['data']['user_id'] = $order->user_id;

            // dd($fields);

            $url = 'https://fcm.googleapis.com/fcm/send';

            //building headers for the request
            $headers = array(
                'Authorization: key =' . config('constants.ChickingAndroid.apiKey'),
                'Content-Type:  application/json',
            );

            //Initializing curl to open a connection
            $ch = curl_init();

            //Setting the curl url
            curl_setopt($ch, CURLOPT_URL, $url);

            //setting the method as post
            curl_setopt($ch, CURLOPT_POST, true);

            //adding headers
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            //disabling ssl support
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

            //adding the fields in json format
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

            //finally executing the curl request
            $result6 = curl_exec($ch);

            // print_r($result6);

            if ($result6 === false) {
                $json['fcm'] = curl_error($ch);
            }

            //Now close the connection
            curl_close($ch);
        }

        $iosTokens = Device_token::where('user_id', $order->user_id)
            ->where('device', 'ios')
            ->first();
           
        if ($iosTokens) {
            $iosfields['registration_ids'][] = $iosTokens->token;

            $iosfields['notification']['body'] = $Notmessage;
            $iosfields['notification']['title'] = $NotTitle;

            $iosfields['data']['title'] = $NotTitle;
            $iosfields['data']['message'] = $Notmessage;
            $iosfields['data']['type'] = 'order';
            $iosfields['data']['id'] = $notification->id;
            $iosfields['data']['order_id'] = $order->id;
            $iosfields['data']['user_id'] = $order->user_id;

            $urlios = 'https://fcm.googleapis.com/fcm/send';

            //for android

            //building headers for the request
            $headersios = array(
                'Authorization: key =' . config('constants.ChickingIOS.apiKey'),
                'Content-Type:  application/json',
            );

            //Initializing curl to open a connection
            $chios = curl_init();

            //Setting the curl url
            curl_setopt($chios, CURLOPT_URL, $urlios);

            //setting the method as post
            curl_setopt($chios, CURLOPT_POST, true);

            //adding headers
            curl_setopt($chios, CURLOPT_HTTPHEADER, $headersios);
            curl_setopt($chios, CURLOPT_RETURNTRANSFER, true);

            //disabling ssl support
            curl_setopt($chios, CURLOPT_SSL_VERIFYPEER, false);

            //adding the fields in json format
            curl_setopt($chios, CURLOPT_POSTFIELDS, json_encode($iosfields));

            //finally executing the curl request
            $result67 = curl_exec($chios);

            if ($result67 === false) {
                $json['fcm'] = curl_error($chios);
            }

            //Now close the connection
            curl_close($chios);
        }

    }

    // public function downloadExcelOrderDelivered(Request $request)
    // {

    //     $validator = Validator::make($request->all(), [
    //         'start_date' => 'required|date_format:Y-m-d',
    //         'end_date'=> 'nullable|date_format:Y-m-d',
    //      ]);
 
 
    //      if($validator->fails())
    //      {
             
    //          return  $this->sendError('Validation Failed',$validator->messages());

    //      }
    //      $query = Order::query();
    //      $query->with('orderstatus', 'orderitems.order_item_addon_relation'
    //     , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')
    //     ->where('orders.order_status_id', 5);

    //     if (isset($request->start_date) && !$request->end_date) {
    //         $from =date("Y-m-d", strtotime($request->start_date));
    //        $query->whereDate('orders.schedule_date', '>=', $from);
    //         }
       
    //       if (isset($request->start_date) && isset($request->end_date)) {
    //           $from =date("Y-m-d", strtotime($request->start_date));
    //           $to =date("Y-m-d", strtotime($request->end_date));
    //       // dd($from);
    //           $query->whereBetween('orders.schedule_date', [$from, $to]);
    //        //   dd( $query);
    //       }
    //       $data=  $query->get();
    // //  dd(  $data);
    //       return Excel::create('farmasea', function ($excel) use ($data) {
    //         $excel->sheet('mySheet', function ($sheet) use ($data) {
    //             $sheet->cell('A1', function ($cell) {$cell->setValue('Order ID');});
    //             $sheet->cell('B1', function ($cell) {$cell->setValue('Order Date');});
    //             $sheet->cell('C1', function ($cell) {$cell->setValue('Payment Mode');});
    //             $sheet->cell('D1', function ($cell) {$cell->setValue('Schedule Date');});
    //             $sheet->cell('E1', function ($cell) {$cell->setValue('Schedule Time');});
    //             $sheet->cell('F1', function ($cell) {$cell->setValue('Status');});
    //             $sheet->cell('G1', function ($cell) {$cell->setValue('customer name');});
    //             $sheet->cell('H1', function ($cell) {$cell->setValue('customer mobile');});
    //             $sheet->cell('I1', function ($cell) {$cell->setValue('Area');});
    //             $sheet->cell('J1', function ($cell) {$cell->setValue('customer address');});
    //             $sheet->cell('K1', function ($cell) {$cell->setValue('Category');});
    //             $sheet->cell('L1', function ($cell) {$cell->setValue('Description');});
    //             $sheet->cell('M1', function ($cell) {$cell->setValue('Rate');});
    //             $sheet->cell('N1', function ($cell) {$cell->setValue('Unit');});
    //             $sheet->cell('O1', function ($cell) {$cell->setValue('Qty');});
    //             $sheet->cell('P1', function ($cell) {$cell->setValue('Amount');});
    //             $k=2;
    //              if (!empty($data)) {
    //                 foreach ($data as $key => $value) {
    //                     // dd($value->orderitems)
    //                     foreach ($value->orderitems as $key1 => $orderitem){
    //                     foreach ($orderitem->order_item_addon_relation as $singleOption){
                        
    //                     $i=$k++;
                      
    //                     $sheet->cell('A' . $i, $value['order_id']);
    //                     $sheet->cell('B' . $i, $value['date_of_purchase']);
    //                     $sheet->cell('C' . $i, $value['payment_option']);
    //                     $sheet->cell('D' . $i, $value['schedule_date']);
    //                     $sheet->cell('E' . $i, $value['schedule_from']);
    //                     $sheet->cell('F' . $i, ($value->orderstatus)?$value->orderstatus->title:'');
    //                     $sheet->cell('G' . $i, $value['name']);
    //                     $sheet->cell('H' . $i, $value['mobile']);
    //                     $sheet->cell('I' . $i,$this->userArea($value['user_id']));
    //                     $sheet->cell('J' . $i, $value['flat_name'].''.$value['building'].''.$value['landmark'].''.$value['mobile']);
    //                     $sheet->cell('K' . $i, $this->productCategory($orderitem->product_id));
    //                     $sheet->cell('L' . $i, $orderitem->item_name);
    //                     $sheet->cell('M' . $i, ($singleOption->qty!=0 &&$singleOption->price!=0)?$singleOption->price/$singleOption->qty:'');
    //                     $sheet->cell('N' . $i, $singleOption->title);
    //                     $sheet->cell('O' . $i, $singleOption->qty);
    //                     $sheet->cell('P' . $i, $singleOption->price);
                        
    //                 }
    //             }
    //         }
    //             }
    //         });
    //     })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    // }


    public function productCategory($cake_id){

       $cat_id= ProductProductCategory::where('cake_id',$cake_id)->first();

       $cat_name= Cake_category::find($cat_id->cake_category_id);
     //  dd(  $cat_name);
       $name=($cat_name)?$cat_name->title:'';
       return $name;
    }

    public function userArea($user_id){

        $area_id= User_address::where('user_id',$user_id)->first();
 
        $area_data= DeliveryArea::find($area_id->area_id);
      //  dd(  $cat_name);
        $name=($area_data)?$area_data->name:'';
        return $name;
     }
  

  
  

    
    
    
    public function placeOrder(Request $request)
    {
        return $this->sendOk([], 'Order Placed Successfully', '302');

    }

    public function sendXMLfailedOrders(Request $request) {
        $xmlgenerate = (new CommonController)->xmlGenerate($request->order_id);

        if($xmlgenerate) {
            return $this->sendOk([], 'XML send Successfully', '302');
        } else {
            return $this->sendNotOk('XML Failed', '302');
        }
    }
    
    public function adminPackagesCustomer($user_id) {
        $query = Order::with('orderitems', 'orderstatus', 'user.userprofile', 'user.countrycode', 'paymentStatus', 'orderitems.product', 'orderitems.product.categories', 'serviceProvider', 'serviceProvider.serviceProviderProfile', 'sessions','freesessions', 'orderitems.product','zone','sessionsteacher','teacherdetail')
            ->where('user_id', $user_id)
            ->whereIn('order_status_id', [1, 2, 3, 4, 5, 6])
            ->orderBy('id', 'DESC');
            
        
       
        $orders = $query->paginate(100);
        $ordersArray = $orders->toArray();

    // Modify the 'zone_id' field structure
    foreach ($ordersArray['data'] as &$order) {
        if (isset($order['zone'])) {
            $order['zone_id'] = [
                'zone' => $order['zone']
            ];
        } else {
            $order['zone_id'] = [
                'zone' => null
            ];
        }

        unset($order['zone']); // Optional: remove the original 'zone' field

        // Freeze allowance for the dashboard (max freeze days = number of sessions).
        $totalFreezeDays = !empty($order['orderitems'][0]['product']['sessions'])
            ? (int) $order['orderitems'][0]['product']['sessions'] : 0;
        $usedFreezeDays = (int) ($order['freeze_used_days'] ?? 0);
        $order['total_freeze_days']     = $totalFreezeDays;
        $order['remaining_freeze_days'] = max($totalFreezeDays - $usedFreezeDays, 0);
        $order['freeze_cycles_used']    = (int) ($order['freeze_cycles'] ?? 0);
        $order['max_freeze_cycles']     = \App\Http\Controllers\CustomerController::MAX_FREEZE_CYCLES;

        // A freeze whose period has already ended should not display as "currently
        // frozen" — otherwise the dashboard only offers Unfreeze (which the backend
        // rejects as "period ended"), leaving the package stuck. Present it as not
        // frozen so the admin can start a new freeze (the freeze endpoint clears the
        // stale status automatically before applying the new one).
        if (($order['freeze_session_status'] ?? null) === 'freeze'
            && !empty($order['freeze_end_date'])
            && strtotime($order['freeze_end_date'])
            && \Carbon\Carbon::parse($order['freeze_end_date'])->lt(\Carbon\Carbon::today())) {
            $order['freeze_session_status'] = 'unfreeze';
            $order['freeze_start_date']     = null;
            $order['freeze_end_date']       = null;
        }
    }
        // if (!$orders) {
        //     return  $this->sendNotOk('There is no orders','309');
        // }
        return $this->sendOk($ordersArray, 'Orders fetched Successfully', '304');
    }
    
    public function adminOrderBuddies($order_id) {
        $data = OrderBuddie::with('countrycode')->where('order_id', $order_id)->get();
        return $this->sendOk($data, 'Buddies fetched Successfully', '304');
    }
    
    public function adminUpdateTrainer1(Request $request) {
        $validator = Validator::make($request->all(), [
           'order_id' => 'required|exists:orders,id',
           'trainer_id' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $order = Order::with('orderitems', 'user.userprofile', 'serviceProvider.serviceProviderProfile')->where('id', $request->order_id)->first();
        
        $trainer_sessions = ServiceProviderSlot::whereIn('status', array('scheduled', 'enroute', 'completed', 'confirmed'))
            ->where('service_provider_id', $order->service_provider_id)->first();
           
        // if($trainer_sessions)
        // return  $this->sendNotOk('Trainer already has sessions. Try rescheduling from sessions page','309');
        $order->service_provider_id = $request->trainer_id;
        $order->save();
        
        // Fetch user data
        $user = $order->user;
        $userName = $user->userprofile->name;
        
        // Prepare subscription data
        $itemNames = $order->orderitems->pluck('item_name')->toArray();
        $subscriptionData = [
            'user_id' => $user->id,
            'name' => $userName,  
            'email' => $user->email, 
            'package_name' => implode(', ', $itemNames),
            'expiry_date' => $order->expiry_date, // Use expiry date from the Order table
            'date_of_purchase' => $order->date_of_purchase,
            'order_id'=>$order->id
        ];

        $subscription = Subscription::where('user_id', $user->id)->first();

        if ($subscription) {
            // If subscription exists, update it
            $subscription->service_provider_id = $order->service_provider_id;
            $subscription->order_id = $order->order_id;
            $subscription->name = $subscriptionData['name'];
            $subscription->email = $subscriptionData['email'];
            $subscription->package_name = $subscriptionData['package_name'];
            $subscription->expiry_date = $subscriptionData['expiry_date'];
            $subscription->date_of_purchase = $subscriptionData['date_of_purchase'];

            $subscription->save();
        } else {
            // If subscription doesn't exist, create a new one
            $subscription = new Subscription();
            $subscription->user_id = $user->id;
            $subscription->service_provider_id = $order->service_provider_id;
            $subscription->name = $subscriptionData['name'];
            $subscription->email = $subscriptionData['email'];
            $subscription->package_name = $subscriptionData['package_name']; 
            $subscription->expiry_date = $subscriptionData['expiry_date'];
            $subscription->date_of_purchase = $subscriptionData['date_of_purchase'];
            $subscription->order_id = $order->order_id;
            
            $subscription->save();
        }

        // Send notifications
        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
        
        $orderNew = Order::with('user.userprofile', 'serviceProvider.serviceProviderProfile')->where('id', $request->order_id)->first();
        $customer_name = $orderNew->user->userprofile->name;
        $trainer_name = $orderNew->serviceProvider->serviceProviderProfile->name;
        $customer_care_email = "info@shagfapp.com";
        $package_name = $order->orderitems[0]->item_name;
        
        $sendData['subject'] = "Shagf - Trainer Assigned";
        if ($order->user->userprofile->language == 'ar') {
            $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
        } else {
            $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your package. For any further assistance, please contact us at $customer_care_email";
        }

        if (isset($message)) {
            $sendData['sms'] = true;
            $sendData['email'] = true;
            $sendData['push'] = true;
            $sendData['customer'] = $order->user;
            $sendData['message'] = $message;
            $data['notifications'] = (new CommonController())->SendNotification($sendData);

            $sendDataTrainer['mobile'] = $orderNew->serviceProvider->mobileno;
            $sendDataTrainer['sms'] = true;
            $sendDataTrainer['email'] = false;
            $sendDataTrainer['push'] = true;
            $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $request->trainer_id)->pluck('token')->toArray();
            $messageTrainer = "Hello $trainer_name, Client $customer_name has been assigned to you for the Package $package_name. Please contact Customer Care for any Further Assistance.";
            $sendDataTrainer['message'] = $messageTrainer;
            $sendDataTrainer['subject'] = "Shagf - Package Assigned";
            (new CommonController())->SendTrainerNotification($sendDataTrainer);
        }
        
        return $this->sendOk($order, 'Trainer updated Successfully', '304');
    }

    public function adminUnassignTrainer(Request $request) {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
        ]);
        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $order = Order::where('id', $request->order_id)->first();

        $loginuser = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype ? $usertype->name : null;
        $permission = Userpermission::where('user_type', $name)->where('section', 'sales')->first();
        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }

        // Clear the trainer/teacher — put the order back to Not Assigned.
        $order->service_provider_id = null;
        $order->teacher_id = "";
        $order->assignment_source = 'unassigned';
        $order->assigned_by = $loginuser->id;
        $order->assignment_trainer_code = null;
        $order->trainer_assigned_at = now();
        $order->save();

        // Append-only audit (who set it back to Not Assigned).
        \App\OrderTrainerAssignment::record($order->id, null, 'unassigned', $loginuser->id);

        return $this->sendOk($order, 'Trainer unassigned. Order set to Not Assigned.', '200');
    }

    public function adminUpdateTrainer(Request $request) {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'trainer_id' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
    
        $order = Order::with('orderitems', 'user.userprofile', 'serviceProvider.serviceProviderProfile')->where('id', $request->order_id)->first();
    
        $trainer_sessions = ServiceProviderSlot::whereIn('status', array('scheduled', 'enroute', 'completed', 'confirmed'))
            ->where('service_provider_id', $order->service_provider_id)->first();
            
        // If trainer already has sessions, handle the case
        // Uncomment and modify if needed
        // if($trainer_sessions)
        // return  $this->sendNotOk('Trainer already has sessions. Try rescheduling from sessions page','309');

        $loginuser = JWTAuth::parseToken()->authenticate();

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','sales')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
            $order->service_provider_id = $request->trainer_id;
            $order->teacher_id = "";
            // Trainer reassigned by a staff member via the admin panel.
            $order->assignment_source = 'manual';
            $order->assigned_by = $loginuser->id;
            $order->assignment_trainer_code = null;
            $order->trainer_assigned_at = now();
            $order->save();
            // Append-only audit (survives later order saves that clobber the columns).
            \App\OrderTrainerAssignment::record($order->id, $request->trainer_id, 'manual', $loginuser->id);

        $ticket = Ticket::where('order_id', $order->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($ticket) {
            $ticket->status = 'resolved';
            $ticket->save();
        }
            
            // Fetch user data
            $user = $order->user;
            $userName = $user->userprofile->name;
            
            // Prepare subscription data
            $itemNames = $order->orderitems->pluck('item_name')->toArray();
            
            $subscriptionData = [
                'user_id' => $user->id,
                'name' => $userName,  
                'email' => $user->email, 
                'package_name' => implode(', ', $itemNames),
                'expiry_date' => $order->expiry_date, // Use expiry date from the Order table
                'date_of_purchase' => $order->date_of_purchase,
                'order_id'=>$order->id
            ];

   

            $subscription = Subscription::where('user_id', $user->id)->first();

            if ($subscription) 
            {
                // If subscription exists, update it
                $subscription->service_provider_id = $order->service_provider_id;
                $subscription->order_id = $subscriptionData['order_id'];
                $subscription->name = $subscriptionData['name'];
                $subscription->email = $subscriptionData['email'];
                $subscription->package_name = $subscriptionData['package_name'];
                $subscription->expiry_date = $subscriptionData['expiry_date'];
                $subscription->date_of_purchase = $subscriptionData['date_of_purchase'];
               
                $subscription->save();
            } 
            else 
            {
                // If subscription doesn't exist, create a new one
                $subscription = new Subscription();
                $subscription->user_id = $user->id;
                $subscription->service_provider_id = $order->service_provider_id;
                $subscription->name = $subscriptionData['name'];
                $subscription->email = $subscriptionData['email'];
                $subscription->package_name = $subscriptionData['package_name']; 
                $subscription->expiry_date = $subscriptionData['expiry_date'];
                $subscription->date_of_purchase = $subscriptionData['date_of_purchase'];
                $subscription->order_id = $subscriptionData['order_id'];
                $subscription->save();
            }

            // Send notifications (keep this as it is)
            $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
            
            $orderNew = Order::with('user.userprofile', 'serviceProvider.serviceProviderProfile')->where('id', $request->order_id)->first();
            $customer_name = $orderNew->user->userprofile->name;
            $trainer_name = $orderNew->serviceProvider->serviceProviderProfile->name;
            $customer_care_email = "info@shagfapp.com";
            $package_name = $order->orderitems[0]->item_name;
            
            $sendData['subject'] = "Shagf - Trainer Assigned";
            $sendData['subject_ar'] = "شغف - مدرب مُعيَّن";

              $message_ar = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
          
                $message_en = "Hello $customer_name, We have assigned $trainer_name as a trainer for your package. For any further assistance, please contact us at $customer_care_email";
            if ($order->user->userprofile->language == 'ar') {
                $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
            } else {
                $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your package. For any further assistance, please contact us at $customer_care_email";
            }

            if (isset($message)) {
                $sendData['sms'] = true;
                $sendData['email'] = true;
                $sendData['push'] = true;
                $sendData['customer'] = $order->user;
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                $sendData['message'] = ($order->user->userprofile->language == 'ar') ? $message_ar : $message_en;
                $data['notifications'] = (new CommonController())->SendNotification($sendData);

                $sendDataTrainer['mobile'] = $orderNew->serviceProvider->mobileno;
                $sendDataTrainer['sms'] = true;
                $sendDataTrainer['email'] = false;
                $sendDataTrainer['push'] = true;
                $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $request->trainer_id)->pluck('token')->toArray();
                $messageTrainer = "Hello $trainer_name, Client $customer_name has been assigned to you for the Package $package_name. Please contact Customer Care for any Further Assistance.";
                $sendDataTrainer['message'] = $messageTrainer;
                $sendDataTrainer['subject'] = "Shagf - Package Assigned";
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            }
            
            return $this->sendOk($order, 'Trainer updated Successfully', '304');

    }

    public function adminUpdateExpiry(Request $request) {
        $validator = Validator::make($request->all(), [
           'order_id' => 'required|exists:orders,id',
           'expiry_date' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $order = Order::with('user.userprofile', 'serviceProvider.serviceProviderProfile', 'orderitems')->where('id', $request->order_id)->first();
        // if($order->expiry_date > $request->expiry_date)
        //     return  $this->sendNotOk('New expiry date should be greater than current expiry date','309');

        $loginuser = JWTAuth::parseToken()->authenticate();

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $salesPermission = Userpermission::where('user_type', $name)->where('section', 'sales')->first();
        $sessionPermission = Userpermission::where('user_type', $name)->where('section', 'session')->first();

        $salesPermissionsArray = $salesPermission ? json_decode($salesPermission->permission, true) : [];
        $sessionPermissionsArray = $sessionPermission ? json_decode($sessionPermission->permission, true) : [];

        // Check if edit is true in either section
        $canEdit = (!empty($salesPermissionsArray['edit']) && $salesPermissionsArray['edit']) ||
                   (!empty($sessionPermissionsArray['edit']) && $sessionPermissionsArray['edit']);

        if (!$canEdit) {
            return  $this->sendNotOk("You don't have permission to access this module.",'309');  
        }
            if($request->expiry_date < Carbon::today()) {
                $order->order_status_id = 3;
            } else {
                $order->order_status_id = 1;
            }
            
            $order->expiry_date = $request->expiry_date;
            $order->save();
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
                $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
                
                $customer_name = $order->user->userprofile->name;
                $trainer_name =$order->serviceProvider->serviceProviderProfile->name ?? null;
                $customer_care_email = "info@shagfapp.com";
                $package_name = $order->orderitems[0]->item_name;
                $invoice_date = $order->date_of_purchase;
                $new_end_date = $request->expiry_date;
                
                $sendData['subject'] = "Shagf - Expiry Updated";
                $sendData['subject_ar'] = "شغف - تاريخ انتهاء الصلاحية المحدث";

                  $message = "Hello $customer_name, Kindly be informed that Expiry Date for $package_name bought on $order->date_of_purchase has been changed to $request->expiry_date. For any further assistance, please contact us at $customer_care_email";
                   $message_ar = "أهلاً " . $customer_name . "، للعلم تم تغيير تاريخ نهاية اشتراكك لباقة " . $package_name . " تم شرائها في " . $invoice_date . " الى تاريخ " . $new_end_date . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                    // if($order->user->userprofile->language == 'ar') {
                    //     $message = "أهلاً " . $customer_name . "، للعلم تم تغيير تاريخ نهاية اشتراكك لباقة " . $package_name . " تم شرائها في " . $invoice_date . " الى تاريخ " . $new_end_date . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                    // } else {
                    //     $message = "Hello $customer_name, Kindly be informed that Expiry Date for $package_name bought on $order->date_of_purchase has been changed to $request->expiry_date. For any further assistance, please contact us at $customer_care_email";
                    // }
            
                if(isset($message)) {
                    $sendData['sms'] = true;
                    $sendData['email'] = true;
                    $sendData['push'] = true;
                    $sendData['customer'] = $order->user;
                    $sendData['message'] = $message;
                    $sendData['message_en'] = $message;
                    $sendData['message_ar'] = $message_ar;
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }
                
                // send notification end
            return $this->sendOk($order, 'Expiry updated Successfully', '304');
       
    }

    public function adminUpdateExpiryteacher(Request $request) {
        $validator = Validator::make($request->all(), [
           'order_id' => 'required|exists:orders,id',
           'expiry_date' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $order = Order::with('user.userprofile', 'teacherdetail', 'orderitems')->where('id', $request->order_id)->first();

       
        // if($order->expiry_date > $request->expiry_date)
        //     return  $this->sendNotOk('New expiry date should be greater than current expiry date','309');

        $loginuser = JWTAuth::parseToken()->authenticate();

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $salesPermission = Userpermission::where('user_type', $name)->where('section', 'sales')->first();
        $sessionPermission = Userpermission::where('user_type', $name)->where('section', 'session')->first();

        $salesPermissionsArray = $salesPermission ? json_decode($salesPermission->permission, true) : [];
        $sessionPermissionsArray = $sessionPermission ? json_decode($sessionPermission->permission, true) : [];

        // Check if edit is true in either section
        $canEdit = (!empty($salesPermissionsArray['edit']) && $salesPermissionsArray['edit']) ||
                   (!empty($sessionPermissionsArray['edit']) && $sessionPermissionsArray['edit']);

        if (!$canEdit) {
            return  $this->sendNotOk("You don't have permission to access this module.",'309');  
        }
            if($request->expiry_date < Carbon::today()) {
                $order->order_status_id = 3;
            } else {
                $order->order_status_id = 1;
            }
            
            $order->expiry_date = $request->expiry_date;
            $order->save();
            // send notification start. Also add with with('serviceProvider.serviceProviderProfile', 'customer.userprofile', 'customer.countrycode')
                $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
                
                $customer_name = $order->user->userprofile->name;
                $trainer_name =$order->teacherdetail->name ?? null;
                $customer_care_email = "info@shagfapp.com";
                $package_name = $order->orderitems[0]->item_name;
                $invoice_date = $order->date_of_purchase;
                $new_end_date = $request->expiry_date;
                
                $sendData['subject'] = "Shagf - Expiry Updated";
                $sendData['subject_ar'] = "شغف - تاريخ انتهاء الصلاحية المحدث";

                  $message = "Hello $customer_name, Kindly be informed that Expiry Date for $package_name bought on $order->date_of_purchase has been changed to $request->expiry_date. For any further assistance, please contact us at $customer_care_email";
                   $message_ar = "أهلاً " . $customer_name . "، للعلم تم تغيير تاريخ نهاية اشتراكك لباقة " . $package_name . " تم شرائها في " . $invoice_date . " الى تاريخ " . $new_end_date . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                    // if($order->user->userprofile->language == 'ar') {
                    //     $message = "أهلاً " . $customer_name . "، للعلم تم تغيير تاريخ نهاية اشتراكك لباقة " . $package_name . " تم شرائها في " . $invoice_date . " الى تاريخ " . $new_end_date . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
                    // } else {
                    //     $message = "Hello $customer_name, Kindly be informed that Expiry Date for $package_name bought on $order->date_of_purchase has been changed to $request->expiry_date. For any further assistance, please contact us at $customer_care_email";
                    // }
            
                if(isset($message)) {
                    $sendData['sms'] = true;
                    $sendData['email'] = true;
                    $sendData['push'] = true;
                    $sendData['customer'] = $order->user;
                    $sendData['message'] = $message;
                    $sendData['message_en'] = $message;
                    $sendData['message_ar'] = $message_ar;
                    $data['notifications'] = (new CommonController())->SendNotification($sendData);
                }
                
                // send notification end
            return $this->sendOk($order, 'Expiry updated Successfully', '304');
       
    }
    
    public function generateZATCAQRCode($orders)
    {
        $predefinedDate = $orders[0]->created_at;
        $formattedTimestamp = $predefinedDate->format('Y-m-d\TH:i:s\Z');
        // Fields specified for the ZATCA QR Code
        $fields = [
            '1' => 'Shagf',
            '2' => '302263385700003',
            '3' => $formattedTimestamp,
            '4' => $orders[0]->total_price,
            '5' => $orders[0]->tax
        ];

        // Encode TLV for each field
        $tlvData = '';
        foreach ($fields as $tag => $value) {
            $tlvData .= $this->encodeTLV($tag, $value);
        }

        // Generate QR code
        $base64EncodedTLV = base64_encode($tlvData);
        $qrCode = QrCode::format('png')->size(200)->generate($base64EncodedTLV);

        // Save or display the image
        $qrCodePath = public_path('zatca_qr_code.png');
        file_put_contents($qrCodePath, $qrCode);

        // Return the path or URL to the generated QR code
        return $qrCodePath;
    }

    

    private function encodeTLV($tag, $value)
    {
        // Encode TLV format
        $tagByte = chr((int)$tag);
        $valueByte = utf8_encode($value);
        $lengthByte = chr(strlen($valueByte));
    
        $tlvEncoded = $tagByte . $lengthByte . $valueByte;
        Log::info('tlv' , [$tlvEncoded]);
        return $tlvEncoded;
    }
    
    public function adminOrderParq($order_id) {
        $data = OrderParq::where('order_id', $order_id)->first();
        return $this->sendOk($data, 'parq fetched Successfully', '304');
    }

    public function adminquestionParq($order_id) {
        $data = OrderChild::where('order_id', $order_id)->get();
        return $this->sendOk($data, 'parq fetched Successfully', '304');
    }

    public function adminviewquestion($order_id) {
        $data = OrderChild::where('order_id', $order_id)->first();
        return $this->sendOk($data, 'parq fetched Successfully', '304');
    }
    
    public function adminOrderRefund($order_id) {

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id', $loginuser->type)->first();
        $name = $usertype->name;
     
        $permission = Userpermission::where('user_type', $name)->where('section','sales')->first();
        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];
     
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
             return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $order = Order::with('paymentDetails')->find($order_id);

        if (!$order) {
            return $this->sendNotOk('Order not found', '404');
        }

        $myFatoorahController = new MyFatoorahController();
        $init = $myFatoorahController->refund($order);

        if (!$init) {
            return $this->sendNotOk('Refund failed or returned invalid response.', '400');
        }

        $order->refund_status = "pending";
        $order->save();

        return $this->sendOk($init, 'Refund initiated successfully', '304');
    }
    public function changePackageStartingDate(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
            'order_id' => 'required|integer|exists:orders,id',
            'starting_date' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 302);
        }

        $order = Order::where('id', $request->order_id)
            ->where('user_id', $request->user_id)
            ->with(['orderitems.cake'])
            ->first();

        if (!$order) {
            return $this->sendNotOk("Order not found for the given user", '302');
        }

        $validityDays = 0;
        foreach ($order->orderitems as $item) {
            if ($item->cake && $item->cake->validity_days) {
                $validityDays += $item->cake->validity_days;
            }
        }

        if ($validityDays <= 0) {
            return $this->sendNotOk("Validity days not found for the order items", '302');
        }

        $startingDate = Carbon::parse($request->starting_date);
        $expiryDate = $startingDate->copy()->addDays($validityDays);

        $order->starting_date = $startingDate->format('Y-m-d');
        $order->expiry_date = $expiryDate->format('Y-m-d');
        $order->save();

        $data = $order;
        return $this->sendOK($data, "Package starting date and expiry date updated successfully", 200);
    }

    public function adminUpdateTeacher(Request $request) {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'teacher_id' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
    
        $order = Order::with('orderitems', 'user.userprofile', 'Teacher')->where('id', $request->order_id)->first();
    
        $trainer_sessions = TeacherSlot::whereIn('status', array('scheduled', 'enroute', 'completed', 'confirmed'))
            ->where('teacher_id', $order->teacher_id)->first();
            
        // If trainer already has sessions, handle the case
        // Uncomment and modify if needed
        // if($trainer_sessions)
        // return  $this->sendNotOk('Trainer already has sessions. Try rescheduling from sessions page','309');

        $loginuser = JWTAuth::parseToken()->authenticate();

         $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','sales')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        
            $order->teacher_id = $request->teacher_id;
            $order->service_provider_id = "";
            $order->save();

        $ticket = Ticket::where('order_id', $order->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        if ($ticket) {
            $ticket->status = 'resolved';
            $ticket->save();
        }
            
            // Fetch user data
            $user = $order->user;
            $userName = $user->userprofile->name;
            
            // Prepare subscription data
            $itemNames = $order->orderitems->pluck('item_name')->toArray();
            
            $subscriptionData = [
                'user_id' => $user->id,
                'name' => $userName,  
                'email' => $user->email, 
                'package_name' => implode(', ', $itemNames),
                'expiry_date' => $order->expiry_date, // Use expiry date from the Order table
                'date_of_purchase' => $order->date_of_purchase,
                'order_id'=>$order->id
            ];

   

            

            // Send notifications (keep this as it is)
            $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
            
            $orderNew = Order::with('user.userprofile', 'Teacher')->where('id', $request->order_id)->first();
            $customer_name = $orderNew->user->userprofile->name;
            $trainer_name = $orderNew->Teacher->name;
            $customer_care_email = "info@shagfapp.com";
            $package_name = $order->orderitems[0]->item_name;
            
            $sendData['subject'] = "Shagf - Teacher Assigned";
            $sendData['subject_ar'] = "شغف - مدرب مُعيَّن";

              $message_ar = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
          
                $message_en = "Hello $customer_name, We have assigned $trainer_name as a trainer for your package. For any further assistance, please contact us at $customer_care_email";
            if ($order->user->userprofile->language == 'ar') {
                $message = "أهلاً " . $customer_name . "، اخترنا لك " . $trainer_name . " كمدرب لك على باقة " . $package_name . ". لطلب أي مساعدة، فضلاً تواصل معنا على " . $customer_care_email;
            } else {
                $message = "Hello $customer_name, We have assigned $trainer_name as a trainer for your package. For any further assistance, please contact us at $customer_care_email";
            }

            if (isset($message)) {
                $sendData['sms'] = true;
                $sendData['email'] = true;
                $sendData['push'] = true;
                $sendData['customer'] = $order->user;
                $sendData['message_en'] = $message_en;
                $sendData['message_ar'] = $message_ar;
                $sendData['message'] = ($order->user->userprofile->language == 'ar') ? $message_ar : $message_en;
                $data['notifications'] = (new CommonController())->SendNotification($sendData);

                $sendDataTrainer['mobile'] = $orderNew->Teacher->mobileno;
                $sendDataTrainer['sms'] = true;
                $sendDataTrainer['email'] = false;
                $sendDataTrainer['push'] = true;
                $sendDataTrainer['trainer_tokens'] = Device_token::where('user_id', $request->trainer_id)->pluck('token')->toArray();
                $messageTrainer = "Hello $trainer_name, Client $customer_name has been assigned to you for the Package $package_name. Please contact Customer Care for any Further Assistance.";
                $sendDataTrainer['message'] = $messageTrainer;
                $sendDataTrainer['subject'] = "Shagf - Package Assigned";
                (new CommonController())->SendTrainerNotification($sendDataTrainer);
            }
            
            return $this->sendOk($order, 'Teacher updated Successfully', '304');

    }






}
