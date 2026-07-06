<?php

namespace App\Http\Controllers;

use Validator;
use Carbon\Carbon;
use App\Cake_category;
use App\Cake;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\SubCategory;
use App\UserType;
use App\Userpermission;
use App\Brand;
use JWTAuth;
use App\Branch;
use Illuminate\Support\Facades\Log;

class CakeCategoryController extends ApiBaseController
{
    /**
     *  Display All active cake categories
     *URL: http://localhost:8003/api/listAllCakeCategory
     * METHOD: get
     *
     * JSON Input format
     *
     *
     *
     *
     * 
     * @return \Illuminate\Http\Response
     */
    public function listAllCakeCategory(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $cake_category = Cake_category::has('products')
            ->select('id', 'branch_id', 'title', 'image')->orderBy('sorting_order', 'ASC')
            ->with('branch')
            ->where('country_code_id', $country_code_id)
            ->where('status', 'active')->get();
        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }
    
    public function listAllCakeCategoryNew($store_id, Request $request)
    {
        Log::info("menu categories type " . $request->type);
        $branch = Branch::query()->with('city')->findOrFail($store_id);
        $countryId = $branch->city->country_id;
        
        // $cake_category = Cake_category::select('id', 'branch_id', 'title','title_ar', 'image','app_type')->orderBy('sorting_order', 'ASC')
        //     ->with('branch')
        //     ->where('country_code_id', $countryId)
        //     ->where('status', 'active')
        //     ->where('app_type',"Fitness")
        //     ->get();

        $cake_category = Cake_category::select('id', 'branch_id', 'title','title_ar', 'image','app_type')
            ->orderBy('sorting_order', 'ASC')
            ->with('branch')
            ->where('country_code_id', $countryId)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('app_type', 'Fitness')
                      ->orWhereNull('app_type');
            })
            ->get();
        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }

    public function viewcategories()
    {
        $cake_category = Cake_category::where('status', 'active')
            ->where(function ($query) {
                $query->where('app_type', 'Fitness')
                      ->orWhereNull('app_type');
            })
            ->get();
        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');

    }
    public function edulistAllCakeCategoryNewedu($store_id, Request $request)
    {
        Log::info("menu categories type " . $request->type);
        $branch = Branch::query()->with('city')->findOrFail($store_id);
        $countryId = $branch->city->country_id;
        
        $cake_category = Cake_category::select('id', 'branch_id', 'title','title_ar', 'image','app_type')->orderBy('sorting_order', 'ASC')
            ->with('branch')
            ->where('country_code_id', $countryId)
            ->where('status', 'active')
            ->where('app_type','Education')
            ->get();
        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }



    public function listAllProductCategory($id)
    {
        if ($id == "home") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id', 'title', 'image')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('status', 'active')
                ->take(9)
                ->get();
        } elseif ($id == "all") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id',  'title', 'image')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('status', 'active')->get();
        } else {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id',  'title', 'image')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('status', 'active')->get();
        }



        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }
    
    public function listAllProductCategoryNew($id, $store_id, Request $request)
    {
        Log::info("featured categories type " . $request->type);
        $branch = Branch::query()->with('city')->findOrFail($store_id);
        $countryId = $branch->city->country_id;
        if ($id == "home") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id', 'title', 'title_ar', 'image','app_type')
                ->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('status', 'active')
                ->where('country_code_id', $countryId)
                ->where(function($query) use ($request) {
                    $query->whereNull('app_type')
                          ->orWhere('app_type', "Fitness");
                })
                ->take(9)
                ->get();
        } elseif ($id == "all") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id', 'title','title_ar', 'image','app_type')
                ->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('country_code_id', $countryId)
                ->where('status', 'active')
                ->where(function($query) use ($request) {
                    $query->whereNull('app_type')
                          ->orWhere('app_type', "Fitness");
                })
                ->get();
        } else {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id', 'title','title_ar', 'image','app_type')
                ->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('country_code_id', $countryId)
                ->where('status', 'active')
                ->where(function($query) use ($request) {
                    $query->whereNull('app_type')
                          ->orWhere('app_type', "Fitness");
                })
                ->get();
        }



        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }

    public function listAllProductCategoryNewedu($id, $store_id, Request $request)
    {
        Log::info("featured categories type " . $request->type);
        $branch = Branch::query()->with('city')->findOrFail($store_id);
        $countryId = $branch->city->country_id;
        if ($id == "home") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id', 'title', 'title_ar', 'image','app_type')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('status', 'active')
                ->where('country_code_id', $countryId)
                ->where('app_type',"Education")
                ->take(9)
                ->get();
        } elseif ($id == "all") {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id',  'title','title_ar', 'image','app_type')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('country_code_id', $countryId)
                ->where('status', 'active')
                ->where('app_type',"Education")
                ->get();
        } else {
            $cake_category = Cake_category::doesnthave('category')
                ->select('id', 'branch_id',  'title','title_ar', 'image','app_type')->orderBy('sorting_order', 'ASC')
                ->with('branch')
                ->where('country_code_id', $countryId)
                ->where('status', 'active')
                ->where('app_type',"Education")
                ->get();
        }



        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }

    public function featuredCategoriesWithProducts($layout)
    {
        if ($layout == "1") {
            $featured_categories = Cake_category::has('getActiveProducts')
                ->with('getActiveProducts')
                ->with('getActiveProducts.addons')
                ->select('id', 'title', 'image')->orderBy('sorting_order', 'ASC')
                ->where('featured', 'yes')
                ->where('layout', '1')
                ->where('status', 'active')
                //->take(8)
                ->get();
        } elseif ($layout == "2") {
            $featured_categories = Cake_category::has('getActiveProducts')
                ->with('getActiveProducts')
                ->with('getActiveProducts.addons')
                ->select('id', 'title', 'image')->orderBy('sorting_order', 'ASC')
                ->where('featured', 'yes')
                ->where('layout', '2')
                ->where('status', 'active')
                ->get();
        } else {
            $featured_categories = Cake_category::has('getActiveProducts')
                ->with('getActiveProducts')
                ->with('getActiveProducts.addons')
                ->select('id', 'title', 'image')->orderBy('sorting_order', 'ASC')
                ->where('featured', 'yes')
                ->where('layout', '1')
                ->where('status', 'active')
                //->take(8)
                ->get();
        }

        $featured_categories = json_decode($featured_categories);
        foreach ($featured_categories as $featured_category) {
            foreach ($featured_category->get_active_products as $get_active_product) {
                $interMediate = $get_active_product->addons;
                if (isset($interMediate[0])) {

                    $get_active_product->price = $interMediate[0]->price;
                    $get_active_product->mrp = $interMediate[0]->mrp;
                }
            }
            // return $get_active_product->price;
        }


        // if ($featured_categories->isEmpty()) {
        if (!isset($featured_categories[0]->get_active_products[0]->id)) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($featured_categories, 'Food categories fetched Successfully', '304');
    }


    public function listProductSubCategory($id)
    {
        // $cake_category = Cake_category::select('id', 'title', 'image')
        // ->orderBy('sorting_order', 'ASC')
        // ->where('status', 'active')
        // ->where('status', 'active')
        // ->get();

        $category = Cake_category::find($id);
        if (!$category) {
            return  $this->sendNotOk('Invalid Category', '305');
        }

        $cake_category =  $category->sub_category;

        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('No Categories Added', '305');
        }

        return  $this->sendOk($cake_category, 'Food categories fetched Successfully', '304');
    }



    public function SearchCategory(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',



        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $cake_category = Cake_category::select('id', 'title', 'image')
            ->where('status', 'active')
            ->where('title', 'like', "%{$request->title}%")
            ->get();

        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('There is no Categories', '305');
        }

        return  $this->sendOk($cake_category, 'Categories fetched Successfully', '304');
    }


    public function SearchCategoryWithImmediateParent(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'title' => 'required|max:255|string',



        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $cake_category = Cake_category::with('category')
            ->select('id', 'title', 'image')
            ->where('status', 'active')
            ->where('title', 'like', "%{$request->title}%")
            ->get();

        if ($cake_category->isEmpty()) {

            return  $this->sendNotOk('There is no Categories', '305');
        }

        return  $this->sendOk($cake_category, 'Categories fetched Successfully', '304');
    }

    public function SearchCategoryProductBrand($query)
    {


        $categories = Cake_category::doesnthave('category')
            // ->with('category')
            ->select('id', 'title', 'image', 'slug')
            ->where('status', 'active')
            ->where('title', 'like', "%{$query}%")
            ->get();

        $products = Cake::select('id', 'title', 'image', 'slug')
            ->with('categories')
            ->where('status', 'active')
            ->where('title', 'like', "%{$query}%")
            ->get();

        $brands = Brand::select('id', 'title', 'image', 'slug')
            ->where('status', 'active')
            ->where('title', 'like', "%{$query}%")
            ->get();

        $data['categories'] = $categories;
        $data['products'] = $products;
        $data['brands'] = $brands;

        // if ($cake_category->isEmpty()) {
        //
        //     return  $this->sendNotOk('There is no Categories', '305');
        // }

        return  $this->sendOk($data, 'Search data fetched Successfully', '304');
    }



    public function SearchCategoryWithParents($id)
    {


        $cake_category = Cake_category::with('parent_category')
            ->select('id', 'title')
            ->where('status', 'active')
            ->find($id);

        if (!$cake_category) {

            return  $this->sendNotOk('There is no Categories', '305');
        }

        return  $this->sendOk($cake_category, 'Categories fetched Successfully', '304');
    }




    /**
     *Display All active cakes
     *URL: http://localhost:8003/api/listCakesByCategory/{id}
     * METHOD: get
     *
     * JSON Input format
     *
     *
     *  {

		"id" : "2"

	    }
     *
     * @return \Illuminate\Http\Response
     */
    public function listCakesByCategory($id)
    {
        $to = Carbon::now();
        $today =  $to->toDateString();
        $day = $to->format('l');
        // $cake = Cake::whereHas('available', function ($query) use($day) {
        //     $query->where('Day',  $day);
        // })->get();
        $current_time  = date("H:i");


        //  return $current_time;
        $cake_category = Cake_category::find($id);
        if (!$cake_category) {

            return  $this->sendNotOk('Invalid Category', '305');
        }


        $cakes = Cake::select('id', 'title', 'image', 'description', 'cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section')

            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                }
            ])
            // ->where(function ($query) use ($id, $today, $day) {
            //     $query->where('cake_category_id', $id)->whereHas('available', function ($query) use ($day) {
            //         $query->where('Day',  $day);
            //     })
            //         ->where('status', 'active')
            //         ->whereDate('available_from', '<=', $today)
            //         ->whereDate('available_to', '>=', $today);
            // })
            // ->orWhere(function ($query) use ($id, $today, $day) {
            //     $query->where('cake_category_id', $id)->whereHas('available', function ($query) use ($day) {
            //         $query->where('Day',  $day);
            //     })
            //         ->where('status', 'active')
            //         ->where(function ($query) {
            //             $query->whereNull('available_from')
            //                 ->orWhere('available_from', '00-00-0000');
            //         })
            //         ->where(function ($query) {
            //             $query->whereNull('available_to')
            //                 ->orWhere('available_to', '00-00-0000');
            //         });
            //     // ->orWhere('available_from','00-00-0000');
            // })
            // ->orWhere(function ($query) use ($id, $today, $day) {
            //     $query->where('cake_category_id', $id)->whereHas('available', function ($query) use ($day) {
            //         $query->where('Day',  $day);
            //     })
            //         ->where('status', 'active')
            //         ->where(function ($query) {
            //             $query->whereNull('available_from')
            //                 ->orWhere('available_from', '00-00-0000');
            //         })
            //         ->where(function ($query) use ($id, $today) {
            //             $query->whereDate('available_to', '>=', $today);
            //         });
            //     // ->orWhere('available_from','00-00-0000');
            // })

            // ->orWhere(function ($query) use ($id, $today, $day) {
            //     $query->where('cake_category_id', $id)->whereHas('available', function ($query) use ($day) {
            //         $query->where('Day',  $day);
            //     })
            //         ->where('status', 'active')
            //         ->whereDate('available_from', '<=', $today)
            //         ->where(function ($query) {
            //             $query->whereNull('available_to')
            //                 ->orWhere('available_to', '00-00-0000');
            //         });
            //     // ->orWhere('available_from','00-00-0000');
            // })

            ->where('status', 'active')
            ->where('cake_category_id', $cake_category->id)
            ->orderByRaw("FIELD(is_popular , 'yes', 'no') ASC")



            //    ->orderBy('created_at', 'DESC')
            ->get();

        if ($cakes->isEmpty()) {

            return  $this->sendNotOk('No Cakes Under this category', '305');
        }
        // $filtered = $cakes->reject(function ($cake) {
        //     // dump($cake->status == "inactive" );
        //     return $cake->status === "inactive";
        // });


        // $filtered2 = $filtered->reject(function ($filtered) use ($current_time) {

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



        //     //return $filtered->status ==="inactive";
        // })->values();
        // foreach ($filtered2 as $product1) {
        //     $interMediate = $product1->addons;
        //     if (isset($interMediate[0])) {

        //         $product1->price = $interMediate[0]->price;
        //     }

        // return $product1->price;


        // }
        // return $filtered2;
        if ($cakes->isEmpty()) {
            return  $this->sendNotOk('No Active Cakes Under this category', '308');
        }

        return  $this->sendOk($cakes, 'Cakes fetched Successfully', '304');
    }

    public function listProductByCategoryAndBrand($category_id, $brand_id)
    {
        $cake_category = Cake_category::find($category_id);
        if (!$cake_category) {

            return  $this->sendNotOk('Invalid Category', '305');
        }

        $categoryId = $cake_category->id;

        $cakes =  $cake_category->getProducts()
            ->where('status', 'active')
            ->where('brand_id', $brand_id)
            ->paginate(20)
            ->toArray();


        // $cakes = Cake::whereHas('categories', function($q)use ($categoryId) {

        //       $q->where('cake_categories.id',$categoryId);
        //   })

        // ->select('id', 'title', 'image', 'description', 'cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section')
        //  ->with([
        //         'addons.addon_details' => function ($q) {
        //             $q->select('id','title');
        //         },
        //     ])
        //     ->where('status', 'active')
        //     ->paginate(20)->toArray();

        if (empty($cakes['data'])) {

            return  $this->sendNotOk('No Products Under this category', '305');
        }
        return  $this->sendOk($cakes, 'Cakes fetched Successfully', '304');
    }

    public function listProductByCategoryAndSort($category_id, $sort_type)
    {

        $cake_category = Cake_category::find($category_id);
        if (!$cake_category) {

            return  $this->sendNotOk('Invalid Category', '305');
        }

        $categoryId = $cake_category->id;

        if ($sort_type == 'a-z') {
            $cakes =  $cake_category->getProducts()
                ->with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->where('status', 'active')
                ->orderBy('title', 'ASC')
                ->paginate(20)
                ->toArray();
        } elseif ($sort_type == 'z-a') {
            $cakes =  $cake_category->getProducts()
                ->with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->where('status', 'active')
                ->orderBy('title', 'DESC')
                ->paginate(20)
                ->toArray();
        } elseif ($sort_type == 'popular') {
            $cakes =  $cake_category->getProducts()
                ->with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->where('status', 'active')
                ->orderBy('title', 'asc')
                ->paginate(20)
                ->toArray();
        } elseif ($sort_type == 'newest') {
            $cakes =  $cake_category->getProducts()
                ->with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->paginate(20)
                ->toArray();
        } else {
            $cakes =  $cake_category->getProducts()
                ->with([
                    'addons.addon_details' => function ($q) {
                        $q->select('id', 'title');
                    },
                ])
                ->where('status', 'active')
                ->orderBy('title', 'asc')
                ->paginate(20)
                ->toArray();
        }



        if (empty($cakes['data'])) {

            return  $this->sendNotOk('No Products Under this category', '305');
        }
        return  $this->sendOk($cakes, 'Cakes fetched Successfully', '304');
    }


    public function listProductByCategory(Request $request, $id)
    {
        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return  $this->sendNotOk('Invalid Category', '305');
        }
        
        $token = $request->bearerToken();
        // return $token;
        if($token != ''){
          $user = JWTAuth::parseToken()->toUser();
          $mainquery =  $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ]);

            
           
            $cakes = $mainquery->where('cakes.status', 'active')
            ->paginate(20)
            ->toArray();
        } else {
            $mainquery = $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ]);

            

            $cakes = $mainquery->where('cakes.status', 'active')
            ->paginate(20)
            ->toArray();
        }

        if (empty($cakes['data'])) {

            return  $this->sendNotOk('No Products Under this category', '305');
        }
        return  $this->sendOk($cakes, 'Cakes fetched Successfully', '304');
    }
    
    public function products(Request $request, $id, $branchId)
    {
        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return  $this->sendNotOk('Invalid Category', '305');
        }
        
        $token = $request->bearerToken();
        // return $token;
        if($token != ''){
          $user = JWTAuth::parseToken()->toUser();
          $mainquery =  $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ]);
            // ->with(['addons.carts'=>function($query) use($user){
            //     // $query->select('id');
            //     $query->where('user_id', $user->id)->select('quantity','user_id');
            //   }]);

            if($branchId){
                $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id');
                $mainquery->where('product_stores.branch_id', $branchId);
            }
           
            $cakes = $mainquery->where('cakes.status', 'active')
            ->paginate(10)
            ->toArray();
        } else {
            $mainquery = $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ]);

            if($branchId){
                $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id');
                $mainquery->where('product_stores.branch_id', $branchId);
            }

            $cakes = $mainquery->where('cakes.status', 'active')
            ->paginate(10)
            ->toArray();
        }

        if (empty($cakes['data'])) {
            return  $this->sendNotOk('No Products Under this category', '305');
        }
        return  $this->sendOk($cakes, 'Cakes fetched Successfully', '304');
    }


    /**
     * Display a listing of the resource. - Cake category
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesList
     * METHOD: GET
     *
     */
    public function cakeCategoriesList()
    {

        $cake_category = Cake_category::orderBy('sorting_order', 'ASC')->paginate(30)->toArray();
        return  $this->sendOk($cake_category, 'Cake Category fetched Successfully', '304');
    }

    public function foodCategoriesList(Request $request)
    {
        $country_code_id = $request->country_id ? $request->country_id : 0;
        $cake_category = Cake_category::
            where('country_code_id', $country_code_id)
            ->where('app_type',$request->app_type)
            ->orderBy('sorting_order', 'ASC')->doesnthave('category')->paginate(30)->toArray();
        return  $this->sendOk($cake_category, 'Cake Category fetched Successfully', '304');
    }


    public function foodCategoriesbyID($id)
    {
        $subCategory = Cake_category::whereHas('category', function ($q) use ($id) {
            //  $q->where('title','like', '%'.$destination_id);
            $q->where('sub_categories.parent_id', $id);
        })->get();
        if ($subCategory->isEmpty()) {
            return $this->sendNotOk('No Categories', 454);
        }

        return $this->sendOk($subCategory, 'fetched successfully', 454);
    }



    /**
     * Display a listing of the resource. - Cake category List
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesSelectList
     * METHOD: GET
     *
     */
    public function cakeCategoriesSelectList()
    {

        $cake_category_list = Cake_category::all();
        if ($cake_category_list) {
            return  $this->sendOk($cake_category_list, 'Cake Category fetched Successfully', '304');
        }

        return  $this->sendNotOk('No Cake category Under this category', '308');
    }



    /**
     * Display a listing of the resource. - Cake category List
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesShow/{id}
     * METHOD: GET
     *
     */
    public function cakeCategoriesShow($id)
    {

        $cakeCategory = Cake_category::with('category')->find($id);

        if ($cakeCategory) {

            $parentCategories = $this->listFullSub($id);


            $cakeCategory->parents =  $parentCategories;

            // return $cakeCategory;

            return  $this->sendOk($cakeCategory, 'Cake Category fetched Successfully', '304');
        }

        return  $this->sendNotOk('No  Cake category found', '308');
    }


    /**
     * Delete. - Cake category
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesDestroy/{id}
     * METHOD: GET
     *
     */
    public function cakeCategoriesDestroy($id)
    {
        $cakeCategory = Cake_category::find($id);
        if (!$cakeCategory) {
            return  $this->sendNotOk('There is no Cake category', '308');
        }

        //   return  $cakeCategory->products;
        if ($cakeCategory->sub_category->isNotEmpty() || $cakeCategory->products->isNotEmpty()) {
            return  $this->sendNotOk('Unable to perform the operation', '308');
        } else {
            $deleted = $cakeCategory->delete();
        }


        if ($deleted) {
            return  $this->sendResponse('food Category deleted Successfully', '304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request', '309');
    }



    /**
     * Cake category store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesStore
     * METHOD: GET
     *JSON INPUT FORMAT

            {

                "title": local-lyf,

                "status": "active",
                "image" : "sample.jpg",
            }

     */
    public function cakeCategoriesStore(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'title'                         => 'required|max:255|string',
            'title_ar'                         => 'required|max:255|string',
            'sorting_order'                         => 'required',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'required|in:active,inactive',
            'featured'        => 'required|string',
			'app_type'        => 'required|string',


        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','package_categories')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        

        $cake_category = new Cake_category;
        $cake_category->title = $request->title;
        $cake_category->title_ar = $request->title_ar;
        $cake_category->sorting_order = $request->sorting_order;
        $cake_category->app_type = $request->app_type;
		$cake_category->start_date = $request->start_date;
        $cake_category->end_date = $request->end_date;
        // if ($request->has('image'))  {
        //     $file = $request->file('image');
        //     $fileName = time() . '.' . $file->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/images/cake_category/", $fileName);
        //     $cake_category->image = "images/cake_category/$fileName";
        // }
        $cake_category->image = $request->image;
		$cake_category->image_h = $request->image_h;
        $cake_category->status = $request->status;
        $cake_category->slug = $request->slug;
        $cake_category->country_code_id = $request->country_code_id ? $request->country_code_id : 3;
		
        $saved = $cake_category->save();

        //  return $request->sub_categories;
        if ($request->sub_categories) {
            $completeSubCategories = $request->sub_categories;
            $cake_category->category()->attach($completeSubCategories);



            // $counter = 0;
            // foreach ($completeSubCategories as $key => $subCategory) {
            //     if ($counter == count($completeSubCategories) - 1) {
            //         $cake_category->category()->attach($subCategory);
            //      } else {
            //         $exsitCategory = Cake_category::find($subCategory);

            //         if ($exsitCategory) {
            //             $exsitCategory->category()->attach($subCategory[$key+1]);
            //         }
            //     }

            //     $counter = $counter + 1;
            // }
        } else {


            $modelSubCategory = new SubCategory;
            $modelSubCategory->parent_id = 0;
            $modelSubCategory->child_id = $cake_category->id;
            $modelSubCategory->save();
        }



        if ($saved) {
            return  $this->sendOk($cake_category, 'Food Category Added Successfully', '304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request', '308');
    }


    /**
     * Cake category Update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/cakeCategoriesUpdate/{id}
     * METHOD: GET
     *JSON INPUT FORMAT

            {

                "title": local-lyf,

                "status": "active",
                "image" : "sample.jpg",
            }

     */
    public function cakeCategoriesUpdate(Request $request, $id)
    {

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','package_categories')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
        // return $request->all();
        $validator = Validator::make($request->all(), [

            'title'                         => 'max:255|string',
            'title_ar'                         => 'max:255|string',
            'image' => ['regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'in:active,inactive',
            'slug'        => 'max:255|string',
            'featured'        => 'string',
			'app_type'        => 'required|string',


        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }
        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return  $this->sendNotOk('Invalid ID', '304');
        }

        $slugexist = Cake_category::select('id')->where('slug', '=', $request->slug)->where('id', '!=', $id)->count();
        if ($slugexist > 0) {
            return  $this->sendNotOk('Slug Already exist', '308');
        }

        if (isset($request->title)) {
            $cake_category->title = $request->title;
        }
        if (isset($request->title_ar)) {
            $cake_category->title_ar = $request->title_ar;
        }
        if ($request->has('image'))  {
            // $file = $request->file('image');
            // $fileName = time() . '.' . $file->getClientOriginalExtension();
            // $request->file('image')->storeAs("public/images/cake_category/", $fileName);
            // $cake_category->image = "images/cake_category/$fileName";
            $cake_category->image = $request->image;
        }
		if ($request->has('image_h'))  {
            $cake_category->image_h = $request->image_h;
        }
        if (isset($request->status)) {
            $cake_category->status = $request->status;
        }
        if (isset($request->sorting_order)) {
            $cake_category->sorting_order = $request->sorting_order;
        }
        if (isset($request->slug)) {
            $cake_category->slug = $request->slug;
        }
        if (isset($request->featured)) {
            $cake_category->featured = $request->featured;
        }
        if (isset($request->layout)) {
            $cake_category->layout = $request->layout;
        }
        if (isset($request->app_type)) {
            $cake_category->app_type = $request->app_type;
        }
        if (isset($request->country_code_id)) {
            $cake_category->country_code_id = $request->country_code_id;
        }
		if (isset($request->start_date)) {
            $cake_category->start_date = $request->start_date;
        }
        if (isset($request->end_date)) {
            $cake_category->end_date = $request->end_date;
        }
        $saved = $cake_category->save();

        if ($saved) {

            if ($request->category_deleted == true) {
                $modelSubCategory = SubCategory::where('child_id', $cake_category->id)
                    ->where('parent_id', $request->parent_id)->first();
                if ($modelSubCategory->delete()) {
                    if ($request->sub_categories) {
                        $completeSubCategories = $request->sub_categories;
                        $cake_category->category()->attach($completeSubCategories);



                        // $counter = 0;
                        // foreach ($completeSubCategories as $key => $subCategory) {
                        //     if ($counter == count($completeSubCategories) - 1) {
                        //         $cake_category->category()->attach($subCategory);
                        //      } else {
                        //         $exsitCategory = Cake_category::find($subCategory);

                        //         if ($exsitCategory) {
                        //             $exsitCategory->category()->attach($subCategory[$key+1]);
                        //         }
                        //     }

                        //     $counter = $counter + 1;
                        // }
                    } else {


                        $modelSubCategory = new SubCategory;
                        $modelSubCategory->parent_id = 0;
                        $modelSubCategory->child_id = $cake_category->id;
                        $modelSubCategory->save();
                    }
                }
            } else {
                if ($request->sub_categories) {
                    $completeSubCategories = $request->sub_categories;
                    $cake_category->category()->attach($completeSubCategories);



                    // $counter = 0;
                    // foreach ($completeSubCategories as $key => $subCategory) {
                    //     if ($counter == count($completeSubCategories) - 1) {
                    //         $cake_category->category()->attach($subCategory);
                    //      } else {
                    //         $exsitCategory = Cake_category::find($subCategory);

                    //         if ($exsitCategory) {
                    //             $exsitCategory->category()->attach($subCategory[$key+1]);
                    //         }
                    //     }

                    //     $counter = $counter + 1;
                    // }
                } else {


                    // $modelSubCategory = new SubCategory;
                    // $modelSubCategory->parent_id = 0;
                    // $modelSubCategory->child_id = $cake_category->id;
                    // $modelSubCategory->save();
                }
            }

            return  $this->sendOk($cake_category, 'Food Category Updated Successfully', '304');
        }

        return  $this->sendNotOk('We Cannot Process Your Request', '308');
    }


    /*
    *Cake category status update
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/v1/cakeCategoriesStatusUpdate/{id}
    * METHOD: GET
    *JSON INPUT FORMAT

           {


               "status": "active",

           }

    */
    public function cakeCategoriesStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [


            'status'        => 'in:active,inactive',


        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }
        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return  $this->sendNotOk('Invalid ID', '304');
        }

        $cake_category->status = $request->status;
        $saved = $cake_category->save();

        if ($saved) {
            return  $this->sendOk($cake_category, 'Cake Category status Updated Successfully', '309');
        }

        return  $this->sendNotOk('We Cannot Process Your Request', '308');
    }



    /**
     * Display the specified resource.
     *
     * @param  \App\Cake_category  $cake_category
     * @return \Illuminate\Http\Response
     */
    public function listAllSubCategory()
    {
        $category = 2;
        $subCategory = Cake_category::whereHas('category', function ($q) use ($category) {
            //  $q->where('title','like', '%'.$destination_id);
            $q->where('sub_categories.parent_id', $category);
        })->get();
        return $subCategory;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Cake_category  $cake_category
     * @return \Illuminate\Http\Response
     */
    public function listSubCategoryByCategory($id)
    {

        $subCategory = Cake_category::whereHas('category', function ($q) use ($id) {
            //  $q->where('title','like', '%'.$destination_id);
            $q->where('sub_categories.parent_id', $id);
        })->get();
        if ($subCategory->isEmpty()) {
            return $this->sendNotOk('No Categories', 454);
        }

        return $this->sendOk($subCategory, 'fetched successfully', 454);

        //return $subCategory;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Cake_category  $cake_category
     * @return \Illuminate\Http\Response
     */
    public function listAllMainCategory(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $subCategory = Cake_category::doesnthave('category')->
        where('country_code_id', $country_code_id)->get();
        if ($subCategory->isEmpty()) {
            return $this->sendNotOk('No Categories', 454);
        }

        return $this->sendOk($subCategory, 'fetched successfully', 454);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Cake_category  $cake_category
     * @return \Illuminate\Http\Response
     */
    public function listFullSub($id)
    {
        $cakeCategory = Cake_category::find($id);

        //  return $cakeCategory->sub_category;
        $full = [];



        function sample($id, $full)
        {


            $cakeCategory = Cake_category::find($id);

            // $cakeCategory->category[0]->title;
            if (isset($cakeCategory->category)) {
                foreach ($cakeCategory->category as $value) {
                    // echo $value->title;
                    array_push($full, $value->title);

                    if ($value->id == 0) {
                        break;
                    } else {
                        $full =  sample($value->id, $full);
                    }
                }
            }

            return $full;
        }




        $complete =   sample($id, $full);
        $reversed = array_reverse($complete);
        return $reversed;
    }




    public function listProductBySearch(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'title'                         => 'required|max:255|string',



        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $cakes =  Cake::select('id', 'title', 'image')
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ])

            ->with([
                'categories' => function ($q) {
                    $q->select('title')
                        ->orderBy('product_product_categories.id', 'DESC');
                },
            ])
            ->where('title', 'like', "%{$request->title}%")
            ->where('status', 'active')
            ->orderBy('title', 'ASC')
            ->paginate(20)
            ->toArray();




        if (empty($cakes['data'])) {

            return  $this->sendNotOk('Sorry, no results found!', '305');
        }
        return  $this->sendOk($cakes, 'Products fetched Successfully', '304');
    }
    
    public function searchProduct(Request $request)
    {
        Log::info("serach type " . $request->type);
        $validator = Validator::make($request->all(), [

            'title'                         => 'required|max:255|string',
            'store_id' => 'required|integer'


        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }
        
        $store = Branch::with(['city', 'city.country'])->find($request->store_id);
        
        $to = Carbon::now()->setTimezone($store->city->country->time_zone);
        $today =  $to->toDateString();
        $day = $to->format('l');
        $current_time = $to->format('H:i');
        
        $mainquery =  Cake::with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ])
            ->with([
                'categories' => function ($q) {
                    $q->select('title')
                        ->orderBy('product_product_categories.id', 'DESC');
                },
            ]);

            if($request->store_id){
                $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id');
                $mainquery->where('product_stores.branch_id', $request->store_id);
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
           
            $cakes = $mainquery
            ->where('title', 'like', "%{$request->title}%")
            ->where('cakes.status', 'active')
            ->orderBy('cakes.title', 'ASC')
            ->paginate(20)
            ->toArray();

        if (empty($cakes['data'])) {
            return  $this->sendNotOk('There is no active dishes', '301');
        }
        return  $this->sendOk($cakes, 'dishes fetched Successfully', '302');
    }

    public function store_allProducts()
    {

        $user = JWTAuth::parseToken()->toUser();

        $store = $user->user_store->store->id;

        $cakes =  Cake::with([

            'addons',

            'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
            },

            // 'product_store'=> function ($q) use ($store) {
            //     $q->where('branch_id',$store);
            // }
        ])
            ->has('addons')

            // ->whereHas('addons', function($q) use ($store){
            //     $q->where('store_id',$store);
            // })

            // ->whereHas('product_store', function($q) use ($store){
            //     $q->where('branch_id',$store);
            // })

            ->get();

        // $cakes = ProductStore::where('branch_id',$store)->get();

        // $cakes = Cake::whereHas('categories', function($q)use ($categoryId) {

        //       $q->where('cake_categories.id',$categoryId);
        //   })

        // ->select('id', 'title', 'image', 'description', 'cake_category_id', 'is_popular', 'price', 'available_from', 'available_to', 'from_time', 'from_time_section', 'to_time', 'to_time_section')
        //  ->with([
        //         'addons.addon_details' => function ($q) {
        //             $q->select('id','title');
        //         },
        //     ])
        //     ->where('status', 'active')
        //     ->paginate(20)->toArray();

        if ($cakes->isEmpty()) {

            return  $this->sendNotOk('No Products Found', '305');
        }
        return  $this->sendOk($cakes, 'Products fetched Successfully', '304');
    }

    public function store_listProductBySearch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'                         => 'required|max:255|string',
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        $cakes =  Cake::with([

            'addons',

            'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
            },
        ])
            ->has('addons')
            ->where('title', 'like', "%{$request->title}%")
            ->limit(20)
            ->get();

        if ($cakes->isEmpty()) {

            return  $this->sendNotOk('No Products Found', '305');
        }
        return  $this->sendOk($cakes, 'Products fetched Successfully', '304');
    }

    public function listFiveProductUnderCategory($id)
    {
        $cake_category = Cake_category::find($id);

        if (!$cake_category) {
            return  $this->sendNotOk('Invalid Category', '305');
        }

        $products = Cake::whereHas('category', function ($query) use($id) {
                    $query->where('id', $id);
                    })->where('status', 'active')->take(5)->get();

        return  $this->sendOk($products->toArray(),'products fetched Successfully', '200');
    }
    
    public function listCakesByCategoryAndStore1(Request $request, $id, $branchId)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language ?? 'en';
        // $user_gender = $user->userprofile->gender;
        $store = Branch::with(['city', 'city.country'])->find($branchId);
        
        $to = Carbon::now()->setTimezone($store->city->country->time_zone);
        $today =  $to->toDateString();
        $day = $to->format('l');
        $current_time = $to->format('H:i');

        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return  $this->sendNotOk('Invalid Category', '305');
        }
        
        $mainquery = $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
            ]);
            
            $mainquery->with('available', 'categories');
            
            if($branchId){
                $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id');
                $mainquery->where('product_stores.branch_id', $branchId);
            }
            
            $mainquery->where(function ($query) use ($today) {
                // $query->whereHas('available', function ($query) use ($day) {
                //     $query->where('Day',  $day);
                // })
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
            
            if($request->package_type == 'free') {
                $mainquery->where('cakes.free', $request->package_type);
            }
            
            if($request->package_type == 'free') {
                $mainquery->where('cakes.free', $request->package_type);
            }
            
            if(isset($request->buddy_count)) {
                if($request->buddy_count == '1-1') {
                    $mainquery->where('cakes.buddies', 0);
                } else {
                    $buddy_count = explode('-', $request->buddy_count); 
                    $mainquery->whereBetween('buddies', [$buddy_count[0], $buddy_count[1]]);
                }
            }
            
            
            if($request->sessions) {
                $sessions = explode('-', $request->sessions); 
                $mainquery->whereBetween('sessions', [$sessions[0], $sessions[1]]);
            }

             if ($request->price) {
                  $priceRange = explode('-', $request->price);

                  $mainquery->whereHas('addons', function ($query) use ($priceRange) {
                     $query->whereBetween('price', [$priceRange[0], $priceRange[1]]);
                  });
              }

            $cakes = $mainquery->where('cakes.status', 'active')->where('free',  '<>', 'promo')
            
            // ->where('gender', isset($user_gender) ?  $user_gender : 'male')
            ->orderBy('weight', 'desc')
            ->paginate(10)
            ->toArray();

        if (empty($cakes['data'])) {
            $berror3 = $this->getTranslations($page_id = 'page12', $label = 'berror3', $lang) ?? 'No Products Under this category';
            return  $this->sendNotOk($berror3, '305');
        }
        return  $this->sendOk($cakes, 'packages vvv test', '304');
    }

    public function listCakesByCategoryAndStore2(Request $request, $id, $branchId)
    {
        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language ?? 'en';
        $store = Branch::with(['city', 'city.country'])->find($branchId);

        if (!$store) {
            return $this->sendNotOk('Invalid Store', '305');
        }
        
        $to = Carbon::now()->setTimezone($store->city->country->time_zone);
        $today = $to->toDateString();
        $day = $to->format('l');
        $current_time = $to->format('H:i');

        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return $this->sendNotOk('Invalid Category', '305');
        }
        
        $mainquery = $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
                'available',
                'categories'
            ])
            ->where(function ($query) use ($user) {
                $query->whereNull('cakes.user_id')
                      ->orWhere('cakes.user_id', $user->id);
            });

        if ($branchId) {
            $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id')
                      ->where('product_stores.branch_id', $branchId);
        }

        $mainquery->where(function ($query) use ($today) {
            $query->whereBetween('available_from', [$today, '9999-12-31'])
                  ->orWhereNull('available_from');
        });

        $mainquery->where(function ($query) use ($current_time) {
            $query->whereBetween('from_time', [$current_time, '23:59'])
                  ->orWhereNull('from_time');
        });

        $mainquery->whereHas('available', function ($query) use ($day) {
            $query->where('Day', $day);
        });

        if ($request->type == "global") {
            $global_menu_count = Cake::where('global_menu', 'yes')
                ->where('country_code_id', $store->city->country_id)
                ->count();
            
            if ($global_menu_count > 0) {
                $mainquery->where('cakes.global_menu', 'yes');
            }
        } else {
            $mainquery->where('cakes.global_menu', 'no');
        }

        if ($request->package_type == 'free') {
            $mainquery->where('cakes.free', 'free');
        }

        if (isset($request->buddy_count)) {
            if ($request->buddy_count == '1-1') {
                $mainquery->where('cakes.buddies', 0);
            } else {
                $buddy_count = explode('-', $request->buddy_count);
                $mainquery->whereBetween('buddies', [$buddy_count[0], $buddy_count[1]]);
            }
        }

        if ($request->sessions) {
            $sessions = explode('-', $request->sessions);
            $mainquery->whereBetween('sessions', [$sessions[0], $sessions[1]]);
        }

        if ($request->price) {
            $priceRange = explode('-', $request->price);
            $mainquery->whereHas('addons', function ($query) use ($priceRange) {
                $query->whereBetween('price', [$priceRange[0], $priceRange[1]]);
            });
        }

        $cakes = $mainquery->where('cakes.status', 'active')
            ->orderBy('weight', 'desc')
            ->paginate(10);

        Log::info("Fetched cakes", [$cakes]);

        if ($cakes->isEmpty()) {
            $berror3 = $this->getTranslations('page12', 'berror3', $lang) ?? 'No Products Under this category';
            return $this->sendNotOk1($berror3, '200');
        }

        $cakesData = $cakes->map(function ($cake) {
            return [
                'id' => $cake->id,
                'title' => $cake->title,
                'title_ar' => $cake->title_ar,
                'image' => $cake->image,
                'price' => optional($cake->addons->first())->price ?? 0,
                'sessions' => $cake->sessions,
                'validity_days' => $cake->validity_days,
                'weight' => $cake->weight,
                'gender' => $cake->gender,
                'buddies' => $cake->buddies,
                'free' => $cake->free,
                'package_type' => $cake->type,
                'global_menu' => $cake->global_menu,
                'status' => $cake->status,
                'brand_id' => $cake->brand_id,
                'slug' => $cake->slug,
                'sorting_order' => optional($cake->categories->first())->sorting_order,
                'cake_category_id' => $cake->cake_category_id,
                'type' => $cake->type,
                "user_id"=> $cake->user_id,
                'vat' => $cake->vat,
                'mrp' => $cake->mrp,
                'app_type' => $cake->app_type,
                'categories' => $cake->categories->map(function ($category) {
                    return [
                        'id' => $category->id ?? null,
                        'title' => $category->title ?? null,
                        'title_ar' => $category->title_ar ?? null,
                        'app_type' => $category->app_type ?? null,
                        'sorting_order' => $category->sorting_order ?? null,
                    ];
                }),
            ];
        });

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Packages fetched successfully',
            'data' => [
                'current_page' => $cakes->currentPage(),
                'data' => $cakesData,
                'first_page_url' => $cakes->url(1),
                'from' => $cakes->firstItem(),
                'last_page' => $cakes->lastPage(),
                'last_page_url' => $cakes->url($cakes->lastPage()),
                'next_page_url' => $cakes->nextPageUrl(),
                'path' => request()->url(),
                'per_page' => $cakes->perPage(),
                'prev_page_url' => $cakes->previousPageUrl(),
                'to' => $cakes->lastItem(),
                'total' => $cakes->total(),
            ]
        ]);
    }

    public function listCakesByCategoryAndStore(Request $request, $id, $branchId)
    {
        $user = JWTAuth::parseToken()->toUser();
        $userType = $user->status ?? 'active'; // define user type
        $lang = $user->userprofile->language ?? 'en';

        
        $store = Branch::with(['city', 'city.country'])->find($branchId);

        if (!$store) {
            return $this->sendNotOk('Invalid Store', '305');
        }

        $to = Carbon::now()->setTimezone($store->city->country->time_zone);
        $today = $to->toDateString();
        $day = $to->format('l');
        $current_time = $to->format('H:i');

        $cake_category = Cake_category::find($id);
        if (!$cake_category) {
            return $this->sendNotOk('Invalid Category', '305');
        }

        $mainquery = $cake_category->getProducts()
            ->with([
                'addons.addon_details' => function ($q) {
                    $q->select('id', 'title');
                },
                'available',
                'categories'
            ])
            ->where(function ($query) use ($user) {
                $query->whereNull('cakes.user_id')
                      ->orWhere('cakes.user_id', $user->id);
            });

        if ($branchId) {
            $mainquery->join('product_stores', 'cakes.id', 'product_stores.cake_id')
                      ->where('product_stores.branch_id', $branchId);
        }

        $mainquery->where(function ($query) use ($today) {
            $query->whereBetween('available_from', [$today, '9999-12-31'])
                  ->orWhereNull('available_from');
        });

        $mainquery->where(function ($query) use ($current_time) {
            $query->whereBetween('from_time', [$current_time, '23:59'])
                  ->orWhereNull('from_time');
        });

        $mainquery->whereHas('available', function ($query) use ($day) {
            $query->where('Day', $day);
        });

        if ($request->type == "global") {
            $global_menu_count = Cake::where('global_menu', 'yes')
                ->where('country_code_id', $store->city->country_id)
                ->count();
            
            if ($global_menu_count > 0) {
                $mainquery->where('cakes.global_menu', 'yes');
            }
        } else {
            $mainquery->where('cakes.global_menu', 'no');
        }

        if ($request->package_type == 'free') {
            $mainquery->where('cakes.free', 'free');
        }

        if (isset($request->buddy_count)) {
            if ($request->buddy_count == '1-1') {
                $mainquery->where('cakes.buddies', 0);
            } else {
                $buddy_count = explode('-', $request->buddy_count);
                $mainquery->whereBetween('buddies', [$buddy_count[0], $buddy_count[1]]);
            }
        }

        if ($request->sessions) {
            $sessions = explode('-', $request->sessions);
            $mainquery->whereBetween('sessions', [$sessions[0], $sessions[1]]);
        }

        if ($request->price) {
            $priceRange = explode('-', $request->price);
            $mainquery->whereHas('addons', function ($query) use ($priceRange) {
                $query->whereBetween('price', [$priceRange[0], $priceRange[1]]);
            });
        }

        if ($userType === 'test') {
            
            $mainquery->where('cakes.status',  'test');
        } else {

            $mainquery->where('cakes.status', 'active');
        }

        $cakes = $mainquery->orderBy('weight', 'desc')->paginate(10);

        Log::info("Fetched cakes", [$cakes]);

        if ($cakes->isEmpty()) {
            $berror3 = $this->getTranslations('page12', 'berror3', $lang) ?? 'No Products Under this category';
            return $this->sendNotOk1($berror3, '200');
        }

        $cakesData = $cakes->map(function ($cake) {
            return [
                'id' => $cake->id,
                'title' => $cake->title,
                'title_ar' => $cake->title_ar,
                'image' => $cake->image,
                'price' => optional($cake->addons->first())->price ?? 0,
                'sessions' => $cake->sessions,
                'validity_days' => $cake->validity_days,
                'weight' => $cake->weight,
                'gender' => $cake->gender,
                'buddies' => $cake->buddies,
                'free' => $cake->free,
                'free_sessions' => $cake->free_sessions,
                'transfer_session' => $cake->transfer_session,
                'package_type' => $cake->type,
                'global_menu' => $cake->global_menu,
                'status' => $cake->status,
                'brand_id' => $cake->brand_id,
                'slug' => $cake->slug,
                'sorting_order' => optional($cake->categories->first())->sorting_order,
                'cake_category_id' => $cake->cake_category_id,
                'type' => $cake->type,
                "user_id"=> $cake->user_id,
                'vat' => $cake->vat,
                'mrp' => $cake->mrp,
                'app_type' => $cake->app_type,
                'categories' => $cake->categories->map(function ($category) {
                    return [
                        'id' => $category->id ?? null,
                        'title' => $category->title ?? null,
                        'title_ar' => $category->title_ar ?? null,
                        'app_type' => $category->app_type ?? null,
                        'sorting_order' => $category->sorting_order ?? null,
                    ];
                }),
            ];
        });

        return response()->json([
            'status' => 'ok',
            'statuscode' => 200,
            'message' => 'Packages fetched successfully',
            'data' => [
                'current_page' => $cakes->currentPage(),
                'data' => $cakesData,
                'first_page_url' => $cakes->url(1),
                'from' => $cakes->firstItem(),
                'last_page' => $cakes->lastPage(),
                'last_page_url' => $cakes->url($cakes->lastPage()),
                'next_page_url' => $cakes->nextPageUrl(),
                'path' => request()->url(),
                'per_page' => $cakes->perPage(),
                'prev_page_url' => $cakes->previousPageUrl(),
                'to' => $cakes->lastItem(),
                'total' => $cakes->total(),
            ]
        ]);
    }

    public function productlist(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $userType = $user->status ?? 'active';
        $lang = $user->userprofile->language ?? 'en';

        $query = Cake::where('status', 'active')
                     ->where('app_type', $request->app_type);

        if (!empty($request->name)) {
            $name = trim($request->name);

            $query->where(function ($q) use ($name) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%' . strtolower($name) . '%'])
                  ->orWhere('title_ar', 'LIKE', "%$name%");
            });
        }

        $cakes = $query->get();

        return $this->sendOk($cakes, 'Packages Fetched Successfully', '200');
    }
}
