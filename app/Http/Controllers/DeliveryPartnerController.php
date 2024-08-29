<?php

namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Delivery_partner;
use Illuminate\Http\Request;
use Validator;
class DeliveryPartnerController extends ApiBaseController
{
    /**
     * Display a listing of all Delivery Parntners
     * 
     * URL: http://localhost:8003/api/listDeliverPartners
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function listDeliverPartners()
    {
        $delivery_partners=Delivery_partner::where('status', 'active')->get();
        if($delivery_partners->isEmpty())
        {
            return  $this->sendNotOk('There is no active Delivery partners','302');
        }
        return  $this->sendOk($delivery_partners->toArray(),'Delivery_partners fetched Successfully','301');
    }

     /**
     * Display a listing of all Delivery Parntners
     * 
     * URL: http://localhost:8003/api/deliveryPartnerList
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */
    public function deliveryPartnerList()
    {
        $delivery_partners=Delivery_partner::paginate(30);
        if($delivery_partners->isEmpty())
        {
            return  $this->sendNotOk('There is no  Delivery partners','302');
        }
        return  $this->sendOk($delivery_partners,'Delivery_partners fetched Successfully','301');
    }


    
    /**
     * Add new delivery deliveryPartner
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/deliveryPartnerStore
     * METHOD: GET
     *JSON INPUT FORMAT

            {
                
                "title": local-lyf,
                 "link": "dfdfdfd",
                "status": "active",
                "logo" : "sample.jpg",
            }

     */
    public function deliveryPartnerStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required|max:255|string',
            'logo' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'required|in:active,inactive',
            'link' 						=> 'required|max:255|string',
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $delivery_partner = new Delivery_partner;
        $delivery_partner->title = $request->title;
        $delivery_partner->logo = $request->logo;
        $delivery_partner->link = $request->link;
        $delivery_partner->status = $request->status;
        $saved = $delivery_partner->save();

       
        
        if ($saved) {
            return  $this->sendOk($delivery_partner,'delivery_partner Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }


    /**
     * Display a listing of the resource. - Delivery partner
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/deliveryPartnerShow/{id}
     * METHOD: GET
     *
     */
    public function deliveryPartnerShow($id)
    {
        
        $deliveryPartner = Delivery_partner::find($id);
        if ($deliveryPartner) {
            return  $this->sendOk($deliveryPartner,'delivery Partner fetched Successfully','304');  
        }

       return  $this->sendNotOk('No  deliveryPartner found','308');  

    }

   /**
     * Delivery_partner Update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/deliveryPartnerEdit/{id}
     * METHOD: GET
     *JSON INPUT FORMAT

           {
                
                "title": local-lyf,
                 "link": "dfdfdfd",
                "status": "active",
                "logo" : "sample.jpg",
            }

     */
    public function deliveryPartnerEdit(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'max:255|string',
            'logo' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'in:active,inactive',
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $delivery_partner = Delivery_partner::find($id);
        if(!$delivery_partner){
            return  $this->sendNotOk('Invalid ID','304');
        }

        if(isset($request->title))
        {
            $delivery_partner->title = $request->title;
        }
        if(isset($request->logo))
        {
            $delivery_partner->logo = $request->logo;
        }
        if(isset($request->link))
        {
            $delivery_partner->link = $request->link;
        }
        if(isset($request->status))
        {
            $delivery_partner->status = $request->status;
        }
       $saved = $delivery_partner->save();

        if ($saved) {
            return  $this->sendOk($delivery_partner,'delivery partner Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
    

    /*
    *Delivery Partner status update
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/cakeCategoriesStatusUpdate/{id}
    * METHOD: GET
    *JSON INPUT FORMAT

           {
               
       
               "status": "active"
               
           }

    */
   public function deliveryPartnerStatusUpdate(Request $request, $id)
   {   
       $validator = Validator::make($request->all(), [
          
           
           'status'        => 'in:active,inactive',
          
           
       ]);

       if($validator->fails())
       {
           return  $this->sendError('Validation Failed',$validator->messages());
       }  
        $delivery_partner = Delivery_partner::find($id);
        if(!$delivery_partner){
           return  $this->sendNotOk('Invalid ID','304');
       }

       $delivery_partner->status = $request->status;
       $saved = $delivery_partner->save();

       if ($saved) {
           return  $this->sendOk($delivery_partner,'delivery_partner status Updated Successfully','309');  
       }

      return  $this->sendNotOk('We Cannot Process Your Request','308');  

   }
    

   /**
     * Delete. - Cake category
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/deliveryPartnerDestroy/{id}
     * METHOD: GET
     *
     */
    public function deliveryPartnerDestroy($id)
    {
       $deliveryPartner = Delivery_partner::find($id);
       if(!$deliveryPartner)
       {
        return  $this->sendNotOk('There is no delivery Partner','308');   
       }
       $deleted = $deliveryPartner->delete();
        if ($deleted) {
            return  $this->sendResponse('delivery Partner deleted Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  

    }

}
