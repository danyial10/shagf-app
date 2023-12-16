<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Validator;
use App\MetaData;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class MetaDataController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function metaList(Request $request)
    {
        $title = $request->title;

      if(isset($request->title)){
        $metaPages = MetaData::where('route_name','like', "%{$title}%")
        ->orderBy('id','DESC')
        ->paginate(10);
      }else{

        $metaPages = MetaData::orderBy('id', 'DESC')
        ->paginate(20);

      }
       
        if ($metaPages->isEmpty()) {
            return $this->sendNotOk('No Meta Data found.',302);
        }

        return $this->sendOk($metaPages,'MetaData fetched successfully',301);
    }



   
    public function metaShow($id)
    {
        $meta_data = MetaData::find($id);

        if($meta_data)
        {
            return response()->json([
                'status'    =>'ok',
                'statuscode'=>'304',
                'message'   =>'Meta Data Fetched Successfully',
                'data'      => $meta_data    
            ]);
        }

        return response()->json([
            'status'    => 'notok',
            'statuscode'=> '302',
            'message'   => 'No Meta Data found.'
        ]);
    }



    


   
    public function metaStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'route_name' => 'required|unique:meta_datas',
            
            
    
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

       
         $metaData = new MetaData;
         $metaData->route_name = $request->route_name;
         $metaData->meta_title  = $request->meta_title;
         $metaData->meta_description  = $request->meta_description;
         $metaData->meta_keywords  = $request->meta_keywords;
         $metaData->canonical_url  = $request->canonical_url;

         $metaData->og_title  = $request->og_title;
         $metaData->og_type  = $request->og_type;
         $metaData->og_description  = $request->og_description;
         $metaData->article_section  = $request->article_section;
         $metaData->twitter_card  = $request->twitter_card;
         $metaData->twitter_description  = $request->twitter_description;
         $metaData->twitter_title = $request->twitter_title;
        if ($metaData->save()) {
            return $this->sendResponse('Meta Data Added Successfully',301);
        }
         


    }

    public function metaEdit($id,Request $request)
    {
        $validator = Validator::make($request->all(), [
            'route_name' => 'required',
            
         ]);
 
         if($validator->fails())
         {
             
             return  $this->sendError('Validation Failed',$validator->messages());

         }

       
         $metaData = MetaData::find($id);
         if (!$metaData) {
           return $this->sendNotOk('invalid id',33);
         }

         $urlExist = MetaData::where('route_name',$request->route_name)
         ->where('id','!=',$metaData->id)->first();
         if ($urlExist) {
             return $this->sendNotOk('The route name has already been taken.',305);
         }
         $metaData->route_name = $request->route_name;
         $metaData->meta_title  = $request->meta_title;
         $metaData->meta_description  = $request->meta_description;
         $metaData->meta_keywords  = $request->meta_keywords;
         $metaData->canonical_url  = $request->canonical_url;

         $metaData->og_title  = $request->og_title;
         $metaData->og_type  = $request->og_type;
         $metaData->og_description  = $request->og_description;
         $metaData->article_section  = $request->article_section;
         $metaData->twitter_card  = $request->twitter_card;
         $metaData->twitter_description  = $request->twitter_description;
         $metaData->twitter_title = $request->twitter_title;
         
        if ($metaData->save()) {
            return $this->sendResponse('Meta Data updated Successfully',301);
        }
    }

    public function metaDestroy($id)
    {
        $meta=MetaData::find($id);
        if($meta)
        {
            $meta=MetaData::where('id',$id)->delete();
            return response()->json([
                'status'    =>'ok',
                'statuscode'=>'304',
                'message'   =>'Meta data Deleted Successfully',
            ]);
        }
        else
        {
            return $this->sendNotOk('Cannot delete  Meta data','302');
        }
    }
}
