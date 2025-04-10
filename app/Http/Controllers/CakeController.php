<?php

namespace App\Http\Controllers;

use App\Cake;
use App\Cake_attribute;
use App\Cake_category;
use App\CommonAddon;
use App\CommonItem;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\ProductAddon;
use App\ProductItem;
use App\ProductItemAttribute;
use App\ProductItemAttributeValue;
use App\UploadedProduct;
use App\FavoriteProduct;
use App\Branch;
use App\ProductStore;
use App\CakeSessionGoal;
use App\PromoCode;
use Carbon\Carbon;
use Excel;
use DB;
use PDF;
use Exception;
use Illuminate\Http\Request;
use Validator;
use JWTAuth;
use App\Brand;
use Illuminate\Support\Facades\Log;

// use Illuminate\Support\Facades\Request;
class CakeController extends ApiBaseController
{
    /**
     * .
     * Display a listing of all Cakes
     *.
     * URL: http://localhost:8003/api/listAllCakes
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function listAllCakes()
    {
        $cakes = Cake::has('cake_attributes')
            ->where('status', 'active')->get();
        if ($cakes->isEmpty()) {
            return $this->sendNotOk('There is no active Cakes', '301');
        }
        return $this->sendOk($cakes->toArray(), 'cakes fetched Successfully', '302');
    }

    /**
     * .
     * Display a listing of all popular dishes
     *.
     * URL: http://localhost:8003/api/popularDishes
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function popularDishes()
    {
        $to = Carbon::now();
        $today = $to->toDateString();
        $day = $to->format('l');
        $current_time = date("H:i");

        $filtered = Cake::select('id', 'branch_id', 'title', 'image', 'description', 'cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section', 'status', 'created_at')

            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
                'branch'
            ])
        // ->where(function ($query) use ($today, $day) {
        //     $query->whereHas('available', function ($query) use ($day) {
        //         $query->where('Day',  $day);
        //     })
        //         ->where('is_popular', 'yes')
        //         ->where('status', 'active')
        //         ->whereDate('available_from', '<=', $today)
        //         ->whereDate('available_to', '>=', $today);
        // })
        // ->orWhere(function ($query) use ($today, $day) {
        //     $query->whereHas('available', function ($query) use ($day) {
        //         $query->where('Day',  $day);
        //     })
        //         ->where('is_popular', 'yes')
        //         ->where('status', 'active')
        //         ->where(function ($query) {
        //             $query->whereNull('available_from')
        //                 ->orWhere('available_from', '00-00-0000');
        //         })
        //         ->where(function ($query) {
        //             $query->whereNull('available_to')
        //                 ->orWhere('available_to', '00-00-0000');
        //         });

        // })
        // ->orWhere(function ($query) use ($today, $day) {
        //     $query->whereHas('available', function ($query) use ($day) {
        //         $query->where('Day',  $day);
        //     })
        //         ->where('is_popular', 'yes')
        //         ->where('status', 'active')
        //         ->where(function ($query) {
        //             $query->whereNull('available_from')
        //                 ->orWhere('available_from', '00-00-0000');
        //         })
        //         ->where(function ($query) use ($today) {
        //             $query->whereDate('available_to', '>=', $today);
        //         });

        // })

        // ->orWhere(function ($query) use ($today, $day) {
        //     $query->whereHas('available', function ($query) use ($day) {
        //         $query->where('Day',  $day);
        //     })
        //         ->where('is_popular', 'yes')
        //         ->where('status', 'active')
        //         ->whereDate('available_from', '<=', $today)
        //         ->where(function ($query) {
        //             $query->whereNull('available_to')
        //                 ->orWhere('available_to', '00-00-0000');
        //         });

        // })
            ->where('is_popular', 'yes')
            ->where('status', 'active')
            ->orderBy('created_at', 'DESC')
            ->get();
        // return $cakes;
        // $cakes=Cake::has('cake_attributes')
        // ->where('status', 'active')->get();

        // return $filtered;
        // $cakes =  $filtered->reject(function ($filtered, $key) use ($current_time) {
        //     $fromTime = $filtered->from_time;
        //     $toTime = $filtered->to_time;
        //     if ($fromTime && $toTime) {
        //         $fromSection = $filtered->from_time_section;
        //         $toSection = $filtered->to_time_section;
        //         $fromC = $fromTime . " " . $fromSection;
        //         $from  = date("H:i", strtotime($fromC));

        //         $toC = $toTime . " " . $toSection;
        //         $to  = date("H:i", strtotime($toC));

        //         if (!($current_time >= $from && $current_time <= $to)) {
        //             return $filtered;
        //         }
        //     }
        // })
        //     ->values();

        // $cakes = $filtered->reject(function ($filtered) use($current_time) {

        //     $fromTime = $filtered->from_time;
        //     $toTime = $filtered->to_time;
        //     if($fromTime && $toTime){
        //         $fromSection = $filtered->from_time_section;
        //         $toSection = $filtered->to_time_section;
        //         $fromC = $fromTime." ".$fromSection;
        //         $from  = date("H:i", strtotime($fromC));

        //         $toC = $toTime." ".$toSection;
        //         $to  = date("H:i", strtotime($toC));

        //         if (!($current_time >= $from && $current_time <= $to))
        //      {
        //         return $filtered;
        //      }
        //     }

        foreach ($filtered as $product1) {
            $interMediate = $product1->addons;
            if (isset($interMediate[0])) {

                $product1->price = $interMediate[0]->price;
                $product1->mrp = $interMediate[0]->mrp;
            }

            // return $product1->price;

        }

        //     //return $filtered->status ==="inactive";
        // });

        if ($filtered->isEmpty()) {
            return $this->sendNotOk('There is no active dishes', '301');
        }
        return $this->sendOk($filtered, 'dishes fetched Successfully', '302');
    }

        /**
     * .
     * Display a listing of all popular dishes
     *.
     * URL: http://localhost:8003/api/featuredProducts
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function featuredProducts($branchId, Request $request)
    {
        try {
            Log::info("featured products type " . $request->type);
            $store = Branch::with(['city', 'city.country'])->find($branchId);

            $to = Carbon::now()->setTimezone($store->city->country->time_zone);
            $today =  $to->toDateString();
            $day = $to->format('l');
            $current_time = $to->format('H:i');
            
            $mainquery =  Cake::with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->with(['addons']);

                if($branchId){
                    $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id');
                    $mainquery->where('product_stores.branch_id', $branchId);
                }
                
                $mainquery->where(function ($query) use ($today) {
                    $query->where(function ($query) use ($today){
                        $query->whereDate('available_from', '<=', $today)
                        ->whereDate('available_to', '>=', $today);
                    })
                    ->orWhere(function ($query) {
                        $query->whereNull('available_from')
                        ->whereNull('available_to');
                    });
                });
                
                $mainquery->where(function ($query) use ($current_time) {
                    $query->where(function ($query) use ($current_time){
                        $query->where('from_time', '<=', $current_time)
                        ->where('to_time', '>=', $current_time);
                    })
                    ->orWhere(function ($query) {
                        $query->whereNull('from_time')
                        ->whereNull('to_time');
                    });
                });
                
                $mainquery->where(function ($query) use ($day) {
                    $query->whereHas('available', function ($query) use ($day) {
                        $query->where('Day',  $day);
                    });
                });
                
                if($request->type == "global") {
                    $global_menu_count = Cake::where('global_menu', 'yes')->where('country_code_id', $store->city->country_id)->count();
                    if($global_menu_count > 0) {
                        $mainquery->where('cakes.global_menu', 'yes');
                    } 
                } else {
                    $mainquery->where('cakes.global_menu', 'no');
                }
            
                $cakes = $mainquery->where('cakes.status', 'active')
                ->where('cakes.is_popular', 'yes')
                ->take(10)
                ->get();

            if ($cakes->isEmpty()) {
                return  $this->sendNotOk('There is no active dishes', '301');
            }
            return  $this->sendOk($cakes, 'dishes fetched Successfully', '302');
        } catch (\Exception $e) {
            return  $this->sendNotOk('There is no active dishes', '301');
        }
        
        
    }

    /**
     * .
     * Display a specific cake
     *.
     * URL: http://localhost:8003/api/displayCakeById/{id}
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */

    public function displayCakeById($id)
    {
        $cake = Cake::has('cake_attributes')
            ->with('cake_attributes')
            ->where('status', 'active')
            ->where('id', $id)
            ->get();

        if ($cake->isEmpty()) {
            return $this->sendNotOk('Unable to fetch the data', '301');
        }
        return $this->sendOk($cake->toArray(), 'cake fetched Successfully', '302');
    }

