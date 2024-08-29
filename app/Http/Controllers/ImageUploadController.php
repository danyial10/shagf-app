<?php

namespace App\Http\Controllers;
use Validator;
use File;
use JWTAuth;
use JWTAuthException;
use App\ImageUpload;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class ImageUploadController extends ApiBaseController
{
    /**
    * To insert image in the file directory.
    *
    * @param  \Illuminate\Http\Request  $request
    * @return \Illuminate\Http\Response
    *
    * URL: localhost:8003/api/uploadImage
    * METHOD: POST

    JSON INPUT FORMAT

    {
        image_name: file,
        user_id: 1
        
    }
    */

    public function uploadImage(Request $request)
    {

        $validator = Validator::make($request->all(), [
           
            'user_id' 						=> 'required',
            
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
       
        if($request->hasFile('image_name'))
        {
            $messages = [
                'image' => 'The <b>File</b> must be an image.',
                'mimes' => 'The <b>Image</b> must be a file of type jpeg.',
            ];

            $validator = Validator::make($request->all(), [
                'image_name' => 'required|image|mimes:jpeg,bmp,png',
            ], $messages);

            if($validator->fails())
            {
                return response()->json([
                    'status'=>'notok',
                    'statuscode'=>'2001',
                    'message'=>'Validation Failed',
                    'data' => $validator->messages()
                ]);
            }

            // $imageName = date("Ymdhis").'_'.time().'_'.$request->image_name->getClientOriginalName(); //image renamed.
            $imageName = date("Ymdhis").'_'.time().'.'.$request->image_name->getClientOriginalExtension();
            // $imageName = date("Ymdhis").'_'.time(); 

            if(File::exists(public_path('images/'.'designs'.'/'.$imageName)))
            {
                $status = [
                    'status'=>'notok',
                    'statuscode'=>'4000',
                    'message'=>'error',
                    'data' => 'File Name Already Exist.'
                ];
                return response()->json($status);
            }

        
        
            $image_stored = $request->image_name->move(public_path('images/'.'designs'.'/'), $imageName); //storing Image
            if($image_stored){
                $image_save = new ImageUpload;
                $image_save->image =$imageName;
                // $user = JWTAuth::parseToken()->toUser();
                // if(!$user){
                //     return  $this->sendNotOk('Invalid ID','303');
                // }
                $image_save->user_id =$request->user_id;

              $saved =   $image_save->save();
               if($saved){
                return $this->sendOk($image_save->id, 'Image Uploaded successfully.','301');
               }
            }
            // $status = [
            //     'status'=>'notok',
            //     'statuscode'=>'4002',
            //     'message'=>'error',
            //     'data' => 'Image Upload Failed'
            // ];
            // return response()->json($status);
           
            
        }

        $status = [
            'status'=>'notok',
            'statuscode'=>'4002',
            'message'=>'error',
            'data' => 'Image Upload Failed'
        ];
        return response()->json($status);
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
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\ImageUpload  $imageUpload
     * @return \Illuminate\Http\Response
     */
    public function show(ImageUpload $imageUpload)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\ImageUpload  $imageUpload
     * @return \Illuminate\Http\Response
     */
    public function edit(ImageUpload $imageUpload)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\ImageUpload  $imageUpload
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ImageUpload $imageUpload)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\ImageUpload  $imageUpload
     * @return \Illuminate\Http\Response
     */
    public function destroy(ImageUpload $imageUpload)
    {
        //
    }
}
