<?php

namespace App\Http\Controllers;
use App\Branch;
use App\Cake;
use Validator;
use App\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use DB;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class BannerController extends ApiBaseController
{
    /**
     * Display a listing of the Banners
     *
     *
     * URL: http://localhost:8003/api/banners/{type}
     * URL: http://localhost:8003/api/banners/cake   ----for banners of cake
     * URL: http://localhost:8003/api/banners/food   -----for banners of food
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function StoreBanners($type,$layout, $storeId, Request $request)
    {
        Log::info("banner type " . $request->type);
        $branch = Branch::query()->with('city')->findOrFail($storeId);
        $countryId = $branch->city->country_id;
        // return $layout;
        $q    =   Banner::
        where('type', $type)
        ->where('layout', $layout)
        ->where('country_code_id', $countryId)
        // ->where('layout', '==', $layout)
        ->where('status', 'active');
        
        if($request->type == "global") {
            $global_menu_count = Cake::where('global_menu', 'yes')->where('country_code_id', $countryId)->count();
            if($global_menu_count > 0) {
                $q->where('global_banner', 'yes');
            } 
        } else {
            $q->where('global_banner', 'no');
        }
        
        $banners = $q->get();

        if($banners->isEmpty())
        {
            $this->sendNotOk('No Banners added','3054');
        }

        return $this->sendOk($banners, 'Banners retrieved successfully.','301');
    }

    /**
     * Display a listing of the food banners
     *
     *
     * URL: http://localhost:8003/api/foodBannersList
     *
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function foodBannersList()
    {

        $banners = Banner::where('type', 'food')->with('country')->get();
        if($banners->isEmpty())
        {
            $this->sendNotOk('No Banners added','302');
        }

        return $this->sendOk($banners->toArray(), 'Banners retrieved successfully.','301');
    }



    /**
     * Display a listing of the cake banners
     *
     *
     * URL: http://localhost:8003/api/cakeBannersList
     *
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function cakeBannersList()
    {

        $banners = Banner::where('type', 'cake')->get();
        if($banners->isEmpty())
        {
            $this->sendNotOk('No Banners added','302');
        }

        return $this->sendOk($banners->toArray(), 'Banners retrieved successfully.','301');
    }


    /**
     * Display a listing of the cake banners
     *
     *
     * URL: http://localhost:8003/api/BannersList
     *
     * METHOD: GET
     *
     * @return \Illuminate\Http\Response
     */
    public function BannersList(Request $request)
    {
        $country_code_id = $request->country_code_id ? $request->country_code_id : 3;
        $query = Banner::orderBy('id', 'DESC')
        ->with('country')
        ->where('country_code_id', $country_code_id);
        
        if($request->s_type)
            $query->where('destination_type', $request->s_type);
            
        if($request->s_layout)
            $query->where('layout', $request->s_layout);
        
        
        $banners = $query->get();
        if($banners->isEmpty())
        {
            $this->sendNotOk('No Banners added','302');
        }

        return $this->sendOk($banners->toArray(), 'Banners retrieved successfully.','301');
    }

/**
     * Add new delivery deliveryPartner
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/bannerStore
     * METHOD: GET
     *JSON INPUT FORMAT

                 {

                 "type": "cake",
                "status": "active",
                "image" : "sample.jpg",
                 "destination_type" : "specific",
                  "destination_id" : "2"
 }
     */

    public function bannerStore(Request $request)
    {
        // return $request->All();
        $validator = Validator::make($request->all(), [

            'type' 						=> 'required|in:cake,food',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'required|in:active,inactive',
            'layout'        => 'required',
            'country_code_id' => 'required|integer'
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
<<<<<<< HEAD
=======
        $banner = new Banner;
        $banner->type = $request->type;
        // if ($request->has('image'))  {
        //     $file = $request->file('image');
        //     $fileName = time() . '.' . $file->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/images/banners/", $fileName);
        //     $banner->image = "images/banners/$fileName";
        // }
        $banner->image = "images/banners/" . $request->image;
        $banner->status = $request->status;
        $banner->layout = $request->layout;
        $banner->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        $banner->global_banner = $request->global_banner;
        $banner->always = $request->always;
        // $banner->from_date = $request->from_date;
        // $banner->to_date = $request->to_date;
>>>>>>> 83061f46cb013ae8678bf4c953137c5c59d5cd14

        $loginuser = JWTAuth::parseToken()->authenticate();

        if($loginuser->type== 1)
        {
            $banner = new Banner;
            $banner->type = $request->type;
            // if ($request->has('image'))  {
            //     $file = $request->file('image');
            //     $fileName = time() . '.' . $file->getClientOriginalExtension();
            //     $request->file('image')->storeAs("public/images/banners/", $fileName);
            //     $banner->image = "images/banners/$fileName";
            // }
            $banner->image = "images/banners/" . $request->image;
            $banner->status = $request->status;
            $banner->layout = $request->layout;
            $banner->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
            $banner->global_banner = $request->global_banner;
            // $banner->from_date = $request->from_date;
            // $banner->to_date = $request->to_date;

            $banner->from_date = $request->from_date ?: now();  // Set current date-time if null
            $banner->to_date = $request->to_date ?: now();
            if($request->type=="food"){
                $banner->destination_id = "0";
                $banner->destination_type = "nil";
            }else{
                $banner->destination_type=$request->destination_type;
                    if($request->destination_type=="specific"){

                        $banner->destination_id = $request->destination_id;
                    }else if($request->destination_type=="category"){
                      $banner->destination_id = $request->destination_id;
                    }else if($request->destination_type=="external"){
                      $banner->destination_id = $request->destination_id;
                    }
                    else{
                        $banner->destination_id = "0";
                    }
            }
            $saved = $banner->save();



            if ($saved) {
                return  $this->sendOk($banner,'banner Added Successfully','304');
            }

           return  $this->sendNotOk('We Cannot Process Your Request','308');
        }
        else
        {
            return  $this->sendNotOk('Unauthorized User','309'); 
        }

    }

    /**
     * Display a listing of the resource. - Delivery partner
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/bannerShow/{id}
     * METHOD: GET
     *
     */
    public function bannerShow($id)
    {

        $banner = Banner::with('destination')->find($id);
        if ($banner) {
            return  $this->sendOk($banner,'banner fetched Successfully','304');
        }

       return  $this->sendNotOk('No  banner found','308');

    }

    /**
     * banner Update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/bannerEdit/{id}
     * METHOD: GET
     *JSON INPUT FORMAT


             {

                 "type": "cake",
                "status": "active",
                "image" : "sample.jpg",
                 "destination_type" : "specific",
                  "destination_id" : "2"
 }
     */
    public function bannerEdit(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [

            'type' 						=> 'max:255|string',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'in:active,inactive',
            'country_code_id' => 'required|integer'
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }
        $banner = Banner::find($id);

        if(!$banner){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $loginuser = JWTAuth::parseToken()->authenticate();

        if($loginuser->type== 1)
        {

<<<<<<< HEAD
            if(isset($request->type))
            {
                $banner->type = $request->type;
=======
        if(isset($request->status))
        {
            $banner->status = $request->status;
        }
        if(isset($request->layout))
        {
            $banner->layout = $request->layout;
        }
        if(isset($request->from_date))
        {
            $banner->from_date = $request->from_date;
        }
        if(isset($request->to_date))
        {
            $banner->to_date = $request->to_date;
        }
        if(isset($request->always))
        {
            $banner->always = $request->always;
        }
        if(isset($request->country_code_id))
        {
            $banner->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
        }
        if(isset($request->destination_id)){

            if($request->type=="food"){
                $banner->destination_id = "0";
                $banner->destination_type = "nil";
            }else{
                $banner->destination_type = $request->destination_type;
                    if($request->destination_type=="specific"){


                        $banner->destination_id = $request->destination_id;
                    }elseif($request->destination_type=="category"){
                      $banner->destination_id = $request->destination_id;
                    }else if($request->destination_type=="external"){
                  $banner->destination_id = $request->destination_id;
                } else{
                        $banner->destination_id = "0";
                    }
>>>>>>> 83061f46cb013ae8678bf4c953137c5c59d5cd14
            }

            // if ($request->has('image'))  {
            //     $file = $request->file('image');
            //     $fileName = time() . '.' . $file->getClientOriginalExtension();
            //     $request->file('image')->storeAs("public/images/banners/", $fileName);
            //     $banner->image = "images/banners/$fileName";
            // }
        
            $banner->image = $request->image;
            $banner->global_banner = $request->global_banner;

            if(isset($request->status))
            {
                $banner->status = $request->status;
            }
            if(isset($request->layout))
            {
                $banner->layout = $request->layout;
            }
            if(isset($request->from_date))
            {
                $banner->from_date = $request->from_date;
            }
            if(isset($request->to_date))
            {
                $banner->to_date = $request->to_date;
            }
            if(isset($request->country_code_id))
            {
                $banner->country_code_id = $request->country_code_id ? $request->country_code_id : 0;
            }
            if(isset($request->destination_id)){

                if($request->type=="food"){
                    $banner->destination_id = "0";
                    $banner->destination_type = "nil";
                }else{
                    $banner->destination_type = $request->destination_type;
                        if($request->destination_type=="specific"){


                            $banner->destination_id = $request->destination_id;
                        }elseif($request->destination_type=="category"){
                          $banner->destination_id = $request->destination_id;
                        }else if($request->destination_type=="external"){
                      $banner->destination_id = $request->destination_id;
                    } else{
                            $banner->destination_id = "0";
                        }
                }
            }

            $saved = $banner->save();

            if ($saved) {
                return  $this->sendOk($banner,'banner Updated Successfully','304');
            }

           return  $this->sendNotOk('We Cannot Process Your Request','308');
        }
        else
        {
            return  $this->sendNotOk('Unauthorized User','309');  
        }

    }

    /*
    *Delivery Partner status update
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/bannerStatusUpdate/{id}
    * METHOD: post
    *JSON INPUT FORMAT

           {


               "status": "active"

           }

    */
    public function bannerStatusUpdate(Request $request, $id)
    {
       $validator = Validator::make($request->all(), [


           'status'        => 'in:active,inactive',


       ]);

       if($validator->fails())
       {
           return  $this->sendError('Validation Failed',$validator->messages());
       }
        $banner = Banner::find($id);
        if(!$banner){
           return  $this->sendNotOk('Invalid ID','304');
       }

        $loginuser = JWTAuth::parseToken()->authenticate();

        if($loginuser->type== 1)
        {
           $banner->status = $request->status;
           $saved = $banner->save();

           if ($saved) {
               return  $this->sendOk($banner,'banner status Updated Successfully','309');
           }

          return  $this->sendNotOk('We Cannot Process Your Request','308');
        }
        else
        {
            return  $this->sendNotOk('Unauthorized User','309');  
        }

   }


   /**
     * Delete. - Banner
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/bannerDestroy/{id}
     * METHOD: GET
     *
     */
    public function bannerDestroy($id)
    {
       $banner = Banner::find($id);
       if(!$banner)
       {
        return  $this->sendNotOk('There is no banner','308');
       }
       $deleted = $banner->delete();
        if ($deleted) {
            return  $this->sendResponse('banner deleted Successfully','304');
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');

    }

    public function banners1($type,$layout)
    {
        // return $layout;
        $banners    =   Banner::select('id','type','image','destination_id','destination_type','layout','from_date','to_date')
        ->where('type', $type)
        ->where('layout', $layout)
        // ->where('layout', '==', $layout)
        ->where('status', 'active')
        ->get();

        if($banners->isEmpty())
        {
            $this->sendNotOk('No Banners added','3054');
        }

        return $this->sendOk($banners, 'Banners retrieved successfully.','301');
    }
    public function banners2($type, $layout)
    {
        $banners = Banner::select('id', 'type', 'image', 'destination_id', 'destination_type', 'layout', 'from_date', 'to_date')
            ->where('type', $type)
            ->where('layout', $layout)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereDate('to_date', '>=', today()) 
                      ->orWhereNull('to_date'); 
            })
            ->get();
        if ($banners->isEmpty()) {
            return $this->sendNotOk('No Banners added', '3054');
        }

        return $this->sendOk($banners, 'Banners retrieved successfully.', '301');
    }



    public function banners($type, $layout)
    {
        $banners = Banner::select('id', 'type', 'image', 'destination_id', 'destination_type', 'layout', 'from_date', 'to_date', 'always')
            ->where('type', $type)
            ->where('layout', $layout)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->where('always', 'inactive_time') // Show all banners when always is inactive
                      ->orWhere(function ($q) {
                          $q->where('always', 'active_time')
                            ->where('from_date', '<=', now()) 
                            ->whereRaw("DATE(to_date) >= ?", [now()->format('Y-m-d')]); // Compare only date, ignoring time
                      });
            })
            ->get();

        if ($banners->isEmpty()) {
            return $this->sendNotOk('No Banners added', '3054');
        }

        return $this->sendOk($banners, 'Banners retrieved successfully.', '301');
    }



}
