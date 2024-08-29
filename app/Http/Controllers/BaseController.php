<?php

namespace App\Http\Controllers;
use Validator;
use App\Base;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class BaseController extends ApiBaseController
{
    /**
     *  Display Customize sizes.
     * URL: http://localhost:8003/api/toppingsDisplay
     * 
     *  {
         	"size": "1 Kg",
         	"shape":"square" //circle
         }
     * 
     * 
     * METHOD: post
     */
    public function basesDisplay(Request $request)
    {
        // $validator = Validator::make($request->all(), [
        //     'size' => 'required',
        //     'type' => 'required',
        // ], $messages);

        // if($validator->fails())
        // {
        //     return response()->json([
        //         'status'=>'notok',
        //         'statuscode'=>'2001',
        //         'message'=>'Validation Failed',
        //         'data' => $validator->messages()
        //     ]);
        // }
        $size = $request->size;
        $type = $request->shape;
        
        $bases = Base::with(['baseprice' => function ($query)use ($size) {
            $query->where('size',$size); // fields from product table
            
              // fields from images table, 
            
            }])->where('status', 'active')
            ->where('shape', $type)
            ->get(); // fields from Product_category table
            
           
        if($bases->isEmpty()){
            return $this->sendNotOk('No bases', '302');
        }
        return $this->sendOk($bases, 'bases retrieved successfully.','301');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function baseList($type)
    {
        $base = Base::with('baseprice')->where('shape', $type)
        ->paginate(3);
       
       
        if($base->isEmpty()){
            return $this->sendNotOk('No base', '302');
        }
        return $this->sendOk($base, 'base retrieved successfully.','301');
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Base  $base
     * @return \Illuminate\Http\Response
     */
    public function show(Base $base)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Base  $base
     * @return \Illuminate\Http\Response
     */
    public function edit(Base $base)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Base  $base
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Base $base)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Base  $base
     * @return \Illuminate\Http\Response
     */
    public function destroy(Base $base)
    {
        //
    }
}
