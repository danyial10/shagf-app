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
use App\ProductItem;
use App\User;
use App\RedeemLog;
use App\Card;
use App\UserGoal;
use App\ServiceProviderProfile;
use App\ServiceProviderSlot;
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
use Illuminate\Support\Facades\Http;

class OrderStoreController extends ApiBaseController
{
    public function placeOrder1(Request $request)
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
            if($user->status != "active") {
                return $this->sendNotOk('Please logout and login again', '500');
            }
            
            $store = Branch::with(['city', 'city.country'])->find($request->store);
            
            if($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', '500');
            }

            $translations=LanguagesTranslation::where('label', "allowedFreeSession")->first();
            if($translations && $translations->label !== $translations->translation){
                if ($request->payment_option === 'cod') {
                    $newOrderDate =Carbon::today()->toDateString();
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
            foreach($cart as $cartItem){
                $cart_product_ids[] = $cartItem->cake_id;
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach($cartItem->cartAddons as $cartAddon){
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                foreach($cartItem->itemsList as $cartItemsList){
                    foreach($cartItemsList->cartItemAttributes as $cartItemAttribute){
                        if($cartItemAttribute->productItemAttributeValues){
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
           
            $orderMin = Settings::where('attribute_name','minimum_order_amount')->first();

            $calculated_amount = 0;
            $product_total = $cartTotal;
            if($product_total <= 0) $payment_option = 'cod';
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

                if ($cart[0]['cake_id'] != 384 && $today > $promocode->valid_to) {
                    return $this->sendNotOk('Promo code has expired', '305');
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

                if(empty($cartGroup->type))
                {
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
            if($request->value_card=="YES"){
                $card_data=Card::where('user_id',Auth::user()->id)->first();
                
                $amount = round(($card_data->balance > $calculated_amount )? $calculated_amount :$calculated_amount- $card_data->balance, 2);;
                $card_balance = round(($card_data->balance < $calculated_amount )? 0 :$card_data->balance - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $card_balance);
                $calculated_amount = round(($card_data->balance > $calculated_amount )? 0 :$calculated_amount- $card_data->balance, 2);
                Log::debug("calc amount new " . $calculated_amount);
             
           
            }
            
            if (!$store) {
                return   $this->sendNotOk('Invalid Store', 54);
            }
            
            if($default_address) {
                $delivery_km_min = Settings::where('attribute_name','delivery_km_min')->first();
                $delivery_km_buffer = Settings::where('attribute_name','delivery_km_buffer')->first();
                $base_charge = $store->city->country->delivery_base_charge;
                
                $distance = round(app(CartController::class)->distance($default_address->latitude, $default_address->longitude, $store->latitude, $store->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;
                
                $additional_charge = $distance > $delivery_km_min->attribute_value ? $store->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;
                
                $calculated_amount = $calculated_amount + $delivery_charge;
            }
            
            if($store->city->country->packing_charge_global >0 && in_array($request->transaction_type, ['global_takeaway', 'global_delivery'])) {
                $packing_charge = $store->city->country->packing_charge_global;
                $calculated_amount = $calculated_amount + $packing_charge;
            }
            
            $uaePromotionModule = Settings::where('attribute_name','uae_promotion')->first();
            
            if($request->source == 'android' || $request->source == 'ios') {
                $orderSource = "mobileApp";
            } else {
                $orderSource = "web";
            }
        
            if(in_array($request->transaction_type, ['global_takeaway', 'global_delivery']) && $uaePromotionModule->attribute_value == 'yes' && $orderSource == 'mobileApp') {
                $promotion = round($calculated_amount * .15, 2);
                $discount_value = $discount_value + $promotion;
                
                $calculated_amount = $calculated_amount - $promotion;
            }
            
            if($store->city->country->tax_included == 'no') {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $calculated_amount + $tax;
            } else {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / (100 + $store->city->country->tax_percentage) ;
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
                $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                $order->created_at = $created_at;
                $order->starting_date = isset($request['starting_days'])
                    ? Carbon::today()->addDays($request['starting_days'])->toDateString()
                    : null;
                if ($request->starting_days) {
                    // If starting date is provided, base expiry date on it
                    $order->expiry_date = Carbon::parse($order->starting_date)->addDays($cartItem->cake->validity_days);
                } else {
                    // Otherwise, use current date
                    $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                }
                if(isset($cartItem->cartGroup))
                {
                    $order->service_provider_id = $cartItem->cartGroup->service_provider_id;
                }
                else
                {
                    return $this->sendNotOk('Something went wrong', '30');
                }
                $user->orders()->save($order);
                $createdOrderId = $order->id;

               
//                $product_item = Cake::find($order_item->cake_id);

                if (!$product_item) {
                    continue;
                }
                log::info("product_item",[$product_item->title]);

                if ($product_item->title === "Free trial (one session)") {
                    log::info("auto assign function",[$product_item->title]);


                    $this->autoAssignTrainer($createdOrderId, $request,$addess_id);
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
                        
                        if($ordered_item->price == 0) {
                            $addon_qty = $ordered_item->qty;
                        } else {
                            $addon_qty = $order_addon->quantity;
                        }
                        
                        $ordered_addon->qty =  $addon_qty ;
                        $ordered_addon->price = $addon->price * $addon_qty;
                        $order_item_save->order_item_addon_relation()->save($ordered_addon);
                    }
                }

                if ($order_item->itemsList->isNotEmpty()) {
                    $order_item_lists = $order_item->itemsList;
                    
                    foreach ($order_item_lists as $order_item_list) {
                        
                        $product_item= $order_item_list->productItem;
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

                                if($product_item_list_attribute){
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
                        $customer_care_email = "customercare@shagfapp.com";
                        
                        if($data['customer']['userprofile']['language'] == 'ar') {
                            $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short."). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";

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
                        return StripePayment::stripeIntent($order->id, $user,$addess_id);
                    } else if ($store->payment_gateway_id == 4) {
                        return RazorpaySdk::razorpayIntent($order->id, $user);
                    } else if($store->payment_gateway_id == 5){

                        return NetworkPayment::networkPaymentIntent( $order->id,$user,$request->source);

                    } else if($store->payment_gateway_id == 3) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-india/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if($store->payment_gateway_id == 8) {
                        Log::info('OrderStoreController - payment url myfatoorah', [env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id]);
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if($store->payment_gateway_id == 6) {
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

    public function autoAssignTrainer1($orderId, Request $request, $address_id)
    {
        
        $user = JWTAuth::parseToken()->toUser();
        $userprofile = User_profile::where("user_id", $user->id)->first();
        log::info("User profile", [$userprofile]);
        log::info("address_id", [$address_id]);
        
        $age = $userprofile->dob;
        $customerGender = $userprofile->gender;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
        
        $userAddresses = User_address::where('user_id', $user->id)->get();
        if ($userAddresses->isEmpty()) {
            return response()->json(['message' => 'User has no registered addresses.'], 404);
        }
        
        $selectedAddress = $userAddresses->firstWhere('id', $address_id);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }
        
        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $formattedDob = date('Y-m-d', strtotime($age));
        $userAge = \Carbon\Carbon::parse($formattedDob)->age;
        
        $todayDate = Carbon::now();
        $last30days = Carbon::now()->subDays(30);


        log::info("city name",[$userprofile->city_id]);

        
        $trainers = ServiceProviderProfile::with(['serviceProviderGoals'])
            ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
            ->select(
                'service_provider_profiles.id',
                'service_provider_profiles.service_provider_id',
                'service_provider_profiles.name',
                'service_provider_profiles.latitude',
                'service_provider_profiles.longitude',
                'service_provider_profiles.dob',
                'service_provider_profiles.allow_free_session',
                'service_provider_profiles.gender',
                'service_provider_profiles.radius',
                'service_provider_profiles.min_age',
                'service_provider_profiles.max_age'
            )
            ->where('users.status', 'active')
            ->where('users.type', 7)
            ->where('service_provider_profiles.gender', $customerGender)
            ->where('service_provider_profiles.city_id', $userprofile->city_id)
            ->whereIn('allow_free_session', ['active', null])
            ->get();

        if ($trainers->isEmpty()) {
            return response()->json(['message' => 'No trainers available.'], 404);
        }

        $bestTrainer = null;
        $highestPercentage = 0;
        log::info("only d Trainers",[$trainers]);

        foreach ($trainers as $trainer) {
            $distance = $this->getGoogleMapsDistance($userLat, $userLng, $trainer->latitude, $trainer->longitude) ?? 1000;
            log::info("distance",[$distance]);
            
            $maxDistance = $trainer->radius;

            $locationPercentage = ($distance <= $maxDistance) ? 50 : 0;
            log::info("locationPercentage",[$locationPercentage]);

            $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray();
            $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
            $goalPercentage = count($userGoals) > 0 ? round(($matchedGoals * 20) / count($userGoals), 2) : 0;
            
            $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

            log::info("agePercentage",[$agePercentage]);
            
            $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)->count();
            $usedSlots = Order::where('service_provider_id', $trainer->service_provider_id)
                ->whereIn('payment_status_id', [2, 7])
                ->whereBetween('created_at', [$last30days, $todayDate])
                ->whereDoesntHave('orderitems.cake', function ($query) {
                    $query->where('title', 'Free trial (one session)');
                })
                ->count();
            
            $remainingCapacity = $totalSlots - $usedSlots;
            $capacityPercentage = $totalSlots > 0 ? round(($remainingCapacity / $totalSlots) * 15, 2) : 0;
            
            $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;
            log::info("totalPercentage",[$totalPercentage]);
            
            if ($totalPercentage > $highestPercentage) {
                $highestPercentage = $totalPercentage;
                $bestTrainer = $trainer;
                $bestTrainer->location_percentage = $locationPercentage;
                $bestTrainer->goal_percentage = $goalPercentage;
                $bestTrainer->age_percentage = $agePercentage;
                $bestTrainer->capacity_percentage = $capacityPercentage;
                $bestTrainer->remaining_capacity = $remainingCapacity;
                $bestTrainer->distance = $distance;
                $bestTrainer->address_id = $address_id;
            }
        }
        
        if ($bestTrainer) {
            $order = Order::find($orderId);
            if ($order) {
                $order->service_provider_id = $bestTrainer->service_provider_id;
                $order->location_percentage = $bestTrainer->location_percentage;
                $order->goal_percentage = $bestTrainer->goal_percentage;
                $order->age_percentage = $bestTrainer->age_percentage;
                $order->capacity_percentage = $bestTrainer->capacity_percentage;
                $order->remaining_capacity = $bestTrainer->remaining_capacity;
                $order->distance = $bestTrainer->distance;
                $order->address_id = $address_id;
                $order->save();
            }
            return response()->json([
                'message' => 'Trainer assigned successfully!',
                'order' => $order,
                'trainer' => $bestTrainer,
            ], 200);
        }
        
        return response()->json(['message' => 'No suitable trainers found.'], 404);
    }

    public function autoAssignTraine5($orderId, Request $request, $address_id)
    {
        
        $user = JWTAuth::parseToken()->toUser();
        $userprofile = User_profile::where("user_id", $user->id)->first();


        
        $age = $userprofile->dob;
        $customerGender = $userprofile->gender;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
        
        $userAddresses = User_address::where('user_id', $user->id)->get();

        if ($userAddresses->isEmpty()) {
            return response()->json(['message' => 'User has no registered addresses.'], 404);
        }
        
        $selectedAddress = $userAddresses->firstWhere('id', $address_id);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }
        
        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $formattedDob = date('Y-m-d', strtotime($age));
        $userAge = \Carbon\Carbon::parse($formattedDob)->age;
        
        $todayDate = Carbon::now();
        $last30days = Carbon::now()->subDays(30);


        
        $trainers = ServiceProviderProfile::with(['serviceProviderGoals'])
            ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
            ->select(
                'service_provider_profiles.id',
                'service_provider_profiles.service_provider_id',
                'service_provider_profiles.name',
                'service_provider_profiles.dob',
                'service_provider_profiles.latitude',
                'service_provider_profiles.longitude',
                'service_provider_profiles.allow_free_session',
                'service_provider_profiles.gender',
                'service_provider_profiles.radius',
                'service_provider_profiles.min_age',
                'service_provider_profiles.max_age'
            )
            ->where('users.status', 'active')
            ->where('users.type', 7)
            ->where('service_provider_profiles.gender', $customerGender)
             ->where('service_provider_profiles.city_id', $userprofile->city_id)
            ->where(function($query) {
                $query->where('allow_free_session', 'active')
                      ->orWhereNull('allow_free_session');
            })
            ->get();
            
        if ($trainers->isEmpty()) {
            return response()->json(['message' => 'No trainers available.'], 404);
        }

        $bestTrainer = null;
        $highestPercentage = 0;


        foreach ($trainers as $trainer) {
            $trainerassigns = Assignzone::where('service_provider_id', $trainer->service_provider_id)->get();

                $shortestDistance = null;
                $nearestZone = null;
                $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)->pluck('zone_id')->toArray();

                $allZones = Trainerzone::where('status', 'active')->get();

                foreach ($allZones as $zone) {
                    $distance = $this->getGoogleMapsDistance($userLat, $userLng, $zone->latitude, $zone->longitude);

                    if ($distance !== null && ($shortestDistance === null || $distance < $shortestDistance)) {
                        $shortestDistance = $distance;
                        $nearestZone = $zone;
                    }
                }

                if ($nearestZone && in_array($nearestZone->id, $assignedZoneIds)) {
                   
                    $matchedZone = $nearestZone;
                } elseif ($nearestZone && $shortestDistance <= 5) {
                    
                    $matchedZone = $nearestZone;
                } else {
                    
                    $matchedZone = $nearestZone; 
                }


            if (!$matchedZone) {
                $trainerDirectDistance = $this->getGoogleMapsDistance($userLat, $userLng, $trainer->latitude, $trainer->longitude);
                if ($trainerDirectDistance !== null) {
                    $shortestDistance = $trainerDirectDistance;
                }
            }

            // Default large distance if no zone found
            $distance = $shortestDistance ?? 1000;

            $rounddistance = floor($distance);
           
            $maxDistance = $matchedZone ? ($matchedZone->radius ?? 0) : ($trainer->radius ?? 5);

            
            
            $locationPercentage = ($rounddistance <= $maxDistance) ? 50 : 0;

            // Goals and age calculations
            $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray();
            $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
            $goalPercentage = count($userGoals) > 0 ? round(($matchedGoals * 20) / count($userGoals), 2) : 0;

            $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

            // Capacity and slots calculations
            $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)->count();
            $usedScheduledSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                ->where('status', 'scheduled')
                ->count();

            $usedOrderSlots = Order::where('service_provider_id', $trainer->service_provider_id)
                ->whereIn('payment_status_id', [2, 7])
                ->whereBetween('created_at', [$last30days, $todayDate])
                ->whereDoesntHave('orderitems.cake', function ($query) {
                    $query->where('title', 'Free trial (one session)');
                })
                ->count();

            $usedSlots = $usedScheduledSlots + $usedOrderSlots;
            $remainingCapacity = $totalSlots - $usedSlots;
            $capacityPercentage = $totalSlots > 0 ? round(($remainingCapacity / $totalSlots) * 15, 2) : 0;

            // Total percentage for selecting the best trainer
            $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

            if ($totalPercentage > $highestPercentage) {
                $highestPercentage = $totalPercentage;
                $bestTrainer = $trainer;
                $bestTrainer->location_percentage = $locationPercentage;
                $bestTrainer->goal_percentage = $goalPercentage;
                $bestTrainer->age_percentage = $agePercentage;
                $bestTrainer->capacity_percentage = $capacityPercentage;
                $bestTrainer->remaining_capacity = $remainingCapacity;
                $bestTrainer->distance = $rounddistance;
                $bestTrainer->address_id = $address_id;
                $bestTrainer->matched_zone_id = $matchedZone ? $matchedZone->id : null;
            }
        }


        
        if ($bestTrainer) {
            $order = Order::find($orderId);
            if ($order) {
                $order->service_provider_id = $bestTrainer->service_provider_id;
                $order->location_percentage = $bestTrainer->location_percentage;
                $order->goal_percentage = $bestTrainer->goal_percentage;
                $order->age_percentage = $bestTrainer->age_percentage;
                $order->capacity_percentage = $bestTrainer->capacity_percentage;
                $order->remaining_capacity = $bestTrainer->remaining_capacity;
                $order->distance = $bestTrainer->distance;
                $order->address_id = $address_id;
                $order->zone_id = $bestTrainer->matched_zone_id;
                $order->save();
            }
            return response()->json([
                'message' => 'Trainer assigned successfully!',
                'order' => $order,
                'trainer' => $bestTrainer,
            ], 200);
        }
        
            return response()->json(['message' => 'No suitable trainers found.'], 404);
    }

    public function autoAssignTrainer2($orderId, Request $request, $address_id)
    {
        $user = JWTAuth::parseToken()->toUser();
        $userprofile = User_profile::where("user_id", $user->id)->first();

        $age = $userprofile->dob;
        $customerGender = $userprofile->gender;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();

        $userAddresses = User_address::where('user_id', $user->id)->get();

        if ($userAddresses->isEmpty()) {
            return response()->json(['message' => 'User has no registered addresses.'], 404);
        }

        $selectedAddress = $userAddresses->firstWhere('id', $address_id);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }

        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $formattedDob = date('Y-m-d', strtotime($age));
        $userAge = \Carbon\Carbon::parse($formattedDob)->age;

        $todayDate = Carbon::now()->subDays(7)->toDateString();
        $last30days = Carbon::now()->addDays(30)->toDateString();

        $trainers = ServiceProviderProfile::with(['serviceProviderGoals']) // eager load assignCity
            ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
            ->select(
                'service_provider_profiles.id',
                'service_provider_profiles.service_provider_id',
                'service_provider_profiles.name',
                'service_provider_profiles.dob',
                'service_provider_profiles.latitude',
                'service_provider_profiles.longitude',
                'service_provider_profiles.allow_free_session',
                'service_provider_profiles.gender',
                'service_provider_profiles.radius',
                'service_provider_profiles.min_age',
                'service_provider_profiles.max_age'
            )
            ->where('users.status', 'active')
            ->where('users.type', 7)
            ->where('service_provider_profiles.gender', $customerGender)
            ->where(function ($query) {
                $query->where('allow_free_session', 'active')
                    ->orWhereNull('allow_free_session');
            })
            ->get();


        if ($trainers->isEmpty()) {
            return response()->json(['message' => 'No trainers available.'], 404);
        }

        $bestTrainer = null;
        $highestPercentage = 0;

        foreach ($trainers as $trainer) {
            $trainerassigns = Assignzone::where('service_provider_id', $trainer->service_provider_id)->get();

            $shortestDistance = null;
            $nearestZone = null;
            $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)->pluck('zone_id')->toArray();

            $allZones = Trainerzone::where('status', 'active')->get();

            foreach ($allZones as $zone) {
                $distance = $this->getGoogleMapsDistance($zone->latitude, $zone->longitude,$userLat, $userLng,);

                if ($distance !== null && ($shortestDistance === null || $distance < $shortestDistance)) {
                    $shortestDistance = $distance;
                    $nearestZone = $zone;
                }
            }

            if ($nearestZone && in_array($nearestZone->id, $assignedZoneIds)) {
                $matchedZone = $nearestZone;
            } elseif ($nearestZone && $shortestDistance <= 5) {
                $matchedZone = $nearestZone;
            } else {
                $matchedZone = $nearestZone;
            }

            if (!$matchedZone) {
                $trainerDirectDistance = $this->getGoogleMapsDistance($trainer->latitude, $trainer->longitude,$userLat, $userLng,);
                if ($trainerDirectDistance !== null) {
                    $shortestDistance = $trainerDirectDistance;
                }
            }

            $distance = $shortestDistance ?? 1000;
            $rounddistance = floor($distance);
            $rounddistance1 = $distance;
            $maxDistance = $matchedZone ? ($matchedZone->radius ?? 0) : ($trainer->radius ?? 5);
            $locationPercentage = ($rounddistance <= $maxDistance) ? 50 : 0;

            $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray();
            $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
            $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;

           

            $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

            $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)->whereBetween('date',[$todayDate,$last30days])->count();
            $usedScheduledSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                ->whereBetween('date',[$todayDate,$last30days])
                ->where('status', ['scheduled','enroute','arrived'])
                ->count();
               
                
            $usedOrderSlots = Order::where('service_provider_id', $trainer->service_provider_id)
                ->whereIn('payment_status_id', [2, 7])
                ->whereBetween('created_at', [$last30days, $todayDate])
                ->whereDoesntHave('orderitems.cake', function ($query) {
                    $query->where('title', 'Free trial (one session)');
                })
                ->count();
                

            $usedSlots = $usedScheduledSlots;
            $remainingCapacity = $totalSlots - $usedSlots;
            
            $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity/$totalSlots) * 15 : 0;


            $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

            if ($totalPercentage > $highestPercentage) {
                $highestPercentage = $totalPercentage;
                $bestTrainer = $trainer;
                $bestTrainer->location_percentage = $locationPercentage;
                $bestTrainer->goal_percentage = $goalPercentage;
                $bestTrainer->age_percentage = $agePercentage;
                $bestTrainer->capacity_percentage = $capacityPercentage;
                $bestTrainer->remaining_capacity = $remainingCapacity;
                $bestTrainer->distance = $rounddistance1;
                $bestTrainer->address_id = $address_id;
                $bestTrainer->matched_zone_id = $matchedZone ? $matchedZone->id : null;
            }
        }

        if ($bestTrainer) {
            $order = Order::find($orderId);
            if ($order) {
                $matchTrainerzone = $matchedZone ? $matchedZone->id : null;
                $bestTrainer1 = Assignzone::where('zone_id',$matchTrainerzone)->latest()->first();
               $trainerProfile = ServiceProviderProfile::where('service_provider_id', $bestTrainer1->service_provider_id)->first();
                $trainerGender = $trainerProfile->gender ?? null;

                $customerGender = $customerGender;

                if ($trainerGender && $customerGender && $trainerGender !== $customerGender) {
                    return response()->json([
                        'message' => 'Trainer gender does not match customer preference.',
                        'order' => $order,
                    ], 422);
                }

                $order->service_provider_id = $bestTrainer1->service_provider_id ?? $bestTrainer->service_provider_id ?? null;
                 // $order->service_provider_id =  $bestTrainer->service_provider_id;

                $order->location_percentage = $bestTrainer->location_percentage;
                $order->goal_percentage = $bestTrainer->goal_percentage;
                $order->age_percentage = $bestTrainer->age_percentage;
                $order->capacity_percentage = $bestTrainer->capacity_percentage;
                $order->remaining_capacity = $bestTrainer->remaining_capacity;
                $order->distance = $bestTrainer->distance;
                $order->address_id = $address_id;
                $order->zone_id = $bestTrainer->matched_zone_id;
                $order->save();
            }
            return response()->json([
                'message' => 'Trainer assigned successfully!',
                'order' => $order,
                'trainer' => $bestTrainer,
            ], 200);
        }

        return response()->json(['message' => 'No suitable trainers found.'], 404);
    }

    public function autoAssignTrainer3($orderId, Request $request, $address_id)
    {
        $user = JWTAuth::parseToken()->toUser();
        $userprofile = User_profile::where("user_id", $user->id)->first();

        $age = $userprofile->dob;
        $customerGender = $userprofile->gender;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();

        $userAddresses = User_address::where('user_id', $user->id)->get();

        if ($userAddresses->isEmpty()) {
            return response()->json(['message' => 'User has no registered addresses.'], 404);
        }

        $selectedAddress = $userAddresses->firstWhere('id', $address_id);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }

        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $formattedDob = date('Y-m-d', strtotime($age));
        $userAge = \Carbon\Carbon::parse($formattedDob)->age;

        $todayDate = Carbon::now()->subDays(7)->toDateString();
        $last30days = Carbon::now()->addDays(30)->toDateString();

        $trainers = ServiceProviderProfile::with(['serviceProviderGoals']) // eager load assignCity
            ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
            ->select(
                'service_provider_profiles.id',
                'service_provider_profiles.service_provider_id',
                'service_provider_profiles.name',
                'service_provider_profiles.dob',
                'service_provider_profiles.latitude',
                'service_provider_profiles.longitude',
                'service_provider_profiles.allow_free_session',
                'service_provider_profiles.gender',
                'service_provider_profiles.radius',
                'service_provider_profiles.min_age',
                'service_provider_profiles.max_age'
            )
            ->where('users.status', 'active')
            ->where('users.type', 7)
            ->where('service_provider_profiles.gender', $customerGender)
            ->get();


        if ($trainers->isEmpty()) {
            return response()->json(['message' => 'No trainers available.'], 404);
        }

        $bestTrainer = null;
        $highestPercentage = 0;

        foreach ($trainers as $trainer) {
            $trainerassigns = Assignzone::where('service_provider_id', $trainer->service_provider_id)->get();

            $shortestDistance = null;
            $nearestZone = null;
            $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)->pluck('zone_id')->toArray();

            $allZones = Trainerzone::where('status', 'active')->get();

            foreach ($allZones as $zone) {
                $distance = $this->getGoogleMapsDistance($zone->latitude, $zone->longitude,$userLat, $userLng,);

                if ($distance !== null && ($shortestDistance === null || $distance < $shortestDistance)) {
                    $shortestDistance = $distance;
                    $nearestZone = $zone;
                }
            }

            if ($nearestZone && in_array($nearestZone->id, $assignedZoneIds)) {
                $matchedZone = $nearestZone;
            } elseif ($nearestZone && $shortestDistance <= 5) {
                $matchedZone = $nearestZone;
            } else {
                $matchedZone = $nearestZone;
            }

            if (!$matchedZone) {
                $trainerDirectDistance = $this->getGoogleMapsDistance($trainer->latitude, $trainer->longitude,$userLat, $userLng,);
                if ($trainerDirectDistance !== null) {
                    $shortestDistance = $trainerDirectDistance;
                }
            }

            $matchTrainerzone = $matchedZone ? $matchedZone->id : null;
            $bestTrainer1 = Assignzone::where('zone_id',$matchTrainerzone)->first();
            $trainerProfile = ServiceProviderProfile::where('service_provider_id', $bestTrainer1->service_provider_id)->where('gender',$customerGender)->where('allow_free_session','!=','inactive')->latest()->first();


           if(isset($trainerProfile))
            {
                
                $trainerGender = $trainerProfile->gender ?? null;

                    $customerGender = $customerGender;

                    if ($trainerGender && $customerGender && $trainerGender !== $customerGender) {
                       
                        return response()->json([
                            'message' => 'Trainer gender does not match customer preference.',
                            'order' => $trainerProfile,
                        ], 422);
                    }



                $distance = $shortestDistance ?? 1000;
                $rounddistance = floor($distance);
                $rounddistance1 = $distance;
                $maxDistance = $matchedZone ? ($matchedZone->radius ?? 0) : ($trainer->radius ?? 5);
                $locationPercentage = ($rounddistance <= $maxDistance) ? 50 : 0;

                $trainerGoals = $trainerProfile->serviceProviderGoals->pluck('goal_id')->toArray();
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;

           

                $agePercentage = ($userAge >= $trainerProfile->min_age && $userAge <= $trainerProfile->max_age) ? 15 : 0;

                $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainerProfile->service_provider_id)->whereBetween('date',[$todayDate,$last30days])->count();
                $usedScheduledSlots = ServiceProviderSlot::where('service_provider_id', $trainerProfile->service_provider_id)
                    ->whereBetween('date',[$todayDate,$last30days])
                    ->where('status', ['scheduled','enroute','arrived'])
                    ->count();
               
                
                $usedOrderSlots = Order::where('service_provider_id', $trainerProfile->service_provider_id)
                    ->whereIn('payment_status_id', [2, 7])
                    ->whereBetween('created_at', [$last30days, $todayDate])
                    ->whereDoesntHave('orderitems.cake', function ($query) {
                        $query->where('title', 'Free trial (one session)');
                    })
                    ->count();
                

                $usedSlots = $usedScheduledSlots;
                $remainingCapacity = $totalSlots - $usedSlots;
            
                $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity/$totalSlots) * 15 : 0;


                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;
                if ($totalPercentage > $highestPercentage) {
                    $highestPercentage = $totalPercentage;
                    $bestTrainer = $trainerProfile;
                    $bestTrainer->location_percentage = $locationPercentage;
                    $bestTrainer->goal_percentage = $goalPercentage;
                    $bestTrainer->age_percentage = $agePercentage;
                    $bestTrainer->capacity_percentage = $capacityPercentage;
                    $bestTrainer->remaining_capacity = $remainingCapacity;
                    $bestTrainer->distance = $rounddistance1;
                    $bestTrainer->address_id = $address_id;
                    $bestTrainer->matched_zone_id = $matchedZone ? $matchedZone->id : null;

                }

                if ($bestTrainer) {
                   
                    $order = Order::find($orderId);
                    if ($order) {
                        
                        $order->service_provider_id =  $bestTrainer->service_provider_id;

                        $order->location_percentage = $bestTrainer->location_percentage;
                        $order->goal_percentage = $bestTrainer->goal_percentage;
                        $order->age_percentage = $bestTrainer->age_percentage;
                        $order->capacity_percentage = $bestTrainer->capacity_percentage;
                        $order->remaining_capacity = $bestTrainer->remaining_capacity;
                        $order->distance = $bestTrainer->distance;
                        $order->address_id = $address_id;
                        $order->zone_id = $bestTrainer->matched_zone_id;
                        $order->save();
                    }
                    return response()->json([
                        'message' => 'Trainer assigned successfully!',
                        'order' => $order,
                        'trainer' => $bestTrainer,
                    ], 200);
                }
            }


            else
            {

               $trainerDirectDistance = $this->getGoogleMapsDistance($trainer->latitude, $trainer->longitude,$userLat, $userLng,);
                $shortestDistance = $trainerDirectDistance;
                $distance = $shortestDistance ?? 1000;
                $rounddistance = floor($distance);
                $rounddistance1 = $distance;
                 $maxDistance = $trainer->radius;
                $locationPercentage = ($rounddistance <= $maxDistance) ? 50 : 0;
                $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray();
                $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                $goalPercentage = count($userGoals) > 0 ? round(($matchedGoals * 20) / count($userGoals), 2) : 0;

                $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;



                $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                        ->whereBetween('date', [$todayDate, $last30days])
                        ->count();
                $usedScheduledSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                        ->whereBetween('date', [$todayDate, $last30days])
                        ->whereIn('status', ['scheduled', 'enroute', 'arrived','rejected','completed','confirmed'])
                        ->count();
 
                $usedOrderSlots = Order::where('service_provider_id', $trainer->service_provider_id)
                    ->whereIn('payment_status_id', [2, 7])
                    ->whereBetween('created_at', [$last30days, $todayDate])
                    ->whereHas('orderitems.cake', function ($query) {
                        $query->where('title', 'Free trial (one session)');
                    })
                    ->count();

                $usedSlots = $usedScheduledSlots;
                 if ($totalSlots > 0) {
                        $remainingCapacity = $totalSlots - $usedSlots;
                        $capacityPercentage = ($remainingCapacity / $totalSlots) * 15;
                    } else {
                        $remainingCapacity = 0;
                        $capacityPercentage = 0;;
                    }
                    
                // Total percentage for selecting the best trainer
                $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

                if ($totalPercentage > $highestPercentage) {
                    $highestPercentage = $totalPercentage;
                     
                    if($trainer->allow_free_session !=='inactive')
                    {   
                        $bestTrainer = $trainer;
                        $bestTrainer->location_percentage = $locationPercentage;
                        $bestTrainer->goal_percentage = $goalPercentage;
                        $bestTrainer->age_percentage = $agePercentage;
                        $bestTrainer->capacity_percentage = $capacityPercentage;
                        $bestTrainer->remaining_capacity = $remainingCapacity;
                        $bestTrainer->distance = $rounddistance;
                        $bestTrainer->address_id = $address_id;
                        $bestTrainer->matched_zone_id = $matchedZone ? $matchedZone->id : null;

                    }
                }
              
                if (!$bestTrainer) {
                    $bestTrainer2 = Assignzone::where('zone_id',$matchTrainerzone)->latest()->first();
                   if(!empty($matchTrainerzone))
                   {
                    $nearestTrainer = ServiceProviderProfile::where('radius', '>', $rounddistance)
                        ->where('gender',$customerGender)->where('allow_free_session','!=','inactive')->where('service_provider_id',$bestTrainer2->service_provider_id)
                        ->latest()->first();
                    }
                    else
                    {
                        $nearestTrainer = ServiceProviderProfile::where('radius', '>', $rounddistance)
                        ->where('gender',$customerGender)->where('allow_free_session','!=','inactive')
                        ->latest()->first();
                    }
                          

                    if ($nearestTrainer) {
                        $bestTrainer = $nearestTrainer;
                        $bestTrainer->location_percentage = $locationPercentage;  
                        $bestTrainer->goal_percentage = $goalPercentage;
                        $bestTrainer->capacity_percentage = $capacityPercentage;
                        $bestTrainer->remaining_capacity = $remainingCapacity;
                        $bestTrainer->distance = $rounddistance;
                        $bestTrainer->address_id = $address_id;
                    }
                }
                

                if ($bestTrainer) {
                    $order = Order::find($orderId);
                    if ($order) {
                      
                        $order->service_provider_id =  $bestTrainer->service_provider_id;
                        $order->location_percentage = $bestTrainer->location_percentage;
                        $order->goal_percentage = $bestTrainer->goal_percentage;
                        $order->age_percentage = $bestTrainer->age_percentage;
                        $order->capacity_percentage = $bestTrainer->capacity_percentage;
                        $order->remaining_capacity = $bestTrainer->remaining_capacity;
                        $order->distance = $bestTrainer->distance;
                        $order->address_id = $address_id;
                        $order->zone_id = $bestTrainer->matched_zone_id ?? null;;
                        
                        $order->save();
                    }
                    return response()->json([
                        'message' => 'Trainer assigned successfully!',
                        'order' => $order,
                        'trainer' => $bestTrainer,
                    ], 200);
                }


            }



        }

        return response()->json(['message' => 'No suitable trainers found.'], 404);
    }
    public function autoAssignTrainer55($orderId, Request $request, $address_id)
    {
        log::info("auto assign start");
        $user = JWTAuth::parseToken()->toUser();
        log::info("useerrr",[$user]);
        $userprofile = User_profile::where("user_id", $user->id)->first();
    
        // Validate user data
        if (!$userprofile) {
            return response()->json(['message' => 'User profile not found.'], 404);
        }
    
        $customerGender = $userprofile->gender;
        $userGoals = UserGoal::where('user_id', $user->id)->pluck('goal_id')->toArray();
    
        // Get user address
        $selectedAddress = User_address::where('user_id', $user->id)->find($address_id);
        if (!$selectedAddress) {
            return response()->json(['message' => 'Invalid address selected.'], 400);
        }
    
        $userLat = $selectedAddress->latitude;
        $userLng = $selectedAddress->longitude;
        $userAge = \Carbon\Carbon::parse($userprofile->dob)->age;

        $todayDate = Carbon::now()->subDays(7)->toDateString();
        $last30days = Carbon::now()->addDays(30)->toDateString();
        $last15days = Carbon::now()->addDays(15)->toDateString();
    
        // Get all active trainers with matching gender
        $trainers = ServiceProviderProfile::with(['serviceProviderGoals'])
        ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
        ->select('service_provider_profiles.*')
        ->where('users.status', 'active')
        ->where('users.type', 7)
        ->where('service_provider_profiles.gender', $customerGender)
        ->where(function($query) use ($user) {
            $query->where('service_provider_profiles.take_free_session_user_id', '!=', $user->id)
                  ->orWhereNull('service_provider_profiles.take_free_session_user_id');
        })
        ->get();
    
        if ($trainers->isEmpty()) {
            return response()->json(['message' => 'No trainers available.'], 404);
        }
         // First try with the take_free_session_user_id restriction
     
    
        $bestTrainer = null;
        $highestPercentage = 0;
        $zoneTrainers = [];

        log::info("trainers",[$trainers ]);
    
        foreach ($trainers as $trainer) {
            // Get all zone IDs assigned to this trainer
            $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)
                ->pluck('zone_id');
            
            // Skip trainers with no assigned zones
            if ($assignedZoneIds->isEmpty()) {
                continue;
            }
        
            // Get the zone details
            $assignedZones = Trainerzone::whereIn('id', $assignedZoneIds)
                ->where('status', 'active')
                ->get();

            log::info("assignedZones",[$assignedZones]);
    
            // Find the closest zone for this trainer
            $closestZone = null;
            $minDistance = PHP_FLOAT_MAX;
    
            foreach ($assignedZones as $zone) {
                $distance = $this->getGoogleMapsDistance(
                    $zone->latitude, 
                    $zone->longitude, 
                    $userLat, 
                    $userLng
                );

                log::info("closest distance",[$distance]);
                log::info("minDistance distance",[$minDistance]);
                // log::info("closestZone radius",[$closestZone->radius]);
    
                if ($distance !== null && $distance < $minDistance) {
                    $minDistance = $distance;
                    $closestZone = $zone;
                }
            }
    
            // Skip if no valid zone found or distance is beyond zone radius
            if (!$closestZone || $minDistance > $closestZone->radius) {
                continue;
            }
    
            // Calculate matching percentages
            $locationPercentage = ($minDistance <= $closestZone->radius) ? 50 : 0;
            log::info("locationPercentage",[$locationPercentage]);
            
            $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray() ?? [];
            $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
            $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;
    
            $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;
            log::info("agePercentage",[$agePercentage]);
            // Calculate capacity percentage
            $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                ->count();
    
            $remainingCapacity = $totalSlots - ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                ->count();
    
            $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;

            log::info("capacityPercentage",[$capacityPercentage]);
    
            $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;

            log::info("totalPercentage",[$totalPercentage]);

               // Group trainers by zone for round-robin assignment
              $zoneId = $closestZone->id;
              if (!isset($zoneTrainers[$zoneId])) {
                  $zoneTrainers[$zoneId] = [];
                 }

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
               'last_assigned_at' => $this->getLastAssignmentTime($trainer->service_provider_id, $zoneId)
             ];

             $zoneTrainers[$zoneId][] = $trainerData;

              log::info("trainerData",[$trainerData]);
          }

                 // Process each zone to find the best trainer with round-robin logic
             foreach ($zoneTrainers as $zoneId => $trainersInZone) {
                  // Sort trainers by percentage (descending) and then by last assignment (ascending)
                   usort($trainersInZone, function($a, $b) {
                        if ($a['total_percentage'] == $b['total_percentage']) {
                      return $a['last_assigned_at'] <=> $b['last_assigned_at'];
                        }
                     return $b['total_percentage'] <=> $a['total_percentage'];
                   });

        // The first trainer in the sorted array is our best candidate for this zone
                  $zoneBestTrainer = $trainersInZone[0];

                  log::info("zoneBestTrainer",[$zoneBestTrainer]);

                  // Compare with the current best trainer across all zones
                 if ($zoneBestTrainer['total_percentage'] > $highestPercentage || 
                ($zoneBestTrainer['total_percentage'] == $highestPercentage && 
                 $zoneBestTrainer['last_assigned_at'] < ($bestTrainer['last_assigned_at'] ?? PHP_INT_MAX))) {
                 $highestPercentage = $zoneBestTrainer['total_percentage'];
                  $bestTrainer = $zoneBestTrainer;
               }
         }

         log::info("bestTrainer",[$bestTrainer]);

        if ($bestTrainer && $bestTrainer !=null ) {
            $order = Order::findOrFail($orderId);
            $order->service_provider_id = $bestTrainer['trainer']->service_provider_id;
            $order->location_percentage = $bestTrainer['location_percentage'];
            $order->goal_percentage = $bestTrainer['goal_percentage'];
            $order->age_percentage = $bestTrainer['age_percentage'];
            $order->capacity_percentage = $bestTrainer['capacity_percentage'];
            $order->remaining_capacity = $bestTrainer['remaining_capacity'];
            $order->distance = $bestTrainer['distance'];
            $order->zone_id = $bestTrainer['zone']->id;
            $order->save();
    
            // Update the trainer's profile take_free_session_user_id
            ServiceProviderProfile::where('service_provider_id', $bestTrainer['trainer']->service_provider_id)
                ->update(['take_free_session_user_id' => $user->id]);
        // Record this assignment for round-robin purposes
             $this->recordAssignment($bestTrainer['trainer']->service_provider_id, $bestTrainer['zone']->id);    
    
                      return response()->json([
                          'message' => 'Trainer assigned successfully!',
                         'order' => $order,
                            'trainer' => $bestTrainer,
                            'match_percentage' => $highestPercentage,
                     ], 200);
                 }

                 else {
                    log::info("this is else");

                    $trainers = ServiceProviderProfile::with(['serviceProviderGoals'])
                    ->join('users', 'service_provider_profiles.service_provider_id', '=', 'users.id')
                    ->select('service_provider_profiles.*')
                    ->where('users.status', 'active')
                    ->where('users.type', 7)
                    ->where('service_provider_profiles.gender', $customerGender)
                    ->where(function($query) use ($user) {
                        $query->where('service_provider_profiles.take_free_session_user_id', $user->id)
                              ->orWhereNull('service_provider_profiles.take_free_session_user_id');
                    })
                    ->get();
                
                    if ($trainers->isEmpty()) {
                        return response()->json(['message' => 'No trainers available.'], 404);
                    }
                     // First try with the take_free_session_user_id restriction
                 
                
                    $bestTrainer = null;
                    $highestPercentage = 0;
                    $zoneTrainers = [];
            
                    log::info("trainers",[$trainers ]);
                
                    foreach ($trainers as $trainer) {
                        // Get all zone IDs assigned to this trainer
                        $assignedZoneIds = Assignzone::where('service_provider_id', $trainer->service_provider_id)
                            ->pluck('zone_id');
                        
                        // Skip trainers with no assigned zones
                        if ($assignedZoneIds->isEmpty()) {
                            continue;
                        }
                    
                        // Get the zone details
                        $assignedZones = Trainerzone::whereIn('id', $assignedZoneIds)
                            ->where('status', 'active')
                            ->get();
            
                        log::info("assignedZones",[$assignedZones]);
                
                        // Find the closest zone for this trainer
                        $closestZone = null;
                        $minDistance = PHP_FLOAT_MAX;
                
                        foreach ($assignedZones as $zone) {
                            $distance = $this->getGoogleMapsDistance(
                                $zone->latitude, 
                                $zone->longitude, 
                                $userLat, 
                                $userLng
                            );
            
                            log::info("distance",[$distance]);
                            log::info("zone wise trainer",[$zone]);
                
                            if ($distance !== null && $distance < $minDistance) {
                                $minDistance = $distance;
                                $closestZone = $zone;
                            }
                        }
                
                        // Skip if no valid zone found or distance is beyond zone radius
                        if (!$closestZone || $minDistance > $closestZone->radius) {
                            continue;
                        }
                
                        // Calculate matching percentages
                        $locationPercentage = ($minDistance <= $closestZone->radius) ? 50 : 0;
                        log::info("locationPercentage",[$locationPercentage]);
                        
                        $trainerGoals = $trainer->serviceProviderGoals->pluck('goal_id')->toArray() ?? [];
                        $matchedGoals = count(array_intersect($userGoals, $trainerGoals));
                        $goalPercentage = count($userGoals) > 0 ? ($matchedGoals / count($userGoals)) * 20 : 0;
                
                        $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;
                        log::info("agePercentage",[$agePercentage]);
                        // Calculate capacity percentage
                        $totalSlots = ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                            ->count();
                
                        $remainingCapacity = $totalSlots - ServiceProviderSlot::where('service_provider_id', $trainer->service_provider_id)
                            ->whereIn('status', ['scheduled', 'enroute', 'arrived'])
                            ->count();
                
                        $capacityPercentage = ($totalSlots > 0) ? ($remainingCapacity / $totalSlots) * 15 : 0;
            
                        log::info("capacityPercentage",[$capacityPercentage]);
                
                        $totalPercentage = $locationPercentage + $goalPercentage + $agePercentage + $capacityPercentage;
            
                        log::info("totalPercentage",[$totalPercentage]);
            
                           // Group trainers by zone for round-robin assignment
                          $zoneId = $closestZone->id;
                          if (!isset($zoneTrainers[$zoneId])) {
                              $zoneTrainers[$zoneId] = [];
                             }
            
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
                           'last_assigned_at' => $this->getLastAssignmentTime($trainer->service_provider_id, $zoneId)
                         ];
            
                         $zoneTrainers[$zoneId][] = $trainerData;
            
                          log::info("trainerData",[$trainerData]);
                      }
            
                             // Process each zone to find the best trainer with round-robin logic
                         foreach ($zoneTrainers as $zoneId => $trainersInZone) {
                              // Sort trainers by percentage (descending) and then by last assignment (ascending)
                               usort($trainersInZone, function($a, $b) {
                                    if ($a['total_percentage'] == $b['total_percentage']) {
                                  return $a['last_assigned_at'] <=> $b['last_assigned_at'];
                                    }
                                 return $b['total_percentage'] <=> $a['total_percentage'];
                               });
            
                    // The first trainer in the sorted array is our best candidate for this zone
                              $zoneBestTrainer = $trainersInZone[0];
            
                              log::info("zoneBestTrainer",[$zoneBestTrainer]);
            
                              // Compare with the current best trainer across all zones
                             if ($zoneBestTrainer['total_percentage'] > $highestPercentage || 
                            ($zoneBestTrainer['total_percentage'] == $highestPercentage && 
                             $zoneBestTrainer['last_assigned_at'] < ($bestTrainer['last_assigned_at'] ?? PHP_INT_MAX))) {
                             $highestPercentage = $zoneBestTrainer['total_percentage'];
                              $bestTrainer = $zoneBestTrainer;
                           }
                     }
            
                     log::info("bestTrainer",[$bestTrainer]);
            
                    if ($bestTrainer) {
                        $order = Order::findOrFail($orderId);
                        $order->service_provider_id = $bestTrainer['trainer']->service_provider_id;
                        $order->location_percentage = $bestTrainer['location_percentage'];
                        $order->goal_percentage = $bestTrainer['goal_percentage'];
                        $order->age_percentage = $bestTrainer['age_percentage'];
                        $order->capacity_percentage = $bestTrainer['capacity_percentage'];
                        $order->remaining_capacity = $bestTrainer['remaining_capacity'];
                        $order->distance = $bestTrainer['distance'];
                        $order->zone_id = $bestTrainer['zone']->id;
                        $order->save();
                
                        // Update the trainer's profile take_free_session_user_id
                        ServiceProviderProfile::where('service_provider_id', $bestTrainer['trainer']->service_provider_id)
                            ->update(['take_free_session_user_id' => $user->id]);
                    // Record this assignment for round-robin purposes
                         $this->recordAssignment($bestTrainer['trainer']->service_provider_id, $bestTrainer['zone']->id);    
                
                                  return response()->json([
                                      'message' => 'Trainer assigned successfully!',
                                     'order' => $order,
                                        'trainer' => $bestTrainer,
                                        'match_percentage' => $highestPercentage,
                                 ], 200);
                             }
                 }


                 return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
             }



