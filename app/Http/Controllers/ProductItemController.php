<?php

namespace App\Http\Controllers;
use App\Cake;
use App\CartNew;
use App\ProductAddon;
use App\Settings;
use App\User_profile;
use App\ProductItem;
use App\LoyaltyPointsLog;
use App\ProductItemAttributeValue;
use App\ProductItemAttribute;
use Validator;
use JWTAuth;
use Auth;
use Carbon\Carbon;
use App\ProductStore;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\ProductProductCategory;
use Illuminate\Support\Facades\Log;


class ProductItemController extends ApiBaseController
{



    public function DisplayAllProductOptions($id)
    {
        $product_items = Cake::with('available','item_list.item_details','addons.addon_details','item_list.item_attributes.attribute_details','item_list.item_attributes.attribute_values.attribute_value_details')

        ->find($id);



        if(!$product_items)
        {
            return  $this->sendNotOk('There is no active Products','301');
        }
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function listAllProductOptions(Request $request, $id)
    {
        $token = $request->bearerToken();
        // return $token;
        if($token != ''){
          $user = JWTAuth::parseToken()->toUser();

          $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
          ->with('item_list.item_details:id,title,image','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
          
          ->with(['favorites'=>function($query) use($user){
            // $query->select('id');
            $query->where('user_id', $user->id)->select('id','cake_id','user_id');
          }])
          
          ->with(['carts'=>function($query) use($user){
            // $query->select('id');
            $query->where('user_id', $user->id)->select('id','user_id','cake_id');
          }])
          ->with('category', 'categories')
          ->where('status','active')
          ->find($id);
        }else{
          $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
          ->with('item_list.item_details:id,title,image','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
          ->with(['favorites'=>function($query){
            $query->where('user_id', 0)->select('id','cake_id','user_id');
          }])
          ->with(['addons.carts'=>function($query){
            // $query->select('id');se
            $query->where('user_id', 0)->select('product_addon_id','quantity','user_id');
          }])
          ->with('category', 'categories')
          ->where('status','active')
          ->find($id);
        }

        // $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
        // ->with('item_list.item_details:id,title,image','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
        // ->where('status','active')
        // ->find($id);


       //added on 14/.3/2017 for store time display


        if(!$product_items)
        {
           // $product_items['address'] = ['state' => 'test'];

            return  $this->sendNotOk('This product is no longer available','301');
        }
        $timing = Settings::select('id','attribute_name','attribute_value')
        ->where('attribute_name', 'opening_time')
        ->orWhere('attribute_name','opening_time_section')
        ->orWhere('attribute_name','closing_time')
        ->orWhere('attribute_name','closing_time_section')
        ->get();

        if($timing->isEmpty())
        {

            return  $this->sendNotOk('There is no Timing','301');
        }

        $product_items->timing = $timing;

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
            ->where('cart.user_id', $user->id)
            ->where('cart.cake_id', $product_items->id)
            ->first();
 
        if($product_items->carts){
            unset($product_items->carts);
            $product_items->carts = $cart;
        }
        
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }

    public function store_getProductAddons($id)
    {
        $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
        ->with('item_list.item_details:id,title,image','addons.addon_details:id,title,price,status')
        // ->where('status','active')
        ->find($id);


       //added on 14/.3/2017 for store time display


        if(!$product_items)
        {
           // $product_items['address'] = ['state' => 'test'];

            return  $this->sendNotOk('This product is no longer available','301');
        }
        $timing = Settings::select('id','attribute_name','attribute_value')
        ->where('attribute_name', 'opening_time')
        ->orWhere('attribute_name','opening_time_section')
        ->orWhere('attribute_name','closing_time')
        ->orWhere('attribute_name','closing_time_section')
        ->get();

        if($timing->isEmpty())
        {

            return  $this->sendNotOk('There is no Timing','301');
        }

        $product_items->timing = $timing;
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function addonDestroybyId($id)
    {
        $addon = ProductAddon::find($id)->delete();
        return  $this->Sendresponse('Deleted Successfully','302');

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function attributeValueDestroybyId($id)
    {
        $addon = ProductItemAttributeValue::find($id)->delete();
        return  $this->Sendresponse('Deleted Successfully','302');

    }



    public function attributeDestroybyId($id)
    {
        $addon = ProductItemAttribute::find($id)->delete();
        return  $this->Sendresponse('Deleted Successfully','302');

    }

    public function itemDestroybyId($id)
    {
        $addon = ProductItem::find($id)->delete();
        return  $this->Sendresponse('Deleted Successfully','302');

    }

    /**
     * Display the specified resource.
     *
     * @param  \App\ProductItem  $productItem
     * @return \Illuminate\Http\Response
     */
    public function timing()
    {
        // $timing = Settings::where('attribute_name', 'opening_time')
        // ->orWhere('attribute_name','opening_time_section')
        // ->orWhere('attribute_name','closing_time')
        // ->orWhere('attribute_name','closing_time_section')
        // ->get();

        $fromTime = Settings::where('attribute_name','opening_time')->first();
        if(!$fromTime)
        {

            return  $this->sendNotOk('There is no Timing','301');
        }
        $toTime = Settings::where('attribute_name','closing_time')->first();
        if(!$toTime)
        {

            return  $this->sendNotOk('There is no Timing','302');
        }
        $fromTimeSection = Settings::where('attribute_name','opening_time_section')->first();
        if(!$fromTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','303');
        }
        $toTimeSection = Settings::where('attribute_name','closing_time_section')->first();
        if(!$toTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','304');
        }


        $time = [
            'open' => $fromTime->attribute_value.' '.$fromTimeSection->attribute_value,
            'close' => $toTime->attribute_value.' '.$toTimeSection->attribute_value
        ];


        return  $this->sendOk($time,'Timing fetched Successfully','302');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\ProductItem  $productItem
     * @return \Illuminate\Http\Response
     */
    public function DisplayAllProductOptionsWithCategory($id)
    {
        $product_items = Cake::with('category','item_list.item_details','addons.addon_details','item_list.item_attributes.attribute_details','item_list.item_attributes.attribute_values.attribute_value_details','available')

        ->find($id);



        if(!$product_items)
        {
            return  $this->sendNotOk('There is no active Products','301');
        }
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }
    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\ProductItem  $productItem
     * @return \Illuminate\Http\Response
     */


    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\ProductItem  $productItem
     * @return \Illuminate\Http\Response
     */
    public function oldtiming()
    {
        $timing = Settings::where('attribute_name', 'opening_time')
        ->orWhere('attribute_name','opening_time_section')
        ->orWhere('attribute_name','closing_time')
        ->orWhere('attribute_name','closing_time_section')
        ->get();


        if($timing->isEmpty())
        {

            return  $this->sendNotOk('There is no Timing','304');
        }




        return  $this->sendOk($timing,'Timing fetched Successfully','302');
    }






    // Common settings Api to mobile

    public function commonSettings()
    {
        // $timing = Settings::where('attribute_name', 'opening_time')
        // ->orWhere('attribute_name','opening_time_section')
        // ->orWhere('attribute_name','closing_time')
        // ->orWhere('attribute_name','closing_time_section')
        // ->get();
        try{
        $user = JWTAuth::parseToken();
       
        if(  $user ){
            $loyal_log_check=LoyaltyPointsLog::where('type','visit')->where('user_id',$user->toUser()->id)->whereDate('created_on', Carbon::today())->first();
            if(!$loyal_log_check){
              
                LoyaltyPointsLog::Create(
                    [
                        'user_id'           => $user->toUser()->id,
                        'type'            => 'visit',
                        'points'  => 1,
                        'created_on'  => date("Y-m-d H:i:s")
                    ]
                //    ['user_id'           => $user->toUser()->id]
    
                );
                $user_profile=User_profile::where('user_id',$user->toUser()->id)->first();

                $user_profile->wallet= $user_profile->wallet+1;
                $user_profile->save();
            }
            
          
        }
        } catch(\Exception $e){
            $e->getMessage();
        }
   
        $fromTime = Settings::where('attribute_name','opening_time')->first();
        if(!$fromTime)
        {

            return  $this->sendNotOk('There is no Timing','301');
        }
        $toTime = Settings::where('attribute_name','closing_time')->first();
        if(!$toTime)
        {

            return  $this->sendNotOk('There is no Timing','302');
        }
        $fromTimeSection = Settings::where('attribute_name','opening_time_section')->first();
        if(!$fromTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','303');
        }
        $toTimeSection = Settings::where('attribute_name','closing_time_section')->first();
        if(!$toTimeSection)
        {

            return  $this->sendNotOk('There is no Timing','304');
        }
        $orderMin = Settings::where('attribute_name','minimum_order_amount')->first();
        if(!$orderMin)
        {

            return  $this->sendNotOk('There is no Minimum Order Amount','304');
        }
        $appStoreGoogle = Settings::where('attribute_name','play_store_link')->first();
        if(!$appStoreGoogle)
        {

            return  $this->sendNotOk('There is no appStoreGoogle link','304');
        }

        $appStoreIOS  = Settings::where('attribute_name','app_store_link')->first();
        if(!$appStoreIOS )
        {

            return  $this->sendNotOk('There is no appStoreIOS  link','304');
        }
        
        $customerCare    =  Settings::where('attribute_name','Call_us')->first();
        if(!$customerCare){
            return $this->sendNotOk('No Details added', '302');
        }
        
        $shareBanner    =  Settings::where('attribute_name','share_banner')->first();
        if(!$shareBanner){
            return $this->sendNotOk('No Details added', '302');
        }


        $time = [
            // 'storeOpen' => $fromTime->attribute_value.' '.$fromTimeSection->attribute_value,
            // 'storeClose' => $toTime->attribute_value.' '.$toTimeSection->attribute_value,
            // 'orderMin' => $orderMin->attribute_value,
            'appStoreGoogle' => $appStoreGoogle->attribute_value,
            'appstoreIOS' => $appStoreIOS->attribute_value,
            'customerCare' => $customerCare->attribute_value,
            'shareBanner' => $shareBanner->attribute_value,
            'qr' => 'img/app.png',
            'value_plus_card' => 'no',
            'referrals' => 'no',
            'loyalty_points' => 'no',
            'wallet' => 'no'

        ];


        return  $this->sendOk($time,'Common Settings fetched Successfully','302');
    }





    public function getLatestAppVersion(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'app' 						=> 'required|in:ios,android',


        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }


        $appVersion = null;
        $priority = null;

        if ($request->app=="android") {
            $appVersion1 = Settings::where('attribute_name','android app version')->first();
            if ($appVersion1) {
                $appVersion = $appVersion1->attribute_value;
            }
            $priority1 = Settings::where('attribute_name','android app version priority')->first();
            if ($priority1) {
                $priority = $priority1->attribute_value;
             }

        }else if ($request->app=="ios") {
            $appVersion1 = Settings::where('attribute_name','ios app version')->first();
            if ($appVersion1) {
                $appVersion = $appVersion1->attribute_value;
            }
            $priority1 = Settings::where('attribute_name','ios app version priority')->first();
            if ($priority1) {
               $priority = $priority1->attribute_value;
            }
        }

        else{

        }







        $appDetails = [
            'appVersion' => $appVersion,
            'priority' => $priority,


        ];


        return  $this->sendOk($appDetails,'App Details fetched Successfully','302');
    }




    public function DisplayAllProductDetails($id)
    {
        $product_items = Cake::with('available','item_list.item_details','addons.addon_details','item_list.item_attributes.attribute_details','item_list.item_attributes.attribute_values.attribute_value_details','categories')

        ->find($id);



        if(!$product_items)
        {
            return  $this->sendNotOk('There is no active Products','301');
        }
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }

    public function store_changeAddonStatus(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $option = ProductAddon::where('id',$id)->first();

        if (!$option) {
            return $this->sendNotOk('Something went wrong', '301');
        }

        $option->status = $request->status;

        if ($option->save()) {
            return $this->sendOk($option, 'Product Option Status changed Successfully', '302');
        }
    }

    public function store_updateAddonDetails(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'common_addon_id' => 'required',
            'price' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $option = ProductAddon::where('id',$id)->first();

        if (!$option) {
            return $this->sendNotOk('Something went wrong', '301');
        }

        $option->price = $request->price;
        $option->common_addon_id = $request->common_addon_id;

        if ($option->save()) {
            return $this->sendOk($option, 'Addon details changed Successfully', '302');
        }
    }

    public function store_changeProductStatus(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [

            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();

        $product = Cake::where('id',$id)->first(); //return $product;

        if (!$product) {
            return $this->sendNotOk('Something went wrong', '301');
        }

        $product->status = $request->status;

        if ($product->save()) {
            return $this->sendOk($product, 'Product  Status changed Successfully', '302');
        }
    }

    public function store_updateProductDetails(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [

            'title' => 'required',
            //'price' => 'required',
            'status' => 'required|in:active,inactive',
            'image' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();

        $product = Cake::where('id',$id)->first(); //return $product;

        if (!$product) {
            return $this->sendNotOk('Something went wrong', '301');
        }

        $product->title = $request->title;
        // $product->price = $request->price;
        $product->status = $request->status;
        $product->image = $request->image;

        if ($product->save()) {
            return $this->sendOk($product, 'Product  Status changed Successfully', '302');
        }
    }

    public function updateProductPrice(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'price' => 'required|numeric',
            'mrp' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
        }

        if($request->price > $request->mrp) {
            return  $this->sendError('Validation Failed', ['price should be lessthan or equal to mrp']);
        }

        $user = JWTAuth::parseToken()->toUser();
        $store = $user->user_store->store->id;

        //finding details in product addons table
        $product = ProductAddon::find($id);

        if(!$product)
        {
            return $this->sendNotOk('No product found for this store', '324');
        }

        $product->price = $request->price;
        $product->mrp = $request->mrp;

        if ($product->save()) {
            return $this->sendOk($product, 'Product  price updated Successfully', '325');
        }
    }


    public function productDetails(Request $request, $id, $cart_id)
    {
        $token = $request->bearerToken();
        // return $token;
        if($token != '') {
          $user = JWTAuth::parseToken()->toUser();

          $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
          ->with('item_list.item_details:id,title,image,code','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
          
          ->with(['favorites'=>function($query) use($user){
            // $query->select('id');
            $query->where('user_id', $user->id)->select('id','cake_id','user_id');
          }])
          ->with('category', 'categories', 'available')
          ->where('status','active')
          ->find($id);

          Log::info("product_items->id", [$product_items->id]);
          
          if($cart_id == 0) {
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
            }, 'itemsList', 'cake.available'])
                ->where('cart.user_id', $user->id)
                ->where('cart.cake_id', $product_items->id)
                ->orderBy('id', 'DESC')
                ->first();
            
        } else {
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
            }, 'itemsList', 'cake.available'])
                ->where('cart.user_id', $user->id)
                ->where('cart.id', $cart_id)
                ->where('cart.cake_id', $product_items->id)
                ->first();
        }
        
 
        if($product_items->carts){
            unset($product_items->carts);
            $product_items->carts = $cart;
        }
        }else{
          $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
          ->with('item_list.item_details:id,title,image,code','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
          ->with('category', 'categories')
          ->where('status','active')
          ->find($id);
        }

        // $product_items = Cake::select('id','title','type','image','description','cake_category_id','is_popular','price','available_from','available_to','from_time','from_time_section','to_time','to_time_section')
        // ->with('item_list.item_details:id,title,image','addons.addon_details:id,title,price','item_list.item_attributes.attribute_details:id,title','item_list.item_attributes.attribute_values.attribute_value_details:id,common_attribute_id,title')
        // ->where('status','active')
        // ->find($id);


       //added on 14/.3/2017 for store time display


        if(!$product_items)
        {
           // $product_items['address'] = ['state' => 'test'];

            return  $this->sendNotOk('This product is no longer available','301');
        }
        $timing = Settings::select('id','attribute_name','attribute_value')
        ->where('attribute_name', 'opening_time')
        ->orWhere('attribute_name','opening_time_section')
        ->orWhere('attribute_name','closing_time')
        ->orWhere('attribute_name','closing_time_section')
        ->get();

        if($timing->isEmpty())
        {

            return  $this->sendNotOk('There is no Timing','301');
        }

        $product_items->timing = $timing;

        
        
        return  $this->sendOk($product_items->toArray(),'Products fetched Successfully','302');
    }





}
