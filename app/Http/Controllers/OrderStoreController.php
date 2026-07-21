<?php

namespace App\Http\Controllers;

use App\Branch;
use App\Cake;
use App\CartGroup;
use App\CartNew;
use App\Device_token;
use App\LanguagesTranslation;
use App\LoyaltyPointsLog;
use App\Notification;
use App\Order;
use App\Order_item;
use App\Order_status_track;
use App\OrderItemList;
use App\OrderItemListAddon;
use App\OrderItemListAttribute;
use App\OrderItemListAttributeValue;
use App\ProductAddon;
use App\TrainerAssignmentLog;
use App\TeacherAssignmentLog;
use App\Teacher;
use App\OrderChild;
use App\AssignzoneTeacher;
use App\AssigncityTeacher;
use App\ProductItem;
use App\User;
use App\UserType;
use App\Userpermission;
use App\RedeemLog;
use App\Card;
use App\UserGoal;
use App\ServiceProviderProfile;
use App\ServiceProviderSlot;
use App\TeacherSlot;
use App\ProductItemAttribute;
use App\ProductItemAttributeValue;
use App\PromoCode;
use App\Settings;
use App\User_profile;
use App\User_address;
use App\OrderBuddie;
use App\OrderParq;
use App\Assignzone;
use App\Trainerzone;
use App\Cakepromocodeproduct;
use App\Helpers\RazorpaySdk;
use App\Helpers\StripePayment;
use App\Helpers\NetworkPayment;
use App\Helpers\FCM;
use App\Helpers\TinyUrlHelper;
use App\Wallet;
use App\Transaction;
use App\SettingsPaymentGateway;

