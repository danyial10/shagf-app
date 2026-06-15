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
use App\Child;
use App\User;
use App\CommonItem;
use App\ProductItem;
use App\CommonAddon;
use App\ProductStore;
use App\CakeSessionGoal;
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
            if($serviceProvider->status == "inactive") {
                $trainerinactive = $this->getTranslations($page_id = 'page12', $label = 'trainerinactive', $lang);
                return $this->sendNotOk($trainerinactive,1004);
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


                   
                    // $cart = CartNew::create([
                    //     'user_id' => $userId,
                    //     'cake_id' => $product['product_id'],
                    //     'qty' => isset($product['qty']) ? $product['qty'] : 1,
                    //     'cart_group_id' => $cartGroup->id,
                    //     'app_type' => $cake->app_type,
                    // ]);

                    // // Get existing cart for this user
                    
                    // $existingCart = CartNew::where('user_id', $userId)->first();

                    // $newcart = $product;
                    

                    // $newcake = Cake::withTrashed()->where('id', $newcart['product_id'])->first();

                   
                    // // If cart exists & app_type is different → delete
                    // if ($existingCart->app_type !== $newcake->app_type) {
                    //     CartNew::where('user_id', $userId)->delete();

                    //     // Insert cart item
                    //     $cart = CartNew::create([
                    //         'user_id'       => $userId,
                    //         'cake_id'       => $product['product_id'],
                    //         'qty'           => $product['qty'] ?? 1,
                    //         'cart_group_id' => $cartGroup->id,
                    //         'app_type'      => $newcake->app_type,
                    //     ]);
                        
                    // }
                    // else
                    // {

                    //      $cart = CartNew::create([
                    //         'user_id'       => $userId,
                    //         'cake_id'       => $product['product_id'],
                    //         'qty'           => $product['qty'] ?? 1,
                    //         'cart_group_id' => $cartGroup->id,
                    //         'app_type'      => $cake->app_type,
                    //     ]);
                    // }

                    // 1️⃣ Get cake safely
                    $newcake = Cake::withTrashed()->find($product['product_id']);

                    if (!$newcake) {
                        return response()->json([
                            'status' => false,
                            'message' => 'Product not found'
                        ], 404);
                    }

                    // 2️⃣ Get existing cart BEFORE creating anything
                    $existingCart = CartNew::where('user_id', $userId)->first();

                    // 3️⃣ If cart exists & app_type is different → delete old cart
                    if ($existingCart && $existingCart->app_type !== $newcake->app_type) {
                        CartNew::where('user_id', $userId)->delete();
                    }

                    // 4️⃣ Create (or update) cart — SINGLE PLACE
                    $cart = CartNew::create([
                        'user_id'       => $userId,
                        'cake_id'       => $product['product_id'],
                        'qty'           => $product['qty'] ?? 1,
                        'cart_group_id' => $cartGroup->id,
                        'app_type'      => $newcake->app_type,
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

                    $parq = collect($request->parq);

                    $data = [
                        'cart_id' => $cart->id,
                    ];

                    for ($i = 1; $i <= 6; $i++) {
                        $item = $parq->first(fn ($q) => isset($q["q{$i}"]));

                        $data["q{$i}"] = $item["q{$i}"] ?? null;
                        $data["q{$i}_text"] = $item["q{$i}_text"] ?? 'NA';
                    }

                    CartParq::updateOrCreate(
                        ['cart_id' => $cart->id],
                        $data
                    );
                }

                // if ($request->filled('children') && is_array($request->children)) {

                //     $children = collect($request->children);

                //     foreach ($children as $index => $child) {

                //         if (!isset($child['name'], $child['age'], $child['gender'])) {
                //             continue;
                //         }

                //         Child::updateOrCreate(
                //             [
                //                 'cart_id' => $cart->id,
                //                 'user_id' => auth()->id(),
                //                 'name'    => $child['name'],
                //             ],
                //             [
                //                 'age' => $child['age'],
                //                 'gender' => $child['gender'],
                //             ]
                //         );
                //     }
                // }


               // if (
               //      $request->filled('question_type') &&
               //      $request->question_type === 'parent' &&
               //      $request->filled('children') &&
               //      is_array($request->children)
               //  ) {

               //      $questionType = $request->question_type;
               //      $selectedChildName = $request->selected_child['name'] ?? null; // get selected child name

               //      foreach ($request->children as $child) {

               //          if (empty($child['name']) || empty($child['age'])) {
               //              continue;
               //          }

               //          Child::updateOrCreate(
               //              [
               //                  'cart_id' => $cart->id,
               //                  'user_id' => auth()->id(),
               //                  'name'    => $child['name'],
               //              ],
               //              [
               //                  'age'            => $child['age'],
               //                  'gender'         => $child['gender'] ?? null,
               //                  'grade'          => $child['grade'] ?? null,
               //                  'school'          => $child['school'] ?? null,
               //                  'question_type'  => $questionType,
               //                  'selected_child' => $child['name'] === $selectedChildName ? $child['name'] : null,
               //              ]
               //          );
               //      }
               //  }


                 if ($request->filled('question_type')) {
                    

                    $questionType = $request->question_type;

                    // ✅ Parent case (multiple children)
                    if (
                        $questionType === 'parent' &&
                        $request->filled('children') &&
                        is_array($request->children)
                    ) {


                        $selectedChildName = $request->selected_child['name'] ?? null;

                        foreach ($request->children as $child) {

                            if (empty($child['name']) || empty($child['age'])) {
                                continue;
                            }

                            Child::updateOrCreate(
                                [
                                    'cart_id' => $cart->id,
                                    'user_id' => auth()->id(),
                                    'name'    => $child['name'],
                                ],
                                [
                                    'age'            => $child['age'],
                                    'gender'         => $child['gender'] ?? null,
                                    'grade'          => $child['grade'] ?? null,
                                    'school'         => $child['school'] ?? null,
                                    'question_type'  => $questionType,
                                    'selected_child' => $child['name'] === $selectedChildName ? $child['name'] : null,
                                ]
                            );
                        }
                    }

                    // ✅ Student case (single child)
                    elseif ($questionType === 'student') {
                        
                       

                        $selectedChildName = $request->selected_child['name'] ?? null;

                        foreach ($request->children as $child) {

                            if (empty($child['name']) || empty($child['age'])) {
                                continue;
                            }

                            Child::updateOrCreate(
                                [
                                    'cart_id' => $cart->id,
                                    'user_id' => auth()->id(),
                                    'name'    => $child['name'],
                                ],
                                [
                                    'age'            => $child['age'],
                                    'gender'         => $child['gender'] ?? null,
                                    'grade'          => $child['grade'] ?? null,
                                    'school'         => $child['school'] ?? null,
                                    'question_type'  => $questionType,
                                    'selected_child' => $child['name'] === $selectedChildName ? $child['name'] : null,
                                ]
                            );
                        }
                    }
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
        $validator = Validator::make($request->all(), [
            'goal' => 'required|array|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Goal is required. Please select at least one goal.',
                'errors' => $validator->errors()
            ], 422);
        }
        $user = JWTAuth::parseToken()->toUser();
        $request->price = 0;
        $request->brand_id = 1;
        $lang = $user->userprofile->language;
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $userId = $user->id;
        $user_gender = $user->userprofile->gender;
        $package = new Cake;
        $package->title = $request->title;
        $package->title_ar = $request->title_ar;
        $package->slug = $request->slug;
        $package->user_id = $user->id;
        // if ($request->has('image'))  {
        //     $file = $request->file('image');
        //     $fileName = time() . '.' . $file->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/images/cakes/", $fileName);
        //     $package->image = "images/cakes/$fileName";
        // }
        $package->image = "images/cakes/" . $request->image;
        $package->description = $request->description;
        $package->description_ar = $request->description_ar;
        $package->status = $request->status;
        $package->code = $request->code;
        $package->type = $request->type;
        $package->available_from = $request->available_from;
        $package->available_to = $request->available_to;
        $package->from_time = $request->opening_time;
        $package->to_time = $request->closing_time;
        $package->from_time_section = $request->opening_time_section;
        $package->to_time_section = $request->closing_time_section;
        $package->is_popular = "yes";
        $package->price = $request->price;
        $package->cake_category_id = 0;
        $package->brand_id = $request->brand_id;
        $package->country_code_id = $country_code_id;
        $package->global_menu = "no";
        $package->sessions = $request->sessions;
        $package->validity_days = $request->validity_days;
        $package->buddies = $request->buddies1;
        $package->weight = $request->weight ? $request->weight : 0;
        $package->gender = $request->gender ? $request->gender : 'male';
        $package->package_type = "custom";
        
        $packageSaved = $package->save();
        if ($packageSaved) {

            $available_days = [1,2,3,4,5,6,7];

            $package->available()->attach($available_days);

            if (isset($request->category_id)) {
                $categories = $request->category_id;
                $package->categories()->attach($categories);
               
            }
        }
        if ($packageSaved) {
            if ($request->type == "Single") {
                $commonItem = new CommonItem;
                $commonItem->title = $request->title;
                if ($package->image) {
                    $commonItem->image = $package->image;
                    $commonItem->country_code_id = $country_code_id;
                }
                if ($commonItem->save()) {
                    $productItem = new ProductItem;
                    $productItem->item_id = $commonItem->id;
                    $productItem->qty = 1;
                    $savedProductItem = $package->item_list()->save($productItem);
                }
            } else {
                if ($request->product_items) {
                    foreach ($request->product_items as $product_item) {
                        $productItem = new ProductItem;
                        $productItem->item_id = $product_item['item']['id'];
                        //return $productItem->item_id;
                        $productItem->qty = $product_item['qty'];
                        $savedProductItem = $package->item_list()->save($productItem);
                        if ($savedProductItem) {

                            if (isset($product_item['attribute'])) {

                                foreach ($product_item['attribute'] as $attribute) {
                                    $productAttribute = new ProductItemAttribute;
                                    $productAttribute->common_attribute_id = $attribute['id'];

                                    $savedProductAttribute = $savedProductItem->item_attributes()->save($productAttribute);
                                    foreach ($attribute['attribute_values'] as $attribute_value) {
                                        $attributeValue = new ProductItemAttributeValue;
                                        $attributeValue->common_value_id = $attribute_value['value']['id'];

                                        $attributeValue->price = $attribute_value['price'];
                                        $savedAttributeValue = $savedProductAttribute->attribute_values()->save($attributeValue);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            if ($request->product_addons) {
                foreach ($request->product_addons as $addon) {
                    if (isset($addon['id'])) {
                        $productAddon = new ProductAddon;
                        $productAddon->common_addon_id = $addon['id'];
                        $productAddon->price = $addon['price'];
                        
                        $addonSaved = $package->addons()->save($productAddon);
                    } else {
                        $commonAddon = new CommonAddon;
                        $commonAddon->title = "1 No";
                        $commonAddon->status = 'active';
                        $commonAddon->country_code_id = 3;
                        if ($commonAddon->save()) {
                            $productAddon = new ProductAddon;
                            $productAddon->common_addon_id = $commonAddon->id;
                            $productAddon->price = $addon['price'];
                            $addonSaved = $package->addons()->save($productAddon);
                        }
                    }
                }
            }

            if (isset($request->imported_product)) {
                $uploadedProduct = UploadedProduct::find($request->imported_product);
                $uploadedProduct->status = "linked";
                $uploadedProduct->save();
            }
            
            ProductStore::updateOrCreate([
                'branch_id' => 15,
                'cake_id' => $package->id,
            ],[
                'branch_id' => 15,
                'cake_id' => $package->id,
                'status' => 'active'
            ]);

            $sessionsCount = $request->sessions;
            $goals = $request->goal;
            $goalCount = count($goals);
            $goalIndex = 0;

            for ($i = 1; $i <= $sessionsCount; $i++) {
                $sessionGoal = new CakeSessionGoal();
                $sessionGoal->cake_id = $package->id;
                $sessionGoal->session_number = $i;
                $sessionGoal->goal = $goals[$goalIndex];

                if (!$sessionGoal->save()) {
                    throw new \Exception("Session goal saving failed");
                }

                $goalIndex = ($goalIndex + 1) % $goalCount;
            }

            DB::commit();
        

            $request->products = [
                ['product_id' => $package->id]
            ];

           
        try 
        {
            foreach ($request->products as $product) {
               
                
                $cake = Cake::where('id', $product['product_id'])->first();

                $product_addons = ProductAddon::where("cake_id",$product['product_id'])->get();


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
                            "cake_id"=>$package->id
                        ]);
                    }
                    
                    if (isset($product['repeat']) && $product['repeat'] == "false") {
                        $cart = CartNew::create([
                            'user_id' => $userId,
                            'qty' => isset($product['qty']) ? $product['qty'] : 1,
                            'cart_group_id' => $cartGroup->id,
                            'cake_id'=>$package->id,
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
                            "cake_id"=>$package->id,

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
                        'cart_group_id' => $cartGroup->id,
                        'cake_id'=>$package->id,
                    ]);


                }


                // if (isset($product['addons']) && is_array($product['addons'])) {

                //     foreach ($product['addons'] as $addon) {
                //        CartAddon::updateOrCreate([
                //             'cart_id' => $cart->id,
                //             'product_addon_id' => $addon['addon_id'],
                //         ], [
                //             'cart_id' => $cart->id,
                //             'product_addon_id' => $addon['addon_id'],
                //             'quantity' => $addon['quantity'],
                //         ]);
                //          ProductAddon::updateOrCreate([
                //             'cake_id' => $package->id,
                //             'common_addon_id' => $addon['addon_id'],
                //             'price' => $addon['price'],
                //         ]); 

                //     }
                // }

                   foreach ($product_addons as $addon) {
                        $addonPrice = $addon->price ?? 0;


                        CartAddon::updateOrCreate([
                            'cart_id' => $cart->id,
                            'product_addon_id' => $addon->id,
                        ], [
                            'quantity' => 1, // You can change this if quantity is dynamic
                        ]);

                        ProductAddon::updateOrCreate([
                            'cake_id' => $package->id,
                            'common_addon_id' => $addon->common_addon_id,
                        ], [
                            'price' => $addonPrice,
                        ]);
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
                
                if ($request->filled('parq') && is_array($request->parq)) {
                    $parq = $request->parq;

                    $q1 = isset($parq[0]['q1']) ? $parq[0]['q1'] : null;
                    $q1_text = isset($parq[0]['q1_text']) ? $parq[0]['q1_text'] : 'NA';

                    $q2 = isset($parq[1]['q2']) ? $parq[1]['q2'] : null;
                    $q2_text = isset($parq[1]['q2_text']) ? $parq[1]['q2_text'] : 'NA';

                    CartParq::updateOrCreate(
                        ['cart_id' => $cart->id],
                        [
                            'cart_id' => $cart->id,
                            'q1' => $q1,
                            'q1_text' => $q1_text,
                            'q2' => $q2,
                            'q2_text' => $q2_text,
                        ]
                    );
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


    public function cartsummarycustom(Request $request) 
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

            // $allMatched = empty(array_diff($cartProductIds, $promoProductIds));
            // if ($allMatched) {
                if(!empty($cartGroup->type))
                {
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
        $user_id = $user->id;
        $store_id = $request->store_id;

        if (!$store_id) {
            return $this->sendOk([], 'No product found', '202');
        }

        $cart_group = CartGroup::where('store_id', $store_id)->first();

        if (!$cart_group) {
            return $this->sendOk([], 'No product found', '202');
        }

        $cart = CartNew::with([
            'cake',
            'cartAddons' => function ($query) {
                $query->join('product_addons', 'cart_addons.product_addon_id', '=', 'product_addons.id')
                    ->select(
                        'product_addons.id as addon_id',
                        'product_addons.cake_id',
                        'product_addons.price as addon_price', // Aliased for safe access
                        'product_addons.common_addon_id',
                        'product_addons.status',
                        'product_addons.code',
                        'product_addons.mrp',
                        'product_addons.store_id',
                        'cart_addons.product_addon_id',
                        'cart_addons.quantity',
                        'cart_addons.cart_id as cart_id'
                    )
                    ->whereNull('product_addons.deleted_at')
                    ->where('product_addons.status', 'active')
                    ->with([
                        'addon_details:id,title'
                    ]);
            },
            'itemsList',
            'cartGroup' => function ($q) use ($store_id) {
                $q->where('store_id', $store_id);
            }
        ])
            ->where('cart.user_id', $user_id)
            ->get();

        if ($cart->isNotEmpty()) {
            $cartTotal = 0;

            foreach ($cart as $cartItem) {
                $cartIndividualTotal = 0;

                // Add cake price if available
                $cakePrice = $cartItem->cake->price ?? 0;
                $cartIndividualTotal += $cakePrice;

                // Add cart addon prices
                foreach ($cartItem->cartAddons as $cartAddon) {
                    $addonPrice = $cartAddon->addon_price ?? 0;
                    $addonQuantity = $cartAddon->quantity ?? 1;
                    $cartIndividualTotal += $addonPrice * $addonQuantity;
                }

                // Add cart item attributes prices
                foreach ($cartItem->itemsList as $cartItemsList) {
                    foreach ($cartItemsList->cartItemAttributes as $cartItemAttribute) {
                        $attributeValue = $cartItemAttribute->productItemAttributeValues;
                        if ($attributeValue) {
                            $attrPrice = $attributeValue->price ?? 0;
                            $attrQty = $cartItemAttribute->quantity ?? 1;
                            $cartIndividualTotal += $attrPrice * $attrQty;
                        }
                    }
                }

                $cartItem->total = $cartIndividualTotal * ($cartItem->qty ?? 1);
                $cartTotal += $cartItem->total;
            }

            $cartData = [
                'total' => $cartTotal,
                'cart_items' => $cart,
                'count' => $cart->count()
            ];

            return $this->sendOk($cartData, 'Cart Products', '302');
        }

        return $this->sendOk([], 'No product found', '202');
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
    
    public function cartCountold(Request $request)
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

    public function cartCount(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $user_id = $user->id;
        $store_id = $request->store_id;
        $app_type = $request->app_type; 

        $query = CartNew::where('user_id', $user_id);

        if ($store_id) {
            $query->whereHas('cartGroup', function ($q) use ($store_id) {
                $q->where('store_id', $store_id);
            });
        }

        if (!empty($app_type)) {
            $query->whereHas('cartGroup', function ($q) use ($app_type) {
                $q->where('app_type', $app_type);
            });
        } else {
            
            $query->whereHas('cartGroup', function ($q) {
                $q->whereIn('app_type', ['Fitness', 'Education']);
            });
        }

        $cart['count'] = $query->count();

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
                    Child::where('cart_id', $cartItem->id)->delete();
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
                        $data['discount_percentage'] = $promocode->value;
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
            $data['discount_percentage'] = $promocode->value;
            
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