    /**
     * Cake  store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeStore
     * METHOD: GET
     *JSON INPUT FORMAT

    {
    "title": "enim",
    "image": "sample.jpg",
    "description": "Qui deserunt praesentium non dolores eum neque animi facere. Aut ullam qui ratione quisquam. Eum sapiente sit sint id aspernatur consequatur beatae velit.",
    "ingredients": "Rerum explicabo consequatur qui ex impedit delectus voluptatem. Ea aliquid quod necessitatibus voluptas velit molestiae.",
    "cake_category_id": "5",
    "status" : "active",

    "cake_attributes": [
    {
    "price" : "35",
    "qty" :  "18"
    "unit" : "g"
    },
    {
    "price" : "456",
    "qty" :  "20",
    "unit" : "kg"
    }
    ]
    }

     */
    public function cakeStore(Request $request)
    {

        $messages = [
            // 'cake_attributes.required' => 'The Qty and Price Field is required.',
            'cake_attributes.min' => 'The Qty and Price Field is required.',
            'cake_attributes.*.price.required' => 'The  Price Field is required.',
            'cake_attributes.*.qty.required' => 'The  Price Field is required.',
            'cake_attributes.*.qty.numeric' => 'Please Enter a valid Qty.',
            'cake_attributes.*.price.numeric' => 'Please Enter a valid Price.',
            'cake_attributes.required' => 'The Price,Qty and unit Field is required.',
        ];
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'description' => 'required',
            'ingredients' => 'required',
            'status' => 'required|in:active,inactive',
            'cake_category_id' => 'required|integer',
            'cake_attributes' => 'required|min:1',
            'cake_attributes.*.price' => 'required|numeric',
            'cake_attributes.*.qty' => 'required',

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $cake_attributes = $request->cake_attributes;
        $id = $request->cake_category_id;
        $cake = new Cake;
        $cake->title = $request->title;
        $cake->image = $request->image;
        $cake->description = $request->description;
        $cake->ingredients = $request->ingredients;
        $cake->status = $request->status;

        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return $this->sendNotOk('Invalid category', '301');
        }
        $saved_cake = $cake_category->cakes()->save($cake);
        if (!$saved_cake) {
            return $this->sendNotOk('We Cannot Process Your Request', '308');
        }
        foreach ($cake_attributes as $Key => $value) {
            $cake_attribute = new Cake_attribute;

            $cake_attribute->qty = $value['qty'] . " " . $value['unit'];

            $cake_attribute->price = $value['price'];
            $saved = $saved_cake->cake_attributes()->save($cake_attribute);
        }