use App\Http\Controllers\CartController as CartController;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Tymon\JWTAuth\Facades\JWTAuth;
use PDF;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OrderStoreController extends ApiBaseController
{
    public function placeOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'payment_option' => 'required',
            // 'promo_code_id' => 'nullable',
            // 'value_plus_card' => 'required|in:yes,no',
            // 'schedule_date' => 'required_if:transaction_type,==,delivery',
            // 'schedule_from' => 'required_if:transaction_type,==,delivery',
            // 'schedule_to' => 'required_if:transaction_type,==,delivery',
            // 'source' => 'required',
            // 'store' => 'required',
            // 'transaction_type' => 'required|in:takeaway,delivery',
            // 'pick_up_time' => 'required_if:transaction_type,==,takeaway',
            // 'user_address_id' => 'required|integer',
            // 'is_favorite' => 'required|in:yes,no',
            // 'wallet' => 'required|in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        Log::info('OrderStoreController - $request', [$request->all()]);

        DB::beginTransaction();
        try {
            $user = JWTAuth::parseToken()->toUser();
            $lang = $user->userprofile->language;

            $registeredAt = \Carbon\Carbon::parse($user->created_at);
            $daysSinceRegister = $registeredAt->diffInDays(\Carbon\Carbon::now());

            // if ($daysSinceRegister > 3) {
            //     $hasFreeSessionInCart =CartNew::where('user_id', $user->id)
            //         ->where('app_type','Fitness')
            //         ->where('cake_id', 384)
            //         ->exists();

            //     if ($hasFreeSessionInCart) {
            //         $canotOrderPlaceFreeSesionAfterThreeDaysMessage = $this->getTranslations('page16', 'canotOrderPlaceFreeSesionAfterThreeDays', $lang);
            //         return $this->sendNotOk($canotOrderPlaceFreeSesionAfterThreeDaysMessage, 204);
            //     }
            // }


            if ($user->status != "active") {
                return $this->sendNotOk('Please logout and login again', '500');
            }

            $store = Branch::with(['city', 'city.country'])->find($request->store);

            if ($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', '500');
            }

            $translations = LanguagesTranslation::where('label', "allowedFreeSession")->first();
            if ($translations && $translations->label !== $translations->translation) {
                if ($request->payment_option === 'cod') {
                    $newOrderDate = Carbon::today()->toDateString();
                    $existingFreeSession = DB::table('orders')
                        ->where('user_id', $user->id)
                        ->where('package_id', 384)
                        ->whereDate('date_of_purchase', $newOrderDate)
                        ->exists();
                    if ($existingFreeSession) {
                        $alreadyUseFreeSessionMessage = $this->getTranslations('page16', 'alreadyUseFreeSession', $lang);
                        return $this->sendNotOk($alreadyUseFreeSessionMessage, 204);
                    }
                }
            }

            $total_price = 0;
            $attributeAmount = 0;
            $productQtyPrice = 0;
            $addonPriceQty = 0;
            $remarks = "";
            $data_array = array();
            $is_favorite = "no";
            $product_total = "0";
            $payment_option = $request->payment_option;
            $addess_id = $request->user_address_id;
            $discount_id = "0";
            $discount_per = " ";
            $discount_value = "0";
            if ($request->promo_code_id) {
                $promo_code_id = $request->promo_code_id;
            }
            $instant_delivery_charge = "0";
            $delivery_charge = "0";
            $addon_point_total = 0;
            $packing_charge = 0;
            $tax = 0;

            $default_address = DB::table('user_addresses')->where('id', $addess_id)->first();


            // $default_address = User_address::with('country')->where('id', $addess_id)->first();

            /* Loop for order items*/

            $user_id = $user->id;
            // Converting cart items to order items format
            $cart = CartNew::with(['cake', 'cartAddons' => function ($query) use ($user_id) {
                $query->join('product_addons', 'cart_addons.product_addon_id', 'product_addons.id')
                    ->select(
                        'product_addons.id',
                        'product_addons.cake_id',
                        'product_addons.price',
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'cart_addons.product_addon_id',
                        'cart_addons.quantity',
                        'cart_addons.cart_id as cart_id'
                    )
                    ->where('product_addons.deleted_at', null)
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details' => function ($q) {
                            $q->select('id', 'title', 'code');
                        }
                    ]);
            }, 'itemsList', 'cartGroup'])
                ->where('cart.user_id', $user_id)
                ->get();

            $cartTotal = 0;

            $cart_product_ids = array();
            foreach ($cart as $cartItem) {
                $product_item = Cake::find($cartItem->cake_id);
                $product_addon = ProductAddon::where('cake_id', $cartItem->cake_id)->first();

                $amount_total = $product_addon->price;

                // Check if the product is active
                if (!$product_item || $product_item->status != 'active') {
                    $cakeName = $product_item->title ?? 'Unknown Product';
                    return $this->sendNotOk("The product '{$cakeName}' is inactive.", '400');
                }
                $cart_product_ids[] = $cartItem->cake_id;
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach ($cartItem->cartAddons as $cartAddon) {
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                foreach ($cartItem->itemsList as $cartItemsList) {
                    foreach ($cartItemsList->cartItemAttributes as $cartItemAttribute) {
                        if ($cartItemAttribute->productItemAttributeValues) {
                            $cartItemAttributeValue = $cartItemAttribute->productItemAttributeValues;
                            //foreach($cartItemAttributeValue as $value){
                            $totalCartItemAttributePrice = $cartItemAttribute->quantity * $cartItemAttributeValue->price;
                            $cartIndividualTotal += $totalCartItemAttributePrice;
                            //}
                        }
                    }
                }
                $cartItem->total = $cartIndividualTotal * $cartItem->qty;
                $cartTotal += $cartItem->total;
            }

            $orderMin = Settings::where('attribute_name', 'minimum_order_amount')->first();

            $calculated_amount = 0;
            $product_total = $cartTotal;
            if ($product_total <= 0) $payment_option = 'cod';
            if ($product_total < $orderMin->attribute_value && $payment_option != 'cod') {
                return $this->sendNotOk('Minimum order amount should be ' . $orderMin->attribute_value, '305');
            }

            if ($payment_option == "cod" || $payment_option == "online-payment") {
                $calculated_amount = round($product_total, 2);
            }


            if ($request->instant_delivery == "yes") {
                $instant_delivery  =  Settings::where('attribute_name', 'instant_delivery_charge')->first();
                $instant_delivery_charge = $instant_delivery->attribute_value;
                $calculated_amount  = $calculated_amount + $instant_delivery_charge;
            }

            $cartGroup = CartGroup::where('user_id', $user->id)->whereNotNull('promo_code_id')->first();
          

            if (isset($cartGroup->promo_code_id)) {
                

                $promo_code_id = $cartGroup->promo_code_id;
                $promocode = PromoCode::where('status', 'active')
                    ->find($promo_code_id);

                if (!$promocode) {
                    return $this->sendNotOk('Your promo code is invalid', '412');
                }

                // Validate promo code validity dates
                $today = Carbon::now()->toDateString();
                if ($promocode->valid_from >= $today) {
                    return $this->sendNotOk('Your promo code is invalid', '304');
                }


                // Validate promo code usage limit
                $no_of_times = $promocode->no_of_times;
                $used_count = Order::where('user_id', $user->id)
                    ->where('discount_code', $promocode->code)
                    ->where('order_status_id', '<>', 0)
                    ->count();

                if ($used_count >= $no_of_times) {
                    return $this->sendNotOk('Promo code has already been used', '306');
                }

                // Check if the promo code applies to specific products
                $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                    ->pluck('cake_id')
                    ->toArray();

                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();

                if (empty($cartGroup->type)) {
                    if (!empty($promoProductIds)) {

                        // Get all product IDs from the cart
                        // Check if any product in the cart matches the promo code's associated products
                        $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

                        if (empty($matchedProductIds)) {
                            return $this->sendNotOk('Your Promo code is invalid', '307');
                        }
                    }
                }

                // Calculate discount
                $discountValue = (new CartController)->getPromocodeDiscount($promo_code_id, $cartTotal, $cartProductIds);

                $discount_value = $discountValue['discount_value'];

                if ($discount_value > 0) {
                    $calculated_amount = $calculated_amount - $discount_value;
                    $discount_id = $discountValue['code'];
                    $discount_per = $discountValue['discount_percentage'];
                }
            }



            // if ($request->wallet == 'yes') {
            //     $wallet_balance = 0;
            //     $wallet_amount = User_profile::where('user_id', Auth::user()->id)->first();
            //     if ($wallet_amount->wallet) {
            //         $amount = round(($wallet_amount->wallet > $calculated_amount) ? $calculated_amount : $calculated_amount - $wallet_amount->wallet, 2);
            //         $wallet_balance = round(($wallet_amount->wallet < $calculated_amount) ? 0 : $wallet_amount->wallet - $calculated_amount, 2);
            //         $calculated_amount = round(($wallet_amount->wallet > $calculated_amount) ? 0 : $calculated_amount - $wallet_amount->wallet, 2);
            //     }
            // }

            $wallet_used = 0;

           if ($request->wallet === 'YES') {

                DB::beginTransaction();

                try {
                    $user = Auth::user();

                    $walletData = Wallet::where('user_id', $user->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$walletData || $walletData->balance <= 0) {
                        DB::rollBack();
                        return $this->sendNotOk('Your wallet is empty', 400);
                    }

                    if ($walletData->balance >= $calculated_amount) {
                        // full wallet usage
                        $wallet_used = $calculated_amount;
                        $calculated_amount = 0;
                    } else {
                        // partial wallet usage
                        $wallet_used = $walletData->balance;
                        $calculated_amount -= $wallet_used;
                    }

                    // Deduct safely
                    $walletData->balance -= $wallet_used;
                    $walletData->save();

                    // Create transaction (DEBIT because money is used)
                    Transaction::create([
                        'user_id'      => $user->id,
                        'wallet_id'    => $walletData->id,
                        'amount'       => $wallet_used,
                        'title'       => "Package Purchased",
                        'title_ar'       => "تم شراء الحزمة",
                        'type'         => 'debit',
                        'status'       => 'success',
                        'description'  => 'Amount used from wallet',
                        'description_ar'  => 'المبلغ المستخدم من المحفظة',
                    ]);

                    DB::commit();

                } catch (\Exception $e) {
                    DB::rollBack();
                    return $this->sendNotOk($e->getMessage(), 500);
                }
            }

            ///VALUE CARD CHECK
            if ($request->value_card == "YES") {
                $card_data = Card::where('user_id', Auth::user()->id)->first();

                $amount = round(($card_data->balance > $calculated_amount) ? $calculated_amount : $calculated_amount - $card_data->balance, 2);;
                $card_balance = round(($card_data->balance < $calculated_amount) ? 0 : $card_data->balance - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $card_balance);
                $calculated_amount = round(($card_data->balance > $calculated_amount) ? 0 : $calculated_amount - $card_data->balance, 2);
                Log::debug("calc amount new " . $calculated_amount);
            }

            if (!$store) {
                return   $this->sendNotOk('Invalid Store', 54);
            }

            if ($default_address) {
                $delivery_km_min = Settings::where('attribute_name', 'delivery_km_min')->first();
                $delivery_km_buffer = Settings::where('attribute_name', 'delivery_km_buffer')->first();
                $base_charge = $store->city->country->delivery_base_charge;

                $distance = round(app(CartController::class)->distance($default_address->latitude, $default_address->longitude, $store->latitude, $store->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;

                $additional_charge = $distance > $delivery_km_min->attribute_value ? $store->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;

                $calculated_amount = $calculated_amount + $delivery_charge;
            }

            if ($store->city->country->packing_charge_global > 0 && in_array($request->transaction_type, ['global_takeaway', 'global_delivery'])) {
                $packing_charge = $store->city->country->packing_charge_global;
                $calculated_amount = $calculated_amount + $packing_charge;
            }

            $uaePromotionModule = Settings::where('attribute_name', 'uae_promotion')->first();

            if ($request->source == 'android' || $request->source == 'ios') {
                $orderSource = "mobileApp";
            } else {
                $orderSource = "web";
            }

            if (in_array($request->transaction_type, ['global_takeaway', 'global_delivery']) && $uaePromotionModule->attribute_value == 'yes' && $orderSource == 'mobileApp') {
                $promotion = round($calculated_amount * .15, 2);
                $discount_value = $discount_value + $promotion;

                $calculated_amount = $calculated_amount - $promotion;
            }

            if ($store->city->country->tax_included == 'no') {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $calculated_amount + $tax;
            } else {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / (100 + $store->city->country->tax_percentage);
                // $original_amount = round($calculated_amount + $discount_value - $tax, 2);
                $original_amount = round($amount_total, 2);
            }





            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();

            if ($request->transaction_type == "takeaway" || $request->transaction_type == "global_takeaway") {
                $address_flatname = $store->title;
                $building = '';
                $street = '';
                $landmark = '';
                $other_details = '';
                $address_type = '';
                $latlng = '';
                $delivery_contact_name = '';
                $delivery_contact_phone = '';
            } else {
                if (!$default_address) {
                    return $this->sendNotOk('Invalid Address id', '309');
                }

                $address_flatname = $default_address->flat_name;
                $building = $default_address->building;
                $street = $default_address->street;
                $landmark = $default_address->landmark;
                $other_details = $default_address->address;
                $address_type = $default_address->type;
                $latlng = $default_address->latitude . ',' . $default_address->longitude;
                $delivery_contact_name = $user->userprofile->name;
                $delivery_contact_phone = $user->countrycode->country_code . $user->mobileno;
            }

            $current_timestamp = Carbon::now()->timestamp;
            $created_at = Carbon::now()->setTimezone($store->city->country->time_zone);
            $generated_order_id = "SH-" . $current_timestamp . rand(100, 999);

            foreach ($cart as $order_item) {
                $product_item = Cake::find($order_item->cake_id);
                $order = new Order;
                $order->remarks = $remarks;
                $order->package_id = $product_item->id;
                $order->remaining_sessions = $product_item->sessions;
                $order->instant_delivery = $request->instant_delivery;
                $order->instant_delivery_charge = $instant_delivery_charge;
                $order->transaction_type = $request->transaction_type;

               if ($payment_option == "cod") {
                    $order->order_status_id = 1;
                    $order->payment_status_id = "7";
                } elseif ($payment_option == "online-payment") {

                    if($request->wallet=="YES")
                    {
                        if ($calculated_amount == 0) {
                            
                            // FULL wallet payment
                            $order->order_status_id = 1;
                            $order->payment_status_id = "7";
                        } else {
                           
                            // PARTIAL wallet → still needs payment
                            $order->order_status_id = 0;
                            $order->payment_status_id = "1";
                        }
                    }
                    else
                    {
                        
                        $order->order_status_id = 0;
                        $order->payment_status_id = "1";
                    }
                }
                elseif ($payment_option == "tamara") {
                    $order->order_status_id = 0;
                    $order->payment_status_id = "1";
                }



                $order->order_id = $generated_order_id;
                $order->total_price = $calculated_amount;
                $order->actual_total = $amount_total;
                if ($request->wallet == 'YES' && $calculated_amount == 0) {
                    $order->payment_option = 'Applied Wallet'; // or 'Free'
                } else {
                    $order->payment_option = $payment_option == 'cod' ? 'Free' : $payment_option;
                }
                $order->address_type = $address_type;
                $order->is_favorite = $is_favorite;
                $order->date_of_purchase = $date_of_purchase;
                $order->name = $user->userprofile->name;
                $order->mobile = $user->countrycode->country_code . $user->mobileno;
                $order->delivery_contact_name = $delivery_contact_name;
                $order->delivery_contact_phone = $delivery_contact_phone;
                $order->delivery_charge = $delivery_charge;
                $order->landmark = $landmark;
                $order->building = $building;
                $order->street = $street;
                $order->address_other_details = $other_details;
                $order->flat_name = $address_flatname;
                $order->latlng = $latlng;
                $order->store_id = $store->id;
                $order->store_name = $store->title;
                $order->outlet_code = $store->outlet_code;
                $order->discount_code = $discount_id;
                $order->discount_percentage = $discount_per;
                $order->discount_price = $discount_value;
                $order->tax = $tax;
                $order->packing_charge = $packing_charge;
                $order->source = $request->source;
                $order->wallet_amount = $wallet_used;
                $order->app_type = "Fitness";
                $order->address_id = $request->user_address_id;
                $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                $order->created_at = $created_at;
                $order->days = $daysSinceRegister;
                $order->starting_date = $request->starting_date ?? null;

                // if($product_item->id== 384)
                // {
                //     $wallet = Wallet::firstOrCreate(
                //         ['user_id' => $user->id],
                //         ['balance' => 0]
                //     );

                //     // 🔒 lock wallet row
                //     $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();
                //     $wallet->user_id = $user->id;
                //     $wallet->balance += $calculated_amount;
                //     $wallet->description = "Wallet Amount Added From Buying Free trial Package";
                //     $wallet->type = "Credit";
                //     $wallet->save();

                //     $transaction = Transaction::create([
                //         'user_id'     => $user->id,
                //         'amount'      => $calculated_amount,
                //         'type'        => 'credit',
                //         'description' => 'Wallet amount added from buying free trial package',
                //         'status'      => 'Success',
                //         'reference_id'=> 'TRX-' . time() . '-' . $user->id
                //     ]);
                // }


                // if ($product_item->id == 384) {

                //     // 🎯 Calculate percentage based on days
                //     if ($daysSinceRegister <= 3) {
                //         $finalAmount = $calculated_amount; // 100%
                //     } elseif ($daysSinceRegister <= 7) {
                //         $finalAmount = $calculated_amount * 0.5; // 50%
                //     } else {
                //         $finalAmount = 0; // 0%
                //     }

                //     if ($finalAmount > 0) {

                //         $wallet = Wallet::firstOrCreate(
                //             ['user_id' => $user->id],
                //             ['balance' => 0]
                //         );

                //         // 🔒 lock wallet row
                //         $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

                //         $wallet->balance += $finalAmount;
                //         $wallet->description = "Wallet Amount Added From Buying Free Trial Package";
                //         $wallet->type = "Credit";
                //         $wallet->save();

                //         Transaction::create([
                //             'user_id'     => $user->id,
                //             'amount'      => $finalAmount,
                //             'type'        => 'credit',
                //             'description' => 'Wallet amount added based on registration days rule',
                //             'status'      => 'Success',
                //             'reference_id'=> 'TRX-' . time() . '-' . $user->id
                //         ]);
                //     }
                // }

                if ($order->starting_date) {
                    // If starting_date is provided, base expiry_date on it
                    $order->expiry_date = Carbon::parse($order->starting_date)
                        ->addDays($cartItem->cake->validity_days);
                } else {
                    // Otherwise, use current date as the base
                    $order->expiry_date = Carbon::now()
                        ->addDays($cartItem->cake->validity_days);
                }
                if (isset($cartItem->cartGroup)) {
                    $order->service_provider_id = $cartItem->cartGroup->service_provider_id;
                    if (!empty($order->service_provider_id)) {
                        // Trainer came from the customer's own choice (they entered a trainer code).
                        // If auto-assignment later overrides it, that path re-stamps the source.
                        $order->assignment_source = 'customer_code';
                        $order->assignment_trainer_code = $cartItem->cartGroup->service_provider_id;
                        $order->trainer_assigned_at = now();
                    }
                } else {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                if ($product_item->title === "Free trial (one session)") {
                    $existingFreeSession = Order::where('user_id', $user->id)
                        ->where('app_type','Fitness')
                        ->where('package_id', $product_item->id) // same package
                        ->whereNotIn('order_status_id', [0])     // ignore cancelled
                        ->exists();

                    if ($existingFreeSession) {
                        return $this->sendNotOk('You have already Placed Free Trail Session Order.', '204');
                    }
                }
                $user->orders()->save($order);
                $createdOrderId = $order->id;


                //                $product_item = Cake::find($order_item->cake_id);

                if (!$product_item) {
                    continue;
                }
                log::info("product_item", [$product_item->title]);

                if ($product_item->title === "Free trial (one session)") {
                    log::info("auto assign function", [$product_item->title]);


                    $this->autoAssignTrainer($createdOrderId, $request, $addess_id);
                }

                $orderItemQuantity = $order_item->qty;
                $ordered_item = new Order_item();
                $ordered_item->item_name = $product_item->title;
                $ordered_item->item_name_ar = $product_item->title_ar;
                $ordered_item->code = $product_item->code;
                $ordered_item->product_id = $product_item->id;
                $ordered_item->description = $product_item->description;
                $ordered_item->qty = $orderItemQuantity;
                $ordered_item->price = $orderItemQuantity * $product_item->price;
                $imageName = $product_item->image;
                $ordered_item->image = $imageName;
                $ordered_item->customized = $order_item->notes;
                $order_item_save = $order->orderitems()->save($ordered_item);

                if (!$order_item_save) {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                $cartAddons = $order_item->cartAddons;
                if ($cartAddons->isNotEmpty()) {

                    foreach ($cartAddons as $order_addon) {
                        $addon = ProductAddon::with('addon_details')->find($order_addon->product_addon_id);

                        $ordered_addon = new OrderItemListAddon();
                        $ordered_addon->title = $addon->addon_details->title;
                        $ordered_addon->code = $addon->addon_details->code ? $addon->addon_details->code : $addon->code;

                        if ($ordered_item->price == 0) {
                            $addon_qty = $ordered_item->qty;
                        } else {
                            $addon_qty = $order_addon->quantity;
                        }

                        $ordered_addon->qty =  $addon_qty;
                        $ordered_addon->price = $addon->price * $addon_qty;
                        $order_item_save->order_item_addon_relation()->save($ordered_addon);
                    }
                }

                if ($order_item->itemsList->isNotEmpty()) {
                    $order_item_lists = $order_item->itemsList;

                    foreach ($order_item_lists as $order_item_list) {

                        $product_item = $order_item_list->productItem;
                        $product_item_list = $product_item->item_details;
                        $ordered_item_list = new OrderItemList();


                        $orderItemListQuantity = 0;
                        $ordered_item_list->title = $product_item_list->title;
                        $ordered_item_list->code = $product_item_list->code;
                        $ordered_item_list->qty = $orderItemListQuantity;
                        $order_item_list_save = $order_item_save->order_item_list_relation()->save($ordered_item_list);

                        if ($order_item_list->cartItemAttributes->isNotEmpty()) {
                            $order_item_list_attributes = $order_item_list->cartItemAttributes;


                            foreach ($order_item_list_attributes as $order_item_list_attribute) {
                                $product_item_list_attribute = $order_item_list_attribute->productItemAttributeValues;

                                if ($product_item_list_attribute) {
                                    $ordered_item_list_attribute = new OrderItemListAttribute();
                                    $ordered_item_list_attribute->title = $product_item_list_attribute->attribute_value_details->title;
                                    $order_item_list_attribute_save = $order_item_list_save->order_item_list_attribute_relation()->save($ordered_item_list_attribute);

                                    // $order_item_list_attribute_values = $product_item_list_attribute->attribute_values;
                                    // foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                                    $order_item_list_attribute_valueQuantity = $orderItemQuantity * $order_item_list_attribute->quantity;

                                    $orderItemListQuantity = $order_item_list_attribute_valueQuantity + $orderItemListQuantity;


                                    $ordered_item_list_attribute_value = new OrderItemListAttributeValue();

                                    $ordered_item_list_attribute_value->title = $product_item_list_attribute->attribute_value_details->title;
                                    $ordered_item_list_attribute_value->code = $product_item_list_attribute->attribute_value_details->code;
                                    $ordered_item_list_attribute_value->qty = $order_item_list_attribute_valueQuantity;
                                    $ordered_item_list_attribute_value->price = $product_item_list_attribute->price * $order_item_list_attribute_valueQuantity;
                                    $order_item_list_attribute_save->order_item_list_attribute_value_relation()->save($ordered_item_list_attribute_value);
                                    // }
                                }
                            }

                            $ordered_item_list->qty = $orderItemListQuantity;
                            $ordered_item_list->save();
                        }
                    }
                }

                $cartBuddies = $order_item->cartBuddies;
                if ($cartBuddies->isNotEmpty()) {
                    foreach ($cartBuddies as $buddy) {
                        OrderBuddie::create([
                            'order_id' => $order->id,
                            'name' => $buddy['name'],
                            'country_code_id' => $buddy['country_code_id'],
                            'mobile' => $buddy['mobile'],
                        ]);
                    }
                }

                $cartParqs = $order_item->cartParqs;
                //Log::error('OrderStoreController - order_id', [$order->id]);
                if ($cartAddons->isNotEmpty()) {
                    foreach ($cartParqs as $cartParq) {
                        OrderParq::updateOrCreate([
                            'order_id' => $order->id
                        ], [
                            'order_id' => $order->id,
                            'q1' => $cartParq['q1'],
                            'q1_text' => $cartParq['q1_text'],
                            'q2' => $cartParq['q2'],
                            'q2_text' => $cartParq['q2_text']
                        ]);
                    }
                }


            }

            DB::commit();
            //Notification
            if (isset($order)) {
                if ($payment_option == "cod") {
                    //$xmlgenerate = (new CommonController)->xmlGenerate($order->id);
                    $xmlgenerate = true;
                    if ($xmlgenerate) {
                        CartGroup::where('user_id', $user->id)->delete();

                        $data['customer'] = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

                        $pdf = (new OrderController())->downloadOrderPdf($order->order_id, true);
                        $invoice_url = env('APP_URL') . $pdf;

                        // send notification start.
                        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();

                        if (empty($sendData['customer_tokens'])) {
                            // If customer tokens are not found, log the message and skip sending notification
                            Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                            return $this->sendOk($data, 'Package Subscribe, but no customer tokens found for notification.', '302');
                        }


                        $package_name = $order['orderitems'][0]['item_name'];
                        $customer_name = $data['customer']['userprofile']['name'];
                        $invoice_no = $order->order_id;
                        $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                        
                        $customer_care_email = "info@shagfapp.com";

                        // if ($data['customer']['userprofile']['language'] == 'ar') {
                        //     $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short . "). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";
                        // } else {
                        //     $message = "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no . For any assistance please contact us at $customer_care_email";
                        // }

                        $message_en = getTranslation(
                                'purchase_message',
                                'en',
                                [
                                    'customer_name' => $customer_name,
                                    'package_name' => $package_name,
                                    'invoice_no' => $invoice_no,
                                    'invoice_url' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );

                            $message_ar = getTranslation(
                                'purchase_message',
                                'ar',
                                [
                                    'customer_name' => $customer_name,
                                    'package_name' => $package_name,
                                    'invoice_no' => $invoice_no,
                                    'invoice_url' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );
                        $message = ($data['customer']['userprofile']['language'] == 'ar')
                                    ? $message_ar
                                    : $message_en;
                        $customerProfile = $data['customer']['userprofile'];
                        $sendData['sms'] = $customerProfile['sms_notify'];
                        $sendData['email'] = $customerProfile['email_notify'];
                        $sendData['push'] = $customerProfile['push_notify'];
                        $sendData['customer'] = $data['customer'];
                        $sendData['message'] = $message;
                        $sendData['subject'] = "Shagf - Package Subscribe";
                        $sendData['subject_ar'] = "شغف - تم شراء الباقة";
                        $sendData['message_en'] = $message_en;
                        $sendData['message_ar'] = $message_ar;

                        // dd($sendData);
                        // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                            $data['notifications'] = (new CommonController())->SendNotification($sendData);
                        }

                        // $sendData['sms'] = true;
                        // $sendData['email'] = true;
                        // $sendData['push'] = true;
                        // $sendData['customer'] = $customer;
                        // $sendData['message'] = $message;
                        // $sendData['subject'] = "Shagf - Package purchased";
                        // (new CommonController())->SendNotification($sendData);

                        try {
                            $user_id = $order->user_id;
                            $customer_email = $data['customer']['email'];
                            $customer_mobile = $data['customer']['mobileno'];
                            $messageAdmin = "New package ($package_name) purchased by user ($user_id, $customer_name, $customer_email, $customer_mobile) is purchased.";
                            $sendDataAdmin['email'] = true;
                            $sendDataAdmin['message'] = $messageAdmin;
                            $sendDataAdmin['subject'] = "New Order";
                            (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                        } catch (\Exception $e) {
                            // Handle the exception
                            // You can log the error or perform any other action needed
                            // For example, logging the error:
                            Log::error('Error sending notification to admin: ' . $e->getMessage());
                        }
                        // notification end

                        return $this->sendOk($data_array, 'Order Added Successfully', '301');
                    } else {
                        return $this->sendNotOk('Something went Wrong', '308');
                    }
                } else if ($payment_option == "online-payment") {
                    if ($store->payment_gateway_id == 1) {
                        return StripePayment::stripeIntent($order->id, $user, $addess_id);
                    } else if ($store->payment_gateway_id == 4) {
                        return RazorpaySdk::razorpayIntent($order->id, $user);
                    } else if ($store->payment_gateway_id == 5) {

                        return NetworkPayment::networkPaymentIntent($order->id, $user, $request->source);
                    } else if ($store->payment_gateway_id == 3) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-india/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } 
                    else if ($store->payment_gateway_id == 8) {

                        if($calculated_amount==0)
                        {
                            return $this->sendOk($data_array, 'Order Added Successfully', '301');
                        }
                        else
                        {
                            Log::info('OrderStoreController - payment url myfatoorah', [env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id]);
                            return $this->sendStatus('pending', env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id, 'Order Added Successfully,Payment pending', '308'); 
                        }
                        
                    }
                    else if ($store->payment_gateway_id == 6) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-uae/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('OrderStoreController - orderStore error', [$e]);
            DB::rollback();
            return $this->sendNotOk($e . 'Something went wrong', '500');
        }
    }
    public function editCustomerStartingDays(Request $request, $id)
    {
        $request->validate([
            'days' => 'required|integer|min:0',
        ]);
        // dd($id);
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;
        if ($user->status != "active") {
            return $this->sendNotOk('Please logout and login again', '500');
        }
        $order = Order::find($id);

        if (!$order) {

            return $this->sendNotOk('Order not found', '404');
        }

        $days = $request->days;

        // Update starting_date = today + X days

        $newStartingDate = Carbon::today()->addDays($days);

        // Calculate the number of days shifted forward (if any)
        $oldStartingDate = $order->starting_date ? Carbon::parse($order->starting_date) : null;
        $newStartingDate = Carbon::today()->addDays($request->days);

        $daysShifted = $newStartingDate->diffInDays($oldStartingDate, false);
        // dd($daysShifted);
        // Update starting_date
        $order->starting_date = $newStartingDate;

        // Adjust expiry_date only if it exists and starting date was moved forward
        if ($order->expiry_date && $daysShifted > 0) {
            $order->expiry_date = Carbon::parse($order->expiry_date)->subDays($daysShifted);
        }
        $order->starting_date = Carbon::parse($order->starting_date)->toDateString();
        $order->expiry_date = $order->expiry_date ? Carbon::parse($order->expiry_date)->toDateString() : null;
        $order->save();
        return $this->sendOk($order, "Starting date set to {$newStartingDate->toDateString()} and expiry updated.", '200');
        // return response()->json([
        //     'success' => true,
        //     'message' => "Starting date set to {$newStartingDate->toDateString()} and expiry updated.",
        //     'starting_date' => $order->starting_date->toDateString(),
        //     'expiry_date' => optional($order->expiry_date)->toDateString(),
        // ]);
    }

    public function autoAssignTrainer($orderId, Request $request, $address_id)
    {
        Log::info("auto assign start");
        $user = JWTAuth::parseToken()->toUser();
//        $userprofile = User_profile::where("user_id", $user->id)->first();
        $userprofile = User_profile::select('id','gender','dob','zone_id','city_id')
            ->where('user_id', $user->id)
            ->first();

        // Validate user data
        if (!$userprofile) {
            return response()->json(['message' => 'User profile not found.'], 404);
        }

        $customerGender = $userprofile->gender;
        $customerCity = $userprofile->city_id;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
        // Get user address
//        $selectedAddress = User_address::where('user_id', $user->id)->find($address_id);
        $selectedAddress = User_address::select('id','latitude','longitude')
            ->where('user_id', $user->id)
            ->where('id', $address_id)
            ->first();
        log::info(" customer add ", [$selectedAddress]);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }

        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $userAge = \Carbon\Carbon::parse($userprofile->dob)->age;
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
        // Step 2: If no zone found → stop. Auto-assign must never place an out-of-zone trainer;
        // leave the order Not Assigned. Only a manual admin assignment may cross zones.
        if (!$customerZone) {
            Log::info("Customer outside all zones, leaving order Not Assigned", ['order_id' => $orderId, 'user_id' => $user->id, 'city_id' => $customerCity]);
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

        // No in-zone trainer found → leave the order Not Assigned.
        // City-level (out-of-zone) auto-assignment is intentionally disabled; crossing zones is manual-only.
        Log::warning("Auto-assign failed: no suitable trainer in zone", ['order_id' => $orderId, 'user_id' => $user->id, 'zone_id' => $customerZone->id ?? null, 'city_id' => $customerCity]);
        return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
    }

    private function findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge, $customerCity, $excludeAssigned = true, $customerZone)
    {
        Log::info("findBestTrainer start");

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
                $subQuery->select(DB::raw(1))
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
        // Trainer chosen by the zone-based auto-assignment.
        $order->assignment_source = 'auto';
        $order->assignment_trainer_code = null;
        $order->trainer_assigned_at = now();
        $order->save();
        // Append-only audit (survives later order saves that clobber the columns).
        \App\OrderTrainerAssignment::record($order->id, $order->service_provider_id, 'auto');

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


    public function customplaceOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'payment_option' => 'required',
            // 'promo_code_id' => 'nullable',
            // 'value_plus_card' => 'required|in:yes,no',
            // 'schedule_date' => 'required_if:transaction_type,==,delivery',
            // 'schedule_from' => 'required_if:transaction_type,==,delivery',
            // 'schedule_to' => 'required_if:transaction_type,==,delivery',
            // 'source' => 'required',
            // 'store' => 'required',
            // 'transaction_type' => 'required|in:takeaway,delivery',
            // 'pick_up_time' => 'required_if:transaction_type,==,takeaway',
            // 'user_address_id' => 'required|integer',
            // 'is_favorite' => 'required|in:yes,no',
            // 'wallet' => 'required|in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        Log::info('OrderStoreController - $request', [$request->all()]);

        DB::beginTransaction();
        try {
            $user = JWTAuth::parseToken()->toUser();
            $lang = $user->userprofile->language;
            if ($user->status != "active") {
                return $this->sendNotOk('Please logout and login again', '500');
            }

            $store = Branch::with(['city', 'city.country'])->find($request->store);

            if ($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', '500');
            }

            $translations = LanguagesTranslation::where('label', "allowedFreeSession")->first();
            if ($translations && $translations->label !== $translations->translation) {
                if ($request->payment_option === 'cod') {
                    $newOrderDate = Carbon::today()->toDateString();
                    $existingFreeSession = DB::table('orders')
                        ->where('user_id', $user->id)
                        ->where('package_id', 384)
                        ->whereDate('date_of_purchase', $newOrderDate)
                        ->exists();
                    if ($existingFreeSession) {
                        $alreadyUseFreeSessionMessage = $this->getTranslations('page16', 'alreadyUseFreeSession', $lang);
                        return $this->sendNotOk($alreadyUseFreeSessionMessage, 204);
                    }
                }
            }

            $total_price = 0;
            $attributeAmount = 0;
            $productQtyPrice = 0;
            $addonPriceQty = 0;
            $remarks = "";
            $data_array = array();
            $is_favorite = "no";
            $product_total = "0";
            $payment_option = $request->payment_option;
            $addess_id = $request->user_address_id;
            $discount_id = "0";
            $discount_per = " ";
            $discount_value = "0";
            if ($request->promo_code_id) {
                $promo_code_id = $request->promo_code_id;
            }
            $instant_delivery_charge = "0";
            $delivery_charge = "0";
            $addon_point_total = 0;
            $packing_charge = 0;
            $tax = 0;

            $default_address = DB::table('user_addresses')->where('id', $addess_id)->first();


            // $default_address = User_address::with('country')->where('id', $addess_id)->first();

            /* Loop for order items*/

            $user_id = $user->id;
            // Converting cart items to order items format
            $cart = CartNew::with(['cake', 'cartAddons' => function ($query) use ($user_id) {
                $query->join('product_addons', 'cart_addons.product_addon_id', 'product_addons.id')
                    ->select(
                        'product_addons.id',
                        'product_addons.cake_id',
                        'product_addons.price',
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'cart_addons.product_addon_id',
                        'cart_addons.quantity',
                        'cart_addons.cart_id as cart_id'
                    )
                    ->where('product_addons.deleted_at', null)
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details' => function ($q) {
                            $q->select('id', 'title', 'code');
                        }
                    ]);
            }, 'itemsList', 'cartGroup'])
                ->where('cart.user_id', $user_id)
                ->get();

            $cartTotal = 0;

            $cart_product_ids = array();
            foreach ($cart as $cartItem) {
                $cart_product_ids[] = $cartItem->cake_id;
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach ($cartItem->cartAddons as $cartAddon) {
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                foreach ($cartItem->itemsList as $cartItemsList) {
                    foreach ($cartItemsList->cartItemAttributes as $cartItemAttribute) {
                        if ($cartItemAttribute->productItemAttributeValues) {
                            $cartItemAttributeValue = $cartItemAttribute->productItemAttributeValues;
                            //foreach($cartItemAttributeValue as $value){
                            $totalCartItemAttributePrice = $cartItemAttribute->quantity * $cartItemAttributeValue->price;
                            $cartIndividualTotal += $totalCartItemAttributePrice;
                            //}
                        }
                    }
                }
                $cartItem->total = $cartIndividualTotal * $cartItem->qty;
                $cartTotal += $cartItem->total;
            }

            $orderMin = Settings::where('attribute_name', 'minimum_order_amount')->first();

            $calculated_amount = 0;
            $product_total = $cartTotal;
            if ($product_total <= 0) $payment_option = 'cod';
            if ($product_total < $orderMin->attribute_value && $payment_option != 'cod') {
                return $this->sendNotOk('Minimum order amount should be ' . $orderMin->attribute_value, '305');
            }

            if ($payment_option == "cod" || $payment_option == "online-payment") {
                $calculated_amount = round($product_total, 2);
            }


            if ($request->instant_delivery == "yes") {
                $instant_delivery  =  Settings::where('attribute_name', 'instant_delivery_charge')->first();
                $instant_delivery_charge = $instant_delivery->attribute_value;
                $calculated_amount  = $calculated_amount + $instant_delivery_charge;
            }

            $cartGroup = CartGroup::where('user_id', $user->id)->whereNotNull('promo_code_id')->first();
            // if (isset($cartGroup->promo_code_id)) {
            //     $discountValue = (new CartController)->getPromocodeDiscount($cartGroup->promo_code_id, $cartTotal, $cart_product_ids);
            //     $discount_value = $discountValue['discount_value'];

            //     if($discount_value > 0) {
            //         $calculated_amount = $calculated_amount - $discount_value;
            //         $discount_id = $discountValue['code'];
            //     }

            //     $promo_code_id = $cartGroup->promo_code_id;



            //     $promo_code_id = $cartGroup->promo_code_id;
            //     $promocode = PromoCode::where('status', 'active')
            //         ->find($promo_code_id);
            //     if (!$promocode) {
            //         return $this->sendNotOk('Invalid promo code id', '412');
            //     }
            //     $to = Carbon::now();
            //     $today = $to->toDateString();
            //     $valid_from_result = $promocode->valid_from > $today;

            //     if ($valid_from_result) {
            //         return $this->sendNotOk('Invalid promo code', '304');
            //     }
            //     $valid_to_result = $today >= $promocode->valid_to;
            //     if ($valid_to_result) {
            //         return $this->sendNotOk('Promo code expired', '305');
            //     }

            //     $no_of_times = $promocode->no_of_times;
            //     $used_count = Order::where('user_id', $user->id)
            //         ->where('discount_code', $promocode->code)
            //         ->where('order_status_id', '<>', 0)
            //         ->count();
            //     if ($used_count >= $no_of_times) {
            //         return $this->sendNotOk('Promo code has already been used', '306');
            //     }

            //     // if ($promocode->type == "flat") {
            //     //     $discount_value = $promocode->value;
            //     // }
            //     // if ($promocode->type == "percentage") {
            //     //     $intermediate = $calculated_amount * $promocode->value;
            //     //     $discount_value = round($intermediate / 100, 2);
            //     // }



            // }

            // if (isset($cartGroup->promo_code_id)) {
            //     $promo_code_id = $cartGroup->promo_code_id;
            //     $promocode = PromoCode::where('status', 'active')
            //         ->find($promo_code_id);

            //     if (!$promocode) {
            //         return $this->sendNotOk('Your promo code is invalid', '412');
            //     }

            //     // Validate promo code validity dates
            //     $today = Carbon::now()->toDateString();
            //     if ($promocode->valid_from >= $today) {
            //         return $this->sendNotOk('Your promo code is invalid', '304');
            //     }
            //     if ($today > $promocode->valid_to) {
            //         return $this->sendNotOk('Promo code has expired', '305');
            //     }

            //     // Validate promo code usage limit
            //     $no_of_times = $promocode->no_of_times;
            //     $used_count = Order::where('user_id', $user->id)
            //         ->where('discount_code', $promocode->code)
            //         ->where('order_status_id', '<>', 0)
            //         ->count();

            //     if ($used_count >= $no_of_times) {
            //         return $this->sendNotOk('Promo code has already been used', '306');
            //     }

            //     // Check if the promo code applies to specific products
            //     $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
            //         ->pluck('cake_id')
            //         ->toArray();

            //     if (!empty($promoProductIds)) {
            //         // Get all product IDs from the cart
            //         $cartProductIds = CartNew::where('user_id', $user->id)
            //             ->pluck('cake_id')
            //             ->toArray();

            //         // Check if any product in the cart matches the promo code's associated products
            //         $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

            //         if (empty($matchedProductIds)) {
            //             return $this->sendNotOk('Your Promo code is invalid', '307');
            //         }
            //     }

            //     // Calculate discount
            //     $discountValue = (new CartController)->getPromocodeDiscount($promo_code_id, $cartTotal, $cartProductIds);
            //     $discount_value = $discountValue['discount_value'];

            //     if ($discount_value > 0) {
            //         $calculated_amount = $calculated_amount - $discount_value;
            //         $discount_id = $discountValue['code'];
            //     }
            // }

            if (isset($cartGroup->promo_code_id)) {
                // Check if cake_id is 384, if so, bypass promo code logic
                // if ($cartGroup->cake_id == 384) {
                //     return $this->sendOk('Promo code is not applied for this cake.', '200');
                // }

                $promo_code_id = $cartGroup->promo_code_id;
                $promocode = PromoCode::where('status', 'active')
                    ->find($promo_code_id);

                if (!$promocode) {
                    return $this->sendNotOk('Your promo code is invalid', '412');
                }

                // Validate promo code validity dates
                $today = Carbon::now()->toDateString();
                if ($promocode->valid_from >= $today) {
                    return $this->sendNotOk('Your promo code is invalid', '304');
                }



                // if ($cart[0]['cake_id'] != 384 && $today > $promocode->valid_to) {
                //     return $this->sendNotOk('Promo code has expired', '305');
                // }



                // Validate promo code usage limit
                $no_of_times = $promocode->no_of_times;
                $used_count = Order::where('user_id', $user->id)
                    ->where('discount_code', $promocode->code)
                    ->where('order_status_id', '<>', 0)
                    ->count();

                if ($used_count >= $no_of_times) {
                    return $this->sendNotOk('Promo code has already been used', '306');
                }

                // Check if the promo code applies to specific products
                $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                    ->pluck('cake_id')
                    ->toArray();

                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();

                if (empty($cartGroup->type)) {
                    if (!empty($promoProductIds)) {

                        // Get all product IDs from the cart
                        // Check if any product in the cart matches the promo code's associated products
                        $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

                        if (empty($matchedProductIds)) {
                            return $this->sendNotOk('Your Promo code is invalid', '307');
                        }
                    }
                }

                // Calculate discount
                $discountValue = (new CartController)->getPromocodeDiscount($promo_code_id, $cartTotal, $cartProductIds);

                $discount_value = $discountValue['discount_value'];

                if ($discount_value > 0) {
                    $calculated_amount = $calculated_amount - $discount_value;
                    $discount_id = $discountValue['code'];
                    $discount_per = $discountValue['discount_percentage'];
                }
            }



            if ($request->wallet == 'yes') {
                $wallet_balance = 0;
                $wallet_amount = User_profile::where('user_id', Auth::user()->id)->first();
                if ($wallet_amount->wallet) {
                    $amount = round(($wallet_amount->wallet > $calculated_amount) ? $calculated_amount : $calculated_amount - $wallet_amount->wallet, 2);
                    $wallet_balance = round(($wallet_amount->wallet < $calculated_amount) ? 0 : $wallet_amount->wallet - $calculated_amount, 2);
                    $calculated_amount = round(($wallet_amount->wallet > $calculated_amount) ? 0 : $calculated_amount - $wallet_amount->wallet, 2);
                }
            }

            ///VALUE CARD CHECK
            if ($request->value_card == "YES") {
                $card_data = Card::where('user_id', Auth::user()->id)->first();

                $amount = round(($card_data->balance > $calculated_amount) ? $calculated_amount : $calculated_amount - $card_data->balance, 2);;
                $card_balance = round(($card_data->balance < $calculated_amount) ? 0 : $card_data->balance - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $card_balance);
                $calculated_amount = round(($card_data->balance > $calculated_amount) ? 0 : $calculated_amount - $card_data->balance, 2);
                Log::debug("calc amount new " . $calculated_amount);
            }

            if (!$store) {
                return   $this->sendNotOk('Invalid Store', 54);
            }

            if ($default_address) {
                $delivery_km_min = Settings::where('attribute_name', 'delivery_km_min')->first();
                $delivery_km_buffer = Settings::where('attribute_name', 'delivery_km_buffer')->first();
                $base_charge = $store->city->country->delivery_base_charge;

                $distance = round(app(CartController::class)->distance($default_address->latitude, $default_address->longitude, $store->latitude, $store->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;

                $additional_charge = $distance > $delivery_km_min->attribute_value ? $store->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;

                $calculated_amount = $calculated_amount + $delivery_charge;
            }

            if ($store->city->country->packing_charge_global > 0 && in_array($request->transaction_type, ['global_takeaway', 'global_delivery'])) {
                $packing_charge = $store->city->country->packing_charge_global;
                $calculated_amount = $calculated_amount + $packing_charge;
            }

            $uaePromotionModule = Settings::where('attribute_name', 'uae_promotion')->first();

            if ($request->source == 'android' || $request->source == 'ios') {
                $orderSource = "mobileApp";
            } else {
                $orderSource = "web";
            }

            if (in_array($request->transaction_type, ['global_takeaway', 'global_delivery']) && $uaePromotionModule->attribute_value == 'yes' && $orderSource == 'mobileApp') {
                $promotion = round($calculated_amount * .15, 2);
                $discount_value = $discount_value + $promotion;

                $calculated_amount = $calculated_amount - $promotion;
            }

            if ($store->city->country->tax_included == 'no') {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $calculated_amount + $tax;
            } else {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / (100 + $store->city->country->tax_percentage);
                $original_amount = round($calculated_amount + $discount_value - $tax, 2);
            }





            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();

            if ($request->transaction_type == "takeaway" || $request->transaction_type == "global_takeaway") {
                $address_flatname = $store->title;
                $building = '';
                $street = '';
                $landmark = '';
                $other_details = '';
                $address_type = '';
                $latlng = '';
                $delivery_contact_name = '';
                $delivery_contact_phone = '';
            } else {
                if (!$default_address) {
                    return $this->sendNotOk('Invalid Address id', '309');
                }

                $address_flatname = $default_address->flat_name;
                $building = $default_address->building;
                $street = $default_address->street;
                $landmark = $default_address->landmark;
                $other_details = $default_address->address;
                $address_type = $default_address->type;
                $latlng = $default_address->latitude . ',' . $default_address->longitude;
                $delivery_contact_name = $user->userprofile->name;
                $delivery_contact_phone = $user->countrycode->country_code . $user->mobileno;
            }

            $current_timestamp = Carbon::now()->timestamp;
            $created_at = Carbon::now()->setTimezone($store->city->country->time_zone);
            $generated_order_id = "SH-" . $current_timestamp . rand(100, 999);

            foreach ($cart as $order_item) {
                $product_item = Cake::find($order_item->cake_id);
                $order = new Order;
                $order->remarks = $remarks;
                $order->package_id = $product_item->id;
                $order->remaining_sessions = $product_item->sessions;
                $order->instant_delivery = $request->instant_delivery;
                $order->instant_delivery_charge = $instant_delivery_charge;
                $order->transaction_type = $request->transaction_type;

                if ($payment_option == "cod") {
                    $order->order_status_id = 1;
                    $order->payment_status_id = "7";
                } elseif ($payment_option == "online-payment") {
                    $order->order_status_id = 0;
                    $order->payment_status_id = "1";
                }

                $order->order_id = $generated_order_id;
                $order->total_price = $calculated_amount;
                $order->actual_total = $original_amount;
                $order->payment_option = $payment_option == 'cod' ? 'Free' : $payment_option;
                $order->address_type = $address_type;
                $order->is_favorite = $is_favorite;
                $order->date_of_purchase = $date_of_purchase;
                $order->name = $user->userprofile->name;
                $order->mobile = $user->countrycode->country_code . $user->mobileno;
                $order->delivery_contact_name = $delivery_contact_name;
                $order->delivery_contact_phone = $delivery_contact_phone;
                $order->delivery_charge = $delivery_charge;
                $order->landmark = $landmark;
                $order->building = $building;
                $order->street = $street;
                $order->address_other_details = $other_details;
                $order->flat_name = $address_flatname;
                $order->latlng = $latlng;
                $order->store_id = $store->id;
                $order->store_name = $store->title;
                $order->outlet_code = $store->outlet_code;
                $order->discount_code = $discount_id;
                $order->discount_percentage = $discount_per;
                $order->discount_price = $discount_value;
                $order->tax = $tax;
                $order->packing_charge = $packing_charge;
                $order->source = $request->source;
                $order->address_id = $request->user_address_id;
                $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                $order->created_at = $created_at;
                $order->starting_date = $request->starting_date ?? null;

                if ($order->starting_date) {
                    // If starting_date is provided, base expiry_date on it
                    $order->expiry_date = Carbon::parse($order->starting_date)
                        ->addDays($cartItem->cake->validity_days);
                } else {
                    // Otherwise, use current date as the base
                    $order->expiry_date = Carbon::now()
                        ->addDays($cartItem->cake->validity_days);
                }
                if (isset($cartItem->cartGroup)) {
                    $order->service_provider_id = $cartItem->cartGroup->service_provider_id;
                    if (!empty($order->service_provider_id)) {
                        // Trainer came from the customer's own choice (they entered a trainer code).
                        // If auto-assignment later overrides it, that path re-stamps the source.
                        $order->assignment_source = 'customer_code';
                        $order->assignment_trainer_code = $cartItem->cartGroup->service_provider_id;
                        $order->trainer_assigned_at = now();
                    }
                } else {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                // if ($product_item->package_type === "custom") {
                //     $existingFreeSession = Order::where('user_id', $user->id)
                //         ->where('package_id', $product_item->id) // same package
                //         ->whereNotIn('order_status_id', [0])     // ignore cancelled
                //         ->exists();

                //     if ($existingFreeSession) {
                //         return $this->sendNotOk('You have already Placed Free Trail Session Order.', '204');
                //     }
                // }
                $user->orders()->save($order);
                $createdOrderId = $order->id;


                //                $product_item = Cake::find($order_item->cake_id);

                if (!$product_item) {
                    continue;
                }
                log::info("product_item", [$product_item->package_type]);

                if ($product_item->package_type === "custom") {
                    log::info("auto assign function", [$product_item->package_type]);


                    $this->autoAssignTrainercustom($createdOrderId, $request, $addess_id);
                }

                $orderItemQuantity = $order_item->qty;
                $ordered_item = new Order_item();
                $ordered_item->item_name = $product_item->title;
                $ordered_item->item_name_ar = $product_item->title_ar;
                $ordered_item->code = $product_item->code;
                $ordered_item->product_id = $product_item->id;
                $ordered_item->description = $product_item->description;
                $ordered_item->qty = $orderItemQuantity;
                $ordered_item->price = $orderItemQuantity * $product_item->price;
                $imageName = $product_item->image;
                $ordered_item->image = $imageName;
                $ordered_item->customized = $order_item->notes;
                $order_item_save = $order->orderitems()->save($ordered_item);

                if (!$order_item_save) {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                $cartAddons = $order_item->cartAddons;
                if ($cartAddons->isNotEmpty()) {

                    foreach ($cartAddons as $order_addon) {
                        $addon = ProductAddon::with('addon_details')->find($order_addon->product_addon_id);

                        $ordered_addon = new OrderItemListAddon();
                        $ordered_addon->title = $addon->addon_details->title;
                        $ordered_addon->code = $addon->addon_details->code ? $addon->addon_details->code : $addon->code;

                        if ($ordered_item->price == 0) {
                            $addon_qty = $ordered_item->qty;
                        } else {
                            $addon_qty = $order_addon->quantity;
                        }

                        $ordered_addon->qty =  $addon_qty;
                        $ordered_addon->price = $addon->price * $addon_qty;
                        $order_item_save->order_item_addon_relation()->save($ordered_addon);
                    }
                }

                if ($order_item->itemsList->isNotEmpty()) {
                    $order_item_lists = $order_item->itemsList;

                    foreach ($order_item_lists as $order_item_list) {

                        $product_item = $order_item_list->productItem;
                        $product_item_list = $product_item->item_details;
                        $ordered_item_list = new OrderItemList();


                        $orderItemListQuantity = 0;
                        $ordered_item_list->title = $product_item_list->title;
                        $ordered_item_list->code = $product_item_list->code;
                        $ordered_item_list->qty = $orderItemListQuantity;
                        $order_item_list_save = $order_item_save->order_item_list_relation()->save($ordered_item_list);

                        if ($order_item_list->cartItemAttributes->isNotEmpty()) {
                            $order_item_list_attributes = $order_item_list->cartItemAttributes;


                            foreach ($order_item_list_attributes as $order_item_list_attribute) {
                                $product_item_list_attribute = $order_item_list_attribute->productItemAttributeValues;

                                if ($product_item_list_attribute) {
                                    $ordered_item_list_attribute = new OrderItemListAttribute();
                                    $ordered_item_list_attribute->title = $product_item_list_attribute->attribute_value_details->title;
                                    $order_item_list_attribute_save = $order_item_list_save->order_item_list_attribute_relation()->save($ordered_item_list_attribute);

                                    // $order_item_list_attribute_values = $product_item_list_attribute->attribute_values;
                                    // foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                                    $order_item_list_attribute_valueQuantity = $orderItemQuantity * $order_item_list_attribute->quantity;

                                    $orderItemListQuantity = $order_item_list_attribute_valueQuantity + $orderItemListQuantity;


                                    $ordered_item_list_attribute_value = new OrderItemListAttributeValue();

                                    $ordered_item_list_attribute_value->title = $product_item_list_attribute->attribute_value_details->title;
                                    $ordered_item_list_attribute_value->code = $product_item_list_attribute->attribute_value_details->code;
                                    $ordered_item_list_attribute_value->qty = $order_item_list_attribute_valueQuantity;
                                    $ordered_item_list_attribute_value->price = $product_item_list_attribute->price * $order_item_list_attribute_valueQuantity;
                                    $order_item_list_attribute_save->order_item_list_attribute_value_relation()->save($ordered_item_list_attribute_value);
                                    // }
                                }
                            }

                            $ordered_item_list->qty = $orderItemListQuantity;
                            $ordered_item_list->save();
                        }
                    }
                }

                $cartBuddies = $order_item->cartBuddies;
                if ($cartBuddies->isNotEmpty()) {
                    foreach ($cartBuddies as $buddy) {
                        OrderBuddie::create([
                            'order_id' => $order->id,
                            'name' => $buddy['name'],
                            'country_code_id' => $buddy['country_code_id'],
                            'mobile' => $buddy['mobile'],
                        ]);
                    }
                }

                $cartParqs = $order_item->cartParqs;
                //Log::error('OrderStoreController - order_id', [$order->id]);
                if ($cartAddons->isNotEmpty()) {
                    foreach ($cartParqs as $cartParq) {
                        OrderParq::updateOrCreate([
                            'order_id' => $order->id
                        ], [
                            'order_id' => $order->id,
                            'q1' => $cartParq['q1'],
                            'q1_text' => $cartParq['q1_text'],
                            'q2' => $cartParq['q2'],
                            'q2_text' => $cartParq['q2_text']
                        ]);
                    }
                }
            }

            DB::commit();
            //Notification
            if (isset($order)) {
                if ($payment_option == "cod") {
                    //$xmlgenerate = (new CommonController)->xmlGenerate($order->id);
                    $xmlgenerate = true;
                    if ($xmlgenerate) {
                        CartGroup::where('user_id', $user->id)->delete();

                        $data['customer'] = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

                        $pdf = (new OrderController())->downloadOrderPdf($order->order_id, true);
                        $invoice_url = env('APP_URL') . $pdf;

                        // send notification start.
                        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();

                        if (empty($sendData['customer_tokens'])) {
                            // If customer tokens are not found, log the message and skip sending notification
                            Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                            return $this->sendOk($data, 'Package Subscribe, but no customer tokens found for notification.', '302');
                        }


                        $package_name = $order['orderitems'][0]['item_name'];
                        $customer_name = $data['customer']['userprofile']['name'];
                        $invoice_no = $order->order_id;
                        $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                        $customer_care_email = "info@shagfapp.com";

                        if ($data['customer']['userprofile']['language'] == 'ar') {
                            $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short . "). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";
                        } else {
                            $message = "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no . For any assistance please contact us at $customer_care_email";
                        }

                        $customerProfile = $data['customer']['userprofile'];
                        $sendData['sms'] = $customerProfile['sms_notify'];
                        $sendData['email'] = $customerProfile['email_notify'];
                        $sendData['push'] = $customerProfile['push_notify'];
                        $sendData['customer'] = $data['customer'];
                        $sendData['message'] = $message;
                        $sendData['subject'] = "Shagf - Package Subscribe";
                        // dd($sendData);
                        // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                            $data['notifications'] = (new CommonController())->SendNotification($sendData);
                        }

                        // $sendData['sms'] = true;
                        // $sendData['email'] = true;
                        // $sendData['push'] = true;
                        // $sendData['customer'] = $customer;
                        // $sendData['message'] = $message;
                        // $sendData['subject'] = "Shagf - Package purchased";
                        // (new CommonController())->SendNotification($sendData);

                        try {
                            $user_id = $order->user_id;
                            $customer_email = $data['customer']['email'];
                            $customer_mobile = $data['customer']['mobileno'];
                            $messageAdmin = "New package ($package_name) purchased by user ($user_id, $customer_name, $customer_email, $customer_mobile) is purchased.";
                            $sendDataAdmin['email'] = true;
                            $sendDataAdmin['message'] = $messageAdmin;
                            $sendDataAdmin['subject'] = "New Order";
                            (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                        } catch (\Exception $e) {
                            // Handle the exception
                            // You can log the error or perform any other action needed
                            // For example, logging the error:
                            Log::error('Error sending notification to admin: ' . $e->getMessage());
                        }
                        // notification end

                        return $this->sendOk($data_array, 'Order Added Successfully', '301');
                    } else {
                        return $this->sendNotOk('Something went Wrong', '308');
                    }
                } else if ($payment_option == "online-payment") {
                    if ($store->payment_gateway_id == 1) {
                        return StripePayment::stripeIntent($order->id, $user, $addess_id);
                    } else if ($store->payment_gateway_id == 4) {
                        return RazorpaySdk::razorpayIntent($order->id, $user);
                    } else if ($store->payment_gateway_id == 5) {

                        return NetworkPayment::networkPaymentIntent($order->id, $user, $request->source);
                    } else if ($store->payment_gateway_id == 3) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-india/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if ($store->payment_gateway_id == 8) {
                        Log::info('OrderStoreController - payment url myfatoorah', [env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id]);
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if ($store->payment_gateway_id == 6) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-uae/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('OrderStoreController - orderStore error', [$e]);
            DB::rollback();
            return $this->sendNotOk($e . 'Something went wrong', '500');
        }
    }

    public function autoAssignTrainercustom($orderId, Request $request, $address_id)
    {
                 Log::info("auto assign start");
                 $user = JWTAuth::parseToken()->toUser();
                 $userprofile = User_profile::where("user_id", $user->id)->first();
             
                 // Validate user data
                 if (!$userprofile) {
                     return response()->json(['message' => 'User profile not found.'], 404);
                 }
             
                 $customerGender = $userprofile->gender;
                 $customerCity = $userprofile->city_id;
                 log::info("city customer",[$customerCity]);
                 $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
             
                 // Get user address
                 $selectedAddress = User_address::where('user_id', $user->id)->find($address_id);
                 if (!$selectedAddress) {
                     return response()->json(['message' => 'Invalid address selected.'], 400);
                 }
             
                 $userLat = $selectedAddress->latitude;
                 $userLng = $selectedAddress->longitude;
                 // $userAge = \Carbon\Carbon::parse($userprofile->dob)->age;

                 // Determine and enforce the customer's zone (mirror the main path) so a
                 // staff-created free session can't pick a same-city trainer from another zone.
                 if ($userprofile->zone_id) {
                     $customerZone = Trainerzone::where('id', $userprofile->zone_id)->where('status', 'active')->first();
                 } else {
                     $customerZone = $this->detectCustomerZone($userLat, $userLng);
                     if ($customerZone) {
                         User_profile::where('id', $userprofile->id)->update(['zone_id' => $customerZone->id]);
                         $userprofile->zone_id = $customerZone->id;
                     }
                 }
                 if (!$customerZone) {
                     Log::info("Customer outside all zones, cannot assign trainer (custom)");
                     return response()->json(['message' => 'No service available in your area'], 404);
                 }

                 // First attempt - exclude trainers who already have this user in take_free_session_user_id
                 $bestTrainer = $this->findBestTrainercustom($user, $customerGender, $userGoals, $userLat, $userLng,$customerCity, $customerZone, true);
                 Log::info("First attempt", [$bestTrainer]);
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrdercustom($orderId, $bestTrainer, $user);
                 }
             
                 // Second attempt - include all trainers (even those who already have this user)
                 $bestTrainer = $this->findBestTrainercustom($user, $customerGender, $userGoals, $userLat, $userLng,$customerCity, $customerZone, false);
                 Log::info("Second attempt", [$bestTrainer]);
                 
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrdercustom($orderId, $bestTrainer, $user);
                 }
             
                 // Third attempt - include ALL trainers regardless of assignment
                 $bestTrainer = $this->findBestTrainercustom($user, $customerGender, $userGoals, $userLat, $userLng, $customerCity, $customerZone, null);
                 Log::info("Third attempt", [$bestTrainer]);
             
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrdercustom($orderId, $bestTrainer, $user);
                 }
             
                 // No in-zone trainer found → leave the order Not Assigned.
                 // City-level (out-of-zone) auto-assignment is intentionally disabled; crossing zones is manual-only.
                 return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
    }
    private function findBestTrainercustom($user, $customerGender, $userGoals, $userLat, $userLng, $customerCity, $customerZone, $excludeAssigned = true)
    {
            Log::info("findBestTrainer start", ['excludeAssigned' => $excludeAssigned]);

            $past7Days = Carbon::now()->subDays(7)->toDateString();
            $next30days = Carbon::now()->addDays(30)->toDateString();

            // Get the last assigned trainer for this user from orders table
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
                ->where('users.type', 7)
                ->where('service_provider_profiles.gender', $customerGender)
                ->where('service_provider_profiles.allow_free_session', 'active')
                ->where('assign_zone.zone_id', $customerZone->id) // enforce the customer's zone, like the main path
                ->whereExists(function ($subQuery) use ($customerCity) {
                    $subQuery->select(DB::raw(1))
                        ->from('assign_city')
                        ->whereColumn('assign_city.service_provider_id', 'service_provider_profiles.service_provider_id')
                        ->where('assign_city.city_id', $customerCity);
                });

                log::info("bbbbb new ",[$query]);

            if ($excludeAssigned === true) {
                $query->where(function ($q) use ($user) {
                    $q->where('service_provider_profiles.take_free_session_user_id', '!=', $user->id)
                      ->orWhereNull('service_provider_profiles.take_free_session_user_id');
                });
            } elseif ($excludeAssigned === false) {
                $query->where('service_provider_profiles.take_free_session_user_id', $user->id);
            }

            $trainers = $query->get();

            if ($trainers->isEmpty()) {
                Log::info("No trainers found");
                return null;
            }

            $zoneTrainers = [];
            foreach ($trainers as $trainer) {
                $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)
                    ->pluck('zone_id');

                Log::info("Assigned zones for trainer {$trainer->service_provider_id}", ['zones' => $assignedZoneIds]);

                if ($assignedZoneIds->isEmpty()) {
                    continue;
                }

                $assignedZones = Trainerzone::whereIn('id', $assignedZoneIds)
                    ->where('status', 'active')
                    ->get();

                $closestZone = null;
                $minDistance = PHP_FLOAT_MAX;

                foreach ($assignedZones as $zone) {
                    $distance = $this->getOsrmDistance(
                        $zone->latitude,
                        $zone->longitude,
                        $userLat,
                        $userLng
                    );
                    Log::info("Distance to zone {$zone->id}", ['distance' => $distance, 'minDistance' => $minDistance]);

                    if ($distance !== null && $distance < $minDistance) {
                        $minDistance = $distance;
                        $closestZone = $zone;
                    }
                }

                if (!$closestZone || $minDistance > $closestZone->radius) {
                    Log::info("Trainer {$trainer->service_provider_id} not in valid zone or out of radius");
                    continue;
                }

                // Calculate percentages
                $locationPercentage = ($minDistance <= $closestZone->radius) ? 50 : 0;
                $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray() ?? [];
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;
                // $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

                $agePercentage = 0;

                $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                    ->whereBetween('created_at', [$past7Days, $next30days])
                    ->count();
                Log::info("Total slots for trainer {$trainer->service_provider_id}", ['totalSlots' => $totalSlots]);

                $remainingCapacity = $totalSlots - ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                    ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                    ->whereBetween('created_at', [$past7Days, $next30days])
                    ->count();
                Log::info("Remaining capacity for trainer {$trainer->service_provider_id}", ['remainingCapacity' => $remainingCapacity]);

                $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;
                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

                $zoneId = $closestZone->id;
                if (!isset($zoneTrainers[$zoneId])) {
                    $zoneTrainers[$zoneId] = [];
                }

                $sevenDayAssignmentCount = TrainerAssignmentLog::where('service_provider_id', $trainer->service_provider_id)
                    ->where('created_at', '>=', Carbon::now()->subDays(7))
                    ->count();

                $trainerData = [
                    'trainer' => $trainer,
                    'total_percentage' => $totalPercentage,
                    'distance' => $minDistance,
                    'location_percentage' => $locationPercentage,
                    'goal_percentage' => $goalPercentage,
                    'age_percentage' => $agePercentage,
                    'capacity_percentage' => $capacityPercentage,
                    'remaining_capacity' => $remainingCapacity,
                    'zone' => $closestZone,
                    'last_assigned_at' => $this->getLastAssignmentTimecustom($trainer->service_provider_id, $zoneId),
                    'assignment_count' => $this->getAssignmentCountcustom($trainer->service_provider_id, $zoneId),
                    'seven_day_assignment_count' => $sevenDayAssignmentCount,
                    'is_last_assigned' => ($trainer->service_provider_id == $lastAssignedTrainerId)
                ];

                $zoneTrainers[$zoneId][] = $trainerData;
            }

            $bestTrainer = null;
            $highestPercentage = 0;

            foreach ($zoneTrainers as $zoneId => $trainersInZone) {
                Log::info("Trainers in zone {$zoneId}", [
                    'count' => count($trainersInZone),
                    'trainers' => array_map(function ($t) {
                        return [
                            'id' => $t['trainer']->service_provider_id,
                            'total_percentage' => $t['total_percentage'],
                            'seven_day_assignment_count' => $t['seven_day_assignment_count'],
                            'is_last_assigned' => $t['is_last_assigned']
                        ];
                    }, $trainersInZone)
                ]);

                // Handle single trainer case
                if (count($trainersInZone) === 1 && $excludeAssigned !== false) {
                    $zoneBestTrainer = $trainersInZone[0];
                    if ($zoneBestTrainer['is_last_assigned'] && $excludeAssigned === true) {
                        Log::info("Single trainer in zone {$zoneId} is last assigned, skipping", [
                            'trainer_id' => $zoneBestTrainer['trainer']->service_provider_id
                        ]);
                        continue;
                    }
                    if ($zoneBestTrainer['total_percentage'] >= $highestPercentage ||
                        ($zoneBestTrainer['total_percentage'] >= $highestPercentage - 10 &&
                         $zoneBestTrainer['seven_day_assignment_count'] < ($bestTrainer['seven_day_assignment_count'] ?? PHP_INT_MAX))) {
                        $highestPercentage = $zoneBestTrainer['total_percentage'];
                        $bestTrainer = $zoneBestTrainer;
                    }
                    continue;
                }

                // Filter out last assigned trainer in first attempt
                $filteredTrainers = $excludeAssigned === true
                    ? array_filter($trainersInZone, function ($trainer) {
                        return !$trainer['is_last_assigned'];
                    })
                    : $trainersInZone;

                if (empty($filteredTrainers)) {
                    Log::info("No trainers after filtering in zone {$zoneId}");
                    continue;
                }

                // Sort trainers
                usort($filteredTrainers, function ($a, $b) {
                    // Avoid consecutive assignments
                    if ($a['is_last_assigned'] && !$b['is_last_assigned']) {
                        return 1; // Prefer $b
                    }
                    if (!$a['is_last_assigned'] && $b['is_last_assigned']) {
                        return -1; // Prefer $a
                    }

                    // Prioritize lower seven_day_assignment_count when percentages are close
                    if (abs($a['total_percentage'] - $b['total_percentage']) <= 10) { // Percentages close (within 10%)
                        if ($a['seven_day_assignment_count'] == $b['seven_day_assignment_count']) {
                            return $a['last_assigned_at'] <=> $b['last_assigned_at'];
                        }
                        return $a['seven_day_assignment_count'] <=> $b['seven_day_assignment_count'];
                    }
                    // Still prioritize lower seven_day_assignment_count even if percentages differ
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
        
    private function autoAsignTrainerOutSideZonecustom($user, $customerGender, $userGoals, $customerCity,  $orderId = null)
    {
            Log::info("outsidezoneeee", [$user]);

             $past7Days = Carbon::now()->subDays(7)->toDateString();
             $next30days = Carbon::now()->addDays(30)->toDateString();
            
            // Get the last assigned trainer ID for this user
            // $lastAssignedTrainerId = Order::where('user_id', $user->id)
            //     ->whereNotNull('service_provider_id')
            //     ->latest()
            //     ->value('service_provider_id');
            
            // CHANGE: Filter trainers by customer's city
            $trainers = ServiceProviderProfile::with(['serviceProviderGoals','trainercity'])
                ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
                ->select('service_provider_profiles.*')
                ->where('users.status', 'active')
                ->where('users.type', 7)
                ->where('service_provider_profiles.gender', $customerGender)
                ->where('service_provider_profiles.allow_free_session', 'active')
                ->whereExists(function ($subQuery) use ($customerCity) {
                    $subQuery->select(DB::raw(1))
                        ->from('assign_city')
                        ->whereColumn('assign_city.service_provider_id', 'service_provider_profiles.service_provider_id')
                        ->where('assign_city.city_id', $customerCity);
                })
                // ->when($lastAssignedTrainerId, function($query, $lastTrainerId) {
                //     return $query->where('service_provider_profiles.service_provider_id', '!=', $lastTrainerId);
                // })
                ->get();
            // END CHANGE

            // CHANGE: Remove fallback to trainers from any city; return null if no trainers found
            if ($trainers->isEmpty()) {
                Log::info("No trainers found in customer city {$customerCity} for outside zone assignment");
                return null;
            }
            
            $bestTrainer = null;
            $highestPercentage = 0;
            
            foreach ($trainers as $trainer) {
                $locationPercentage = 0;
                
                $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray() ?? [];
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;

                // $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

                $agePercentage = 0;

               
                     // Total slots created in the last 30 days
                $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                    ->whereBetween('created_at', [$past7Days, $next30days])
                 ->count();

                 log::info("totalSlots",[$totalSlots]);

                // Remaining capacity (slots not in 'scheduled', 'enroute', or 'arrived' status)
                $remainingCapacity = $totalSlots - ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                 ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                 ->whereBetween('created_at',[$past7Days, $next30days])
                 ->count();
                 
                     log::info("remainingCapacity outside",[$remainingCapacity]);

                $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;

                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;
                
                if ($totalPercentage > $highestPercentage) {
                    $highestPercentage = $totalPercentage;
                    $bestTrainer = [
                        'trainer' => $trainer,
                        'location_percentage' => $locationPercentage,
                        'goal_percentage' => $goalPercentage,
                        'age_percentage' => $agePercentage,
                        'capacity_percentage' => $capacityPercentage,
                        'remaining_capacity' => $remainingCapacity,
                        'distance' => 0,
                        'total_percentage' => $totalPercentage,
                        'zone' => null
                    ];
                }
            }
            
            return $bestTrainer;
    }
             
    private function assignTrainerToOrdercustom($orderId, $bestTrainer, $user)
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
                 // Trainer chosen by the zone-based auto-assignment.
                 $order->assignment_source = 'auto';
                 $order->assignment_trainer_code = null;
                 $order->trainer_assigned_at = now();
                 $order->save();
                 // Append-only audit (survives later order saves that clobber the columns).
                 \App\OrderTrainerAssignment::record($order->id, $order->service_provider_id, 'auto');
             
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

    protected function getAssignmentCountcustom($trainerId, $zoneId)
    {
            return DB::table('trainer_assignment_log')
                ->where('service_provider_id', $trainerId)
                ->where('zone_id', $zoneId)
                ->count();
    }

    private function getLastAssignmentTimecustom($trainerId, $zoneId)
    {
          $lastAssignment = TrainerAssignmentLog::where('service_provider_id', $trainerId)
                      ->where('zone_id', $zoneId)
              ->orderBy('assigned_at', 'desc')
             ->first();

             return $lastAssignment ? $lastAssignment->assigned_at : 0;
    }


    public function placeOrderteacher(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'payment_option' => 'required',
            // 'promo_code_id' => 'nullable',
            // 'value_plus_card' => 'required|in:yes,no',
            // 'schedule_date' => 'required_if:transaction_type,==,delivery',
            // 'schedule_from' => 'required_if:transaction_type,==,delivery',
            // 'schedule_to' => 'required_if:transaction_type,==,delivery',
            // 'source' => 'required',
            // 'store' => 'required',
            // 'transaction_type' => 'required|in:takeaway,delivery',
            // 'pick_up_time' => 'required_if:transaction_type,==,takeaway',
            // 'user_address_id' => 'required|integer',
            // 'is_favorite' => 'required|in:yes,no',
            // 'wallet' => 'required|in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        Log::info('OrderStoreController - $request', [$request->all()]);

        DB::beginTransaction();
        try {
            $user = JWTAuth::parseToken()->toUser();
            $lang = $user->userprofile->language;
            //  $registeredAt = \Carbon\Carbon::parse($user->created_at);
            // $daysSinceRegister = $registeredAt->diffInDays(\Carbon\Carbon::now());

            // if ($daysSinceRegister > 3) {
            //     $hasFreeSessionInCart =CartNew::where('user_id', $user->id)
            //         ->where('app_type','Education')
            //         ->where('cake_id', 383)
            //         ->exists();

            //     if ($hasFreeSessionInCart) {
            //         $canotOrderPlaceFreeSesionAfterThreeDaysMessage = $this->getTranslations('page16', 'canotOrderPlaceFreeSesionAfterThreeDays', $lang);
            //         return $this->sendNotOk($canotOrderPlaceFreeSesionAfterThreeDaysMessage, 204);
            //     }
            // }
            if ($user->status != "active") {
                return $this->sendNotOk('Please logout and login again', '500');
            }

            $store = Branch::with(['city', 'city.country'])->find($request->store);

            if ($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', '500');
            }

            $translations = LanguagesTranslation::where('label', "allowedFreeSession")->first();
            if ($translations && $translations->label !== $translations->translation) {
                if ($request->payment_option === 'cod') {
                    $newOrderDate = Carbon::today()->toDateString();
                    $existingFreeSession = DB::table('orders')
                        ->where('user_id', $user->id)
                        ->where('package_id', 383)
                        ->whereDate('date_of_purchase', $newOrderDate)
                        ->exists();
                    if ($existingFreeSession) {
                        $alreadyUseFreeSessionMessage = $this->getTranslations('page16', 'alreadyUseFreeSession', $lang);
                        return $this->sendNotOk($alreadyUseFreeSessionMessage, 204);
                    }
                }
            }

            $total_price = 0;
            $attributeAmount = 0;
            $productQtyPrice = 0;
            $addonPriceQty = 0;
            $remarks = "";
            $data_array = array();
            $is_favorite = "no";
            $product_total = "0";
            $payment_option = $request->payment_option;
            $addess_id = $request->user_address_id;
            $discount_id = "0";
            $discount_per = " ";
            $discount_value = "0";
            if ($request->promo_code_id) {
                $promo_code_id = $request->promo_code_id;
            }
            $instant_delivery_charge = "0";
            $delivery_charge = "0";
            $addon_point_total = 0;
            $packing_charge = 0;
            $tax = 0;

            $default_address = DB::table('user_addresses')->where('id', $addess_id)->first();


            // $default_address = User_address::with('country')->where('id', $addess_id)->first();

            /* Loop for order items*/

            $user_id = $user->id;
            // Converting cart items to order items format
            $cart = CartNew::with(['cake', 'cartAddons' => function ($query) use ($user_id) {
                $query->join('product_addons', 'cart_addons.product_addon_id', 'product_addons.id')
                    ->select(
                        'product_addons.id',
                        'product_addons.cake_id',
                        'product_addons.price',
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'cart_addons.product_addon_id',
                        'cart_addons.quantity',
                        'cart_addons.cart_id as cart_id'
                    )
                    ->where('product_addons.deleted_at', null)
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details' => function ($q) {
                            $q->select('id', 'title', 'code');
                        }
                    ]);
            }, 'itemsList', 'cartGroup'])
                ->where('cart.user_id', $user_id)
                ->get();

            $cartTotal = 0;

            $cart_product_ids = array();
            foreach ($cart as $cartItem) {
                $cart_product_ids[] = $cartItem->cake_id;
                $product_addon = ProductAddon::where('cake_id', $cartItem->cake_id)->first();

                $amount_total = $product_addon->price;
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach ($cartItem->cartAddons as $cartAddon) {
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                foreach ($cartItem->itemsList as $cartItemsList) {
                    foreach ($cartItemsList->cartItemAttributes as $cartItemAttribute) {
                        if ($cartItemAttribute->productItemAttributeValues) {
                            $cartItemAttributeValue = $cartItemAttribute->productItemAttributeValues;
                            //foreach($cartItemAttributeValue as $value){
                            $totalCartItemAttributePrice = $cartItemAttribute->quantity * $cartItemAttributeValue->price;
                            $cartIndividualTotal += $totalCartItemAttributePrice;
                            //}
                        }
                    }
                }
                $cartItem->total = $cartIndividualTotal * $cartItem->qty;
                $cartTotal += $cartItem->total;
            }

            $orderMin = Settings::where('attribute_name', 'minimum_order_amount')->first();

            $calculated_amount = 0;
            $product_total = $cartTotal;
            if ($product_total <= 0) $payment_option = 'cod';
            if ($product_total < $orderMin->attribute_value && $payment_option != 'cod') {
                return $this->sendNotOk('Minimum order amount should be ' . $orderMin->attribute_value, '305');
            }

            if ($payment_option == "cod" || $payment_option == "online-payment") {
                $calculated_amount = round($product_total, 2);
            }


            if ($request->instant_delivery == "yes") {
                $instant_delivery  =  Settings::where('attribute_name', 'instant_delivery_charge')->first();
                $instant_delivery_charge = $instant_delivery->attribute_value;
                $calculated_amount  = $calculated_amount + $instant_delivery_charge;
            }

            $cartGroup = CartGroup::where('user_id', $user->id)->whereNotNull('promo_code_id')->first();
            // if (isset($cartGroup->promo_code_id)) {
            //     $discountValue = (new CartController)->getPromocodeDiscount($cartGroup->promo_code_id, $cartTotal, $cart_product_ids);
            //     $discount_value = $discountValue['discount_value'];

            //     if($discount_value > 0) {
            //         $calculated_amount = $calculated_amount - $discount_value;
            //         $discount_id = $discountValue['code'];
            //     }

            //     $promo_code_id = $cartGroup->promo_code_id;



            //     $promo_code_id = $cartGroup->promo_code_id;
            //     $promocode = PromoCode::where('status', 'active')
            //         ->find($promo_code_id);
            //     if (!$promocode) {
            //         return $this->sendNotOk('Invalid promo code id', '412');
            //     }
            //     $to = Carbon::now();
            //     $today = $to->toDateString();
            //     $valid_from_result = $promocode->valid_from > $today;

            //     if ($valid_from_result) {
            //         return $this->sendNotOk('Invalid promo code', '304');
            //     }
            //     $valid_to_result = $today >= $promocode->valid_to;
            //     if ($valid_to_result) {
            //         return $this->sendNotOk('Promo code expired', '305');
            //     }

            //     $no_of_times = $promocode->no_of_times;
            //     $used_count = Order::where('user_id', $user->id)
            //         ->where('discount_code', $promocode->code)
            //         ->where('order_status_id', '<>', 0)
            //         ->count();
            //     if ($used_count >= $no_of_times) {
            //         return $this->sendNotOk('Promo code has already been used', '306');
            //     }

            //     // if ($promocode->type == "flat") {
            //     //     $discount_value = $promocode->value;
            //     // }
            //     // if ($promocode->type == "percentage") {
            //     //     $intermediate = $calculated_amount * $promocode->value;
            //     //     $discount_value = round($intermediate / 100, 2);
            //     // }



            // }

            // if (isset($cartGroup->promo_code_id)) {
            //     $promo_code_id = $cartGroup->promo_code_id;
            //     $promocode = PromoCode::where('status', 'active')
            //         ->find($promo_code_id);

            //     if (!$promocode) {
            //         return $this->sendNotOk('Your promo code is invalid', '412');
            //     }

            //     // Validate promo code validity dates
            //     $today = Carbon::now()->toDateString();
            //     if ($promocode->valid_from >= $today) {
            //         return $this->sendNotOk('Your promo code is invalid', '304');
            //     }
            //     if ($today > $promocode->valid_to) {
            //         return $this->sendNotOk('Promo code has expired', '305');
            //     }

            //     // Validate promo code usage limit
            //     $no_of_times = $promocode->no_of_times;
            //     $used_count = Order::where('user_id', $user->id)
            //         ->where('discount_code', $promocode->code)
            //         ->where('order_status_id', '<>', 0)
            //         ->count();

            //     if ($used_count >= $no_of_times) {
            //         return $this->sendNotOk('Promo code has already been used', '306');
            //     }

            //     // Check if the promo code applies to specific products
            //     $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
            //         ->pluck('cake_id')
            //         ->toArray();

            //     if (!empty($promoProductIds)) {
            //         // Get all product IDs from the cart
            //         $cartProductIds = CartNew::where('user_id', $user->id)
            //             ->pluck('cake_id')
            //             ->toArray();

            //         // Check if any product in the cart matches the promo code's associated products
            //         $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

            //         if (empty($matchedProductIds)) {
            //             return $this->sendNotOk('Your Promo code is invalid', '307');
            //         }
            //     }

            //     // Calculate discount
            //     $discountValue = (new CartController)->getPromocodeDiscount($promo_code_id, $cartTotal, $cartProductIds);
            //     $discount_value = $discountValue['discount_value'];

            //     if ($discount_value > 0) {
            //         $calculated_amount = $calculated_amount - $discount_value;
            //         $discount_id = $discountValue['code'];
            //     }
            // }

            if (isset($cartGroup->promo_code_id)) {
                // Check if cake_id is 384, if so, bypass promo code logic
                // if ($cartGroup->cake_id == 384) {
                //     return $this->sendOk('Promo code is not applied for this cake.', '200');
                // }

                $promo_code_id = $cartGroup->promo_code_id;
                $promocode = PromoCode::where('status', 'active')
                    ->find($promo_code_id);

                if (!$promocode) {
                    return $this->sendNotOk('Your promo code is invalid', '412');
                }

                // Validate promo code validity dates
                $today = Carbon::now()->toDateString();
                if ($promocode->valid_from >= $today) {
                    return $this->sendNotOk('Your promo code is invalid', '304');
                }



                // if ($cart[0]['cake_id'] != 384 && $today > $promocode->valid_to) {
                //     return $this->sendNotOk('Promo code has expired', '305');
                // }



                // Validate promo code usage limit
                $no_of_times = $promocode->no_of_times;
                $used_count = Order::where('user_id', $user->id)
                    ->where('discount_code', $promocode->code)
                    ->where('order_status_id', '<>', 0)
                    ->count();

                if ($used_count >= $no_of_times) {
                    return $this->sendNotOk('Promo code has already been used', '306');
                }

                // Check if the promo code applies to specific products
                $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                    ->pluck('cake_id')
                    ->toArray();

                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();

                if (empty($cartGroup->type)) {
                    if (!empty($promoProductIds)) {

                        // Get all product IDs from the cart
                        // Check if any product in the cart matches the promo code's associated products
                        $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

                        if (empty($matchedProductIds)) {
                            return $this->sendNotOk('Your Promo code is invalid', '307');
                        }
                    }
                }

                // Calculate discount
                $discountValue = (new CartController)->getPromocodeDiscount($promo_code_id, $cartTotal, $cartProductIds);

                $discount_value = $discountValue['discount_value'];

                if ($discount_value > 0) {
                    $calculated_amount = $calculated_amount - $discount_value;
                    $discount_id = $discountValue['code'];
                    $discount_per = $discountValue['discount_percentage'];
                }
            }



            // if ($request->wallet == 'yes') {
            //     $wallet_balance = 0;
            //     $wallet_amount = User_profile::where('user_id', Auth::user()->id)->first();
            //     if ($wallet_amount->wallet) {
            //         $amount = round(($wallet_amount->wallet > $calculated_amount) ? $calculated_amount : $calculated_amount - $wallet_amount->wallet, 2);
            //         $wallet_balance = round(($wallet_amount->wallet < $calculated_amount) ? 0 : $wallet_amount->wallet - $calculated_amount, 2);
            //         $calculated_amount = round(($wallet_amount->wallet > $calculated_amount) ? 0 : $calculated_amount - $wallet_amount->wallet, 2);
            //     }
            // }

            $wallet_used = 0;

           if ($request->wallet === 'YES') {

                DB::beginTransaction();

                try {
                    $user = Auth::user();

                    $walletData = Wallet::where('user_id', $user->id)
                        ->lockForUpdate()
                        ->first();

                    if (!$walletData || $walletData->balance <= 0) {
                        DB::rollBack();
                        return $this->sendNotOk('Your wallet is empty', 400);
                    }

                    if ($walletData->balance >= $calculated_amount) {
                        // full wallet usage
                        $wallet_used = $calculated_amount;
                        $calculated_amount = 0;
                    } else {
                        // partial wallet usage
                        $wallet_used = $walletData->balance;
                        $calculated_amount -= $wallet_used;
                    }

                    // Deduct safely
                    $walletData->balance -= $wallet_used;
                    $walletData->save();

                    // Create transaction (DEBIT because money is used)
                    Transaction::create([
                        'user_id'      => $user->id,
                        'wallet_id'    => $walletData->id,
                        'amount'       => $wallet_used,
                        'title'       => "Package Purchased",
                        'title_ar'       => "تم شراء الحزمة",
                        'type'         => 'debit',
                        'status'       => 'success',
                        'description'  => 'Amount used from wallet',
                        'description_ar'  => 'المبلغ المستخدم من المحفظة',
                    ]);

                    DB::commit();

                } catch (\Exception $e) {
                    DB::rollBack();
                    return $this->sendNotOk($e->getMessage(), 500);
                }
            }

            ///VALUE CARD CHECK
            if ($request->value_card == "YES") {
                $card_data = Card::where('user_id', Auth::user()->id)->first();

                $amount = round(($card_data->balance > $calculated_amount) ? $calculated_amount : $calculated_amount - $card_data->balance, 2);;
                $card_balance = round(($card_data->balance < $calculated_amount) ? 0 : $card_data->balance - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $card_balance);
                $calculated_amount = round(($card_data->balance > $calculated_amount) ? 0 : $calculated_amount - $card_data->balance, 2);
                Log::debug("calc amount new " . $calculated_amount);
            }

            if (!$store) {
                return   $this->sendNotOk('Invalid Store', 54);
            }

            if ($default_address) {
                $delivery_km_min = Settings::where('attribute_name', 'delivery_km_min')->first();
                $delivery_km_buffer = Settings::where('attribute_name', 'delivery_km_buffer')->first();
                $base_charge = $store->city->country->delivery_base_charge;

                $distance = round(app(CartController::class)->distance($default_address->latitude, $default_address->longitude, $store->latitude, $store->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;

                $additional_charge = $distance > $delivery_km_min->attribute_value ? $store->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;

                $calculated_amount = $calculated_amount + $delivery_charge;
            }

            if ($store->city->country->packing_charge_global > 0 && in_array($request->transaction_type, ['global_takeaway', 'global_delivery'])) {
                $packing_charge = $store->city->country->packing_charge_global;
                $calculated_amount = $calculated_amount + $packing_charge;
            }

            $uaePromotionModule = Settings::where('attribute_name', 'uae_promotion')->first();

            if ($request->source == 'android' || $request->source == 'ios') {
                $orderSource = "mobileApp";
            } else {
                $orderSource = "web";
            }

            if (in_array($request->transaction_type, ['global_takeaway', 'global_delivery']) && $uaePromotionModule->attribute_value == 'yes' && $orderSource == 'mobileApp') {
                $promotion = round($calculated_amount * .15, 2);
                $discount_value = $discount_value + $promotion;

                $calculated_amount = $calculated_amount - $promotion;
            }

            if ($store->city->country->tax_included == 'no') {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $calculated_amount + $tax;
            } else {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / (100 + $store->city->country->tax_percentage);
                // $original_amount = round($calculated_amount + $discount_value - $tax, 2);

                // $original_amount = round($calculated_amount, 2);
                $original_amount = round($amount_total, 2);
            }





            $dt = Carbon::now();
            $date_of_purchase = $dt->toDateString();

            if ($request->transaction_type == "takeaway" || $request->transaction_type == "global_takeaway") {
                $address_flatname = $store->title;
                $building = '';
                $street = '';
                $landmark = '';
                $other_details = '';
                $address_type = '';
                $latlng = '';
                $delivery_contact_name = '';
                $delivery_contact_phone = '';
            } else {
                if (!$default_address) {
                    return $this->sendNotOk('Invalid Address id', '309');
                }

                $address_flatname = $default_address->flat_name;
                $building = $default_address->building;
                $street = $default_address->street;
                $landmark = $default_address->landmark;
                $other_details = $default_address->address;
                $address_type = $default_address->type;
                $latlng = $default_address->latitude . ',' . $default_address->longitude;
                $delivery_contact_name = $user->userprofile->name;
                $delivery_contact_phone = $user->countrycode->country_code . $user->mobileno;
            }

            $current_timestamp = Carbon::now()->timestamp;
            $created_at = Carbon::now()->setTimezone($store->city->country->time_zone);
            $generated_order_id = "SH-" . $current_timestamp . rand(100, 999);

            foreach ($cart as $order_item) {
                
                $product_item = Cake::find($order_item->cake_id);
                $order = new Order;
                $order->remarks = $remarks;
                $order->package_id = $product_item->id;
                $order->instant_delivery = $request->instant_delivery;
                $order->instant_delivery_charge = $instant_delivery_charge;
                $order->transaction_type = $request->transaction_type;
                $order->remaining_sessions = $product_item->sessions;

                if ($payment_option == "cod") {
                    $order->order_status_id = 1;
                    $order->payment_status_id = "7";
                } elseif ($payment_option == "online-payment") {

                    if($request->wallet=="YES")
                    {
                        if ($calculated_amount == 0) {
                            
                            // FULL wallet payment
                            $order->order_status_id = 1;
                            $order->payment_status_id = "7";
                        } else {
                           
                            // PARTIAL wallet → still needs payment
                            $order->order_status_id = 0;
                            $order->payment_status_id = "1";
                        }
                    }
                    else
                    {
                        
                        $order->order_status_id = 0;
                        $order->payment_status_id = "1";
                    }
                }
                elseif ($payment_option == "tamara") {
                    $order->order_status_id = 0;
                    $order->payment_status_id = "1";
                }

                $order->order_id = $generated_order_id;
                $order->total_price = $calculated_amount;
                $order->actual_total = $amount_total;
                if ($request->wallet == 'YES' && $calculated_amount == 0) {
                    $order->payment_option = 'Applied Wallet'; // or 'Free'
                } else {
                    $order->payment_option = $payment_option == 'cod' ? 'Free' : $payment_option;
                }
                $order->address_type = $address_type;
                $order->is_favorite = $is_favorite;
                $order->date_of_purchase = $date_of_purchase;
                $order->name = $user->userprofile->name;
                $order->mobile = $user->countrycode->country_code . $user->mobileno;
                $order->delivery_contact_name = $delivery_contact_name;
                $order->delivery_contact_phone = $delivery_contact_phone;
                $order->delivery_charge = $delivery_charge;
                $order->landmark = $landmark;
                $order->building = $building;
                $order->street = $street;
                $order->address_other_details = $other_details;
                $order->flat_name = $address_flatname;
                $order->latlng = $latlng;
                $order->store_id = $store->id;
                $order->store_name = $store->title;
                $order->outlet_code = $store->outlet_code;
                $order->discount_code = $discount_id;
                $order->discount_percentage = $discount_per;
                $order->discount_price = $discount_value;
                $order->tax = $tax;
                $order->packing_charge = $packing_charge;
                $order->source = $request->source;
                $order->app_type = "Education";
                $order->wallet_amount = $wallet_used;
                $order->address_id = $request->user_address_id;
                $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                $order->created_at = $created_at;
                $order->starting_date = $request->starting_date ?? null;

                if ($order->starting_date) {
                    // If starting_date is provided, base expiry_date on it
                    $order->expiry_date = Carbon::parse($order->starting_date)
                        ->addDays($cartItem->cake->validity_days);
                } else {
                    // Otherwise, use current date as the base
                    $order->expiry_date = Carbon::now()
                        ->addDays($cartItem->cake->validity_days);
                }
                if (isset($cartItem->cartGroup)) {
                    $order->service_provider_id = $cartItem->cartGroup->service_provider_id;
                    if (!empty($order->service_provider_id)) {
                        // Trainer came from the customer's own choice (they entered a trainer code).
                        // If auto-assignment later overrides it, that path re-stamps the source.
                        $order->assignment_source = 'customer_code';
                        $order->assignment_trainer_code = $cartItem->cartGroup->service_provider_id;
                        $order->trainer_assigned_at = now();
                    }
                } else {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                if ($product_item->title === "Free trial Education (one session)") {
                    $existingFreeSession = Order::where('user_id', $user->id)
                        ->where('app_type','Education')
                        ->where('package_id', $product_item->id) // same package
                        ->whereNotIn('order_status_id', [0])     // ignore cancelled
                        ->exists();

                    if ($existingFreeSession) {
                        return $this->sendNotOk('You have already Placed Free Trail Session Order.', '204');
                    }
                }
                $user->orders()->save($order);
                $createdOrderId = $order->id;


                //                $product_item = Cake::find($order_item->cake_id);

                if (!$product_item) {
                    continue;
                }
                log::info("product_item", [$product_item->title]);

                if ($product_item->title === "Free trial (one session)") {
                    log::info("auto assign function", [$product_item->title]);


                    $this->autoAssignTeacher($createdOrderId, $request, $addess_id);
                }

                $orderItemQuantity = $order_item->qty;
                $ordered_item = new Order_item();
                $ordered_item->item_name = $product_item->title;
                $ordered_item->item_name_ar = $product_item->title_ar;
                $ordered_item->code = $product_item->code;
                $ordered_item->product_id = $product_item->id;
                $ordered_item->description = $product_item->description;
                $ordered_item->qty = $orderItemQuantity;
                $ordered_item->price = $orderItemQuantity * $product_item->price;
                $imageName = $product_item->image;
                $ordered_item->image = $imageName;
                $ordered_item->customized = $order_item->notes;
                $order_item_save = $order->orderitems()->save($ordered_item);

                if (!$order_item_save) {
                    return $this->sendNotOk('Something went wrong', '30');
                }

                $cartAddons = $order_item->cartAddons;
                if ($cartAddons->isNotEmpty()) {

                    foreach ($cartAddons as $order_addon) {
                        $addon = ProductAddon::with('addon_details')->find($order_addon->product_addon_id);

                        $ordered_addon = new OrderItemListAddon();
                        $ordered_addon->title = $addon->addon_details->title;
                        $ordered_addon->code = $addon->addon_details->code ? $addon->addon_details->code : $addon->code;

                        if ($ordered_item->price == 0) {
                            $addon_qty = $ordered_item->qty;
                        } else {
                            $addon_qty = $order_addon->quantity;
                        }

                        $ordered_addon->qty =  $addon_qty;
                        $ordered_addon->price = $addon->price * $addon_qty;
                        $order_item_save->order_item_addon_relation()->save($ordered_addon);
                    }
                }

                if ($order_item->itemsList->isNotEmpty()) {
                    $order_item_lists = $order_item->itemsList;

                    foreach ($order_item_lists as $order_item_list) {

                        $product_item = $order_item_list->productItem;
                        $product_item_list = $product_item->item_details;
                        $ordered_item_list = new OrderItemList();


                        $orderItemListQuantity = 0;
                        $ordered_item_list->title = $product_item_list->title;
                        $ordered_item_list->code = $product_item_list->code;
                        $ordered_item_list->qty = $orderItemListQuantity;
                        $order_item_list_save = $order_item_save->order_item_list_relation()->save($ordered_item_list);

                        if ($order_item_list->cartItemAttributes->isNotEmpty()) {
                            $order_item_list_attributes = $order_item_list->cartItemAttributes;


                            foreach ($order_item_list_attributes as $order_item_list_attribute) {
                                $product_item_list_attribute = $order_item_list_attribute->productItemAttributeValues;

                                if ($product_item_list_attribute) {
                                    $ordered_item_list_attribute = new OrderItemListAttribute();
                                    $ordered_item_list_attribute->title = $product_item_list_attribute->attribute_value_details->title;
                                    $order_item_list_attribute_save = $order_item_list_save->order_item_list_attribute_relation()->save($ordered_item_list_attribute);

                                    // $order_item_list_attribute_values = $product_item_list_attribute->attribute_values;
                                    // foreach ($order_item_list_attribute_values as $order_item_list_attribute_value) {
                                    $order_item_list_attribute_valueQuantity = $orderItemQuantity * $order_item_list_attribute->quantity;

                                    $orderItemListQuantity = $order_item_list_attribute_valueQuantity + $orderItemListQuantity;


                                    $ordered_item_list_attribute_value = new OrderItemListAttributeValue();

                                    $ordered_item_list_attribute_value->title = $product_item_list_attribute->attribute_value_details->title;
                                    $ordered_item_list_attribute_value->code = $product_item_list_attribute->attribute_value_details->code;
                                    $ordered_item_list_attribute_value->qty = $order_item_list_attribute_valueQuantity;
                                    $ordered_item_list_attribute_value->price = $product_item_list_attribute->price * $order_item_list_attribute_valueQuantity;
                                    $order_item_list_attribute_save->order_item_list_attribute_value_relation()->save($ordered_item_list_attribute_value);
                                    // }
                                }
                            }

                            $ordered_item_list->qty = $orderItemListQuantity;
                            $ordered_item_list->save();
                        }
                    }
                }

                $cartBuddies = $order_item->cartBuddies;
                if ($cartBuddies->isNotEmpty()) {
                    foreach ($cartBuddies as $buddy) {
                        OrderBuddie::create([
                            'order_id' => $order->id,
                            'name' => $buddy['name'],
                            'country_code_id' => $buddy['country_code_id'],
                            'mobile' => $buddy['mobile'],
                        ]);
                    }
                }

                $cartParqs = $order_item->cartParqs;

                //Log::error('OrderStoreController - order_id', [$order->id]);
                if ($cartAddons->isNotEmpty()) {
                    foreach ($cartParqs as $cartParq) {
                        OrderParq::updateOrCreate([
                            'order_id' => $order->id
                        ], [
                            'order_id' => $order->id,
                            'q1' => $cartParq['q1'],
                            'q1_text' => $cartParq['q1_text'],
                            'q2' => $cartParq['q2'],
                            'q2_text' => $cartParq['q2_text'],
                            'q3' => $cartParq['q3'],
                            'q3_text' => $cartParq['q3_text'],
                            'q4' => $cartParq['q4'],
                            'q4_text' => $cartParq['q4_text'],
                            'q5' => $cartParq['q5'],
                            'q5_text' => $cartParq['q5_text'],
                            'q6' => $cartParq['q6'],
                            'q6_text' => $cartParq['q6_text'],
                        ]);
                    }
                }

               
                $cartChildren = $order_item->cartChildren; 
               
                if ($cartChildren->isNotEmpty()) {
                    foreach ($cartChildren as $child) {
                        OrderChild::updateOrCreate(
                            [
                                'order_id' => $order->id,
                                'name'     => $child['name'], 
                            ],
                            [
                                'order_id' => $order->id,
                                'user_id'  => $child['user_id'] ?? null,
                                'name'     => $child['name'],
                                'age'      => $child['age'],
                                'gender'      => $child['gender'],
                                'grade'      => $child['grade'],
                                'school'      => $child['school'],
                                'question_type'      => $child['question_type'],
                                'selected_child'      => $child['selected_child'],
                            ]
                        );
                    }
                }
            }

            DB::commit();
            //Notification
            if (isset($order)) {
                if ($payment_option == "cod") {
                    //$xmlgenerate = (new CommonController)->xmlGenerate($order->id);
                    $xmlgenerate = true;
                    if ($xmlgenerate) {
                        CartGroup::where('user_id', $user->id)->delete();

                        $data['customer'] = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

                        $pdf = (new OrderController())->downloadOrderPdf($order->order_id, true);
                        $invoice_url = env('APP_URL') . $pdf;

                        // send notification start.
                        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();

                        if (empty($sendData['customer_tokens'])) {
                            // If customer tokens are not found, log the message and skip sending notification
                            Log::warning('Customer tokens not found for user ID ' . $data['customer']['id']);
                            return $this->sendOk($data, 'Package Subscribe, but no customer tokens found for notification.', '302');
                        }


                        $package_name = $order['orderitems'][0]['item_name'];
                        $customer_name = $data['customer']['userprofile']['name'];
                        $invoice_no = $order->order_id;
                        $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                        $customer_care_email = "info@shagfapp.com";

                        // if ($data['customer']['userprofile']['language'] == 'ar') {
                        //     $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short . "). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";
                        // } else {
                        //     $message = "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no . For any assistance please contact us at $customer_care_email";
                        // }

                        $message_en = getTranslation(
                                'purchase_message',
                                'en',
                                [
                                    'customer_name' => $customer_name,
                                    'package_name' => $package_name,
                                    'invoice_no' => $invoice_no,
                                    'invoice_url' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );

                            $message_ar = getTranslation(
                                'purchase_message',
                                'ar',
                                [
                                    'customer_name' => $customer_name,
                                    'package_name' => $package_name,
                                    'invoice_no' => $invoice_no,
                                    'invoice_url' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );
                        $message = ($data['customer']['userprofile']['language'] == 'ar')
                                    ? $message_ar
                                    : $message_en;


                        $customerProfile = $data['customer']['userprofile'];
                        $sendData['sms'] = $customerProfile['sms_notify'];
                        $sendData['email'] = $customerProfile['email_notify'];
                        $sendData['push'] = $customerProfile['push_notify'];
                        $sendData['customer'] = $data['customer'];
                        $sendData['message'] = $message;
                        $sendData['subject'] = "Shagf - Package Subscribe";
                        $sendData['subject_ar'] = "شغف - تم شراء الباقة";
                        $sendData['message_en'] = $message_en;
                        $sendData['message_ar'] = $message_ar;
                        // dd($sendData);
                        // $data['notifications'] = (new CommonController())->SendNotification($sendData);

                        if ($sendData['sms'] || $sendData['email'] || $sendData['push']) {
                            $data['notifications'] = (new CommonController())->SendNotification($sendData);
                        }

                        // $sendData['sms'] = true;
                        // $sendData['email'] = true;
                        // $sendData['push'] = true;
                        // $sendData['customer'] = $customer;
                        // $sendData['message'] = $message;
                        // $sendData['subject'] = "Shagf - Package purchased";
                        // (new CommonController())->SendNotification($sendData);

                        try {
                            $user_id = $order->user_id;
                            $customer_email = $data['customer']['email'];
                            $customer_mobile = $data['customer']['mobileno'];
                            $messageAdmin = "New package ($package_name) purchased by user ($user_id, $customer_name, $customer_email, $customer_mobile) is purchased.";
                            $sendDataAdmin['email'] = true;
                            $sendDataAdmin['message'] = $messageAdmin;
                            $sendDataAdmin['subject'] = "New Order";
                            (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                        } catch (\Exception $e) {
                            // Handle the exception
                            // You can log the error or perform any other action needed
                            // For example, logging the error:
                            Log::error('Error sending notification to admin: ' . $e->getMessage());
                        }
                        // notification end

                        return $this->sendOk($data_array, 'Order Added Successfully', '301');
                    } else {
                        return $this->sendNotOk('Something went Wrong', '308');
                    }
                } else if ($payment_option == "online-payment") {
                    if ($store->payment_gateway_id == 1) {
                        return StripePayment::stripeIntent($order->id, $user, $addess_id);
                    } else if ($store->payment_gateway_id == 4) {
                        return RazorpaySdk::razorpayIntent($order->id, $user);
                    } else if ($store->payment_gateway_id == 5) {

                        return NetworkPayment::networkPaymentIntent($order->id, $user, $request->source);
                    } else if ($store->payment_gateway_id == 3) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-india/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } 
                    else if ($store->payment_gateway_id == 8) {

                        if($calculated_amount==0)
                        {
                            return $this->sendOk($data_array, 'Order Added Successfully', '301');
                        }
                        else
                        {
                            Log::info('OrderStoreController - payment url myfatoorah', [env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id]);
                            return $this->sendStatus('pending', env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id, 'Order Added Successfully,Payment pending', '308'); 
                        }
                        
                    }
                    else if ($store->payment_gateway_id == 6) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-uae/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error('OrderStoreController - orderStore error', [$e]);
            DB::rollback();
            return $this->sendNotOk($e . 'Something went wrong', '500');
        }
    }
    

    public function autoAssignTeacher($orderId, Request $request, $address_id)
    {
                 Log::info("auto assign start");
                 $user = JWTAuth::parseToken()->toUser();
                 $userprofile = User_profile::where("user_id", $user->id)->first();
             
                 // Validate user data
                 if (!$userprofile) {
                     return response()->json(['message' => 'User profile not found.'], 404);
                 }
             
                 $customerGender = $userprofile->gender;
                 $customerCity = $userprofile->city_id;
                 log::info("city customer",[$customerCity]);
                 $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
             
                 // Get user address
                 $selectedAddress = User_address::where('user_id', $user->id)->find($address_id);
                 if (!$selectedAddress) {
                     return response()->json(['message' => 'Invalid address selected.'], 400);
                 }
             
                 $userLat = $selectedAddress->latitude;
                 $userLng = $selectedAddress->longitude;
                 $userAge = \Carbon\Carbon::parse($userprofile->dob)->age;
             
                 // First attempt - exclude trainers who already have this user in take_free_session_user_id
                 $bestTrainer = $this->findBestTeacher($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, true);
                 Log::info("First attempt", [$bestTrainer]);
                 if ($bestTrainer) {
                     return $this->assignTeacherToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // Second attempt - include all trainers (even those who already have this user)
                 $bestTrainer = $this->findBestTeacher($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, false);
                 Log::info("Second attempt", [$bestTrainer]);
                 
                 if ($bestTrainer) {
                     return $this->assignTeacherToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // Third attempt - include ALL trainers regardless of assignment
                 $bestTrainer = $this->findBestTeacher($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, null);
                 Log::info("Third attempt", [$bestTrainer]);
             
                 if ($bestTrainer) {
                     return $this->assignTeacherToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // No in-zone teacher found → leave the order Not Assigned.
                 // City-level (out-of-zone) auto-assignment is intentionally disabled; crossing zones is manual-only.
                 return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
    }
    private function findBestTeacher($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, $excludeAssigned = true)
    {
            Log::info("findBestTrainer start", ['excludeAssigned' => $excludeAssigned]);

            $past7Days = Carbon::now()->subDays(7)->toDateString();
            $next30days = Carbon::now()->addDays(30)->toDateString();

            // Get the last assigned trainer for this user from orders table
            $lastAssignedTrainerId = Order::where('user_id', $user->id)
                ->whereNotNull('teacher_id')
                ->latest()
                ->value('teacher_id');

            // Query active trainers matching gender and free session availability
            $query = Teacher::with(['teachergoal', 'teachercity'])
                ->join('users', 'teacherprofile.teacher_id', '=', 'users.id')
                ->select('teacherprofile.*')
                ->where('users.status', 'active')
                ->where('users.type', 25)
                ->where('teacherprofile.gender', $customerGender)
                ->where('teacherprofile.allow_free_session', 'active')
                ->whereExists(function ($subQuery) use ($customerCity) {
                    $subQuery->select(DB::raw(1))
                        ->from('assigncity_teacher')
                        ->whereColumn('assigncity_teacher.teacher_id', 'teacherprofile.teacher_id')
                        ->where('assigncity_teacher.city_id', $customerCity);
                });


                log::info("bbbbb new ",[$query]);

            if ($excludeAssigned === true) {
                $query->where(function ($q) use ($user) {
                    $q->where('teacherprofile.take_free_session_user_id', '!=', $user->id)
                      ->orWhereNull('teacherprofile.take_free_session_user_id');
                });
            } elseif ($excludeAssigned === false) {
                $query->where('teacherprofile.take_free_session_user_id', $user->id);
            }

            $trainers = $query->get();

            

            if ($trainers->isEmpty()) {
                Log::info("No trainers found");
                return null;
            }

            $zoneTrainers = [];
            foreach ($trainers as $trainer) {
                $assignedZoneIds = AssignzoneTeacher::where('teacher_id', $trainer->teacher_id)
                    ->pluck('zone_id');

                Log::info("Assigned zones for trainer {$trainer->service_provider_id}", ['zones' => $assignedZoneIds]);

                if ($assignedZoneIds->isEmpty()) {
                    continue;
                }

                $assignedZones = Trainerzone::whereIn('id', $assignedZoneIds)
                    ->where('status', 'active')
                    ->get();

                // $closestZone = null;
                // $minDistance = PHP_FLOAT_MAX;

                // foreach ($assignedZones as $zone) {
                //     $distance = $this->getOsrmDistance(
                //         $zone->latitude,
                //         $zone->longitude,
                //         $userLat,
                //         $userLng
                //     );
                //     Log::info("Distance to zone {$zone->id}", ['distance' => $distance, 'minDistance' => $minDistance]);

                //     if ($distance !== null && $distance < $minDistance) {
                //         $minDistance = $distance;
                //         $closestZone = $zone;
                //     }
                // }


                $closestZone = null;
                $minDistance = PHP_FLOAT_MAX;

                foreach ($assignedZones as $zone) {
                    // Pre-check with Haversine to reduce unnecessary OSRM calls
                    $haversineDistance = $this->getHaversineDistance($userLat, $userLng, $zone->latitude, $zone->longitude);
                    if ($haversineDistance > $zone->radius) {
                        Log::info("Skipping zone {$zone->id}, outside Haversine radius", ['haversine' => $haversineDistance, 'zoneRadius' => $zone->radius]);
                        continue; // Skip zones too far
                    }

                    // Only call OSRM for candidates within radius
                    $distance = $this->getOsrmDistance(
                        $zone->latitude,
                        $zone->longitude,
                        $userLat,
                        $userLng
                    );
                    if ($distance !== null && $distance < $minDistance) {
                        $minDistance = $distance;
                        $closestZone = $zone;
                    }
                }


                if (!$closestZone || $minDistance > $closestZone->radius) {
                    Log::info("Trainer {$trainer->service_provider_id} not in valid zone or out of radius");
                    continue;
                }

                // Calculate percentages
                $locationPercentage = ($minDistance <= $closestZone->radius) ? 50 : 0;
                $trainerGoals = $trainer->teachergoal->pluck('goal_id')->toArray() ?? [];
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;
                $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

                $totalSlots = TeacherSlot::where('teacher_id', $trainer->teacher_id)
                    ->whereBetween('created_at', [$past7Days, $next30days])
                    ->count();
                Log::info("Total slots for trainer {$trainer->service_provider_id}", ['totalSlots' => $totalSlots]);

                $remainingCapacity = $totalSlots - TeacherSlot::where('teacher_id', $trainer->teacher_id)
                    ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                    ->whereBetween('created_at', [$past7Days, $next30days])
                    ->count();
                Log::info("Remaining capacity for trainer {$trainer->service_provider_id}", ['remainingCapacity' => $remainingCapacity]);

                $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;
                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

                $zoneId = $closestZone->id;
                if (!isset($zoneTrainers[$zoneId])) {
                    $zoneTrainers[$zoneId] = [];
                }

                $sevenDayAssignmentCount = TeacherAssignmentLog::where('teacher_id', $trainer->service_provider_id)
                    ->where('created_at', '>=', Carbon::now()->subDays(7))
                    ->count();

                $trainerData = [
                    'trainer' => $trainer,
                    'total_percentage' => $totalPercentage,
                    'distance' => $minDistance,
                    'location_percentage' => $locationPercentage,
                    'goal_percentage' => $goalPercentage,
                    'age_percentage' => $agePercentage,
                    'capacity_percentage' => $capacityPercentage,
                    'remaining_capacity' => $remainingCapacity,
                    'zone' => $closestZone,
                    'last_assigned_at' => $this->getLastAssignmentTimeTeacher($trainer->teacher_id, $zoneId),
                    'assignment_count' => $this->getAssignmentCountTeacher($trainer->teacher_id, $zoneId),
                    'seven_day_assignment_count' => $sevenDayAssignmentCount,
                    'is_last_assigned' => ($trainer->teacher_id == $lastAssignedTrainerId)
                ];

                $zoneTrainers[$zoneId][] = $trainerData;
            }

            $bestTrainer = null;
            $highestPercentage = 0;

            foreach ($zoneTrainers as $zoneId => $trainersInZone) {
                Log::info("Trainers in zone {$zoneId}", [
                    'count' => count($trainersInZone),
                    'trainers' => array_map(function ($t) {
                        return [
                            'id' => $t['trainer']->teacher_id,
                            'total_percentage' => $t['total_percentage'],
                            'seven_day_assignment_count' => $t['seven_day_assignment_count'],
                            'is_last_assigned' => $t['is_last_assigned']
                        ];
                    }, $trainersInZone)
                ]);

                // Handle single trainer case
                if (count($trainersInZone) === 1 && $excludeAssigned !== false) {
                    $zoneBestTrainer = $trainersInZone[0];
                    if ($zoneBestTrainer['is_last_assigned'] && $excludeAssigned === true) {
                        Log::info("Single trainer in zone {$zoneId} is last assigned, skipping", [
                            'trainer_id' => $zoneBestTrainer['trainer']->service_provider_id
                        ]);
                        continue;
                    }
                    if ($zoneBestTrainer['total_percentage'] >= $highestPercentage ||
                        ($zoneBestTrainer['total_percentage'] >= $highestPercentage - 10 &&
                         $zoneBestTrainer['seven_day_assignment_count'] < ($bestTrainer['seven_day_assignment_count'] ?? PHP_INT_MAX))) {
                        $highestPercentage = $zoneBestTrainer['total_percentage'];
                        $bestTrainer = $zoneBestTrainer;
                    }
                    continue;
                }

                // Filter out last assigned trainer in first attempt
                $filteredTrainers = $excludeAssigned === true
                    ? array_filter($trainersInZone, function ($trainer) {
                        return !$trainer['is_last_assigned'];
                    })
                    : $trainersInZone;

                if (empty($filteredTrainers)) {
                    Log::info("No trainers after filtering in zone {$zoneId}");
                    continue;
                }

                // Sort trainers
                usort($filteredTrainers, function ($a, $b) {
                    // Avoid consecutive assignments
                    if ($a['is_last_assigned'] && !$b['is_last_assigned']) {
                        return 1; // Prefer $b
                    }
                    if (!$a['is_last_assigned'] && $b['is_last_assigned']) {
                        return -1; // Prefer $a
                    }

                    // Prioritize lower seven_day_assignment_count when percentages are close
                    if (abs($a['total_percentage'] - $b['total_percentage']) <= 10) { // Percentages close (within 10%)
                        if ($a['seven_day_assignment_count'] == $b['seven_day_assignment_count']) {
                            return $a['last_assigned_at'] <=> $b['last_assigned_at'];
                        }
                        return $a['seven_day_assignment_count'] <=> $b['seven_day_assignment_count'];
                    }
                    // Still prioritize lower seven_day_assignment_count even if percentages differ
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
        
    private function autoAsignTeacherOutSideZone($user, $customerGender, $userGoals, $userAge, $customerCity,  $orderId = null)
    {
            Log::info("outsidezoneeee", [$user]);

             $past7Days = Carbon::now()->subDays(7)->toDateString();
             $next30days = Carbon::now()->addDays(30)->toDateString();
            
            // Get the last assigned trainer ID for this user
            // $lastAssignedTrainerId = Order::where('user_id', $user->id)
            //     ->whereNotNull('service_provider_id')
            //     ->latest()
            //     ->value('service_provider_id');
            
            // CHANGE: Filter trainers by customer's city
            $trainers = Teacher::with(['teachergoal','teachercity'])
                ->join('users', 'teacherprofile.teacher_id', '=', 'users.id')
                ->select('teacherprofile.*')
                ->where('users.status', 'active')
                ->where('users.type', 25)
                ->where('teacherprofile.gender', $customerGender)
                ->where('teacherprofile.allow_free_session', 'active')
                ->whereExists(function ($subQuery) use ($customerCity) {
                    $subQuery->select(DB::raw(1))
                        ->from('assigncity_teacher')
                        ->whereColumn('assigncity_teacher.teacher_id', 'teacherprofile.teacher_id')
                        ->where('assigncity_teacher.city_id', $customerCity);
                })
                // ->when($lastAssignedTrainerId, function($query, $lastTrainerId) {
                //     return $query->where('service_provider_profiles.service_provider_id', '!=', $lastTrainerId);
                // })
                ->get();
            // END CHANGE

            // CHANGE: Remove fallback to trainers from any city; return null if no trainers found
            if ($trainers->isEmpty()) {
                Log::info("No trainers found in customer city {$customerCity} for outside zone assignment");
                return null;
            }
            
            $bestTrainer = null;
            $highestPercentage = 0;
            
            foreach ($trainers as $trainer) {
                $locationPercentage = 0;
                
                $trainerGoals = $trainer->teachergoal->pluck('goal_id')->toArray() ?? [];
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;

                $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

               
                     // Total slots created in the last 30 days
                $totalSlots = TeacherSlot::where('teacher_id', $trainer->teacher_id)
                    ->whereBetween('created_at', [$past7Days, $next30days])
                 ->count();

                 log::info("totalSlots",[$totalSlots]);

                // Remaining capacity (slots not in 'scheduled', 'enroute', or 'arrived' status)
                $remainingCapacity = $totalSlots - TeacherSlot::where('teacher_id', $trainer->teacher_id)
                 ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                 ->whereBetween('created_at',[$past7Days, $next30days])
                 ->count();
                 
                     log::info("remainingCapacity outside",[$remainingCapacity]);

                $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;

                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;
                
                if ($totalPercentage > $highestPercentage) {
                    $highestPercentage = $totalPercentage;
                    $bestTrainer = [
                        'trainer' => $trainer,
                        'location_percentage' => $locationPercentage,
                        'goal_percentage' => $goalPercentage,
                        'age_percentage' => $agePercentage,
                        'capacity_percentage' => $capacityPercentage,
                        'remaining_capacity' => $remainingCapacity,
                        'distance' => 0,
                        'total_percentage' => $totalPercentage,
                        'zone' => null
                    ];
                }
            }
            
            return $bestTrainer;
    }
             
    private function assignTeacherToOrder($orderId, $bestTrainer, $user)
    {
                 $order = Order::findOrFail($orderId);
                 $order->teacher_id = $bestTrainer['trainer']->teacher_id;
                 $order->location_percentage = $bestTrainer['location_percentage'];
                 $order->goal_percentage = $bestTrainer['goal_percentage'];
                 $order->age_percentage = $bestTrainer['age_percentage'];
                 $order->capacity_percentage = $bestTrainer['capacity_percentage'];
                 $order->remaining_capacity = $bestTrainer['remaining_capacity'];
                 $order->distance = $bestTrainer['distance'];
                 $order->zone_id = $bestTrainer['zone'] ? $bestTrainer['zone']->id : null;
                 // Trainer chosen by the zone-based auto-assignment.
                 $order->assignment_source = 'auto';
                 $order->assignment_trainer_code = null;
                 $order->trainer_assigned_at = now();
                 $order->save();
                 // Append-only audit (survives later order saves that clobber the columns).
                 \App\OrderTrainerAssignment::record($order->id, $order->service_provider_id, 'auto');
             
                 if ($bestTrainer['trainer']->take_free_session_user_id != $user->id) {
                    Teacher::where('teacher_id', $bestTrainer['trainer']->teacher_id)
                         ->update(['take_free_session_user_id' => $user->id]);
                 }
             
                 if ($bestTrainer['zone']) {
                     $this->recordAssignmentTeacher($bestTrainer['trainer']->teacher_id, $bestTrainer['zone']->id);
                 }
             
                 return response()->json([
                     'message' => 'Trainer assigned successfully!',
                     'order' => $order,
                     'trainer' => $bestTrainer,
                     'match_percentage' => $bestTrainer['total_percentage'],
                 ], 200);
    }

    protected function getAssignmentCountTeacher($trainerId, $zoneId)
    {
            return DB::table('teacher_assignment_log')
                ->where('teacher_id', $trainerId)
                ->where('zone_id', $zoneId)
                ->count();
    }


    // Helper function to record an assignment
    private function recordAssignmentTeacher($trainerId, $zoneId)     
    {
        TeacherAssignmentLog::create([
             'teacher_id' => $trainerId,
             'zone_id' => $zoneId,
             'assigned_at' => now()
        ]);
    }

    // Helper function to get last assignment time for a trainer in a zone
    private function getLastAssignmentTimeTeacher($trainerId, $zoneId)
    {
          $lastAssignment = TeacherAssignmentLog::where('teacher_id', $trainerId)
                      ->where('zone_id', $zoneId)
              ->orderBy('assigned_at', 'desc')
             ->first();

             return $lastAssignment ? $lastAssignment->assigned_at : 0;
    }


    private function getOsrmDistance($originLat, $originLng, $destLat, $destLng)
    {
        $cacheKey = 'osrm_distance_' . md5("$originLat,$originLng|$destLat,$destLng");
        log::info("osrm key",[$cacheKey]);

        if (cache()->has($cacheKey)) {
            return cache()->get($cacheKey);
        }

        $distance = null;
        $client = new \GuzzleHttp\Client(['timeout' => 5, 'connect_timeout' => 2]);

        $url = "https://router.project-osrm.org/route/v1/driving/{$originLng},{$originLat};{$destLng},{$destLat}?overview=false";
//        log::info("osrm url",[$url]);
        try {
            $response = $client->get($url);
            $data = json_decode($response->getBody(), true);

            if (!empty($data['routes'][0]['distance'])) {
                $distance = round($data['routes'][0]['distance'] / 1000, 2); // KM
            }

        } catch (\Exception $e) {
            \Log::error('OSRM Distance API error: ' . $e->getMessage());
        }

        cache()->put($cacheKey, $distance, now()->addMinutes(60));

        return $distance;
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

    public function viewpaymentgateway()
    {
        $data = SettingsPaymentGateway::where('status','active')->get();

        return  $this->sendOk($data,'Payment Gateway Fetched Successfully','301');
    }
    public function activgateway($id)
    {
        $data = Branch::with(['city', 'city.country'])->find($id);

        return  $this->sendOk($data,'Active Gateway Fetched Successfully','301');
    }

    public function updategateway(Request $request, $id)
    {
        // 1. Get the authenticated user
        $loginuser = JWTAuth::parseToken()->authenticate();

        // 2. Fetch the UserType once to check for 'admin'
        $usertype = UserType::find($loginuser->type);
        
        
        // Check if user is actually an admin (Strict Type Check)
        if (!$usertype || strtolower($usertype->name) !== 'super admin') {
            return $this->sendNotOk("Access Denied: Only Admins can perform this action.", '403');
        }

        // 3. Find the Branch (using the ID from the request)
        $branch = Branch::find($request->id);
        if (!$branch) {
            return $this->sendError('Branch not found.', 404);
        }

        // 4. Permission Check (Optional: If you still want to check the JSON permissions table)
        $permission = Userpermission::where('user_type', $usertype->name)
            ->where('section', 'settings')
            ->first();
            
        $permissionsArray = $permission ? json_decode($permission->permission, true) : [];

        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have the specific edit permissions for this module.", '302');
        }

        // 5. Update the Gateway
        $branch->payment_gateway_id = $request->payment_gateway_id;

        if ($branch->save()) {
            return $this->sendOk($branch, 'Gateway Updated Successfully', 200);
        }

        return $this->sendError('Failed to update gateway.', 500);
    }
}
