<?php

namespace App\Http\Controllers;

use App\PromoCode;
use App\Cakepromocodeproduct;
use App\Cake;
use App\Coupontrack;
use App\Order;
use App\CartGroup;
use App\CartNew;

use App\ChildPromocode;

use App\UserType;
use App\Userpermission;
use DB;
use File;
use Validator;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Support\Facades\Log;
use JWTAuth;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class PromoCodeController extends ApiBaseController
{
    /**
     * 
        *  http://localhost:8003/api/checkPromocode
        * METHOD: POST
        * Check Promocode
        * 
        * 
        * {
        * code:"abc"
        * 
        * }
        *
     * @return \Illuminate\Http\Response
     */



    public function checkPromocode(Request $request)
    {
        $promocode = PromoCode::where('code',$request->code )
        ->where('status', 'active')
        ->first();
       
       
        if(!$promocode){
            return  $this->sendNotOk('Invalid promo code','303');
        }
        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today =  $dt->toDateString();
        $valid_from_result = $valid_from>$today; 
        
        if($valid_from_result){
            return  $this->sendNotOk('Invalid promo code','304');
        }
        $valid_to_result = $today>$valid_to; 
        if($valid_to_result){
            return  $this->sendNotOk('Promo code expired','305');
        }

        $no_of_times = $promocode->no_of_times;
        $user1 = JWTAuth::parseToken()->toUser();
        $used_count = Order::where('user_id',$user1->id)
                ->where('discount_code',$promocode->code )
                ->where('order_status_id','<>',0 )
                ->count();
            
        if($used_count>=$no_of_times){
            return  $this->sendNotOk('Promo code has already been used','306');
        }
        

        
      
       
        return  $this->sendOk($promocode,'Promocode fetched Successfully','301');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    
    public function PromoCodeStore(Request $request)
{
    $validator = Validator::make($request->all(), [
        'code' => 'required',
        'status' => 'in:active,inactive',
        'type' => 'in:percentage,flat',
        'value' => 'required|numeric',
        'valid_from' => 'required|date',
        'valid_to' => 'required|date',
        'no_of_times' => 'required|integer',
        'product_id' => 'required|array|min:1',
    ]);

    if ($validator->fails()) {
        return $this->sendError('Validation Failed', $validator->messages());
    }

    $code_exist = PromoCode::where('code', $request->code)->first();
    if ($code_exist) {
        return $this->sendNotOk('This Promocode Already exists, Please try another one', '301');
    }

    $newId = PromoCode::max('id') + 1;
    $loginuser = JWTAuth::parseToken()->authenticate();
    $usertype = UserType::where('id', $loginuser->type)->first();
    $name = $usertype->name;
    $permission = Userpermission::where('user_type', $name)->where('section','coupon_codes')->first();

    if ($permission) {
        $permissionsArray = json_decode($permission->permission, true);
    } else {
        $permissionsArray = [];
    }

    if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
        return $this->sendNotOk("You don't have permission to access this module.",'302');;
    }

    $promocode = new PromoCode;
    $promocode->id = $newId;
    $promocode->code = $request->code;
    $promocode->status = $request->status;
    $promocode->type = $request->type;
    $promocode->value = $request->value;
    $promocode->valid_from = date('y-m-d', strtotime($request->valid_from));
    $promocode->valid_to = date('y-m-d', strtotime($request->valid_to));
    $promocode->no_of_times = $request->no_of_times;
    $promocode->minimum_order_amount = $request->minimum_order_amount;
    $promocode->note1 = $request->note1;
    $promocode->maximum_discount_amount = $request->maximum_discount_amount;
    $promocode->first_time_user = $request->first_time_user ? $request->first_time_user : "NO";
    $promocode->featured = $request->featured ? $request->featured : 'no';
    $promocode->pdf_file1 = "promocodepdf/" . $request->pdf_file1;

    if ($promocode->save()) {
        $promoCodeId = $newId;

        if (isset($request->product_id) && is_array($request->product_id)) {
            $cakeIds = $request->product_id;
            $data = [];
            foreach ($cakeIds as $cake_id) {
                $data[] = [
                    'promo_code_id' => $promoCodeId,
                    'cake_id' => $cake_id
                ];
            }

            DB::table('cakepromocodeproduct')->insert($data);
        }

        if ($request->generate_child_codes && is_numeric($request->child_code_count)) {
            $childCount = (int)$request->child_code_count;
            $childPromoCodes = [];

            for ($i = 0; $i < $childCount; $i++) {
                $childPromoCodes[] = [
                    'parent_promo_code_id' => $promoCodeId,
                    'child_code' => strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4))
                ];
            }

            DB::table('child_promocodes')->insert($childPromoCodes);
        }

        return $this->sendOk($promocode, 'Promocode added Successfully', '304');
    }

    return $this->sendNotOk('Failed to add Promocode', '400');
}



    public function BundlePromoCodeStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required',
            'status' => 'in:active,inactive',
            'type' => 'in:percentage,flat',
            'value' => 'required|numeric',
            'valid_from' => 'required|date',
            'valid_to' => 'required|date',
            'no_of_times' => 'required|integer',
            'product_id' => 'required|array|min:1',// Ensure product_id is an array if provided
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }  

        $code_exist = PromoCode::where('code', $request->code)->first();
        if ($code_exist) {
            return $this->sendNotOk('This Promocode Already exists, Please try another one', '301');
        }


        // Retrieve the current maximum ID and increment by 1
        $newId = PromoCode::max('id') + 1;

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','coupon_codes')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        $created = [];
        $skipped = [];


        $promocode = new PromoCode;
        $promocode->id = $newId;  // Manually assign the new ID
        $promocode->code = $request->code;
        $promocode->status = $request->status;
        $promocode->type = $request->type;
        $promocode->value = $request->value;
        $promocode->valid_from = date('y-m-d', strtotime($request->valid_from));
        $promocode->valid_to = date('y-m-d', strtotime($request->valid_to));
        $promocode->no_of_times = $request->no_of_times;
        $promocode->minimum_order_amount = $request->minimum_order_amount;
        $promocode->note1 = $request->note1;
        $promocode->maximum_discount_amount = $request->maximum_discount_amount;
        $promocode->first_time_user = $request->first_time_user ? $request->first_time_user : "NO";
        $promocode->featured = $request->featured ? $request->featured : 'no';
        $promocode->pdf_file1 = "promocodepdf/" . $request->pdf_file1;
        $promocode->bundel_key = ($request->generate_child_codes && is_numeric($request->child_code_count)) ? 'bundle' : null;
        if ($promocode->save()) {
            $promoCodeId = $newId;

            // Sync product associations in 'cakepromocodeproduct' table
           if (isset($request->product_id) && is_array($request->product_id)) {
            $cakeIds = array_unique(array_map('intval', $request->product_id));

            DB::table('cakepromocodeproduct')->where('promo_code_id', $promoCodeId)->delete();

            $data = []; 
            foreach ($cakeIds as $cake_id) {
                $data[] = [
                    'promo_code_id' => $promoCodeId,
                    'cake_id' => $cake_id
                ];
            }

            if (!empty($data)) {
                DB::table('cakepromocodeproduct')->insert($data);
            }
        }

            if ($request->generate_child_codes && is_numeric($request->child_code_count)) {
                $childCount = (int)$request->child_code_count;
                $childPromoCodes = [];

                for ($i = 0; $i < $childCount; $i++) {
                    $childPromoCodes[] = [
                        'parent_promo_code_id' => $promoCodeId,
                        'code' => strtoupper(substr(str_shuffle('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 0, 4))
                    ];
                }

                DB::table('child_promocodes')->insert($childPromoCodes);
            }

            // Load related products and return success response
            return $this->sendOk($promocode, 'Promocode added Successfully', '304');
        }

        return $this->sendNotOk('Failed to add Promocode', '400');
    }


    /**
     * Display the specified resource.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function getBundlecouponcode(Request $request)
    {
        $query = PromoCode::query();
         if (isset($request->search_by_promo_code)) {
            $query->where('code', 'LIKE', "%{$request->search_by_promo_code}%");
        }
        if (isset($request->sort_by_promo_code)) {
            if ($request->sort_by_promo_code === 'sort_asc') {
                $query->orderBy('code', 'ASC');
            } elseif ($request->sort_by_promo_code === 'sort_dsc') {
                $query->orderBy('code', 'DESC');
            }
        }
        if (isset($request->description)) {
            if ($request->description === 'sort_asc') {
                $query->orderBy('type', 'ASC');
            } elseif ($request->description === 'sort_dsc') {
                $query->orderBy('type', 'DESC');
            }
        }
        if(isset($request->search_by_created_on_date))
        {
            $query->whereDate('created_at', $request->search_by_created_on_date);
        }
        if (isset($request->sort_by_created_on_date)) {
            if ($request->sort_by_created_on_date === 'sort_asc') {
                $query->orderBy('created_at', 'ASC');
            } elseif ($request->sort_by_created_on_date === 'sort_dsc') {
                $query->orderBy('created_at', 'DESC');
            }
        }

        $coupons = $query->where('bundel_key', $request->bundel_key)->orderBy('id', 'DESC')->paginate(30);
        // return $this->sendOk($promoCodes->toArray(), 'Promo codes fetched successfully', '200');
        

        if ($coupons->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No coupons found for this bundle key'
            ], 200);
        }

        return $this->sendOk($coupons->toArray(), 'Promo codes fetched successfully', '200');
        
    }


    public function exportToExcel1(Request $request)
    {

        if(isset($request->id))
        {

            $query = Promocode::with('children')
            ->when($request->id, fn($q) => $q->where('id', $request->id))
            ->orderBy('id', 'DESC');
            $coupons = $query->get();

        }
        else
        {

            $query = Promocode::where('bundel_key',Null)
            ->orderBy('id', 'DESC');
            $coupons = $query->get();

        }
      
        return Excel::create('promocode_export', function ($excel) use ($coupons) {
            $excel->sheet('PromoCodes', function ($sheet) use ($coupons) {
                // Headers
                $sheet->row(1, [
                    'Promo Code', 'Child Code', 'Status', 'Type', 'Value',
                    'Valid From', 'Valid To', 'No of Times',
                    'Minimum Order Amount', 'Maximum Discount Amount', 'Bundle'
                ]);

                $rowIndex = 2;
                foreach ($coupons as $value) {

                    $promoCode = (string)($value->code ?? '');
                    $status = (string)($value->status ?? '');
                    $type = (string)($value->type ?? '');
                    $valueField = (string)($value->value ?? '');
                    $validFrom = (string)($value->valid_from ?? '');
                    $validTo = (string)($value->valid_to ?? '');
                    $noOfTimes = (string)($value->no_of_times ?? '');
                    $minOrderAmount = (string)($value->minimum_order_amount ?? '');
                    $maxDiscountAmount = (string)($value->maximum_discount_amount ?? '');
                    $bundle = (string)($value->bundel_key ?? 'No');

                    foreach ($value->children as $child) {
                        // Export each child code in separate row
                        $childCode = $child->code ?? 'None';
                        $sheet->row($rowIndex++, [
                            $promoCode,
                            $childCode,
                            $status,
                            $type,
                            $valueField,
                            $validFrom,
                            $validTo,
                            $noOfTimes,
                            $minOrderAmount,
                            $maxDiscountAmount,
                            $bundle
                        ]);
                    }
                }
            });
        })->download('csv', ['Access-Control-Allow-Origin' => '*']);
    }

    public function exportToExcel(Request $request)
{
    if (isset($request->id)) {
        $query = Promocode::with('children')
            ->where('id', $request->id)
            ->orderBy('id', 'DESC');
        $coupons = $query->get();
    } else {
        $query = Promocode::with('children')
            ->whereNull('bundel_key')
            ->orderBy('id', 'DESC');
        $coupons = $query->get();
    }

    return Excel::create('promocode_export', function ($excel) use ($coupons) {
        $excel->sheet('PromoCodes', function ($sheet) use ($coupons) {
            // Headers
            $sheet->row(1, [
                'Promo Code', 'Child Code', 'Status', 'Type', 'Value',
                'Valid From', 'Valid To', 'No of Times',
                'Minimum Order Amount', 'Maximum Discount Amount', 'Bundle'
            ]);

            $rowIndex = 2;

            foreach ($coupons as $value) {
                $promoCode = (string)($value->code ?? '');
                $status = (string)($value->status ?? '');
                $type = (string)($value->type ?? '');
                $valueField = (string)($value->value ?? '');
                $validFrom = (string)($value->valid_from ?? '');
                $validTo = (string)($value->valid_to ?? '');
                $noOfTimes = (string)($value->no_of_times ?? '');
                $minOrderAmount = (string)($value->minimum_order_amount ?? '');
                $maxDiscountAmount = (string)($value->maximum_discount_amount ?? '');
                $bundle = (string)($value->bundel_key ?? 'No');

                // If no bundle key, treat as standalone and write one row
                if (empty($value->bundel_key)) {
                    $sheet->row($rowIndex++, [
                        $promoCode,
                        'None',
                        $status,
                        $type,
                        $valueField,
                        $validFrom,
                        $validTo,
                        $noOfTimes,
                        $minOrderAmount,
                        $maxDiscountAmount,
                        $bundle
                    ]);
                } else {
                    // For bundles, loop over each child
                    foreach ($value->children as $child) {
                        $childCode = $child->code ?? 'None';
                        $sheet->row($rowIndex++, [
                            $promoCode,
                            $childCode,
                            $status,
                            $type,
                            $valueField,
                            $validFrom,
                            $validTo,
                            $noOfTimes,
                            $minOrderAmount,
                            $maxDiscountAmount,
                            $bundle
                        ]);
                    }
                }
            }
        });
    })->download('csv', ['Access-Control-Allow-Origin' => '*']);
}


    public function PromoCodeShow1(PromoCode $promoCode, Request $request)
    {
        $query = PromoCode::query();
        if (isset($request->search_by_promo_code)) {
            $query->where('code', 'LIKE', "%{$request->search_by_promo_code}%");
        }
        if (isset($request->sort_by_promo_code)) {
            if ($request->sort_by_promo_code === 'sort_asc') {
                $query->orderBy('code', 'ASC');
            } elseif ($request->sort_by_promo_code === 'sort_dsc') {
                $query->orderBy('code', 'DESC');
            }
        }
        if (isset($request->description)) {
            if ($request->description === 'sort_asc') {
                $query->orderBy('type', 'ASC');
            } elseif ($request->description === 'sort_dsc') {
                $query->orderBy('type', 'DESC');
            }
        }
        if(isset($request->search_by_created_on_date))
        {
            $query->whereDate('created_at', $request->search_by_created_on_date);
        }
        if (isset($request->sort_by_created_on_date)) {
            if ($request->sort_by_created_on_date === 'sort_asc') {
                $query->orderBy('created_at', 'ASC');
            } elseif ($request->sort_by_created_on_date === 'sort_dsc') {
                $query->orderBy('created_at', 'DESC');
            }
        }
        $promoCodes = $query->with([
    'children' => function ($q) {
        $q->withCount([
            'orders as times_used' => function ($q2) {
                $q2->whereNotNull('discount_code')
                    ->where('order_status_id', 1);
            }
        ]);
    },
])
->withCount([
    'orders as times_used' => function ($q) {
        $q->whereNotNull('discount_code')
            ->where('order_status_id', 1);
    },
    'children'
])
->orderBy('id', 'DESC')
->paginate(30);

$promoCodes->getCollection()->transform(function ($promo) {
    if ($promo->bundel_key === 'bundle' && $promo->children->count() > 0) {
        $childUsageTotal = $promo->children->sum('times_used');
        $promo->times_used += $childUsageTotal; // combine parent + children
    }
    return $promo;
});

    public function PromoCodeShow(PromoCode $promoCode, Request $request)
    {
        $query = PromoCode::query();
        if (isset($request->search_by_promo_code)) {
            $query->where('code', 'LIKE', "%{$request->search_by_promo_code}%");
        }
        if (isset($request->sort_by_promo_code)) {
            if ($request->sort_by_promo_code === 'sort_asc') {
                $query->orderBy('code', 'ASC');
            } elseif ($request->sort_by_promo_code === 'sort_dsc') {
                $query->orderBy('code', 'DESC');
            }
        }
        if (isset($request->description)) {
            if ($request->description === 'sort_asc') {
                $query->orderBy('type', 'ASC');
            } elseif ($request->description === 'sort_dsc') {
                $query->orderBy('type', 'DESC');
            }
        }
        if(isset($request->search_by_created_on_date))
        {
            $query->whereDate('created_at', $request->search_by_created_on_date);
        }
        if (isset($request->sort_by_created_on_date)) {
            if ($request->sort_by_created_on_date === 'sort_asc') {
                $query->orderBy('created_at', 'ASC');
            } elseif ($request->sort_by_created_on_date === 'sort_dsc') {
                $query->orderBy('created_at', 'DESC');
            }
        }
        $promoCodes = $query->with([
            'children' => function ($q) {
                $q->withCount([
                    'orders as times_used' => function ($q2) {
                        $q2->whereNotNull('discount_code')
                            ->where('order_status_id', 1);
                    }
                ]);
            },
        ])
        ->withCount([
            'orders as times_used' => function ($q) {
                $q->whereNotNull('discount_code')
                    ->where('order_status_id', 1);
            },
            'children',
            'couponTracks as tracks_count' 
        ])
        ->orderBy('id', 'DESC')
        ->paginate(30);

        $promoCodes->getCollection()->transform(function ($promo) {
            if ($promo->bundel_key === 'bundle' && $promo->children->count() > 0) {
                $childUsageTotal = $promo->children->sum('times_used');
                $promo->times_used += $childUsageTotal; // combine parent + children
            }
            return $promo;
        });


        return $this->sendOk($promoCodes->toArray(), 'Promo codes fetched successfully', '200');

    }


return $this->sendOk($promoCodes->toArray(), 'Promo codes fetched successfully', '200');

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeDestroy1($id)
    {
        
       $promo = PromoCode::find($id);

       $promocode = ChildPromoode::where('parent_promo_code_id',$id)->first();


       if(!$promo)
       {
        return  $this->sendNotOk('Invalid id','308');   
       }

       $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
       
       $deleted = $promo->delete();
        if ($deleted) {
            return  $this->sendResponse('Promocode Deleted Successfully','200');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  
    }

    public function PromoCodeDestroy($id)
    {
        $promo = PromoCode::with('children')->find($id); // Load with children

        if (!$promo) {
            return $this->sendNotOk('Invalid id', '308');   
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','coupon_codes')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

        // Delete all child promocodes first
        foreach ($promo->children as $child) {
            $child->delete();
        }

        // Then delete the parent promocode
        $deleted = $promo->delete();

        if ($deleted) {
            return $this->sendResponse('Promocode and its children deleted successfully', '200');  
        }

        return $this->sendNotOk('We cannot process your request', '309');  
    }


    public function childCodeDestroy($id)
    {
        
       $promo = ChildPromocode::find($id);
       if(!$promo)
       {
        return  $this->sendNotOk('Invalid id','308');   
       }
       $deleted = $promo->delete();
        if ($deleted) {
            return  $this->sendResponse('Promocode Deleted Successfully','200');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromoCodeStatusUpdate(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
          
           
            'status'        => 'in:active,inactive',
           
            
        ]);
 
        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
         $promo = PromoCode::find($id);
         if(!$promo){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','coupon_codes')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }
 
            $promo->status = $request->status;
            $saved = $promo->save();
     
            if ($saved) {
                return  $this->sendOk($promo,'promocode status Updated Successfully','309');  
            }
     
           return  $this->sendNotOk('We Cannot Process Your Request','308'); 
        
 
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\PromoCode  $promoCode
     * @return \Illuminate\Http\Response
     */
    public function PromocodeView($id)
    {
         
        $promo = PromoCode::with('children')->find($id);

        if ($promo) {
            // Check if the 'product_id' attribute exists and is not empty in the promo code
            if (!empty($promo->product_id)) {
                
                $products = Cake::whereIn('id', (array)$promo->product_id)   
                    ->select('id', 'title')
                    ->get();
                
                $promo->products = $products;

            } else {
                // If no 'product_id' in promo, retrieve associated cake_id(s) from cakepromocodeproduct table
                $productIds = Cakepromocodeproduct::where('promo_code_id', $id)
                    ->pluck('cake_id')
                    ->toArray();

                // Retrieve product details if product IDs are found in cakepromocodeproduct
                $products = Cake::whereIn('id', $productIds)
                    ->select('id', 'title')
                    ->get();

                $promo->products = $products;
            }

            return $this->sendOk($promo, 'Promo code fetched successfully', '200');
        } else {
            return $this->sendNotOk('Promo code not found', '404');
        }
       
    }


    public function promoCodeEdit(Request $request, $id)
    {
        // Validate incoming request data
        $validator = Validator::make($request->all(), [
            'status' => 'in:active,inactive',
            'type' => 'in:percentage,flat',
            'value' => 'numeric',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'no_of_times' => 'integer',
            'product_id' => 'required|array|min:1', // Allow nullable product_id
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // Find promocode by ID
        $promocode = PromoCode::find($id);
        if (!$promocode) {
            return $this->sendNotOk('Invalid ID', '309');
        }

        // Check for unique promo code if updating 'code' field
        if ($request->has('code')) {
            $code_exist = PromoCode::where('code', $request->code)
                ->where('id', '!=', $id)
                ->first();

            if ($code_exist) {
                return $this->sendNotOk('This Promocode Already exists, Please try another one', '301');
            }
            $promocode->code = $request->code;
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        $usertype = UserType::where('id',$loginuser->type)->first();
        
        $name = $usertype->name;

        // Retrieve user permissions (assuming $permission is assigned somewhere)
        $permission = Userpermission::where('user_type', $name)->where('section','coupon_codes')->first();

  
       if ($permission) {
            $permissionsArray = json_decode($permission->permission, true); // Convert JSON string to an array
        } else {
            $permissionsArray = [];
        }
        if (!isset($permissionsArray['edit']) || !$permissionsArray['edit']) {
            return $this->sendNotOk("You don't have permission to access this module.",'302');;
        }

            // Update promocode fields
            $promocode->status = $request->status ?? $promocode->status;
            $promocode->type = $request->type ?? $promocode->type;
            $promocode->value = $request->value ?? $promocode->value;
            $promocode->valid_from = $request->valid_from ? date('Y-m-d', strtotime($request->valid_from)) : $promocode->valid_from;
            $promocode->valid_to = $request->valid_to ? date('Y-m-d', strtotime($request->valid_to)) : $promocode->valid_to;
            $promocode->no_of_times = $request->no_of_times ?? $promocode->no_of_times;
            $promocode->minimum_order_amount = $request->minimum_order_amount ?? $promocode->minimum_order_amount;
            $promocode->maximum_discount_amount = $request->maximum_discount_amount ?? $promocode->maximum_discount_amount;
            $promocode->note1 = $request->note1;
            $promocode->featured = $request->featured ?? 'no';
            $promocode->pdf_file1 = $request->pdf_file1 ? "promocodepdf/" . $request->pdf_file1 : $promocode->pdf_file1;

            // Save the PromoCode and handle associated products
            if ($promocode->save()) {
                $promoCodeId = $promocode->id;

                // Handle product associations only if product_id is provided
                if ($request->has('product_id')) {
                    $cakeIds = $request->product_id;

                    if (!empty($cakeIds)) {
                        // Get existing product associations
                        $existingCakeIds = DB::table('cakepromocodeproduct')
                            ->where('promo_code_id', $promoCodeId)
                            ->pluck('cake_id')
                            ->toArray();

                        // Identify and remove products no longer associated
                        $productsToRemove = array_diff($existingCakeIds, $cakeIds);
                        if (!empty($productsToRemove)) {
                            DB::table('cakepromocodeproduct')
                                ->where('promo_code_id', $promoCodeId)
                                ->whereIn('cake_id', $productsToRemove)
                                ->delete();
                        }

                        // Add new product associations
                        foreach ($cakeIds as $cake_id) {
                            DB::table('cakepromocodeproduct')->updateOrInsert(
                                ['promo_code_id' => $promoCodeId, 'cake_id' => $cake_id],
                                ['created_at' => now(), 'updated_at' => now()]
                            );
                        }
                    } else {
                        // Remove all associated products if product_id is empty
                        DB::table('cakepromocodeproduct')
                            ->where('promo_code_id', $promoCodeId)
                            ->delete();
                    }
                }

                // Return success response with updated promocode
                return $this->sendOk($promocode->load('products'), 'Promocode Updated Successfully', '304');
            }

            // Return failure response if saving fails
            return $this->sendNotOk('Failed to update promocode', '500');

        
    }
    public function childCodeEdit(Request $request, $id)
    {
        // Validate incoming request data
        $validator = Validator::make($request->all(), [
            'status' => 'in:active,inactive',
            'type' => 'in:percentage,flat',
            'value' => 'numeric',
            'valid_from' => 'date',
            'valid_to' => 'date',
            'no_of_times' => 'integer',
            'product_id' => 'required|array|min:1', // Allow nullable product_id
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        // Find promocode by ID
        $promocode = ChildPromoCode::find($id);
        if (!$promocode) {
            return $this->sendNotOk('Invalid ID', '309');
        }

        // Check for unique promo code if updating 'code' field
        if ($request->has('code')) {
            $code_exist = ChildPromoCode::where('code', $request->code)
                ->where('id', '!=', $id)
                ->first();

            if ($code_exist) {
                return $this->sendNotOk('This Promocode Already exists, Please try another one', '301');
            }
            $promocode->code = $request->code;
        }

        // Update promocode fields
        $promocode->status = $request->status ?? $promocode->status;
        $promocode->type = $request->type ?? $promocode->type;
        $promocode->value = $request->value ?? $promocode->value;
        $promocode->valid_from = $request->valid_from ? date('Y-m-d', strtotime($request->valid_from)) : $promocode->valid_from;
        $promocode->valid_to = $request->valid_to ? date('Y-m-d', strtotime($request->valid_to)) : $promocode->valid_to;
        $promocode->no_of_times = $request->no_of_times ?? $promocode->no_of_times;
        $promocode->minimum_order_amount = $request->minimum_order_amount ?? $promocode->minimum_order_amount;
        $promocode->maximum_discount_amount = $request->maximum_discount_amount ?? $promocode->maximum_discount_amount;
        $promocode->note1 = $request->note1;
        $promocode->featured = $request->featured ?? 'no';
        $promocode->pdf_file1 = $request->pdf_file1 ? "promocodepdf/" . $request->pdf_file1 : $promocode->pdf_file1;

        // Save the PromoCode and handle associated products
        if ($promocode->save()) {
            $promoCodeId = $promocode->id;

            // Handle product associations only if product_id is provided
            if ($request->has('product_id')) {
                $cakeIds = $request->product_id;

                if (!empty($cakeIds)) {
                    // Get existing product associations
                    $existingCakeIds = DB::table('cakepromocodeproduct')
                        ->where('promo_code_id', $promoCodeId)
                        ->pluck('cake_id')
                        ->toArray();

                    // Identify and remove products no longer associated
                    $productsToRemove = array_diff($existingCakeIds, $cakeIds);
                    if (!empty($productsToRemove)) {
                        DB::table('cakepromocodeproduct')
                            ->where('promo_code_id', $promoCodeId)
                            ->whereIn('cake_id', $productsToRemove)
                            ->delete();
                    }

                    // Add new product associations
                    foreach ($cakeIds as $cake_id) {
                        DB::table('cakepromocodeproduct')->updateOrInsert(
                            ['promo_code_id' => $promoCodeId, 'cake_id' => $cake_id],
                            ['created_at' => now(), 'updated_at' => now()]
                        );
                    }
                } else {
                    // Remove all associated products if product_id is empty
                    DB::table('cakepromocodeproduct')
                        ->where('promo_code_id', $promoCodeId)
                        ->delete();
                }
            }

            // Return success response with updated promocode
            return $this->sendOk($promocode->load('products'), 'Promocode Updated Successfully', '304');
        }

        // Return failure response if saving fails
        return $this->sendNotOk('Failed to update promocode', '500');
    }


    public function customerPromocode(PromoCode $promoCode)
    {
        $currentDate = Carbon::now();
        
        $promocodes = PromoCode::orderBy('id', 'DESC')
        ->where('featured', 'yes')
        ->where('status', 'active')
        ->where('valid_from', '<=', $currentDate) // Check if the start date is before or equal to the current date
        ->where('valid_to', '>=', $currentDate) // Check if the expiry date is after or equal to the current date
        ->paginate(5)
        ->toArray();
        return  $this->sendOk($promocodes,'promocodes fetched Successfully','304'); 
    }
    
    public function applyPromocode1(Request $request)
    {
        Log::info('promo code', $request->all());
        $validator = Validator::make($request->all(), [
            'promo_code' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $user = JWTAuth::parseToken()->toUser();
        
        $promocode = PromoCode::where('code',$request->promo_code )
            ->where('status', 'active')
            ->first();


        if(!$promocode){
            return  $this->sendNotOk('Invalid promo code','303');
        }
        
        if($promocode->product_id) {
            
            $searchCakeId = $promocode->product_id;
            $cakeIdFound = false;
            $cart_product_ids = CartNew::select('cake_id')->where('user_id', $user->id)->get();
           
            foreach ($cart_product_ids as $item) {
                if ($item['cake_id'] == $searchCakeId) {
                    $cakeIdFound = true;
                    break; // Exit the loop since we found the cake_id
                }
            }
            
            if (!$cakeIdFound) {
                return  $this->sendNotOk('Invalid promo code','304');
            }
        }


        // this code is for multiple product
        if (!$promocode->product_id) {

             $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                ->pluck('cake_id')
                ->toArray();

            if ($promoProductIds) {
                // Get all cake IDs from the user's cart
                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();
                    
                  
                // Check if any product in the cart matches the promo code products
                $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);

  
                if (empty($matchedProductIds)) {
                    return $this->sendNotOk('Invalid promo code', '304');
                }
            }
        }
        // this code is for multiple products

        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today =  $dt->toDateString();
        $valid_from_result = $valid_from>$today; 
        
        if($valid_from_result){
            return  $this->sendNotOk('Invalid promo code','304');
        }
        $valid_to_result = $today>$valid_to; 
        if($valid_to_result){
            return  $this->sendNotOk('Promo code expired','305');
        }

        $no_of_times = $promocode->no_of_times;
        
        $used_count = Order::where('user_id',$user->id)
            ->where('discount_code',$promocode->code )
            ->where('order_status_id','<>',0 )
            ->where('order_status_id','<>',6 )
            ->count();
            
        if($used_count>=$no_of_times){
            return  $this->sendNotOk('Promo code has already been used','306');
        }
        
        $cartGroup = CartGroup::where('user_id', $user->id)->first();
        if($cartGroup) {
            $cartGroup->promo_code_id = $promocode->id;
            $cartGroup->save();
        }
        
        return  $this->sendOk([],'Promocode applied Successfully','200'); 
    }
    
    public function applyPromocode2(Request $request)
    {
        Log::info('Promo code', $request->all());

        $validator = Validator::make($request->all(), [
            'promo_code' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();

        // Check if the cart contains the product with cake_id 384
        $cartProductIds = CartNew::where('user_id', $user->id)->pluck('cake_id')->toArray();
        if (in_array(384, $cartProductIds)) {
            return $this->sendNotOk('Promo code cannot be applied on Free Sessions', '307');
        }

        $promocode = PromoCode::where('code', $request->promo_code)
            ->where('status', 'active')
            ->first();

        if (!$promocode) {
            return $this->sendNotOk('Invalid promo code', '303');
        }

        if ($promocode->product_id) {
            $searchCakeId = $promocode->product_id;
            $cakeIdFound = false;
            $cart_product_ids = CartNew::select('cake_id')->where('user_id', $user->id)->get();

            foreach ($cart_product_ids as $item) {
                if ($item['cake_id'] == $searchCakeId) {
                    $cakeIdFound = true;
                    break; // Exit the loop since we found the cake_id
                }
            }

            if (!$cakeIdFound) {
                return $this->sendNotOk('Invalid promo code', '304');
            }
        }

        // this code is for multiple products
        if (!$promocode->product_id) {
            $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                ->pluck('cake_id')
                ->toArray();

            if ($promoProductIds) {
                // Get all cake IDs from the user's cart
                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();

                // Check if any product in the cart matches the promo code products
                $matchedProductIds = array_intersect($promoProductIds, $cartProductIds);
                if (!empty($matchedProductIds)) {
                    $cartGroup = CartGroup::where('user_id', $user->id)->first();
                    if ($cartGroup) {
                        $cartGroup->promo_code_id = $promocode->id;
                        $cartGroup->cake_id = reset($matchedProductIds);
                        $cartGroup->save();
                    }
                }

                if (empty($matchedProductIds)) {
                    return $this->sendNotOk('Invalid promo code', '304');
                }
            }
        }
        // this code is for multiple products

        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today = $dt->toDateString();
        $valid_from_result = $valid_from > $today;

        if ($valid_from_result) {
            return $this->sendNotOk('Invalid promo code', '304');
        }
        $valid_to_result = $today > $valid_to;
        if ($valid_to_result) {
            return $this->sendNotOk('Promo code expired', '305');
        }

        $no_of_times = $promocode->no_of_times;

        $used_count = Order::where('user_id', $user->id)
            ->where('discount_code', $promocode->code)
            ->where('order_status_id', '<>', 0)
            ->where('order_status_id', '<>', 6)
            ->count();

        if ($used_count >= $no_of_times) {
            return $this->sendNotOk('Promo code has already been used', '306');
        }


        return $this->sendOk([], 'Promo code applied successfully', '200');
    }

    public function applyPromocode(Request $request)
    {
        Log::info('Promo code', $request->all());

        $validator = Validator::make($request->all(), [
            'promo_code' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;

        // Check if the cart contains the product with cake_id 384
        $cartProductIds = CartNew::where('user_id', $user->id)->pluck('cake_id')->toArray();
        if (in_array(384, $cartProductIds)) {
            return $this->sendNotOk('Promo code cannot be applied on Free Sessions', '307');
        }

        $inactiveCake = Cake::whereIn('id', $cartProductIds)
            ->where('coupon_code_status', 'inactive')
            ->first();

        if ($inactiveCake) {
            $notAllowPkgCouponCodeMessage = $this->getTranslations($page_id = 'page43', $label = 'notAllowPkgCouponCode', $lang);
            return  $this->sendNotOk($notAllowPkgCouponCodeMessage, '302');
        }

        $promocode = PromoCode::with('children')
                    ->where(function ($q) use ($request) {
                        $q->where('code', $request->promo_code) // main promo code match
                          ->orWhereHas('children', function ($childQuery) use ($request) {
                              $childQuery->where('code', $request->promo_code); // child promo code match
                          });
                    })
                    ->where('status', 'active') // ensure main promocode is active
                    ->first();

            

        if (!$promocode) {
            return $this->sendNotOk('Invalid promo code', '303');
        }

        if ($promocode->product_id) {
            $searchCakeId = $promocode->product_id;
            $cakeIdFound = false;
            $cart_product_ids = CartNew::select('cake_id')->where('user_id', $user->id)->get();

            foreach ($cart_product_ids as $item) {
                if ($item['cake_id'] == $searchCakeId) {
                    $cakeIdFound = true;
                    break; // Exit the loop since we found the cake_id
                }
            }

            if (!$cakeIdFound) {
                return $this->sendNotOk('Invalid promo code', '304');
            }
        }

        // this code is for multiple products
        if (!$promocode->product_id) {
            // Get all cake_ids associated with the promo code
            $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)
                ->pluck('cake_id')
                ->toArray();
        
            if ($promoProductIds) {
                // Get all cake_ids in the user's cart
                $cartProductIds = CartNew::where('user_id', $user->id)
                    ->pluck('cake_id')
                    ->toArray();

                    $noMatch = empty(array_intersect($cartProductIds, $promoProductIds));

                    if ($noMatch) {
                        $invalidPromoCodeMessage = $this->getTranslations($page_id = 'page43', $label = 'bsuccess14', $lang);
                        return  $this->sendNotOk($invalidPromoCodeMessage, '304');
                    }
        
                // Check if ALL cake_ids in the cart exist in the promoProductIds array
                $allMatched = empty(array_diff($cartProductIds, $promoProductIds));
        
                if ($allMatched) {
                    $cartGroup = CartGroup::where('user_id', $user->id)->first();
                    if ($cartGroup) {
                        $cartGroup->promo_code_id = $promocode->id;
                        $cartGroup->cake_id = reset($cartProductIds);
                        $cartGroup->save();
                    }
                } else {
                    $couponcodeMessage = $this->getTranslations($page_id = 'page43', $label = 'notValid', $lang);
                    return  $this->sendNotOk($couponcodeMessage, '304');
                }
            } else {
                return $this->sendNotOk('Invalid promo code', '304');
            }
        }
        // this code is for multiple products

        $valid_from = $promocode->valid_from;
        $valid_to = $promocode->valid_to;
        $dt = Carbon::now();
        $today = $dt->toDateString();
        $valid_from_result = $valid_from >= $today;

        if ($valid_from_result) {
            return $this->sendNotOk('Invalid promo code', '304');
        }
        $valid_to_result = $today > $valid_to;
        if ($valid_to_result) {
            return $this->sendNotOk('Promo code expired', '305');
        }

        $no_of_times = $promocode->no_of_times;

        $used_count = Order::where('user_id', $user->id)
            ->where('discount_code', $promocode->code)
            ->where('order_status_id', '<>', 0)
            ->where('order_status_id', '<>', 6)
            ->count();

        if ($used_count >= $no_of_times) {
            return $this->sendNotOk('Promo code has already been used', '306');
        }

        // --- ADDED COUPON TRACK CODE START ---
        Coupontrack::create([
            'user_id'       => $user->id,
            'promo_code_id' => $promocode->id,
            'product_id'    => implode(',', $cartProductIds),
        ]);
        // --- ADDED COUPON TRACK CODE END ---


        return $this->sendOk([], 'Promo code applied successfully', '200');
    }


    public function applyPromocodecustom(Request $request)
    {
        Log::info('Promo code', $request->all());

        $validator = Validator::make($request->all(), [
            'promo_code' => 'required'
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $user = JWTAuth::parseToken()->toUser();
        $lang = $user->userprofile->language;

        $cartProductIds = CartNew::where('user_id', $user->id)->pluck('cake_id')->toArray();

        // Block Free Session
        if (in_array(384, $cartProductIds)) {
            return $this->sendNotOk('Promo code cannot be applied on Free Sessions', '307');
        }

        // Fetch promo
        $promocode = PromoCode::with('children')
            ->where(function ($q) use ($request) {
                $q->where('code', $request->promo_code)
                  ->orWhereHas('children', function ($childQuery) use ($request) {
                      $childQuery->where('code', $request->promo_code);
                  });
            })
            ->where('status', 'active')
            ->first();

        if (!$promocode) {
            return $this->sendNotOk('Invalid promo code', '303');
        }

        // Handle 492 or custom cakes
        $customCakeIds = [];
        foreach ($cartProductIds as $cakeId) {
            $pkg = Cake::where('id', $cakeId)->first(); // replace with Cake:: if needed
            if ($pkg && $pkg->package_type === 'custom') {
                $customCakeIds[] = $cakeId;
            }
        }

        if (!empty($customCakeIds)) {
            $customPromoAllowed = false;

            if (
                $promocode->product_id == 497 ||
                Cakepromocodeproduct::where('promo_code_id', $promocode->id)->where('cake_id', 497)->exists()
            ) {
                $customPromoAllowed = true;
            }

            if (!$customPromoAllowed) {
                return $this->sendNotOk('Promo code cannot be applied on Custom Products', '307');
            }
        }


        $searchCakeId = 497;
       
        if ((int)$searchCakeId === 497) {
            Log::info('Checking custom cakes for 492 promo');

            $hasCustom = Cake::whereIn('id', $cartProductIds)
                ->where('package_type', 'custom')
                ->exists();

            if (!$hasCustom) {
                return $this->sendNotOk('Promo code can only be applied to Custom Products', '304');
            }

        }



        // Multiple product validation
         if (!$promocode->product_id) {
            $promoProductIds = Cakepromocodeproduct::where('promo_code_id', $promocode->id)->pluck('cake_id')->toArray();

            if ($promoProductIds) {
               
                    $cartGroup = CartGroup::where('user_id', $user->id)->first();
                    if ($cartGroup) {

                        $cartGroup->promo_code_id = $promocode->id;
                        $cartGroup->cake_id = reset($cartProductIds);
                        $cartGroup->type = "custom";
                        $cartGroup->save();
                    }
                    else {
                    
                    $couponcodeMessage = $this->getTranslations('page43', 'notValid', $lang);
                    return $this->sendNotOk($couponcodeMessage, '304');
                }
            } else {
                return $this->sendNotOk('Invalid promo code', '304');
            }
        }

        // Date validation
        $today = Carbon::now()->toDateString();
        if ($promocode->valid_from > $today) {
            return $this->sendNotOk('Invalid promo code', '304');
        }
        if ($today > $promocode->valid_to) {
            return $this->sendNotOk('Promo code expired', '305');
        }

        // Usage count check
        $used_count = Order::where('user_id', $user->id)
            ->where('discount_code', $promocode->code)
            ->whereNotIn('order_status_id', [0, 6])
            ->count();

        if ($used_count >= $promocode->no_of_times) {
            return $this->sendNotOk('Promo code has already been used', '306');
        }

        return $this->sendOk([], 'Promo code applied successfully', '200');
    }
    
    public function removePromocode()
    {
        $user = JWTAuth::parseToken()->toUser();
        $cartGroup = CartGroup::where('user_id', $user->id)->first();
        if($cartGroup) {
            $cartGroup->promo_code_id = null;
            $cartGroup->save();
            
            return  $this->sendOk([],'Promocode removed Successfully','200'); 
        }
        
        return  $this->sendNotOk('No cart found','306');
    }

    public function uploadPdf(Request $request)
    {
        // Define the custom validation messages
        $messages = [
            'pdf_file.required' => 'The <b>File</b> is required.',
            'pdf_file.mimes' => 'The <b>File</b> must be a PDF.',
            'pdf_file.max' => 'The <b>File</b> size must not exceed 5MB.',
        ];

       
        if ($request->hasFile('pdf_file1')) {

            
            $validator = Validator::make($request->all(), [
                'pdf_file1' => 'required|mimes:pdf|max:5120', // Max size 5MB
            ], $messages);

           
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'notok',
                    'statuscode' => '2001',
                    'message' => 'Validation Failed',
                    'data' => $validator->messages()
                ]);
            }

           
            $pdfFile = $request->file('pdf_file1');
            $imageName = date("Ymdhis") . '_' . time() . '.' . $pdfFile->getClientOriginalExtension();

            // Check if the file already exists
            $folderPath = public_path('promocodepdf/' . $request->get('folder_name'));
            if (File::exists($folderPath . '/' . $imageName)) {
                return response()->json([
                    'status' => 'notok',
                    'statuscode' => '4000',
                    'message' => 'Error',
                    'data' => 'File Name Already Exists.'
                ]);
            }

            // Move the uploaded file to the desired location
            $pdfFile->move($folderPath, $imageName);

            // Return success response
            return response()->json([
                'status' => 'ok',
                'statuscode' => '4001',
                'message' => 'Success',
                'data' => ['file_name' => $imageName]
            ]);
        }

        // If no file is provided
        return response()->json([
            'status' => 'notok',
            'statuscode' => '4002',
            'message' => 'No File Provided',
            'data' => [],
        ]);
    }


   public function getPromoCodePdf($promoCodeId)
    {
        // Fetch promo code record from the database
        $promoCode = PromoCode::find($promoCodeId);

        if ($promoCode && $promoCode->pdf_file) {
            $folderName = 'promocodepdf';
            $filePath = public_path("files" . DIRECTORY_SEPARATOR . $folderName . DIRECTORY_SEPARATOR . $promoCode->pdf_file);


            if (File::exists($filePath)) {
                dd("hello");
                // Return the file directly for download
                return response()->file($filePath);
            }
           
            return response()->json([
                'status' => 'notok',
                'statuscode' => '404',
                'message' => 'PDF File Not Found',
            ]);
        }

        return response()->json([
            'status' => 'notok',
            'statuscode' => '404',
            'message' => 'Promo Code or File Not Found',
        ]);
    }

     public function coupontrack($id)
    {
        $data = Coupontrack::with(['user.userprofile', 'promocode','product'])
            ->where('promo_code_id', $id)
            ->get();

        if ($data->isEmpty()) {
             return  $this->sendNotOk('No coupon track data found','306');
        }

        return  $this->sendOk($data,'Coupon track view successfully','200'); 
    }

}

