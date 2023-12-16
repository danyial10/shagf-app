<?php

namespace App\Http\Controllers;
use Validator;
use App\Testimonial;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class TestimonialController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function testimonials()
    {
        $testimonials= Testimonial::select('comment','image','name','type')
        ->orderBy('id', 'DESC')
        ->where('status','active')
        ->get();
        if($testimonials->isEmpty())
        {
         
            return  $this->sendNotOk('There is no Testimonials','301');
        }

      
        return  $this->sendOk($testimonials,'Testimonials fetched Successfully','302');   
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'comment' => 'required',
            'customer_name'        => 'required',
            'type'        => 'required',
            'image'        => 'required',
            'status'        => 'required|in:active,inactive',
          
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $testimonial = new Testimonial;
        $testimonial->comment = $request->comment;
        $testimonial->name = $request->customer_name;
        $testimonial->type = $request->type;
        $testimonial->image = $request->image;
        $testimonial->status = $request->status;
        if ($testimonial->save()) {
            return  $this->sendOk($testimonial,'Testimonial saved Successfully','304');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function displayAll()
    {
        $testimonials= Testimonial::select('comment','image','name','type','status','id')
        ->orderBy('id', 'DESC')
      
        ->get();
        if($testimonials->isEmpty())
        {
         
            return  $this->sendNotOk('There is no Testimonials','301');
        }

      
        return  $this->sendOk($testimonials,'Testimonials fetched Successfully','302');  
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Testimonial  $testimonial
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $testimonial = Testimonial::find($id);
        if (!$testimonial) {
            return  $this->sendNotOk('Invalid Testimonial','301');
        }
      
            return  $this->sendOk($testimonial,'Testimonial fetched Successfully','304');  
        
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Testimonial  $testimonial
     * @return \Illuminate\Http\Response
     */
    public function statusUpdate(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
           
            
            'status'        => 'required|in:active,inactive',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $testimonial = Testimonial::find($id);
        if (!$testimonial) {
            return  $this->sendNotOk('Invalid Testimonial','301');
        }
      
        $testimonial->status = $request->status;
        if ($testimonial->save()) {
            return  $this->sendOk($testimonial,'Testimonial Updated Successfully','304');
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Testimonial  $testimonial
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
           
            'comment' => 'required',
            'customer_name'        => 'required',
            'type'        => 'required',
            'image'        => 'required',
            'status'        => 'required|in:active,inactive',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $testimonial = Testimonial::find($id);
        if (!$testimonial) {
            return  $this->sendNotOk('Invalid Testimonial','301');
        }
        $testimonial->comment = $request->comment;
        $testimonial->name = $request->customer_name;
        $testimonial->type = $request->type;
        $testimonial->image = $request->image;
        $testimonial->status = $request->status;
        if ($testimonial->save()) {
            return  $this->sendOk($testimonial,'Testimonial Updated Successfully','304');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Testimonial  $testimonial
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $testimonial = Testimonial::find($id);
        if (!$testimonial) {
            return  $this->sendNotOk('Invalid Testimonial','301');
        }
        if ($testimonial->delete()) {
            return  $this->sendResponse('Testimonial Deleted Successfully','304');  
        }
        
    }
}
