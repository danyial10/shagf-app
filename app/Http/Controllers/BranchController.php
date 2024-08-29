<?php

namespace App\Http\Controllers;
use Validator;

use App\Branch;
use App\Cake;
use App\Company;
use App\City;
use App\User_address;
use App\Settings;

use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use JWTAuth;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
class BranchController extends ApiBaseController
{
    /**
     * Display a listing of the resource. - Branch
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/brackList
     * METHOD: GET
     *
     */
    public function branchList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $branch = Branch::join('cities as c', 'branches.city_id', '=', 'c.id')
            ->where('c.country_id', $country_code_id)
            ->orderBy('branches.id', 'DESC')
            ->select('branches.*')
            ->get();
        return  $this->sendOk($branch,'branch fetched Successfully','304');

    }

    /**
     * Display a listing of the resource. - Branch
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/branchesShow/{id}
     * METHOD: GET
     *
     */
    public function branchesShow($id)
    {

        $branch = Branch::with('city')->find($id);
        if ($branch) {
            return  $this->sendOk($branch,'branch fetched Successfully','304');
        }

       return  $this->sendNotOk('No  Branch found','308');

    }

   /**
     * Delete. - City
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/branchDestroy/{id}
     * METHOD: GET
     *
     */
    public function branchDestroy($id)
    {
       $branch = Branch::find($id);
       if(!$branch)
       {
        return  $this->sendNotOk('There is no branch','308');
       }
       $deleted = $branch->delete();
        if ($deleted) {
            return  $this->sendResponse('Branch deleted Successfully','304');
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');

    }

  /**
     * banner store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/branchStore
     * METHOD: post
     *JSON INPUT FORMAT

             {

                "title": "local-lyf",
                  "address": "fsdrgdg fdfsdf dffd",
                "status": "active",
                 "mobile": "964577789",
                "longitude" : "102.54545",
                 "latitude" : "102.54545",
                 "city_id" : "2"


            }
     */
    public function branchStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'	=> 'required|max:255|string',
            'longitude' =>'required',
            'address' =>'required',
            'mobile' =>'required',
            'latitude' =>'required',
            'status'        => 'required|in:active,inactive',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'city_id' => 'required',
            'company_id' => 'required',
            'opening_time' => 'required',
            'closing_time' => 'required',
            'online_payment' => 'required|in:yes,no',
            'cod' => 'required',
            'pickup' => 'required',
            'shop_closed' => 'required',
            'outlet_code' => 'required',
            'online_payment_enabled' => 'required|boolean',
        ]);

        if($validator->fails()){
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $city = City::with('country')->find($request->city_id);
        if(!$city){
            return  $this->sendNotOk('Invalid city','308');
        }

        $branch = new Branch;
        if ($request->company_id && $request->company_id != 0) {
            $company = Company::find($request->company_id);
            if (!$company) {
                return  $this->sendNotOk('Invalid company', '308');
            }
            $branch->company_id = $request->company_id;
        }
        $branch->title = $request->title;
        $branch->address = $request->address;
        $branch->mobile = $request->mobile;
        $branch->longitude = $request->longitude;
        $branch->latitude = $request->latitude;
        $branch->status = $request->status;
        $branch->image = $request->image;
        $branch->opening_time = $request->opening_time;
        $branch->closing_time = $request->closing_time;
        $branch->online_payment = $request->online_payment;
        $branch->cod = $request->cod;
        $branch->pickup = $request->pickup;
        $branch->shop_closed = $request->shop_closed;
        $branch->outlet_code = $request->outlet_code;
        $branch->online_payment_enabled = $request->online_payment_enabled;

        $saved = $city->branches()->save($branch);

        // saving all products to this branch available in country
        $country = $city->country;
        if($country){
            $countryProducts = Cake::where('country_code_id', $country->id)->pluck('id');
            $branch->products()->sync($countryProducts);
        }

        if ($saved) {
            return  $this->sendOk($city,'Branch Added Successfully','304');
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');

    }




   /**
     * banner update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/branchUpdate
     * METHOD: post
     *JSON INPUT FORMAT

             {

                "title": "local-lyf",
                  "address": "fsdrgdg fdfsdf dffd",
                "status": "active",
                 "mobile": "964577789",
                "longitude" : "102.54545",
                 "latitude" : "102.54545",
                 "city_id" : "2"


            }
     */
    public function branchUpdate(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'title'	=> 'required|max:255|string',
            'longitude' =>'required',
            'address' =>'required',
            'mobile' =>'required',
            'latitude' =>'required',
            'status'        => 'required|in:active,inactive',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'city_id' => 'required',
            'company_id' => 'required',
            'opening_time' => 'required',
            'closing_time' => 'required',
            'online_payment' => 'required|in:yes,no',
            'cod' => 'required',
            'pickup' => 'required',
            'delivery' => 'required',
            'shop_closed' => 'required',
            'outlet_code' => 'required',
            'online_payment_enabled' => 'required|boolean',
        ]);

        info($id);
        if($validator->fails()){
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $city = City::find($request->city_id);
        if(!$city){
            return  $this->sendNotOk('Invalid city','308');
        }

        $company = Company::find($request->company_id);
        if (!$company) {
            return  $this->sendNotOk('Invalid Company', '308');
        }
        $branch = Branch::find($id);

        if($request->title){
            $branch->title = $request->title;
        }
        if($request->company_id){
            $branch->company_id = $request->company_id;
        }
        if($request->address){
            $branch->address = $request->address;
        }
        if($request->mobile){
            $branch->mobile = $request->mobile;
        }
        if($request->longitude){
            $branch->longitude = $request->longitude;
        }
        if($request->latitude){
            $branch->latitude = $request->latitude;
        }
        if($request->status){
            $branch->status = $request->status;
        }
        if($request->image){
            $branch->image = $request->image;
        }
        if($request->opening_time) {
            $branch->opening_time = $request->opening_time;
        }
        if($request->closing_time) {
            $branch->closing_time = $request->closing_time;
        }
        if($request->online_payment) {
            $branch->online_payment = $request->online_payment;
        }
        if($request->cod) {
            $branch->cod = $request->cod;
        }
        if($request->pickup) {
            $branch->pickup = $request->pickup;
        }
        if($request->delivery) {
            $branch->delivery = $request->delivery;
        }
        if($request->shop_closed) {
            $branch->shop_closed = $request->shop_closed;
        }
        if($request->outlet_code) {
            $branch->outlet_code = $request->outlet_code;
        }
        if($request->online_payment_enabled) {
            $branch->online_payment_enabled = $request->online_payment_enabled;
        }
        $saved = $city->branches()->save($branch);
        
        if($request->delivery == 'no') {
            $user_addresses = User_address::where('store_id', $id)->get();
            $delivery_km = Settings::where('attribute_name','delivery_km')->first();
            foreach($user_addresses as $user_address) {
                $latitude=$user_address->latitude;
                $longitude=$user_address->longitude;
                $branch = Branch::select(DB::raw('id, ( 6371  * acos( cos( radians('.$latitude.') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians('.$longitude.') ) + sin( radians('.$latitude.') ) * sin( radians( latitude ) ) ) ) AS distance'))
                ->having('distance', '<', $delivery_km->attribute_value)
                ->orderBy('distance')
                ->where('status', 'active')
                ->where('delivery', 'yes')
                ->first();
                
                if($branch) {
                    $user_address->store_id = $branch->id;
                    $user_address->save();
                } else {
                    $user_address->store_id = 0;
                    $user_address->save();
                }
            }
        }

        if ($saved) {
            return  $this->sendOk($city,'Branch Updated Successfully','304');
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');

    }


    public function BranchStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [


            'status'        => 'in:active,inactive',


        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
         $branch = Branch::find($id);
         if(!$branch){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $branch->status = $request->status;
        $branch->shop_closed = $request->status == 'active' ? 'no' : 'yes';
        $saved = $branch->save();

        if ($saved) {
            return  $this->sendOk($branch,'City status Updated Successfully','309');
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Branch  $branch
     * @return \Illuminate\Http\Response
     */
    public function destroy(Branch $branch)
    {
        //
    }

    public function getNearStore(Request $request)
    {
        Log::info("lat long", [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();
        //Log::info("user", [$user]);
        $latitude=$request->latitude;
        $longitude=$request->longitude;
        
        $delivery_km = Settings::where('attribute_name','delivery_km')->first();
        
        $branch = Branch::select(DB::raw('id,title,currency,address,payment_gateway_id, ( 6371  * acos( cos( radians('.$latitude.') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians('.$longitude.') ) + sin( radians('.$latitude.') ) * sin( radians( latitude ) ) ) ) AS distance'))
        ->having('distance', '<', $delivery_km->attribute_value)
        ->orderBy('distance')
        ->where('status', 'active')
        ->where('delivery', 'yes')
        ->first();

        if (!$branch) {
            return  $this->sendOk([], 'Sorry you selected address outside our coverage Area, Please select the address from Riyadh','308');
        }

        return  $this->sendOk($branch,'Address is deliverable','309');
    }
    
    public function getNearStoreNew(Request $request)
    {
        Log::info("lat long", [$request->all()]);
        $user = JWTAuth::parseToken()->toUser();
        //Log::info("user", [$user]);
        $latitude=$request->latitude;
        $longitude=$request->longitude;
        
        $delivery_km = Settings::where('attribute_name','delivery_km')->first();
        
        $branch = Branch::select(DB::raw('id,title,currency,address,payment_gateway_id, ( 6371  * acos( cos( radians('.$latitude.') ) * cos( radians( latitude ) ) * cos( radians( longitude ) - radians('.$longitude.') ) + sin( radians('.$latitude.') ) * sin( radians( latitude ) ) ) ) AS distance'))
        ->having('distance', '<', $delivery_km->attribute_value)
        ->orderBy('distance')
        ->where('status', 'active')
        ->where('delivery', 'yes')
        ->first();

        if (!$branch) {
            return  $this->sendOk([], 'Sorry you selected address outside our coverage Area, Please select the address from Riyadh','308');
        }

        return  $this->sendOk($branch,'Address is deliverable','309');
    }

    public function changeBranchPaymentStaus($id)
    {
        $branchData = Branch::find($id);
        if ($branchData) {

            $branchData->online_payment_enabled == 1 ? $branchData->online_payment_enabled = 0 : $branchData->online_payment_enabled = 1;
            if ($branchData->save()) {
                return $this->sendOk($branchData, 'Branch status updated', 200);
            } else {
                return $this->sendNotOk('Branch status not updated', 404);
            }
        } else {
            return $this->sendNotOk('Branch status not updated', 404);
        }
    }

    public function bulkUpdateStores(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'csv_file' 	=> 'required'
        ]);
    
       
        if($validator->fails()) {
            return  $this->sendError('Validation Failed', $validator->messages());
           
        }

        $file = $request->file('csv_file');

        $importCsv = new CommonController;
        $data = $importCsv->importCSV($file);

        if($data) 
        {
            $j = 0;
            foreach ($data as $importData) {
                $j++;
                try {
                    DB::beginTransaction();
                    Branch::updateOrCreate(
                        [
                            'outlet_code' => $importData[0]
                        ],
                        [
                            'title' => $importData[1],
                            'address' => $importData[2],
                            'mobile' => $importData[3],
                            'latitude' => $importData[4],
                            'longitude' => $importData[5],
                            'opening_time' => $importData[7],
                            'closing_time' => $importData[8],
                            'online_payment' => $importData[9],
                            'cod' => $importData[10],
                            'pickup' => $importData[11],
                            'company_id' => $importData[13],
                            'status' => $importData[14]
                        ]
                    );
                    DB::commit();
                    
                } catch (\Exception $e) {
                    throw $e;
                    Log::info("error", [$e]);
                    DB::rollBack();
                    
                }
            }
            return $this->sendOk([], 'update done', 404);
        } else {
            return $this->sendNotOk('update failed', 404);
        }
        
    }
}