             public function autoAssignTrainer($orderId, Request $request, $address_id)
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
                 $bestTrainer = $this->findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, true);
                 Log::info("First attempt", [$bestTrainer]);
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // Second attempt - include all trainers (even those who already have this user)
                 $bestTrainer = $this->findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, false);
                 Log::info("Second attempt", [$bestTrainer]);
                 
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // Third attempt - include ALL trainers regardless of assignment
                 $bestTrainer = $this->findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, null);
                 Log::info("Third attempt", [$bestTrainer]);
             
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
                 }
             
                 // Final fallback - try to assign any available trainer outside zones
                 $bestTrainer = $this->autoAsignTrainerOutSideZone($user, $customerGender, $userGoals, $userAge,$customerCity, $orderId);
                 if ($bestTrainer) {
                     return $this->assignTrainerToOrder($orderId, $bestTrainer, $user);
                 }
             
                 return response()->json(['message' => 'No suitable trainer found within your area.'], 404);
             }
             private function findBestTrainer($user, $customerGender, $userGoals, $userLat, $userLng, $userAge,$customerCity, $excludeAssigned = true)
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
            $distance = $this->getGoogleMapsDistance(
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
        $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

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
            'last_assigned_at' => $this->getLastAssignmentTime($trainer->service_provider_id, $zoneId),
            'assignment_count' => $this->getAssignmentCount($trainer->service_provider_id, $zoneId),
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
            if($user->status != "active") {
                return $this->sendNotOk('Please logout and login again', '500');
            }
            
            $store = Branch::with(['city', 'city.country'])->find($request->store);
            
            if($store->status != 'active') {
                return $this->sendNotOk('Store is closed. Please try again', '500');
            }

            $translations=LanguagesTranslation::where('label', "allowedFreeSession")->first();
            if($translations && $translations->label !== $translations->translation){
                if ($request->payment_option === 'cod') {
                    $newOrderDate =Carbon::today()->toDateString();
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
            foreach($cart as $cartItem){
                $cart_product_ids[] = $cartItem->cake_id;
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach($cartItem->cartAddons as $cartAddon){
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                foreach($cartItem->itemsList as $cartItemsList){
                    foreach($cartItemsList->cartItemAttributes as $cartItemAttribute){
                        if($cartItemAttribute->productItemAttributeValues){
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
           
            $orderMin = Settings::where('attribute_name','minimum_order_amount')->first();

            $calculated_amount = 0;
            $product_total = $cartTotal;
            if($product_total <= 0) $payment_option = 'cod';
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

                if(empty($cartGroup->type))
                {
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
            if($request->value_card=="YES"){
                $card_data=Card::where('user_id',Auth::user()->id)->first();
                
                $amount = round(($card_data->balance > $calculated_amount )? $calculated_amount :$calculated_amount- $card_data->balance, 2);;
                $card_balance = round(($card_data->balance < $calculated_amount )? 0 :$card_data->balance - $calculated_amount, 2);
                Log::debug("amounts " . $amount . " + " . $card_balance);
                $calculated_amount = round(($card_data->balance > $calculated_amount )? 0 :$calculated_amount- $card_data->balance, 2);
                Log::debug("calc amount new " . $calculated_amount);
             
           
            }
            
            if (!$store) {
                return   $this->sendNotOk('Invalid Store', 54);
            }
            
            if($default_address) {
                $delivery_km_min = Settings::where('attribute_name','delivery_km_min')->first();
                $delivery_km_buffer = Settings::where('attribute_name','delivery_km_buffer')->first();
                $base_charge = $store->city->country->delivery_base_charge;
                
                $distance = round(app(CartController::class)->distance($default_address->latitude, $default_address->longitude, $store->latitude, $store->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;
                
                $additional_charge = $distance > $delivery_km_min->attribute_value ? $store->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;
                
                $calculated_amount = $calculated_amount + $delivery_charge;
            }
            
            if($store->city->country->packing_charge_global >0 && in_array($request->transaction_type, ['global_takeaway', 'global_delivery'])) {
                $packing_charge = $store->city->country->packing_charge_global;
                $calculated_amount = $calculated_amount + $packing_charge;
            }
            
            $uaePromotionModule = Settings::where('attribute_name','uae_promotion')->first();
            
            if($request->source == 'android' || $request->source == 'ios') {
                $orderSource = "mobileApp";
            } else {
                $orderSource = "web";
            }
        
            if(in_array($request->transaction_type, ['global_takeaway', 'global_delivery']) && $uaePromotionModule->attribute_value == 'yes' && $orderSource == 'mobileApp') {
                $promotion = round($calculated_amount * .15, 2);
                $discount_value = $discount_value + $promotion;
                
                $calculated_amount = $calculated_amount - $promotion;
            }
            
            if($store->city->country->tax_included == 'no') {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / 100;
                $tax = number_format($tax, 2);
                $calculated_amount = $calculated_amount + $tax;
            } else {
                $tax = ($calculated_amount * $store->city->country->tax_percentage) / (100 + $store->city->country->tax_percentage) ;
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
                $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                $order->created_at = $created_at;
                $order->starting_date = isset($request['starting_days'])
                    ? Carbon::today()->addDays($request['starting_days'])->toDateString()
                    : null;
                if ($request->starting_days) {
                    // If starting date is provided, base expiry date on it
                    $order->expiry_date = Carbon::parse($order->starting_date)->addDays($cartItem->cake->validity_days);
                } else {
                    // Otherwise, use current date
                    $order->expiry_date = Carbon::now()->addDays($cartItem->cake->validity_days);
                }
                if(isset($cartItem->cartGroup))
                {
                    $order->service_provider_id = $cartItem->cartGroup->service_provider_id;
                }
                else
                {
                    return $this->sendNotOk('Something went wrong', '30');
                }
                $user->orders()->save($order);
                $createdOrderId = $order->id;

               
//                $product_item = Cake::find($order_item->cake_id);

                if (!$product_item) {
                    continue;
                }
                log::info("product_item",[$product_item->title]);

                if ($product_item->title === "Free trial (one session)") {
                    log::info("auto assign function",[$product_item->title]);


                    $this->autoAssignTrainer($createdOrderId, $request,$addess_id);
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
                        
                        if($ordered_item->price == 0) {
                            $addon_qty = $ordered_item->qty;
                        } else {
                            $addon_qty = $order_addon->quantity;
                        }
                        
                        $ordered_addon->qty =  $addon_qty ;
                        $ordered_addon->price = $addon->price * $addon_qty;
                        $order_item_save->order_item_addon_relation()->save($ordered_addon);
                    }
                }

                if ($order_item->itemsList->isNotEmpty()) {
                    $order_item_lists = $order_item->itemsList;
                    
                    foreach ($order_item_lists as $order_item_list) {
                        
                        $product_item= $order_item_list->productItem;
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

                                if($product_item_list_attribute){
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
                        $customer_care_email = "customercare@shagfapp.com";
                        
                        if($data['customer']['userprofile']['language'] == 'ar') {
                            $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short."). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";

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
                        return StripePayment::stripeIntent($order->id, $user,$addess_id);
                    } else if ($store->payment_gateway_id == 4) {
                        return RazorpaySdk::razorpayIntent($order->id, $user);
                    } else if($store->payment_gateway_id == 5){

                        return NetworkPayment::networkPaymentIntent( $order->id,$user,$request->source);

                    } else if($store->payment_gateway_id == 3) {
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'ccavenue-india/process/' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if($store->payment_gateway_id == 8) {
                        Log::info('OrderStoreController - payment url myfatoorah', [env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id]);
                        return $this->sendStatus('pending', env("APP_URL", NULL) . 'myfatoorah?order_id=' . $order->id, 'Order Added Successfully,Payment pending', '308');
                    } else if($store->payment_gateway_id == 6) {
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
             
             
        
 private function autoAsignTrainerOutSideZone($user, $customerGender, $userGoals, $userAge, $customerCity,  $orderId = null)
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

        $agePercentage = ($userAge >= $trainer->min_age && $userAge <= $trainer->max_age) ? 15 : 0;

       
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

                return $distance;
            }
        } catch (\Exception $e) {
            \Log::error('Google Distance API error: ' . $e->getMessage());
        }

        return null;
    }



}