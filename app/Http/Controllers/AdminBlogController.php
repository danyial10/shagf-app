<?php

namespace App\Http\Controllers;
use Validator;
use App\Blog;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class AdminBlogController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function blogList()
    {
        $Blog= Blog::
        orderBy('id', 'DESC')
        // ->where('status','active')
        ->where('deleted_at',null)
        ->paginate(10);
        if($Blog->isEmpty())
        {         
            return  $this->sendNotOk('There is no Blog','301');
        }
        return  $this->sendOk($Blog,'Blog list fetched Successfully','302');   
    }
    
    public function blogListCustomer()
    {
        $Blog= Blog::orderBy('id', 'DESC')
        // ->where('status','active')
        ->where('deleted_at',null)
        ->get();
        // if($Blog->isEmpty())
        // {         
        //     return  $this->sendNotOk('There is no Blog','301');
        // }
        return  $this->sendOk($Blog,'Blog list fetched Successfully','302');   
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        $validator = Validator::make($request->all(), [           
            'title' => 'required',
            'description' => 'required',            
            'status' => 'required|in:active,inactive',
            'slug' => 'required|unique:blogs,slug',
            'image' => 'required',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $blog = new Blog;
        $blog->title = $request->title;
        $blog->description = $request->description;
        $blog->status = $request->status;
        $blog->slug = $request->slug;
        $blog->quote = $request->quote;
        $blog->author = $request->author;
        $blog->published_date = $request->published_date;
        $blog->image = $request->image;

        // if ($request->has('image'))  {
        //     $blogFile = $request->file('image');
        //     $blogFileName = $blog->id. '-' . time() . '.' . $blogFile->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/blog/", $blogFileName);
        //     $blog->image = "public/blog/$blogFileName";
        // }

        if ($blog->save()) {
            return  $this->sendOk($blog,'Blog saved Successfully','304');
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
        $Blog= Blog::select('title','description','status','id')
        ->orderBy('id', 'DESC')
        ->where('deleted_at',null)
        ->get();
        if($Blog->isEmpty())
        {         
            return  $this->sendNotOk('There is no Blogs','301');
        }
        return  $this->sendOk($Blog,'Blogs fetched Successfully','302');  
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Testimonial  $testimonial
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $Blog = Blog::find($id);
        if (!$Blog) {
            return  $this->sendNotOk('Invalid Blog','301');
        }      
        return  $this->sendOk($Blog,'Blog fetched Successfully','304');  
        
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
        $Blog = Blog::find($id);
        if (!$Blog) {
            return  $this->sendNotOk('Invalid Blog','301');
        }
      
        $Blog->status = $request->status;
        if ($Blog->save()) {
            return  $this->sendOk($Blog,'Blog Updated Successfully','304');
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
            'title' => 'required',
            'description' => 'required',            
            'status' => 'required|in:active,inactive',
            'slug' => 'required|unique:blogs,slug,' . $id,
            'image' => 'required',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $blog = Blog::find($id);

        if (!$blog) {
            return  $this->sendNotOk('Invalid Blog','301');
        }
        $blog->title = $request->title;
        $blog->description = $request->description;
        $blog->status = $request->status;
        $blog->slug = $request->slug;
        $blog->quote = $request->quote;
        $blog->author = $request->author;
        $blog->published_date = $request->published_date;
        $blog->image = $request->image;

        // if ($request->has('image'))  {
        //     $blogFile = $request->file('image');
        //     $blogFileName = $blog->id. '-' . time() . '.' . $blogFile->getClientOriginalExtension();
        //     $request->file('image')->storeAs("public/blog/", $blogFileName);
        //     $blog->image = "public/blog/$blogFileName";
        // }

        if ($blog->save()) {
            return  $this->sendOk($blog,'Blog Updated Successfully','304');
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Blog  $Blog
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $Blog = Blog::find($id);
        if (!$Blog) {
            return  $this->sendNotOk('Invalid Blog','301');
        }
        if ($Blog->delete()) {
            return  $this->sendResponse('Blog Deleted Successfully','304');  
        }
        
    }
}