        if ($saved) {
            return $this->sendOk($cake, 'Cake Added Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    /**
     * Cake  update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeUpdate/{id}
     * METHOD: POST
     *JSON INPUT FORMAT

    {
    "title": "enim",
    "image": "sample.jpg",
    "description": "Qui deserunt praesentium non dolores eum neque animi facere. Aut ullam qui ratione quisquam. Eum sapiente sit sint id aspernatur consequatur beatae velit.",
    "ingredients": "Rerum explicabo consequatur qui ex impedit delectus voluptatem. Ea aliquid quod necessitatibus voluptas velit molestiae.",
    "cake_category_id": "3",
    "status" : "active",

    "cake_attributes": [
    {
    "attributeId" : "15",
    "price" : "40",
    "qty" :  "35"
    },
    {
    "attributeId" : "16",
    "price" : "46",
    "qty" :  "203"
    }
    ]
    }

     */
    public function cakeUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'title' => 'max:255|string',
            'image' => ['regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],

            'status' => 'in:active,inactive',
            'cake_category_id' => 'required|integer',
            'cake_attributes.*.attributeId' => 'numeric',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $cake_attributes = $request->cake_attributes;

        $cake = Cake::find($id);
        if (!$cake) {
            return $this->sendNotOk('Invalid Cake id', '301');
        }
        if (isset($request->title)) {
            $cake->title = $request->title;
        }
        if (isset($request->image)) {
            $cake->image = $request->image;
        }
        if (isset($request->description)) {
            $cake->description = $request->description;
        }
        if (isset($request->ingredients)) {
            $cake->ingredients = $request->ingredients;
        }
        if (isset($request->status)) {
            $cake->status = $request->status;
        }

        $cake_category = Cake_category::find($request->cake_category_id);
        if (!$cake_category) {
            return $this->sendNotOk('Invalid category', '301');
        }
        $saved_cake = $cake_category->cakes()->save($cake);
        if (!$saved_cake) {
            return $this->sendNotOk('We Cannot Process Your Request', '308');
        }
        if ($cake_attributes) {
            foreach ($cake_attributes as $Key => $value) {
                // $cake_attribute = Cake_attribute::find($value['attributeId']);
                // if(! $cake_attribute){
                //     return  $this->sendNotOk('Invalid attribute ID','309');
                // }

                $cake_attribute = new Cake_attribute;
                $cake_attribute->qty = $value['qty'] . " " . $value['unit'];
                $cake_attribute->price = $value['price'];
                $saved = $saved_cake->cake_attributes()->save($cake_attribute);
            }
        }

        if ($saved_cake) {
            return $this->sendOk($cake, 'Cake  Details updated Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    /*
     * Cake  Delete
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeDestroy/{id}
     * METHOD: get
     *JSON INPUT FORMAT
     */
    public function cakeDestroy($id)
    {
        $cake = Cake::find($id);
        if (!$cake) {
            return $this->sendNotOk('Invalid Cake ID ', '308');
        }
        $deleted = $cake->delete();
        if ($deleted) {
            return $this->sendResponse('Cake deleted Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '309');
    }

    /*
     * Cake  show
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeShow/{id}
     * METHOD: get
     *JSON INPUT FORMAT
     */
    public function cakeShow($id)
    {
        $cake = Cake::with('category', 'cake_attributes')
            ->where('id', $id)
            ->get();

        if ($cake->isempty()) {
            return $this->sendNotOk('Invalid Cake ID ', '308');
        }

        return $this->sendOk($cake, 'Cake details fetched Successfully', '304');
    }

    /*
     * Cake  status update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeStatusUpdate/{id}
     * METHOD: get
     *JSON INPUT FORMAT
     */
    public function cakeStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $cake = Cake::find($id);
        if (!$cake) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        $cake->status = $cake->status === 'active' ? 'inactive' : 'active';
        $saved = $cake->save();

        if ($saved) {
            return $this->sendOk($cake, 'Cake  status Updated Successfully', '309');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }
    public function addonStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $cake = ProductAddon::find($id);
        if (!$cake) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        $cake->status = $request->status;
        $saved = $cake->save();

        if ($saved) {
            return $this->sendOk($cake, 'Addon  status Updated Successfully', '309');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    public function cakePopularityUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'is_popular' => 'in:yes,no',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $cake = Cake::find($id);
        if (!$cake) {
            return $this->sendNotOk('Invalid ID', '304');
        }

        $cake->is_popular = $request->is_popular;
        $saved = $cake->save();

        if ($saved) {
            return $this->sendOk($cake, 'Cake  details Updated Successfully', '309');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    /**
     * Display a listing of the resource. - Cake
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeList
     * METHOD: GET
     *
     */
    public function cakeList()
    {

        $cake = Cake::orderByRaw("FIELD(is_popular , 'yes', 'no') ASC")
            ->orderBy('id', 'DESC')
            ->get();
        return $this->sendOk($cake, 'Cake  fetched Successfully', '304');
    }

    public function FullProductList(Request $request)
    {
        $country_code_id = $request->country_id ? $request->country_id : 3;
        $query = Cake::with('categories', 'addons')
            ->where('country_code_id', $country_code_id)
            ->with('country');
        if (isset($request->s_package_name)) {
            $query->where('title', 'LIKE', "%{$request->s_package_name}%");

            if ($request->sort_order == 'asc') {
                $query->orderBy('title', 'asc'); // Order ascending by title
            } elseif ($request->sort_order == 'desc') {
                $query->orderBy('title', 'desc'); // Order descending by title
            }
        }

        if (isset($request->s_sessions)) {
            $query->where('sessions', $request->s_sessions);
        }
        if (isset($request->s_sessions)) {
            if($request->s_sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->s_sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }

        
        if (isset($request->s_package_id)) {
            
            if($request->s_package_id == 'sort_asc') {
                $query->orderBy('id', 'ASC');
            }
            else if($request->s_package_id == 'sort_dsc') {
                $query->orderBy('id', 'DESC');
            }
            else
            {
                $query->where('id', $request->s_package_id);
            }
        }

        if (isset($request->validity_days)) {
            if($request->validity_days == 'sort_asc') {
                $query->orderBy('validity_days', 'ASC');
            }
            else if($request->validity_days == 'sort_dsc') {
                $query->orderBy('validity_days', 'DESC');
            }
        }
        if (isset($request->weight)) {
            if($request->weight == 'sort_asc') {
                $query->orderBy('weight', 'ASC');
            }
            else if($request->weight == 'sort_dsc') {
                $query->orderBy('weight', 'DESC');
            }
        }
        if (isset($request->sessions)) {
            if($request->sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }
        
        if (isset($request->s_type)) {
            if($request->s_type == 'single') {
                $query->where('buddies', 0)->orderBy('buddies', 'ASC');
            } elseif ($request->s_type == 'buddies') {
                $query->where('buddies', '>', 0)->orderBy('buddies', 'DESC');
            }
            
        }

        // if (isset($request->price_sort)) {

        //     if ($request->price_sort == 'asc') {
        //        $query->orderBy('price', 'ASC');
        //     } elseif ($request->price_sort == 'dsc') {
        //         $query->orderBy('price', 'DESC');
        //     }
        // }
        
        if (isset($request->s_created_date)) {
            $query->where('created_at', $request->s_created_date);
        }
        
        if (isset($request->s_category_id)) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('cake_category_id', $request->s_category_id);
            });
        }
        
        if (isset($request->s_status)) {
            $query->where('status', $request->s_status);
        }
        
        if($request->export == 'yes') {
            $data = $query->get();
            return $this->downloadPackagesList($data);
        }
            
        $data = $query
            ->orderBy('weight', 'DESC')
            ->paginate(15);

            // dd($data);

        return $this->sendOk($data, 'Cake  fetched Successfully', '304');
    }

    public function activeProductList(Request $request)
    {
        $country_code_id = $request->country_id ? $request->country_id : 3;
        $query = Cake::with('categories', 'addons')
            ->where('country_code_id', $country_code_id)
            ->where('status','active')
            ->with('country');


        if (isset($request->s_package_name)) {
            $query->where('title', 'LIKE', "%{$request->s_package_name}%");

            if ($request->sort_order == 'asc') {
                $query->orderBy('title', 'asc'); // Order ascending by title
            } elseif ($request->sort_order == 'desc') {
                $query->orderBy('title', 'desc'); // Order descending by title
            }
        }

        if (isset($request->s_sessions)) {
            $query->where('sessions', $request->s_sessions);
        }
        if (isset($request->s_sessions)) {
            if($request->s_sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->s_sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }

        
        if (isset($request->s_package_id)) {
            
            if($request->s_package_id == 'sort_asc') {
                $query->orderBy('id', 'ASC');
            }
            else if($request->s_package_id == 'sort_dsc') {
                $query->orderBy('id', 'DESC');
            }
            else
            {
                $query->where('id', $request->s_package_id);
            }
        }

        if (isset($request->validity_days)) {
            if($request->validity_days == 'sort_asc') {
                $query->orderBy('validity_days', 'ASC');
            }
            else if($request->validity_days == 'sort_dsc') {
                $query->orderBy('validity_days', 'DESC');
            }
        }
        if (isset($request->weight)) {
            if($request->weight == 'sort_asc') {
                $query->orderBy('weight', 'ASC');
            }
            else if($request->weight == 'sort_dsc') {
                $query->orderBy('weight', 'DESC');
            }
        }
        if (isset($request->sessions)) {
            if($request->sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }
        
        if (isset($request->s_type)) {
            if($request->s_type == 'single') {
                $query->where('buddies', 0)->orderBy('buddies', 'ASC');
            } elseif ($request->s_type == 'buddies') {
                $query->where('buddies', '>', 0)->orderBy('buddies', 'DESC');
            }
            
        }
        
        if (isset($request->s_created_date)) {
            $query->where('created_at', $request->s_created_date);
        }
        
        if (isset($request->s_category_id)) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('cake_category_id', $request->s_category_id);
            });
        }
        
        if (isset($request->s_status)) {
            $query->where('status', $request->s_status);
        }
        
        if($request->export == 'yes') {
            $data = $query->get();
            return $this->downloadPackagesList($data);
        }
            
        $data = $query
            ->orderBy('weight', 'DESC')
            ->paginate(15);

        return $this->sendOk($data, 'Cake  fetched Successfully', '304');
    }

    public function inactiveProductList(Request $request)
    {
        $country_code_id = $request->country_id ? $request->country_id : 3;
        $query = Cake::with('categories', 'addons')
            ->where('country_code_id', $country_code_id)
            ->where('status','inactive')
            ->with('country');


        if (isset($request->s_package_name)) {
            $query->where('title', 'LIKE', "%{$request->s_package_name}%");

            if ($request->sort_order == 'asc') {
                $query->orderBy('title', 'asc'); // Order ascending by title
            } elseif ($request->sort_order == 'desc') {
                $query->orderBy('title', 'desc'); // Order descending by title
            }
        }

        if (isset($request->s_sessions)) {
            $query->where('sessions', $request->s_sessions);
        }
        if (isset($request->s_sessions)) {
            if($request->s_sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->s_sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }

        
        if (isset($request->s_package_id)) {
            
            if($request->s_package_id == 'sort_asc') {
                $query->orderBy('id', 'ASC');
            }
            else if($request->s_package_id == 'sort_dsc') {
                $query->orderBy('id', 'DESC');
            }
            else
            {
                $query->where('id', $request->s_package_id);
            }
        }

        if (isset($request->validity_days)) {
            if($request->validity_days == 'sort_asc') {
                $query->orderBy('validity_days', 'ASC');
            }
            else if($request->validity_days == 'sort_dsc') {
                $query->orderBy('validity_days', 'DESC');
            }
        }
        if (isset($request->weight)) {
            if($request->weight == 'sort_asc') {
                $query->orderBy('weight', 'ASC');
            }
            else if($request->weight == 'sort_dsc') {
                $query->orderBy('weight', 'DESC');
            }
        }
        if (isset($request->sessions)) {
            if($request->sessions == 'sort_asc') {
                $query->orderBy('sessions', 'ASC');
            }
            else if($request->sessions == 'sort_dsc') {
                $query->orderBy('sessions', 'DESC');
            }
        }
        
        if (isset($request->s_type)) {
            if($request->s_type == 'single') {
                $query->where('buddies', 0)->orderBy('buddies', 'ASC');
            } elseif ($request->s_type == 'buddies') {
                $query->where('buddies', '>', 0)->orderBy('buddies', 'DESC');
            }
            
        }
        
        if (isset($request->s_created_date)) {
            $query->where('created_at', $request->s_created_date);
        }
        
        if (isset($request->s_category_id)) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('cake_category_id', $request->s_category_id);
            });
        }
        
        if (isset($request->s_status)) {
            $query->where('status', $request->s_status);
        }
        
        if($request->export == 'yes') {
            $data = $query->get();
            return $this->downloadPackagesList($data);
        }
            
        $data = $query
            ->orderBy('weight', 'DESC')
            ->paginate(15);

            // dd($data);

        return $this->sendOk($data, 'Cake  fetched Successfully', '304');
    }
    
    public function downloadPackagesList($data)
    {

          return Excel::create('odds', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
            // Define header rows
            $headers = [
                'A1' => 'Package ID',
                'B1' => 'Package Name',
                'C1' => 'Category',
                'D1' => 'Buddies',
                'E1' => 'Sessions',
                'F1' => 'Price',
                'G1' => 'Status',
                'H1' => 'Weight',
                'I1' => 'Created on',
                'J1' => 'Gender',
                'K1' => 'Expiry'
            ];
            
            // Add headers to the sheet
            foreach ($headers as $cell => $header) {
                $sheet->cell($cell, $header);
            }
            
            // Start adding data from row 2
            $row = 2;
            
            // Iterate through each data item
            foreach ($data as $value) {
                // Retrieve values using null-safe methods
                $packageID = $value->id ?? '';
                $packageName = $value->title ?? '';
                $category = $value->categories[0]->title ?? '';
                $buddies = $value->buddies ?? '';
                $sessions = $value->sessions ?? '';
                $price = $value->addons[0]->price ?? '';
                $status = $value->status ?? '';
                $weight = $value->weight ?? '';
                $gender = $value->gender ?? '';
                $expiry = $value->validity_days ?? '';
                $createdOn = $value->created_at ?? '';
                
                // Fill in the sheet cells
                $sheet->cell('A' . $row, (string)$packageID);
                $sheet->cell('B' . $row, (string)$packageName);
                $sheet->cell('C' . $row, (string)$category);
                $sheet->cell('D' . $row, (string)$buddies);
                $sheet->cell('E' . $row, (string)$sessions);
                $sheet->cell('F' . $row, (string)$price);
                $sheet->cell('G' . $row, (string)$status);
                $sheet->cell('H' . $row, (string)$weight);
                $sheet->cell('I' . $row, (string)$createdOn);
                $sheet->cell('J' . $row, (string)$gender);
                $sheet->cell('K' . $row, (string)$expiry);
                
                // Increment the row counter
                $row++;
            }
        });

        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function uploadAndUpdatePackagesList(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt'
        ]);

        $path = $request->file('file')->getRealPath();
        $data = Excel::load($path)->get();

        if ($data->isEmpty()) {
            return response()->json(['message' => 'No data found in the file'], 400);
        }

        DB::beginTransaction();

        try {
            foreach ($data as $row) {
                // Check if 'package_id' exists, skip if missing
                if (!isset($row->package_id)) continue;

                // Find or create package by ID
                $cake = Cake::with('categories', 'addons', 'country')
                    ->where('id', $row->package_id)
                    ->first();

                if (!$cake) {
                    // If package doesn't exist, create a new instance
                    $cake = new Cake();
                    $cake->id = $row->package_id;
                }

                // Update fields
                if (!empty($row->created_on)) {
                    try {
                        $cake->created_at = Carbon::parse($row->created_on)->format('Y-m-d');
                    } catch (\Exception $e) {
                        Log::warning("Invalid date format for 'created_on': {$row->created_on}");
                    }
                }

                if (!empty($row->expiry) && is_numeric($row->expiry)) {
                    $cake->validity_days = (int)$row->expiry;
                }

                $cake->title = $row->package_name ?? $cake->title;
                $cake->sessions = $row->sessions ?? $cake->sessions;
                $cake->status = $row->status ?? $cake->status;
                $cake->weight = $row->weight ?? $cake->weight;
                $cake->gender = $row->gender ?? $cake->gender;
                $cake->buddies = $row->buddies ?? $cake->buddies;

                // Handle category update or creation
                if (!empty($row->category)) {
                    $category = Cake_category::firstOrCreate(['title' => $row->category]);
                    if (!$cake->categories->contains($category->id)) {
                        $cake->categories()->attach($category->id);
                    }
                }

                // Handle addon price update or creation
                if (!empty($row->price)) {
                    $addon = $cake->addons()->first();
                    if ($addon) {
                        $addon->price = $row->price;
                        $addon->save();
                    } else {
                        // Create and attach a new addon if none exists
                        $newAddon = $cake->addons()->create(['price' => $row->price]);
                        $cake->addons()->attach($newAddon->id);
                    }
                }

                $cake->save();
            }

            DB::commit();

            return response()->json(['message' => 'Packages updated successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error updating packages: ' . $e->getMessage()], 500);
        }
    }





    public function FullProductListFilter(Request $request)
    {
        $search = $request->search;
        $cake = Cake::orderByRaw("FIELD(is_popular , 'yes', 'no') ASC")
            ->where('title', 'like', $search . '%')
            ->where('status', 'active')
            ->where('country_code_id', $request->country_id)
            ->with('country')
            ->orderBy('title', 'ASC')
            ->paginate(15);
        return $this->sendOk($cake, 'Cake  fetched Successfully', '304');
    }

    public function inactiveFullProductList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $cake = Cake::orderByRaw("FIELD(is_popular , 'yes', 'no') ASC")
            ->where('status', 'inactive')
            ->where('country_code_id', $country_code_id)
            ->with('country')
            ->orderBy('title', 'ASC')
            ->paginate(15);
        return $this->sendOk($cake, 'Cake  fetched Successfully', '304');
    }

    public function inactiveFullProductListFilter(Request $request)
    {
        $search = $request->search;
        $cake = Cake::orderByRaw("FIELD(is_popular , 'yes', 'no') ASC")
            ->where('title', 'like', $search . '%')
            ->where('status', 'inactive')
            ->where('country_code_id', $request->country_id)
            ->with('country')
            ->orderBy('title', 'ASC')
            ->paginate(15);
        return $this->sendOk($cake, 'Cake  fetched Successfully', '304');
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Cake  $cake
     * @return \Illuminate\Http\Response
     */
    public function updateCakeAttribute(Request $request, $id)
    {
        $cake_attribute = Cake_attribute::find($id);
        if (!$cake_attribute) {
            return $this->sendNotOk('Invalid ID', '304');
        }
        $cake_attribute->qty = $request->qty;
        $cake_attribute->price = $request->price;

        if ($cake_attribute->save()) {
            return $this->Sendresponse('updated Successfully', '302');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Cake  $cake
     * @return \Illuminate\Http\Response
     */
    public function deleteCakeAttribute($id)
    {
        $cake_attribute = Cake_attribute::findOrfail($id);
        if (!$cake_attribute) {
            return $this->sendNotOk('Invalid ID', '304');
        }
        if ($cake_attribute->delete()) {
            return $this->Sendresponse('Deleted Successfully', '302');
        }
    }

    public function CakeNameList(Request $request)
    {
        Log::info("cake list type " . $request->type);
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
       
        $q = Cake::with(['addons' => function ($query) {
            $query->select('cake_id', 'price'); 
        }])
        ->where('status', 'active')
        ->where('country_code_id', $country_code_id);
        if($request->type == 'global') {
            $q->where('global_menu', 'yes');
        }
        
        $cakes = $q->get();
        if ($cakes->isEmpty()) {
            return $this->sendNotOk('No cakes', '304');
        }
        return $this->sendOk($cakes, 'Cake  fetched Successfully', '304');
    }
    /*
    {            "title": "abc",
    "image": "sample.jpg",
    "description": "21 pieces scrumptious strips of boneless chicken served with three low-fat coleslaw, large crispy fries, 3 soft bun and one liter drink.",
    "category_id": "1",
    "is_popular": "yes",
    "status": "active",
    "price": "100.5",

    "product_items":[

    {
    "item_id":"2",
    "qty": "2",
    "attributes":[
    {
    "attribute_id":"1",
    "attribute_values":[
    {
    "value_id":"2",
    "price":"10.25"
    }
    ]
    },
    {
    "attribute_id":"2",
    "attribute_values":[
    {
    "value_id":"2",
    "price":"10.25"
    },
    {
    "value_id":"3",
    "price":"12.25"
    }
    ]
    }
    ]
    },
    {
    "item_id":"2",
    "qty": "2",
    "attributes":[
    {
    "attribute_id":"1",
    "attribute_values":[
    {
    "value_id":"2",
    "price":"10.25"
    }
    ]
    },
    {
    "attribute_id":"2",
    "attribute_values":[
    {
    "value_id":"2",
    "price":"10.25"
    },
    {
    "value_id":"3",
    "price":"12.25"
    }
    ]
    }
    ]
    }

    ],

    "product_addons":[
    {
    "addon_id":"2",
    "price":"20"
    }
    ]

    }
     */

    public function addNewProductPackage(Request $request)
    {
        
         // Log::Debug( $request);
        $messages = [
            // 'cake_attributes.required' => 'The Qty and Price Field is required.',
            'product_items.min' => 'The Qty and Price Field is required.',
            'product_items.required' => 'Please add atleast one Item.',

            'product_items.*.qty.required' => 'The  Price Field is required.',
            'product_items.*.item.required' => 'Select a Item.',
            'image.required' => 'Please upload an Image',
            'category_id.required' => 'The  Food Category Field is required.',
            'available_days.required' => 'Please select available Weekdays',
            'product_addons.required_if' => 'Please select product options',
            'sub_categories.required' => 'Please select atleast one Category',

        ];
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',
            'slug' => 'required|max:255|string',
            'type' => 'required',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'description' => 'required',
            'is_popular' => 'required|in:yes,no',
            'status' => 'required|in:active,inactive',
            //  'price'        => 'required',

            //  'code'        => 'required',
            //'sub_categories' => 'required',
            //'product_items' => 'required|min:1',
            //    'product_addons.*.id'                 => 'required|numeric',
            'product_addons.*.price' => 'required',
            'product_items.*.item' => 'required',
            'product_items.*.qty' => 'required',
            'available_days' => 'required',

            "product_addons" => "required_if:type,==,Single",

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $request->price = 0;
        $request->brand_id = 1;
        //     $cake_attributes = $request->cake_attributes;
        //     $id = $request->cake_category_id;
        //     $cake = new Cake;
        //     $cake->title = $request->title;
        //     $cake->image = $request->image;
        //     $cake->description = $request->description;
        //     $cake->ingredients = $request->ingredients;
        //     $cake->status = $request->status;

        //     $cake_category = Cake_category::find($id);
        //     if(!$cake_category){
        //         return  $this->sendNotOk('Invalid category','301');
        //     }
        //     $saved_cake = $cake_category->cakes()->save($cake);
        //     if( !$saved_cake){
        //         return  $this->sendNotOk('We Cannot Process Your Request','308');
        //     }
        //     foreach($cake_attributes as $Key=>$value){
        //         $cake_attribute = new Cake_attribute;

        //         $cake_attribute->qty = $value['qty']." ".$value['unit'];

        //         $cake_attribute->price = $value['price'];
        //        $saved =  $saved_cake->cake_attributes()->save($cake_attribute);
        //     }

        //     if ($saved) {
        //         return  $this->sendOk($cake,'Cake Added Successfully','304');
        //     }

        //    return  $this->sendNotOk('We Cannot Process Your Request','308');

        $slugexist= Cake::select('id')->where('slug','=',$request->slug)->count();
        if($slugexist>0)
        {
           return  $this->sendNotOk('Slug Already exist', '308');
        }
        
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;

        $package = new Cake;
        $package->title = $request->title;
        $package->title_ar = $request->title_ar;
        $package->slug = $request->slug;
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
        $package->is_popular = $request->is_popular;
        $package->price = $request->price;
        $package->cake_category_id = 0;
        $package->brand_id = $request->brand_id;
        $package->country_code_id = $country_code_id;
        $package->global_menu = $request->global_menu;
        $package->sessions = $request->sessions;
        $package->validity_days = $request->validity_days;
        $package->buddies = $request->buddies;
        $package->weight = $request->weight ? $request->weight : 0;
        $package->gender = $request->gender ? $request->gender : 'male';
        
        $packageSaved = $package->save();
        if ($packageSaved) {

            if (isset($request->available_days)) {
                $package->available()->attach($request->available_days);
            }

            if (isset($request->category_id)) {
                $categories[] = $request->category_id;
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
                        $productAddon->code = $addon['code'];
                        $productAddon->mrp = $addon['mrp'];
                        $productAddon->points = $addon['points'];
                        $addonSaved = $package->addons()->save($productAddon);
                    } else {
                        $commonAddon = new CommonAddon;
                        $commonAddon->title = $addon['title'];
                        $commonAddon->status = 'active';
                        $commonAddon->country_code_id = $country_code_id;
                        if ($commonAddon->save()) {
                            $productAddon = new ProductAddon;
                            $productAddon->common_addon_id = $commonAddon->id;
                            $productAddon->price = $addon['price'];
                            $productAddon->code = $addon['code'];
                            $productAddon->mrp = $addon['mrp'];
                            $productAddon->points = $addon['points'];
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
            return $this->sendOk($package, 'Pacakge added Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }

    public function editProductPackage(Request $request)
    {       //   Log::Debug( "update",$request->all());

        // return $request->all();
        $messages = [
            // 'cake_attributes.required' => 'The Qty and Price Field is required.',
            'product_items.min' => 'The Qty and Price Field is required.',
            'product_items.required' => 'Please add atleast one Item.',

            'product_items.*.qty.required' => 'The  Price Field is required.',
            //  'product_items.*.item.required' => 'Select a Item.',
            'image.required' => 'Please upload an Image',
            'category_id.required' => 'The  Food Category Field is required.',
            'available_days.required' => 'Please select available Weekdays',
            'product_addons.required_if' => 'Please select atleast one product option',
            //'categories.required_if' => 'Please select atleast one Category',

        ];
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',
            'title_ar' => 'required|max:255|string',
            'slug' => 'required|max:255|string',
            'type' => 'required',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'description' => 'required',
            'description_ar' => 'required',
            'is_popular' => 'required|in:yes,no',
            'status' => 'required|in:active,inactive',
            // 'price'        => 'required',

            //  'code'        => 'required',
            //  'category_id' => 'required|integer',
            //'product_items' => 'required|min:1',
            //    'product_addons.*.id'                 => 'required|numeric',
            'product_addons.*.price' => 'required',
            //   'product_items.*.item'                 => 'required',
            'product_items.*.qty' => 'required',
            'available_days' => 'required',
            'sessions' => 'required',
            'validity_days' => 'required',
            'buddies' => 'required',
            "product_addons" => "required_if:type,==,Single",
            //'categories' => 'required_if:category_deleted,==,yes',
        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $slugexist= Cake::select('id')->where('slug','=',$request->slug)->where('id','!=',$request->cake_id)->count();
        if($slugexist>0)
        {
          return  $this->sendNotOk('Slug Already exist', '308');
        }
        
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;

        $package = Cake::find($request->cake_id);
        $package->title = $request->title;
        $package->title_ar = $request->title_ar;
        $package->type = $request->type;
        $package->code = $request->code;
        // if ($request->has('image'))  {
        //     $file = $request->file('image');
        //     $fileName = time() . '.' . $file->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/images/cakes/", $fileName);
        //     $package->image = "images/cakes/$fileName";
        // }
        $package->image = $request->image;
        $package->description = $request->description;
        $package->description_ar = htmlspecialchars($request->description_ar, ENT_QUOTES, 'UTF-8');
        $package->status = $request->status;
        $package->slug = $request->slug;
        $package->brand_id = $request->brand_id;
        $package->available_from = $request->available_from;
        $package->available_to = $request->available_to;
        $package->from_time = $request->opening_time;
        $package->to_time = $request->closing_time;
        $package->from_time_section = $request->opening_time_section;
        $package->to_time_section = $request->closing_time_section;
        $package->is_popular = $request->is_popular;
        $package->price = $request->price;
        $package->country_code_id = $country_code_id;
        $package->global_menu = $request->global_menu;
        $package->sessions = $request->sessions;
        $package->validity_days = $request->validity_days;
        $package->buddies = $request->buddies;
        $package->weight = $request->weight ? $request->weight : 0;
        $package->gender = $request->gender ? $request->gender : 'male';
        //  $package->cake_category_id = $request->category_id;
        $packageSaved = $package->save();
        if ($packageSaved) {
            if (isset($request->available_days)) {
                $package->available()->sync($request->available_days);
            }
        }

        if ($packageSaved) {

            if ($request->type == "Single") {

                if ($request->product_items) {

                    foreach ($request->product_items as $product_item) {

                        if (isset($product_item['id'])) {
                            $productItem = ProductItem::find($product_item['id']);
                            $productItem->item_id = $product_item['item_details']['id'];
                            $productItem->qty = $product_item['qty'];
                            $commonItem = CommonItem::find($product_item['item_details']['id']);
                            $commonItem->title = $request->title;
                            if ($package->image) {
                                $commonItem->image = $package->image;
                            }
                            $commonItem->save();
                        } else {
                            // $productItem = new ProductItem;
                            // $productItem->item_id = $product_item['item_details']['id'];
                            // //return $productItem->item_id;
                            // $productItem->qty = $product_item['qty'];
                        }

                        $savedProductItem = $package->item_list()->save($productItem);

                        // if ($savedProductItem) {

                        //     if (isset($product_item['item_attributes'])) {

                        //         foreach ($product_item['item_attributes'] as $attribute) {
                        //             if (isset($attribute['id'])) {
                        //                 $productAttribute = ProductItemAttribute::find($attribute['id']);
                        //                 $productAttribute->common_attribute_id = $attribute['attribute_details']['id'];
                        //             } else {
                        //                 $productAttribute = new ProductItemAttribute;
                        //                 $productAttribute->common_attribute_id = $attribute['attribute_details']['id'];
                        //             }

                        //             $savedProductAttribute = $savedProductItem->item_attributes()->save($productAttribute);

                        //             foreach ($attribute['attribute_values'] as $attribute_value) {
                        //                 if (isset($attribute_value['id'])) {
                        //                     $attributeValue = ProductItemAttributeValue::find($attribute_value['id']);
                        //                     $attributeValue->common_value_id = $attribute_value['attribute_value_details']['id'];
                        //                 } else {
                        //                     $attributeValue = new ProductItemAttributeValue;
                        //                     $attributeValue->common_value_id = $attribute_value['attribute_value_details']['id'];
                        //                     $attributeValue->price = $attribute_value['price'];
                        //                 }

                        //                 $savedAttributeValue = $savedProductAttribute->attribute_values()->save($attributeValue);
                        //             }
                        //         }
                        //     }
                        // }
                    }
                }
            } else {
                if ($request->product_items) {

                    foreach ($request->product_items as $product_item) {

                        if (isset($product_item['id'])) {
                            $productItem = ProductItem::find($product_item['id']);
                            $productItem->item_id = $product_item['item_details']['id'];
                            $productItem->qty = $product_item['qty'];
                        } else {
                            $productItem = new ProductItem;
                            $productItem->item_id = $product_item['item_details']['id'];
                            //return $productItem->item_id;
                            $productItem->qty = $product_item['qty'];
                        }

                        $savedProductItem = $package->item_list()->save($productItem);

                        if ($savedProductItem) {

                            if (isset($product_item['item_attributes'])) {

                                foreach ($product_item['item_attributes'] as $attribute) {
                                    if (isset($attribute['id'])) {
                                        $productAttribute = ProductItemAttribute::find($attribute['id']);
                                        $productAttribute->common_attribute_id = $attribute['attribute_details']['id'];
                                    } else {
                                        $productAttribute = new ProductItemAttribute;
                                        $productAttribute->common_attribute_id = $attribute['attribute_details']['id'];
                                    }

                                    $savedProductAttribute = $savedProductItem->item_attributes()->save($productAttribute);

                                    foreach ($attribute['attribute_values'] as $attribute_value) {
                                        if (isset($attribute_value['id'])) {
                                            $attributeValue = ProductItemAttributeValue::find($attribute_value['id']);
                                            $attributeValue->common_value_id = $attribute_value['attribute_value_details']['id'];
                                        } else {
                                            $attributeValue = new ProductItemAttributeValue;
                                            $attributeValue->common_value_id = $attribute_value['attribute_value_details']['id'];
                                            $attributeValue->price = $attribute_value['price'];
                                        }

                                        $savedAttributeValue = $savedProductAttribute->attribute_values()->save($attributeValue);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            //delete Products Options

            if ($request->deleted_addon) {
                ProductAddon::destroy($request->deleted_addon);
            }

            if ($request->product_addons) {
                foreach ($request->product_addons as $addon) {

                    if (isset($addon['id'])) {
                        $productAddon = ProductAddon::find($addon['id']);

                        $productAddon->common_addon_id = $addon['addon_details']['id'];
                        $productAddon->price = $addon['price'];
                        $productAddon->code = $addon['code'];
                        $productAddon->mrp = $addon['mrp'];
                        $productAddon->points = $addon['points'];
                        //  return $productAddon;
                    } else {

                        if (isset($addon['addon_details']['id'])) {
                            $productAddon = new ProductAddon;
                            $productAddon->common_addon_id = $addon['addon_details']['id'];
                            $productAddon->price = $addon['price'];
                            $productAddon->code = $addon['code'];
                            $productAddon->mrp = $addon['mrp'];
                            $productAddon->points = $addon['points'];
                        } else {
                            $commonAddon = new CommonAddon;
                            $commonAddon->title = $addon['title'];
                            $commonAddon->country_code_id = $country_code_id;
                            $commonAddon->status = 'active';
                            if ($commonAddon->save()) {
                               
                                $productAddon = new ProductAddon;
                                $productAddon->common_addon_id = $commonAddon->id;
                                $productAddon->price = $addon['price'];
                                $productAddon->code = $addon['code'];
                                $productAddon->mrp = $addon['mrp'];
                                $productAddon->points = $addon['points'];
                            }
                        }
                    }

                    $addonSaved = $package->addons()->save($productAddon);
                }
            }
            
            if (isset($request->category_id)) {
                $categories[] = $request->category_id;
                $package->categories()->sync($categories);
            }

            /*if ($request->category_deleted == true) {
                foreach ($request->deleted_categories as $deleted) {
                    $package->categories()->detach($deleted['id']);
                }
                if ($request->categories) {
                    $package->categories()->attach($request->categories);
                }
            } else {
                if ($request->categories) {
                    $package->categories()->attach($request->categories);
                }
            }*/
            return $this->sendOk($package, 'Pacakge Updated Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }
  
    public function addNewProductPackagecustomer1(Request $request)
    {
        $messages = [
            'product_items.min' => 'The Qty and Price Field is required.',
            'product_items.required' => 'Please add at least one item.',
            'product_items.*.qty.required' => 'The Price Field is required.',
            'product_items.*.item.required' => 'Select an Item.',
            'image.required' => 'Please upload an Image',
            'category_id.required' => 'The Food Category Field is required.',
            'available_days.required' => 'Please select available Weekdays',
            'product_addons.required_if' => 'Please select product options',
            'sub_categories.required' => 'Please select at least one Category',
            'sessions.required' => 'The number of sessions is required.',
            'sessions.integer' => 'The number of sessions must be an integer.',
            'sessions.in' => 'Invalid number of sessions selected.',
        ];

        $validator = Validator::make($request->all(), [
            'title' => 'required|max:255|string',
            'slug' => 'required|max:255|string',
            'type' => 'required',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'description' => 'required',
            'status' => 'required|in:active,inactive',
            'product_addons.*.price' => 'required',
            'product_items.*.item' => 'required',
            'product_items.*.qty' => 'required',
            'sessions' => 'required|integer|in:8,10,12,14,16',
            'goal' => 'required|array|min:1',
            'category_id.*' => 'exists:categories,id', // Validate each category exists
        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->authenticate();
        
        $buddies = $request->buddies;
        $sessions = $request->sessions;

        $slugexist = Cake::where('slug', $request->slug)->exists();
        if ($slugexist) {
            return $this->sendNotOk('Slug Already exists', '308');
        }

        DB::beginTransaction();
        try {
            $package = new Cake();
            $package->user_id = $user->id;
            $package->title = $request->title;
            $package->slug = $request->slug;
            $package->image = "images/cakes/" . $request->image;
            $package->description = $request->description;
            $package->status = "active";
            $package->type = $request->type;
            $package->price = $request->price; // Final Price after discount
            $package->brand_id = 1;
            $package->cake_category_id = 0;
            $package->sessions = $sessions;
            $package->goal = json_encode($request->goal);
            $package->buddies = $buddies;

            if (!$package->save()) {
                throw new \Exception("Package creation failed");
            }

            // Attach Categories
            if (!empty($request->category_id)) {
                $package->categories()->sync($request->category_id);
            }

            // Save Session Goals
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
            return $this->sendOk($package, 'Package added Successfully.', '304');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->sendNotOk($e->getMessage(), '308');
        }
    }

    public function addNewProductPackagecustomer(Request $request)
    {
        
         // Log::Debug( $request);
        $messages = [
            // 'cake_attributes.required' => 'The Qty and Price Field is required.',
            'product_items.min' => 'The Qty and Price Field is required.',
            'product_items.required' => 'Please add atleast one Item.',

            'product_items.*.qty.required' => 'The  Price Field is required.',
            'product_items.*.item.required' => 'Select a Item.',
            'image.required' => 'Please upload an Image',
            'category_id.required' => 'The  Food Category Field is required.',
            'available_days.required' => 'Please select available Weekdays',
            'product_addons.required_if' => 'Please select product options',
            'sub_categories.required' => 'Please select atleast one Category',

        ];
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',
            'slug' => 'required|max:255|string',
            'type' => 'required',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'description' => 'required',
            'status' => 'required|in:active,inactive',
            'product_addons.*.price' => 'required',
            'product_items.*.item' => 'required',
            'product_items.*.qty' => 'required',

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user= JWTAuth::parseToken()->authenticate();
        $request->price = 0;
        $request->brand_id = 1;

        $existingPackage = Cake::where('title', $request->title)->where('user_id', $user->id)->first();
    
        if ($existingPackage) {
            return $this->sendNotOk('Package Already Exists', '308');
        }
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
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
        $package->buddies = $request->buddies;
        $package->weight = $request->weight ? $request->weight : 0;
        $package->gender = $request->gender ? $request->gender : 'male';
        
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
                        $commonAddon->country_code_id = $country_code_id;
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
            return $this->sendOk($package, 'Pacakge added Successfully', '304');
        }

        return $this->sendNotOk('We Cannot Process Your Request', '308');
    }





    public function uploadCsv2(Request $request)
    {
        $fname = $request->file('csv_file')->getRealPath();

        function csvToJson($fname)
        {
            // open csv file
            if (!($fp = fopen($fname, 'r'))) {
                die("Can't open file...");
            }

            //read csv headers
            $key = fgetcsv($fp, "100024", ",");  

            // parse csv rows into array
            $json = array();
            while ($row = fgetcsv($fp, "100024", ",")) {
                $json[] = array_combine($key, $row);
            }

            // release file handle
            fclose($fp);

            // encode array to json
            return $json;
        }

        $datas = csvToJson($fname);

        foreach ($datas as $data) {
            $existCount = UploadedProduct::where('code', $data['code'])->count();
            if ($existCount == 0) {
                $uploaded = new UploadedProduct;
                $uploaded->code = $data['code'];
                $uploaded->name = $data['name'];
                $uploaded->unit = $data['unit'];
                $uploaded->mrp = $data['mrp'];
                $uploaded->price = $data['price'];
                $uploaded->save();
            }

        }

        if (empty($data)) {

            return $this->sendNotOk('Sorry, no results found!', '305');
        }
        return $this->sendOk($data, 'File uploaded Successfully', '304');

    }
    
    public function uploadCsv(Request $request) 
    {
        $fname = $request->file('csv_file')->getRealPath();

        function csvToJson($fname)
        {
            // open csv file
            if (!($fp = fopen($fname, 'r'))) {
                die("Can't open file...");
            }

            //read csv headers
            $key = fgetcsv($fp, "100024", ",");

            // parse csv rows into array
            $json = array();
            while ($row = fgetcsv($fp, "100024", ",")) {
                $json[] = array_combine($key, $row);
            }

            // release file handle
            fclose($fp);

            // encode array to json
            return $json;
        }

        $datas = csvToJson($fname);
        $availableDays = [
            0 => 1, 
            1 => 2, 
            2 => 3, 
            3 => 4, 
            4 => 5, 
            5 => 6, 
            6 => 7
        ];

        foreach ($datas as $data) {
            
            
           
            $product_data = $this->checkProduct($data,  $availableDays);

            $product_code=Cake::where('code', $data['code'])->first();

         
         
                $unit = $this->checkUnit($data['unit']);
                
                if ($unit &&  $product_data) {
                    $product_addon_check =  ProductAddon::where('cake_id',$product_data->id)->where('common_addon_id',$unit)->first();
                    if(!$product_addon_check){
                        $productAddon = new ProductAddon;
                        $productAddon->common_addon_id = $unit;
                        $productAddon->price = $data['price'];
                        $productAddon->code = $data['code'];
                        $productAddon->points= $data['points'];
                        $productAddon->status= $data['status'];
                        $productAddon->mrp = $data['mrp'] <= $data['price'] ? $data['price'] : $data['mrp'];
                        $addonSaved = $product_data->addons()->save($productAddon);
                    }else{
                        $product_addon_check->price = $data['price'];
                        $product_addon_check->mrp = $data['mrp'] <= $data['price'] ? $data['price'] : $data['mrp'];
                        $product_addon_check->points= $data['points'];
                        $product_addon_check->status= $data['status'];
                        $product_addon_check->save();

                    }
                  
                } 

                if ($unit &&  $product_code) {
                    $product_addon_checker =  ProductAddon::where('cake_id',$product_code->id)->where('common_addon_id',$unit)->first();
                    if($product_addon_checker){
                        $product_addon_checker->price = $data['price'];
                        $product_addon_checker->mrp = $data['mrp'] <= $data['price'] ? $data['price'] : $data['mrp'];
                        $product_addon_checker->points= $data['points'];
                        $product_addon_checker->status= $data['status'];
                        $product_addon_checker->save();

                    }
                  
                } 

            }
        

        if (empty($data)) {

            return $this->sendNotOk('Sorry, no results found!', '305');
        }
        return $this->sendOk($data, 'File uploaded Successfully', '304');

    }

    public function listImportedProducts()
    {

        $products = UploadedProduct::orderBy('name')
            ->where('status', 'uploaded')
            ->paginate(15);

        // if (empty($products['data'])) {
        //     return  $this->sendNotOk('Sorry, no results found!', '305');
        // }

        return $this->sendOk($products, 'products fetched Successfully', '304');
    }

    public function getAllProductSelectList()
    {
        $products = Cake::all();
        if ($products->isEmpty()) {
            return $this->sendNotOk('Sorry, no results found!', '305');
        }

        return $this->sendOk($products, 'products fetched Successfully', '304');

    }

    public function SearchAvailableProduct(Request $request)
    {
        $messages = [
            'title.required' => 'Please Enter an item',
        ];
        $validator = Validator::make($request->all(), [

            'title' => 'required',

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $search = $request->title;
        $cake = Cake::join('product_addons', 'product_addons.cake_id', '=', 'cakes.id')
            ->join('common_addons', 'common_addons.id', '=', 'product_addons.common_addon_id')
            ->orderBy("cakes.title")
            ->select('cakes.title', 'product_addons.id', 'product_addons.code', 'product_addons.mrp', 'product_addons.price', 'common_addons.title as unit')
            ->where('cakes.title', 'like', '%' . $search . '%')
            ->where('product_addons.deleted_at', null)

            ->get();

        if ($cake->isEmpty()) {
            return $this->sendNotOk('Sorry, No results found!', '305');
        }
        return $this->sendOk($cake, 'Cake  fetched Successfully', '304');
    }

    public function linkProductWithImported(Request $request)
    {

        $messages = [
            'selected_product.required' => 'Please select one product',
        ];
        $validator = Validator::make($request->all(), [

            'imported_product' => 'required',
            'selected_product' => 'required',

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $uploadedProduct = UploadedProduct::find($request->imported_product);
        if (!$uploadedProduct) {
            return $this->sendNotOk('Sorry, Invalid Product', '305');
        }

        $commonAddon = CommonAddon::where('title', $uploadedProduct->unit)->first();

        if ($commonAddon) {
            $unitId = $commonAddon->id;
        } else {
            $newCommonAddon = new CommonAddon;
            $newCommonAddon->title = $uploadedProduct->unit;
            $newCommonAddon->status = 'active';
            if ($newCommonAddon->save()) {
                $unitId = $newCommonAddon->id;
            }

        }

        $product = $request->selected_product;

        $productOption = ProductAddon::find($product);
        $productOption->common_addon_id = $unitId;
        $productOption->price = $uploadedProduct->price;
        $productOption->code = $uploadedProduct->code;
        $productOption->mrp = $uploadedProduct->mrp;
        if ($productOption->save()) {
            $package = Cake::find($productOption->cake_id);
            // $package->title = $uploadedProduct->name;
            $package->save();
        }

        $uploadedProduct->status = "linked";

        if ($uploadedProduct->save()) {
            return $this->sendOk($uploadedProduct, 'Product Option  Linked Successfully', '304');
        }

    }

    public function AddProductOptionWithImported(Request $request)
    {

        $messages = [
            'selected_product.required' => 'Please select one product',
        ];
        $validator = Validator::make($request->all(), [

            'imported_product' => 'required',
            'selected_product' => 'required',

        ], $messages);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $uploadedProduct = UploadedProduct::find($request->imported_product);
        if (!$uploadedProduct) {
            return $this->sendNotOk('Sorry, Invalid Product', '305');
        }

        $commonAddon = CommonAddon::where('title', $uploadedProduct->unit)->first();

        if ($commonAddon) {
            $unitId = $commonAddon->id;
        } else {
            $newCommonAddon = new CommonAddon;
            $newCommonAddon->title = $uploadedProduct->unit;
            $newCommonAddon->status = 'active';
            if ($newCommonAddon->save()) {
                $unitId = $newCommonAddon->id;
            }

        }

        $product = $request->selected_product;

        $existProductOption = ProductAddon::find($product);

        $productOption = new ProductAddon;
        $productOption->common_addon_id = $unitId;
        $productOption->price = $uploadedProduct->price;
        $productOption->code = $uploadedProduct->code;
        $productOption->mrp = $uploadedProduct->mrp;

        $productOption->cake_id = $existProductOption->cake_id;
        if ($productOption->save()) {
            $package = Cake::find($productOption->cake_id);
            $package->title = $uploadedProduct->name;
            $package->save();
        }

        $uploadedProduct->status = "linked";

        if ($uploadedProduct->save()) {
            return $this->sendOk($uploadedProduct, 'Product Option added Successfully', '304');
        }

    }

    public function getImportedItemById($id)
    {
        $item = UploadedProduct::find($id);

        $commonAddon = CommonAddon::where('title', $item->unit)->first();

        $data = [
            'item' => $item,
            'addon' => $commonAddon,

        ];

        // if (!$item) {
        //     return  $this->sendNotOk('Sorry, Invalid Product', '305');
        // }

        return $this->sendOk($data, 'Product Option fetched Successfully', '304');

    }

    public function updateProdutDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'items' => 'required',
            'items.*.item_code' => 'required',

        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        // dd($request->all());

        foreach ($request->items as $item) {

            if (isset($item['mrp'])) {
                $mrpUpdated = ProductAddon::where('code', $item['item_code'])
                ->update(['mrp' => $item['mrp']]);
               // $product_item->mrp = $request->mrp;
            }

            if (isset($item['price'])) {
                $priceUpdated = ProductAddon::where('code', $item['item_code'])
                ->update(['price' => $item['price']]);
               // $product_item->price = $request->price;
            }
            if (isset($item['qty'])) {
                if($item['qty']==0)
                {

                    $priceUpdated = ProductAddon::where('code', $item['item_code'])->first();
                    if(isset($priceUpdated))
                    {
                        $update_status=Cake::where('id',$priceUpdated->cake_id)->update(['status'=>"inactive"]);
                    }

                }

            }
            if (isset($item['item_code'])) {


                    $priceUpdated = ProductAddon::where('code', $item['item_code'])->first();
                    if($priceUpdated==null)
                    {
                        $add_product = new Cake();
                        $add_product->title=$item['name'];
                        $add_product->status="inactive";
                        $add_product->save();
                        $add=new ProductAddon();
                        $add->cake_id=$add_product->id;
                        $add->price=$item['price'];
                        $add->code=$item['item_code'];
                        $add->mrp=$item['mrp'];
                        $add->save();
                    }


            }

        }

            return $this->sendResponse('Product Details updated successfully', 222);


    }

    public function uploadProductOptionPrice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' => 'required|mimes:csv,txt',
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $file = $request->file('csv_file');
        $handle = fopen($file,"r");
        $header = fgetcsv($handle, 0, ',');

        if(in_array('ID',$header) && in_array('NAME',$header) && in_array('CODE',$header) && in_array('BATCH',$header) && in_array('MRP',$header) && in_array('RATE',$header))
        {
            if ($request->file('csv_file')) {
                $path = $request->file('csv_file')->getRealPath();
                $data = Excel::load($path, function ($reader) {
                    $reader->ignoreEmpty();
                })->get();

                if($data->isEmpty())
                {
                    return $this->sendNotOk('Nothing in CSV', 203);
                }

                $products_active = [];
                $items_not_added = [];

                if (!empty($data) && $data->count()) {

                    DB::beginTransaction();
                    try{
                        foreach ($data->toArray() as $row) {
                            if (!empty($row) && $row['id'] != null) {

                                $option = ProductAddon::where('code', $row['id'])->first();

                                if ($option) {
                                    $option->mrp = $row['mrp'];
                                    $option->price = $row['rate'];
                                    $cake = Cake::find($option->cake_id);
                                    if($cake)
                                    {
                                        $cake->status = 'active';
                                        $cake->save();
                                        array_push($products_active, $cake->id);
                                    }
                                    $option->save();
                                }
                                else
                                {
                                    $not_found_data = array_merge($items_not_added, $row);
                                    array_push($items_not_added,$not_found_data);
                                    // return $items_not_added;
                                    // return $not_added_file;
                                }
                            }
                        }

                        $cakes_inactives = Cake::whereNotIn('id',$products_active)->get();
                        //updating other product statuses to inactive
                        foreach($cakes_inactives as $cakes)
                        {
                            $cakes->status = 'inactive';
                            $cakes->save();
                        }
                        DB::commit();
                        $filename = 'CSV_'.date("Y_m_d").'_'.time();
                        if(count($items_not_added)>0)
                        {
                            $not_added_file = Excel::create($filename, function ($excel) use ($items_not_added) {
                                $excel->sheet('mySheet', function ($sheet) use ($items_not_added) {
                                    $sheet->cell('A1', function ($cell) {$cell->setValue('ID');});
                                    $sheet->cell('B1', function ($cell) {$cell->setValue('NAME');});
                                    $sheet->cell('C1', function ($cell) {$cell->setValue('CODE');});
                                    $sheet->cell('D1', function ($cell) {$cell->setValue('MRP');});
                                    $sheet->cell('E1', function ($cell) {$cell->setValue('RATE');});
                                    if (!empty($items_not_added)) {
                                        foreach ($items_not_added as $key => $value) {
                                            $i = $key + 2;
                                            $sheet->cell('A' . $i, $value['id']);
                                            $sheet->cell('B' . $i, $value['name']);
                                            $sheet->cell('C' . $i, $value['code']);
                                            $sheet->cell('D' . $i, $value['mrp']);
                                            $sheet->cell('E' . $i, $value['rate']);
                                        }
                                    }
                                });
                            })->store('xlsx', 'csv_uploads');
                            return $this->sendOk($filename.'.xlsx','Updation Successful, Some details was not found in the database. Please download the file to view the details', 222);
                        }
                        else
                        {
                            return $this->sendResponse('Product Details updated successfully', 200);
                        }
                    }
                    catch(Exception $e)
                    {
                        DB::rollback();
                        return $this->sendNotOk('Uploaded file contains multiple sheets. Please remove extra sheets.', 203);
                    }
                }
            }
        }
        else{
            return $this->sendNotOk('CSV headers should be in the order ID,NAME,CODE,BATCH,MRP,RATE', 206);
        }
    }

    public function addProductTOFavorite($id)
    {

        $cake = Cake::where('status', 'active')
                ->where('id', $id)
                ->first();

        if (!$cake) {
            return $this->sendNotOk('Invalid Cake data', '301');
        }

        $user = JWTAuth::parseToken()->toUser();

        $favorite = FavoriteProduct::where('cake_id',$cake->id)
                                    ->where('user_id', $user->id)
                                    ->first();
        if ($favorite) {
            return $this->sendNotOk('Already added as favorite product', '301');
        }

        $favorite = new FavoriteProduct;
        $favorite->user_id = $user->id;
        $favorite->cake_id = $cake->id;
        $favorite->save();

        return $this->sendOk($cake->toArray(), 'Product added to favorite Successfully', '302');
    }

    public function removeProductFromFavorite($id)
    {
      $cake = Cake::where('status', 'active')
              ->where('id', $id)
              ->first();

      if (!$cake) {
          return $this->sendNotOk('Invalid Cake data', '301');
      }

      $user = JWTAuth::parseToken()->toUser();

      $favorite = FavoriteProduct::where('cake_id',$cake->id)
                                  ->where('user_id', $user->id)
                                  ->first();
      if (!$favorite) {
          return $this->sendNotOk('Product not added to favorite', '301');
      }

      $favorite->delete();

      return $this->sendOk($cake->toArray(), 'Product removed from favorite Successfully', '302');
    }

    public function checkFavorite($id)
    {

        $cake = Cake::where('status', 'active')
                ->where('id', $id)
                ->first();

        if (!$cake) {
            return $this->sendNotOk('Invalid Cake data', '301');
        }

        $user = JWTAuth::parseToken()->toUser();

        $favorite = FavoriteProduct::where('cake_id',$cake->id)
                                    ->where('user_id', $user->id)
                                    ->first();

        if (!$favorite) {
            // return $this->sendNotOk('Product not added to favorite', '301');
            $isFavorite['favorite'] = false;
            return $this->sendOk($isFavorite, 'This product is not favorite', '302');
        }else{
          $isFavorite['favorite'] = true;
          return $this->sendOk($isFavorite, 'This product is favorite', '302');
        }

    }
    
    public function checkBrand($title) {
        $slug = str_slug($title . '-' . str_random(6));
        $brand=Brand::where('title', $title)->first();
        if($brand==null)
        {
            $brand_new = new Brand;
            $brand_new->title = $title;
            $brand_new->image = NULL;
            $brand_new->status = 'active';
            $brand_new->slug = $slug;
            $brand_new->save();
            return $brand_new->id;
        } else {
            return $brand->id;
        }
    }
    public function checkCategory($title) {
        $slug = str_slug($title . '-' . str_random(6));
        $category=Cake_category::where('title', $title)->first();
        
        if($category == NULL) {
            $cake_category = new Cake_category;
            $cake_category->title = $title;
            $cake_category->sorting_order = 1;
            $cake_category->image = NULL;
            $cake_category->status = 'active';
            $cake_category->slug = $slug;
            $cake_category->save();
            return array($cake_category->id);
        } else {
            return array($category->id);
        }
    }
    
    public function checkUnit($title) {
        $unit=CommonAddon::where('title', $title)->first();
        
        if($unit == NULL) {
            $commonAddon = new CommonAddon;
            $commonAddon->title = $title;
            $commonAddon->status = 'active';
            $commonAddon->save();
            return $commonAddon->id;
        } else {
            return $unit->id;
        }
    }

    public function checkProduct($data,  $availableDays){

      //  $slug = str_slug($title . '-' . str_random(6));
       $brand_id = $this->checkBrand($data['brand_name']);
        $product_check=Cake::where('title', $data['name'])->first();
        $product_code=Cake::where('code', $data['code'])->first();
        if($product_code){
            $product_code->title = $data['name'];
            $packageSave= $product_code->save();

        }

        if($product_check==null)
        {
        $package = new Cake;
        $package->title = $data['name'];
        $package->slug = str_slug($data['name'] . '-' . $data['code']);
        $package->image = $data['code'] . '.jpg';
        $package->description = $data['description'] ? $data['description'] : $data['name'];
        $package->status = 'active';
        $package->code = $data['code'];
        $package->type = 'Single';
        $package->available_from = NULL;
        $package->available_to = NULL;
        $package->from_time = NULL;
        $package->to_time = NULL;
        $package->from_time_section = NULL;
        $package->to_time_section = NULL;
        $package->is_popular = 'no';
        $package->price = 0;
        $package->cake_category_id = 0;
        $package->brand_id = $brand_id;
        $packageSaved = $package->save();
        
        if($packageSaved){
            $commonItem = new CommonItem;
            $commonItem->title = $data['name'];
            $commonItem->image = $data['code'] . '.jpg';
            if ($commonItem->save()) {
                $productItem = new ProductItem;
                $productItem->item_id = $commonItem->id;
                $productItem->qty = 1;
                $savedProductItem = $package->item_list()->save($productItem);
            }
            
            $package->available()->attach($availableDays);
            
            
            $category = $this->checkCategory($data['category']);
            $package->categories()->attach($category);
          
        }
        return  $package;
        } else {
            return $product_check;
        }
    }
    
    public function bulkUpdateAvailableDays(Request $request)
    {
        $cakes = Cake::select('id')->get();
        foreach($cakes as $cake) {
            $cake->available()->sync($request->available_days);
        }
        return "ok";
    }
}
