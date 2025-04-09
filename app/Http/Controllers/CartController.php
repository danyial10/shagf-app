<?php

namespace App\Http\Controllers;

use App\Cakepromocodeproduct;
use App\CartGroup;
use App\Cake;
use App\CartAddon;
use App\ProductAddon;
use App\CartItem;
use App\CartItemAttribute;
use App\CartNew;
use App\PromoCode;
use App\Branch;
use App\User_address;
use App\Settings;
use App\CartBuddie;
use App\CartParq;
use App\User;

use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Validator;
use JWTAuth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CartController extends ApiBaseController
{
    public function addToCart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'products' => 'required',
            'products.*.product_id' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();

        if (isset($request->products)) {
            foreach ($request->products as $product) {
                foreach ($product['addons'] as $addon) {
                    $add = CartGroup::where('product_addon_id', $addon['addon_id'])
                        ->where('cake_id', $product['product_id'])
                        ->where('user_id', $user->id)
                        ->first();

                    if ($add != null) {
                        $quantity = $addon['quantity'];
                        $cart = CartGroup::where('product_addon_id', $addon['addon_id'])
                            ->where('cake_id', $product['product_id'])
                            ->where('user_id', $user->id)
                            ->Update(['quantity' => $quantity]);
                    } else {

                        $cart = CartGroup::Create([
                            'cake_id' => $product['product_id'],
                            'product_addon_id' => $addon['addon_id'],
                            'quantity' => $addon['quantity'],
                            'user_id' => $user->id
                        ]);
                    }
                }
            }
        }

        return $this->sendOk([], 'Added  to cart Successfully', '302');
    }

    public function addToCustomerCart(Request $request)
    {
        Log::info('addToCustomerCart request', [$request->all()]);
        
        $mainRules = [
            'products' => 'required',
        ];

        $additionalRules = [
            'products.*.product_id' => 'required|exists:cakes,id',
            'products.*.addons' => 'array',
            'products.*.addons.*.addon_id' => 'required|exists:product_addons,id',
            'products.*.addons.*.quantity' => 'required|numeric',

            'products.*.item_list' => 'array',
            'products.*.item_list.*.item_list_id' => 'required|exists:product_items,id',

            'products.*.item_list.*.item_list_attributes.*.item_list_attribute_value_id' => 'required|exists:product_item_attribute_values,id',
            'products.*.item_list.*.item_list_attributes.*.quantity' => 'required|numeric',
        ];

        if(@collect($request->products)->where('repeat', 'true')->isNotEmpty()){
            $additionalRules = [];
        }

        $validator = Validator::make($request->all(), array_merge($mainRules, $additionalRules));

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;
        
        if($request->trainer_code) {
            $serviceProvider = User::where('id', $request->trainer_code)->where('type', 7)->first();
            if(!$serviceProvider) {
                $berror1 = $this->getTranslations($page_id = 'page12', $label = 'berror1', $lang);
                return $this->sendNotOk($berror1, 1003);
            }
                
        }
        

        
        $userId = $user->id;
        $user_gender = $user->userprofile->gender;
        DB::beginTransaction();
        try {
            foreach ($request->products as $product) {

                $cake = Cake::where('id', $product['product_id'])->first();
                // if($cake->gender != $user_gender)
                //     return $this->sendNotOk('Package is for ' . $cake->gender . ' only!', '500');
                    
                if(isset($product['cart_id'])) {
                    $cart = CartNew::where('id', $product['cart_id'])->first();
                } else {
                    $cart = CartNew::where('user_id', $userId)->where('cake_id', $product['product_id'])->first();
                }
                
                
                if($cart) {
                    $cartGroup = CartGroup::where('user_id', $userId)->first();
                    if(!$cartGroup){
                        $cartGroup = CartGroup::create([
                            'user_id' => $userId,
                            'promo_code_id' => null,
                            'store_id' => $request->store_id,
                            'service_provider_id' => $request->trainer_code
                        ]);
                    }
                    
                    if (isset($product['repeat']) && $product['repeat'] == "false") {
                        $cart = CartNew::create([
                            'user_id' => $userId,
                            'cake_id' => $cart->cake_id,
                            'qty' => isset($product['qty']) ? $product['qty'] : 1,
                            'cart_group_id' => $cartGroup->id
                        ]);
                    } else if (isset($product['repeat']) && $product['repeat'] == "true") {
                        $cart->qty += $product['qty'];
                        $cart->cart_group_id = $cartGroup->id;
                        $cart->save();
                        
                        // if(isset($product['type']) && $product['type'] == 'Single') {
                        //     CartAddon::updateOrCreate([
                        //         'cart_id' => $product['cart_id']
                        //     ], [
                        //         'cart_id' => $product['cart_id'],
                        //         'quantity' => $cart->qty
                        //     ]);
                        // }
                        
                    }
                    
                } else {
                    $cartGroup = CartGroup::where('user_id', $userId)->first();
                    
                   if(!$cartGroup) {
                        // Create new CartGroup if it doesn't exist
                        $cartGroup = CartGroup::create([
                            'user_id' => $userId,
                            'promo_code_id' => null,
                            'store_id' => $request->store_id,
                            'service_provider_id' => $request->trainer_code
                        ]);
                    } else {
                        // Update existing CartGroup if it already exists
                        $cartGroup->update([
                            'store_id' => $request->store_id,
                            'service_provider_id' => $request->trainer_code
                        ]);
                    }

                    $cart = CartNew::create([
                        'user_id' => $userId,
                        'cake_id' => $product['product_id'],
                        'qty' => isset($product['qty']) ? $product['qty'] : 1,
                        'cart_group_id' => $cartGroup->id
                    ]);

                }


                if (isset($product['addons']) && is_array($product['addons'])) {
                    foreach ($product['addons'] as $addon) {
                        CartAddon::updateOrCreate([
                            'cart_id' => $cart->id,
                            'product_addon_id' => $addon['addon_id'],
                        ], [
                            'cart_id' => $cart->id,
                            'product_addon_id' => $addon['addon_id'],
                            'quantity' => $addon['quantity'],
                        ]);
                    }
                }
    
                if (isset($product['item_list']) && is_array($product['item_list'])) {
                    foreach ($product['item_list'] as $items) {
                        $cartItem = CartItem::updateOrCreate([
                            'cart_id' => $cart->id,
                            'product_item_id' => $items['item_list_id']
                        ], [
                            'cart_id' => $cart->id,
                            'product_item_id' => $items['item_list_id']
                        ]);
    
                        foreach ($items['item_list_attributes'] as $attributes) {
                            CartItemAttribute::updateOrCreate([
                                'cart_item_id' => $cartItem->id,
                                'product_item_attribute_id' => $attributes['item_list_attribute_value_id']
                            ], [
                                'cart_item_id' => $cartItem->id,
                                'product_item_attribute_id' => $attributes['item_list_attribute_value_id'],
                                'quantity' => $attributes['quantity'],
                            ]);
                        }
                    }
                }
                
                if (isset($request->buddies)) {
                    foreach($request->buddies as $buddy) {
                        Log::info('addToCustomerCart buddy', [$buddy]);
                        CartBuddie::create([
                            'cart_id' => $cart->id,
                            'name' => $buddy['name'],
                            'country_code_id' => $buddy['country_code_id'],
                            'mobile' => $buddy['mobile'],
                        ]);
                    }
                    
                }
                
                if ($request->filled('parq')) {
                    $parq = $request->parq;
                    
                        CartParq::updateOrCreate([
                            'cart_id' => $cart->id
                        ], [
                            'cart_id' => $cart->id,
                            'q1' => $parq[0]['q1'],
                            'q1_text' => $parq[0]['q1_text']? $parq[0]['q1_text'] : 'NA',
                            'q2' => $parq[1]['q2'],
                            'q2_text' => $parq[1]['q2_text']? $parq[1]['q2_text'] : 'NA',
                        ]);
                    
                }
            }

            if ($request->filled('promo_code_id')) {
                CartGroup::updateOrCreate([
                    'user_id' => $userId,
                    'promo_code_id' => $request->promo_code_id,
                ]);
            }

            DB::commit();
            $berror2 = $this->getTranslations($page_id = 'page12', $label = 'berror2', $lang);
            return $this->sendOk([], $berror2, '302');
            
            
        } catch (\Exception $e) {
            Log::error('add to cart error', [$e]);
            DB::rollback();
            return $this->sendNotOk($e . 'Something went wrong', '500');
        }
        
    }

    public function addToCustompacakge(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;

        $userId = $user->id;
        $user_gender = $user->userprofile->gender;

        try 
        {
            foreach ($request->products as $product) {
                if (!isset($product['product_id'])) {
                    continue; // Skip if product_id is not present
                }
                
                $cake = Cake::where('id', $product['product_id'])->first();
                // if($cake->gender != $user_gender)
                //     return $this->sendNotOk('Package is for ' . $cake->gender . ' only!', '500');
                    
                if(isset($product['cart_id'])) {
                    $cart = CartNew::where('id', $product['cart_id'])->first();
                } else {
                    $cart = CartNew::where('user_id', $userId)->where('cake_id', $product['product_id'])->first();
                }
                
                
                if($cart) {
                    $cartGroup = CartGroup::where('user_id', $userId)->first();
                    if(!$cartGroup){
                        $cartGroup = CartGroup::create([
                            'user_id' => $userId,
                            'promo_code_id' => null,
                            'store_id' => 15,
                        ]);
                    }
                    
                    if (isset($product['repeat']) && $product['repeat'] == "false") {
                        $cart = CartNew::create([
                            'user_id' => $userId,
                            'qty' => isset($product['qty']) ? $product['qty'] : 1,
                            'cart_group_id' => $cartGroup->id
                        ]);
                    } else if (isset($product['repeat']) && $product['repeat'] == "true") {
                        $cart->qty += $product['qty'];
                        $cart->cart_group_id = $cartGroup->id;
                        $cart->save();
                        
                    }
                    
                } else {
                    $cartGroup = CartGroup::where('user_id', $userId)->first();
                   if(!$cartGroup) {
                        // Create new CartGroup if it doesn't exist
                        $cartGroup = CartGroup::create([
                            'user_id' => $userId,
                            'promo_code_id' => null,
                            'store_id' => 15,
                        ]);
                    } else {
                        // Update existing CartGroup if it already exists
                        $cartGroup->update([
                            'store_id' => 15,
                        ]);
                    }

                    $cart = CartNew::create([
                        'user_id' => $userId,
                        'qty' => isset($product['qty']) ? $product['qty'] : 1,
                        'cart_group_id' => $cartGroup->id
                    ]);


                }


                if (isset($product['addons']) && is_array($product['addons'])) {
                    foreach ($product['addons'] as $addon) {
                        CartAddon::updateOrCreate([
                            'cart_id' => $cart->id,
                        ], [
                            'cart_id' => $cart->id,
                            'quantity' => $addon['quantity'],

                        ]);
                        ProductAddon::updateOrCreate([
                            "price"=> $addon['price'],
                            "cake_id" =>$product['product_id']
                        ]);
                    }
                }
    
                if (isset($product['item_list']) && is_array($product['item_list'])) {
                    foreach ($product['item_list'] as $items) {
                        $cartItem = CartItem::updateOrCreate([
                            'cart_id' => $cart->id,
                            'product_item_id' => $items['item_list_id']
                        ], [
                            'cart_id' => $cart->id,
                            'product_item_id' => $items['item_list_id']
                        ]);
    
                        foreach ($items['item_list_attributes'] as $attributes) {
                            CartItemAttribute::updateOrCreate([
                                'cart_item_id' => $cartItem->id,
                                'product_item_attribute_id' => $attributes['item_list_attribute_value_id']
                            ], [
                                'cart_item_id' => $cartItem->id,
                                'product_item_attribute_id' => $attributes['item_list_attribute_value_id'],
                                'quantity' => $attributes['quantity'],
                            ]);
                        }
                    }
                }
                
                if (isset($request->buddies)) {
                    foreach($request->buddies as $buddy) {
                        Log::info('addToCustomerCart buddy', [$buddy]);
                        CartBuddie::create([
                            'cart_id' => $cart->id,
                            'name' => $buddy['name'],
                            'country_code_id' => $buddy['country_code_id'],
                            'mobile' => $buddy['mobile'],
                        ]);
                    }
                    
                }
                
                if ($request->filled('parq')) {
                    $parq = $request->parq;
                    
                        CartParq::updateOrCreate([
                            'cart_id' => $cart->id
                        ], [
                            'cart_id' => $cart->id,
                            'q1' => $parq[0]['q1'],
                            'q1_text' => $parq[0]['q1_text']? $parq[0]['q1_text'] : 'NA',
                            'q2' => $parq[1]['q2'],
                            'q2_text' => $parq[1]['q2_text']? $parq[1]['q2_text'] : 'NA',
                        ]);
                    
                }
            }

            DB::commit();
            $berror2 = $this->getTranslations($page_id = 'page12', $label = 'berror2', $lang);
            return $this->sendOk([], $berror2, '302');
            
            
        } catch (\Exception $e) {
            Log::error('add to cart error', [$e]);
            DB::rollback();
            return $this->sendNotOk($e . 'Something went wrong', '500');
        }
    }

    public function cartSummary1(Request $request) 
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_language = $user->userprofile->language;
        
        if($user->status != "active") {
            return $this->sendNotOk('Please logout and login again', '500');
        }
        $user_id = $user->id;
        $cartGroup = CartGroup::where('user_id', $user_id)->first();
        if(!$cartGroup) {
            return $this->sendNotOk('Nothing in Cart', '500');
        }
        $store_id = $cartGroup->store_id;
        $type = $request->type;
        
        $branch = Branch::with(['city', 'city.country'])->find($store_id);
        
        $cart = CartNew::with(['cake', 'cartAddons' => function($query){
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
                    $q->select('id', 'title');
                }
            ]);
        }, 'itemsList'])
            ->where('cart.user_id', $user_id)
            ->get();

        if ($cart->isEmpty()) {
            return $this->sendNotOk("Nothing in cart", 403);
        }

        $cartTotal = 0;
        $discount = 0;
        $total = 0;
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

        $cart = array();
        $cart[] = array(
            "label" => $user_language == 'ar' ? "المجموع الجزئي" : "Sub Total",
            "value" => $cartTotal,
            "type" => "add"
        );
        
        $total = $cartTotal;
        $deliveryModule = false;
        
        if($deliveryModule && $request->address_id && in_array($type, ['delivery', 'global-delivery'])) {
            $user_address = User_address::find($request->address_id);
            $delivery_km_min = Settings::where('attribute_name','delivery_km_min')->first();
            $delivery_km_buffer = Settings::where('attribute_name','delivery_km_buffer')->first();
            if($user_address) {
                $base_charge = $branch->city->country->delivery_base_charge;
                $distance = round($this->distance($user_address->latitude, $user_address->longitude, $branch->latitude, $branch->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;
                $additional_charge = $distance > $delivery_km_min->attribute_value ? $branch->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;
                
                $cart[] = array(
                    "label" => "Delivery Charge ( ~" . ($distance > 0 ? $distance : $delivery_km_buffer->attribute_value) . " Km)",
                    "value" => $delivery_charge,
                    "type" => "add"
                );
                
                $total = $cartTotal + $delivery_charge;
            }
            
        }
        
        if($branch->city->country->packing_charge_global >0 && in_array($type, ['global-takeaway', 'global-delivery'])) {
            $cart[] = array(
                "label" => "Packing Charge",
                "value" => $branch->city->country->packing_charge_global,
                "type" => "add"
            );
            
            $total = $total + $branch->city->country->packing_charge_global;
        }
        
        // $cart[] = array(
        //     "label" => "Value Plus Card",
        //     "value" => 0,
        //     "type" => "deduct"
        // );
        
        $cartGroup = CartGroup::where('user_id', $user->id)->whereNotNull('promo_code_id')->first();
        $matchedCount = 0;
        if($cartGroup){
                $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $cartGroup->promo_code_id)
                    ->pluck('cake_id')
                    ->toArray();
                if ($promoProductIds) {
                    $cartProductIds = CartNew::where('user_id', $user->id)
                        ->pluck('cake_id')
                        ->toArray();
                    $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);
                    $matchedCount = count($matchedProductIds);
            }
        }
        $couponLabel = "";
        $totalDiscount = 0;

        if ($cartGroup && $matchedCount > 0) {
            foreach ($matchedProductIds as $cakeId) {
                $discountValue = $this->getPromocodeDiscount($cartGroup->promo_code_id, $cartTotal, $cakeId);
                Log::info('Coupon Applied', [$discountValue, $cakeId]);

                if (!empty($discountValue) && isset($discountValue['discount_value']) && $discountValue['discount_value'] > 0) {
                    if ($user_language == 'ar') {
                        $couponLabel = "الكوبون (" . $discountValue['code'] . ")";
                    } else {
                        $couponLabel = "Coupon (" . $discountValue['code'] . ")";
                    }

                    $discount = $discountValue['discount_value'];
                    $totalDiscount += $discount;
                }
            }
            if ($totalDiscount > 0) {
                $cart[] = array(
                    "module" => "coupon",
                    "label" => $couponLabel,
                    "value" => $totalDiscount,
                    "type" => "deduct"
                );
            }
        }

        $total -= $totalDiscount;
        
        $uaePromotionModule = Settings::where('attribute_name','uae_promotion')->first();
        
        if($request->source != 'mobile-web' && $request->source != 'desktop-web') {
            $source = 'mobileApp';
        } else {
            $source = 'web';
        }
        
        if(in_array($type, ['global-takeaway', 'global-delivery']) && $uaePromotionModule->attribute_value == 'yes' && $source == 'mobileApp') {
            $promotion = $total * .15;
            $cart[] = array(
                "module" => "coupon",
                "label" => "Coupon (15% OFF)",
                "value" => number_format((float)$promotion, 2, '.', ''),
                "type" => "deduct"
            );
            
            $total = $total - $promotion;
        }
        
        if($branch->city->country->tax_included == 'no') {
            $tax = ($total * $branch->city->country->tax_percentage) / 100;
            $tax = number_format($tax, 2);
            $total = $total + $tax;
        } else {
            $tax = ($total * $branch->city->country->tax_percentage) / (100 + $branch->city->country->tax_percentage) ;
            $cart[0]['value'] = round($total - $tax, 2);
        }
        
        
        $cart[] = array(
            "label" => $user_language == 'ar' ? "الضريبة" : "VAT",
            "value" => $tax ? round($tax,2) : 0,
            "type" => "add"
        );
        
        
        
        $cart[] = array(
            "label" => $user_language == 'ar' ? "الاجمالي المستحق" : "Total",
            "value" => number_format($total, 2),
            "type" => ""
        );
        
        
        
        return $this->sendOk($cart, 'Added  to cart Successfully', '302');
    }

    public function cartSummary(Request $request) 
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_language = $user->userprofile->language;
        
        if($user->status != "active") {
            return $this->sendNotOk('Please logout and login again', '500');
        }
        $user_id = $user->id;
        $cartGroup = CartGroup::where('user_id', $user_id)->first();
        if(!$cartGroup) {
            return $this->sendNotOk('Nothing in Cart', '500');
        }
        $store_id = $cartGroup->store_id;
        $type = $request->type;
        
        $branch = Branch::with(['city', 'city.country'])->find($store_id);
        
        $cart = CartNew::with(['cake', 'cartAddons' => function($query){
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
                    $q->select('id', 'title');
                }
            ]);
        }, 'itemsList'])
            ->where('cart.user_id', $user_id)
            ->get();

        if ($cart->isEmpty()) {
            return $this->sendNotOk("Nothing in cart", 403);
        }

        $cartTotal = 0;
        $discount = 0;
        $total = 0;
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

        $cart = array();
        $cart[] = array(
            "label" => $user_language == 'ar' ? "المجموع الجزئي" : "Sub Total",
            "value" => $cartTotal,
            "type" => "add"
        );
        
        $total = $cartTotal;
        $deliveryModule = false;
        
        if($deliveryModule && $request->address_id && in_array($type, ['delivery', 'global-delivery'])) {
            $user_address = User_address::find($request->address_id);
            $delivery_km_min = Settings::where('attribute_name','delivery_km_min')->first();
            $delivery_km_buffer = Settings::where('attribute_name','delivery_km_buffer')->first();
            if($user_address) {
                $base_charge = $branch->city->country->delivery_base_charge;
                $distance = round($this->distance($user_address->latitude, $user_address->longitude, $branch->latitude, $branch->longitude, "K"));
                $distance = $distance + $delivery_km_buffer->attribute_value;
                $additional_charge = $distance > $delivery_km_min->attribute_value ? $branch->city->country->delivery_km_charge : 0;
                $delivery_charge = $base_charge + $additional_charge;
                
                $cart[] = array(
                    "label" => "Delivery Charge ( ~" . ($distance > 0 ? $distance : $delivery_km_buffer->attribute_value) . " Km)",
                    "value" => $delivery_charge,
                    "type" => "add"
                );
                
                $total = $cartTotal + $delivery_charge;
            }
            
        }
        
        if($branch->city->country->packing_charge_global >0 && in_array($type, ['global-takeaway', 'global-delivery'])) {
            $cart[] = array(
                "label" => "Packing Charge",
                "value" => $branch->city->country->packing_charge_global,
                "type" => "add"
            );
            
            $total = $total + $branch->city->country->packing_charge_global;
        }
        
        // $cart[] = array(
        //     "label" => "Value Plus Card",
        //     "value" => 0,
        //     "type" => "deduct"
        // );
        
        $cartGroup = CartGroup::where('user_id', $user->id)->whereNotNull('promo_code_id')->first();
        $totalDiscount = 0;
        $couponLabel = "";
        
        if ($cartGroup) {
            $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $cartGroup->promo_code_id)
                ->pluck('cake_id')
                ->toArray();
    
            $cartProductIds = CartNew::where('user_id', $user->id)
                ->pluck('cake_id')
                ->toArray();

            $allMatched = empty(array_diff($cartProductIds, $promoProductIds));
        
            if ($allMatched) {
                foreach ($cartProductIds as $cakeId) {
                    $discountValue = $this->getPromocodeDiscount($cartGroup->promo_code_id, $cartTotal, $cakeId);
                    Log::info('Coupon Applied', [$discountValue, $cakeId]);
        
                    if (!empty($discountValue) && isset($discountValue['discount_value']) && $discountValue['discount_value'] > 0) {
                        if ($user_language == 'ar') {
                            $couponLabel = "الكوبون (" . $discountValue['code'] . ")";
                        } else {
                            $couponLabel = "Coupon (" . $discountValue['code'] . ")";
                        }
        
                        $discount = $discountValue['discount_value'];
                        $totalDiscount += $discount;
                    }
                }
            } else {
                $totalDiscount = 0;
            }
        }
    
        if ($totalDiscount > 0) {
            $cart[] = array(
                "module" => "coupon",
                "label" => $couponLabel,
                "value" => $totalDiscount,
                "type" => "deduct"
            );
        }
        
        $total -= $totalDiscount;
        
        $uaePromotionModule = Settings::where('attribute_name','uae_promotion')->first();
        
        if($request->source != 'mobile-web' && $request->source != 'desktop-web') {
            $source = 'mobileApp';
        } else {
            $source = 'web';
        }
        
        if(in_array($type, ['global-takeaway', 'global-delivery']) && $uaePromotionModule->attribute_value == 'yes' && $source == 'mobileApp') {
            $promotion = $total * .15;
            $cart[] = array(
                "module" => "coupon",
                "label" => "Coupon (15% OFF)",
                "value" => number_format((float)$promotion, 2, '.', ''),
                "type" => "deduct"
            );
            
            $total = $total - $promotion;
        }
        
        if($branch->city->country->tax_included == 'no') {
            $tax = ($total * $branch->city->country->tax_percentage) / 100;
            $tax = number_format($tax, 2);
            $total = $total + $tax;
        } else {
            $tax = ($total * $branch->city->country->tax_percentage) / (100 + $branch->city->country->tax_percentage) ;
            $cart[0]['value'] = round($total - $tax, 2);
        }
        
        
        $cart[] = array(
            "label" => $user_language == 'ar' ? "الضريبة" : "VAT",
            "value" => $tax ? round($tax,2) : 0,
            "type" => "add"
        );
        
        
        
        $cart[] = array(
            "label" => $user_language == 'ar' ? "الاجمالي المستحق" : "Total",
            "value" => number_format($total, 2),
            "type" => ""
        );
        
        
        
        return $this->sendOk($cart, 'Added  to cart Successfully', '302');
    }


    //Add item to cart a single products and its addon
    public function addToCartOld(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'product_id' => 'required|numeric',
            'addons' => 'required|array|min:1',
            'addons.*.addon_id' => 'required',
            'addons.*.quantity' => 'required',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $quantity = 0;

        if (isset($request->addons)) {
            foreach ($request->addons as $addon) {
                $add = CartGroup::where('product_addon_id', $addon['addon_id'])
                    ->where('cake_id', $request->product_id)
                    ->where('user_id', $user->id)
                    ->first();

                if ($addon['quantity'] > 0) {
                    if ($add != null) {
                        $quantity = $add->quantity;
                        $quantity = $quantity + $addon['quantity'];
                        $cart = CartGroup::where('product_addon_id', $addon['addon_id'])
                            ->where('cake_id', $request->product_id)
                            ->where('user_id', $user->id)
                            ->Update(['quantity' => $quantity]);
                    } else {
                        $cart = CartGroup::Create([
                            'cake_id' => $request->product_id,
                            'product_addon_id' => $addon['addon_id'],
                            'quantity' => $addon['quantity'],
                            'user_id' => $user->id
                        ]);
                    }
                }
            }
        }
        if ($cart) {
            return $this->sendOk($cart, ' Added  to cart Successfully', '304');
        }
    }

    //Add item to cart all products and its addons
    public function addToCartAllProducts(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'products' => 'required',
            'products.*.product_id' => 'required|numeric',
            'products.*.addons' => 'required|array|min:1',
            'products.*.addons.*.addon_id' => 'required',
            'products.*.addons.*.quantity' => 'required',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();

        if (isset($request->products)) {
            foreach ($request->products as $product) {
                foreach ($product['addons'] as $addon) {
                    $add = CartGroup::where('product_addon_id', $addon['addon_id'])
                        ->where('cake_id', $product['product_id'])
                        ->where('user_id', $user->id)
                        ->first();

                    if ($add != null) {
                        $quantity = $addon['quantity'];
                        $cart = CartGroup::where('product_addon_id', $addon['addon_id'])
                            ->where('cake_id', $product['product_id'])
                            ->where('user_id', $user->id)
                            ->Update(['quantity' => $quantity]);
                    } else {

                        $cart = CartGroup::Create([
                            'cake_id' => $product['product_id'],
                            'product_addon_id' => $addon['addon_id'],
                            'quantity' => $addon['quantity'],
                            'user_id' => $user->id
                        ]);
                    }
                }
            }
        }



        $cart_Products = CartGroup::join('cakes', 'cakes.id', 'carts.cake_id')
            ->select('cakes.*', 'carts.cake_id')
            ->with(['addons' => function ($query) use ($user) {
                $query->join('carts', 'carts.product_addon_id', 'product_addons.id')
                    ->select(
                        'product_addons.id',
                        'product_addons.cake_id',
                        'product_addons.price',
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'carts.product_addon_id',
                        'carts.quantity',
                        'carts.id as cart_id',
                        'carts.user_id'
                    )
                    ->where('carts.deleted_at', null)
                    ->where('carts.user_id', $user->id)
                    ->where('product_addons.deleted_at', null)
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details' => function ($q) {
                            $q->select('id', 'title');
                        }
                    ]);
            }])
            ->with(['favorites' => function ($qu) use ($user) {
                $qu->select('id', 'user_id', 'cake_id')->where('user_id', $user->id);
            }])
            ->groupBy('cakes.id')
            ->where('carts.user_id', $user->id)
            ->get();

        if (!$cart_Products->isEmpty()) {
            return $this->sendOk($cart_Products, 'Added  to cart Successfully', '302');
        } else {
            return  $this->sendNotOk('No product found', '202');
        }
    }

    //Add item to cart a single addon
    public function addToCartSingleAddon(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'addon_id' => 'required|numeric',
            'quantity' => 'required|numeric|min:1',
            'product_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();

        $add = CartGroup::where('product_addon_id', $request->addon_id)
            ->where('cake_id', $request->product_id)
            ->where('user_id', $user->id)
            ->first();

        if ($add != null) {
            $quantity = $request->quantity;
            $cart = CartGroup::where('product_addon_id', $request->addon_id)
                ->where('cake_id', $request->product_id)
                ->where('user_id', $user->id)
                ->Update(['quantity' => $quantity]);
        } else {
            $cart = CartGroup::Create([
                'cake_id' => $request->product_id,
                'product_addon_id' => $request->addon_id,
                'quantity' => $request->quantity,
                'user_id' => $user->id
            ]);
        }

        if ($cart) {
            return $this->sendOk($cart, 'Added  to cart Successfully', '304');
        }
    }


    // Shows all added product in cart.
    public function showsCartProducts()
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_id = $user->id; //return $user_id;
        $cart = CartGroup::join('cakes', 'cakes.id', 'carts.cake_id')
            ->select('cakes.*', 'carts.cake_id')
            ->with(['addons' => function ($query) use ($user_id) {
                $query->join('carts', 'carts.product_addon_id', 'product_addons.id')
                    ->select(
                        'product_addons.id',
                        'product_addons.cake_id',
                        'product_addons.price',
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'carts.product_addon_id',
                        'carts.quantity',
                        'carts.id as cart_id',
                        'carts.user_id'
                    )
                    ->where('carts.deleted_at', null)
                    ->where('carts.user_id', $user_id)
                    ->where('product_addons.deleted_at', null)
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details' => function ($q) {
                            $q->select('id', 'title');
                        }
                    ]);
            }])
            ->with(['favorites' => function ($qu) use ($user_id) {
                $qu->select('id', 'user_id', 'cake_id')->where('user_id', $user_id);
            }])
            ->groupBy('cakes.id')
            ->where('carts.user_id', $user_id)
            ->where('carts.quantity', '>', 0)
            ->get();

        if (!$cart->isEmpty()) {
            return $this->sendOk($cart, 'Cart Products', '302');
        } else {
            return  $this->sendOk([],'No product found', '202');
        }
    }

    /**
     * showCustomerCartProducts
     * Shyam M S 15-11-2022
     */
    public function showCustomerCartProducts(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_id = $user->id; //return $user_id;
        $store_id = $request->store_id;
        
        if(!$store_id) {
            return  $this->sendOk([], 'No product found', '202');
        }
        
        $cart_group =  CartGroup::where('store_id', $store_id)->first();
        
        if(!$cart_group) {
            return  $this->sendOk([], 'No product found', '202');
        }
        
        $cart = CartNew::with([
            'cake', 
            'cartAddons' => function($query) use($user_id){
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
                        $q->select('id', 'title');
                    }
                ]);
            }, 
            'itemsList',
            'cartGroup' => function ($q) use($store_id) {
                $q->where('store_id', $store_id);
            }
        ])
        ->where('cart.user_id', $user_id)
        ->get();
        //return $this->sendOk($cart, 'Cart Products', '302');

        if ($cart->isNotEmpty()) {
            $cartTotal = 0;
            foreach($cart as $cartItem){
                $cartIndividualTotal = 0;
                $cartIndividualTotal += $cartItem->cake->price;
                foreach($cartItem->cartAddons as $cartAddon){
                    $totalCartAddonPrice = $cartAddon->quantity * $cartAddon->price;
                    $cartIndividualTotal += $totalCartAddonPrice;
                }
                
                //dd($cartItem->itemsList);return;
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

            $cartData = [
                'total' => $cartTotal,
                'cart_items' => $cart,
                'count' => $cart->count()
            ];

            return $this->sendOk($cartData, 'Cart Products', '302');
        } else {
            return  $this->sendOk([], 'No product found', '202');
        }
    }

    public function updateAddonQty(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'addon_id' => 'required|numeric',
            'quantity' => 'required|numeric|min:1',
            'product_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $product = CartGroup::where('product_addon_id', $request->addon_id)->where('user_id', $user->id)->where('deleted_at', null)->first();
        if ($product != null) {
            $quantity = $request->quantity;
            CartGroup::where('product_addon_id', $request->addon_id)
                ->where('cake_id', $request->product_id)
                ->where('user_id', $user->id)
                ->Update(['quantity' => $quantity]);

            return $this->sendOk($product, 'Item qty updated', '302');
        } else {
            return  $this->sendNotOk('No addon in cart', '202');
        }
    }

    // Remove item from cart
    public function removeCartProduct($id)
    {
        $user = JWTAuth::parseToken()->toUser();
        $product = CartGroup::where('cake_id', $id)->where('user_id', $user->id)->where('deleted_at', null)->first();
        if ($product != null) {
            CartGroup::where('cake_id', $id)->where('user_id', $user->id)->delete();
            return $this->sendOk($product, 'Item removed from cart', '302');
        } else {
            return  $this->sendNotOk('No product in cart', '202');
        }
    }

    public function removeCartAddon($id)
    {
        $user = JWTAuth::parseToken()->toUser();
        $product = CartGroup::where('product_addon_id', $id)->where('user_id', $user->id)->where('deleted_at', null)->first();
        if ($product != null) {
            CartGroup::where('product_addon_id', $id)->where('user_id', $user->id)->delete();
            return $this->sendOk($product, 'Item Addon removed from cart', '302');
        } else {
            return  $this->sendNotOk('No addon in cart', '202');
        }
    }

    public function removeAllCartProducts()
    {
        try{
            $user = JWTAuth::parseToken()->toUser();
            // $product = Cart::where('cake_id', $id)->where('user_id', $user->id)->where('deleted_at', null)->first();
            
            $cart = CartNew::with('cartAddons', 'cartItems')->where('cart.user_id', $user->id)->get();
    
            if ($cart->isNotEmpty()) {
                foreach($cart as $cartItem){
                    $cartAddonsIds = $cartItem->cartAddons->pluck('id');
                    CartAddon::whereIn('id', $cartAddonsIds)->delete();
                    $cartItemIds = [];
                    $cartItemAttributeIds = [];
                    if($cartItem->cartItems){
                        $cartItemIds = $cartItem->cartItems->pluck('id');
                        foreach($cartItem->cartItems as $item){
                            $cartItemAttributeIds = array_merge($cartItemAttributeIds, $item->cartItemAttributesOnly->pluck('id')->toArray());
                        }
                    }
                    CartItemAttribute::whereIn('id', $cartItemAttributeIds)->delete();
                    CartItem::whereIn('id', $cartItemIds)->delete();
                    CartAddon::whereIn('id', $cartAddonsIds)->delete();
                    $cartItem->delete();
                }
                
                $cartGroup = CartGroup::where('user_id', $user->id)->delete();
    
                return $this->sendOk([], 'Item removed from cart', '302');
            } else {
                return $this->sendOk([], 'Item removed from cart', '302');
            }
        }
        catch(\Exception $e){
            
        }
    }
    
    public function cartCount(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_id = $user->id;
        $store_id = $request->store_id;
        
        if($store_id) {
            $cartItems = CartNew::with('cartGroup')
                ->where('cart.user_id', $user_id)
                ->get();

            $count = 0;

            if($cartItems) {
                foreach($cartItems as $cartItem) {
                    if($cartItem->cartGroup->store_id == $store_id) {
                        $count++;
                    } else {
                        $cartGroup = CartGroup::where('id', $cartItem->cartGroup->id)->firstOrFail();
                        if($cartGroup)
                            $cartGroup->delete();
                    }
                }
            }
            
            $cart['count'] =$count;
        } else {
            $cart['count'] = CartNew::where('user_id', $user->id)->count();
        }
        
        
        return $this->sendOk($cart, 'cart count fetched', '302');
    }

    public function removeProduct($id)
    {
        $user = JWTAuth::parseToken()->toUser();

        $cart = CartNew::with('cartAddons', 'cartItems')->where('cart.user_id', $user->id)->where('cart.id', $id)->get();
    
            if ($cart->isNotEmpty()) {
                foreach($cart as $cartItem){
                    $cartAddonsIds = $cartItem->cartAddons->pluck('id');
                    CartAddon::whereIn('id', $cartAddonsIds)->delete();
                    $cartItemIds = [];
                    $cartItemAttributeIds = [];
                    if($cartItem->cartItems){
                        $cartItemIds = $cartItem->cartItems->pluck('id');
                        foreach($cartItem->cartItems as $item){
                            $cartItemAttributeIds = array_merge($cartItemAttributeIds, $item->cartItemAttributesOnly->pluck('id')->toArray());
                        }
                    }
                    CartItemAttribute::whereIn('id', $cartItemAttributeIds)->delete();
                    CartItem::whereIn('id', $cartItemIds)->delete();
                    CartAddon::whereIn('id', $cartAddonsIds)->delete();
                    CartNew::where('id', $cartItem->id)->delete();
                    if ($cartItem->cartGroup) {
                        $cartGroup = CartGroup::where('user_id', $user->id)
                            ->where('id',$cartItem->cart_group_id)
                            ->where('cake_id',$cartItem->cake_id)->first();
                        if($cartGroup){
                            $cartGroup->promo_code_id = null;
                            $cartGroup->save();
                        }
                    }

                    $cartItem->delete();
                }
    
                return $this->sendOk([], 'Item removed from cart', '302');
            } else {
                return  $this->sendNotOk('No product in cart', '202');
            }
    }
    
    public function addNotes(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'cart_id' => 'required|numeric',
            'notes' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();

        $cart = CartNew::where('user_id', $user->id)->where('id', $request->cart_id)->first();
    
            if ($cart) {
                $cart->notes = $request->notes;
                $cart->save();
    
                return $this->sendOk($cart, 'notes added', '302');
            } else {
                return  $this->sendNotOk('invalid cart id', '202');
            }
    }
    
    public function getPromocodeDiscount($code, $total, $cart_product_ids = null) {
        //Log::info('cart products ids', $cart_product_ids);
        $promocode = PromoCode::where('id',$code )
            ->where('status', 'active')
            ->first();
        
        if($promocode){
            $valid_from = $promocode->valid_from;
            $valid_to = $promocode->valid_to;
            $dt = Carbon::now();
            $today =  $dt->toDateString();
            $valid_from_result = $valid_from<=$today; 
            $valid_to_result = $today<=$valid_to; 
            
            $discount_value = 0;
            
            if($promocode->product_id && !in_array($promocode->product_id, $cart_product_ids)) {
                $data['discount_value'] = 0;
            } else {
                if($valid_from_result && $valid_to_result){
                    if ($promocode->type == "flat") {
                        $data['discount_value'] = $promocode->value;
                    }
                    if ($promocode->type == "percentage") {
                        $intermediate = $total * $promocode->value;
                        $data['discount_value'] = round($intermediate / 100, 2);
            
                    }
                } else {
                    $data['discount_value'] = 0;
                }
                
                if($data['discount_value'] >= $total) {
                    $data['discount_value'] = $total;
              
                }
                
                if(isset($promocode->maximum_discount_amount) && ($data['discount_value'] >= $promocode->maximum_discount_amount)) {
                    $data['discount_value'] = $promocode->maximum_discount_amount;
            
                    
                }

            }
            
            
            $data['code'] = $promocode->code;
            
            return $data;
        }
    }
    
    public function distance($lat1, $lon1, $lat2, $lon2, $unit) {

      $theta = $lon1 - $lon2;
      $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
      $dist = acos($dist);
      $dist = rad2deg($dist);
      $miles = $dist * 60 * 1.1515;
      $unit = strtoupper($unit);
    
      if ($unit == "K") {
          return ($miles * 1.609344);
      } else if ($unit == "N") {
          return ($miles * 0.8684);
      } else {
          return $miles;
      }
    }
}