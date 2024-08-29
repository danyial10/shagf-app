<?php

namespace App\Http\Controllers;
use Validator;
use App\Food_category;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class FoodCategoryController extends APIBaseController
{
    /**
     * Display a listing of the food_categories.
     * URL: http://localhost:8003/api/foodCategories
     * METHOD: GET
	 *
		
     * 
     *
     * @return \Illuminate\Http\Response
     */
    public function categories()
    {
        $food_categories=Food_category::select('id','title','image')
        ->where('status', 'active')->get();

        
        if($food_categories->isEmpty())
        {
            return $this->sendNotOk('No food_categories added', '302'); 
        }
        return $this->sendOk($food_categories->toArray(), 'food_categories retrieved successfully.','301');
    }

   /**
     * Display a listing of the food_categories.
     * URL: http://localhost:8003/api/foodCategoryList
     * METHOD: GET
	 *
		
     * 
     *
     * @return \Illuminate\Http\Response
     */
    public function foodCategoryList()
    {
        $food_category = Food_category::orderBy('id', 'DESC')->paginate(30)->toArray();
        return  $this->sendOk($food_category,'Food Category fetched Successfully','304'); 
    }

    /**
     * Display a listing of the food_categories.
     * URL: http://localhost:8003/api/foodCategoryList
     * METHOD: GET
	 *
		
     * 
     *
     * @return \Illuminate\Http\Response
     */
    public function foodCategoriesSelectList()
    {
        $food_category_list = Food_category::all();
        if ($food_category_list) {
            return  $this->sendOk($food_category_list,'Food Category fetched Successfully','304');  
        }

       return  $this->sendNotOk('No Active Cake category Under this category','308');  

    }

    /**
     * food category store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/foodCategoryStore
     * METHOD: post
     *JSON INPUT FORMAT

            {
                
                "title": local-lyf,
                
                "status": "active",
                "image" : "sample.jpg",
            }

     */
    public function foodCategoryStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required|max:255|string',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'required|in:active,inactive',
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $food_category = new Food_category;
        $food_category->title = $request->title;
        $food_category->image = $request->image;
        $food_category->status = $request->status;
        $saved = $food_category->save();

       
        
        if ($saved) {
            return  $this->sendOk($food_category,'Food Category Added Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }

     /**
     * Display a listing of the resource. - food category List
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/foodCategoriesShow/{id}
     * METHOD: GET
     *
     */
    public function foodCategoriesShow($id)
    {
        
        $foodCategory = Food_category::find($id);
        if ($foodCategory) {
            return  $this->sendOk($foodCategory,'food Category fetched Successfully','304');  
        }

       return  $this->sendNotOk('No  food category found','308');  

    }


    /**
     * food category Update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/foodCategoriesUpdate/{id}
     * METHOD: GET
     *JSON INPUT FORMAT

            {
                
                "title": local-lyf,
                
                "status": "active",
                "image" : "sample.jpg",
            }

     */
    public function foodCategoriesUpdate(Request $request, $id)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'max:255|string',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'in:active,inactive',
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        $food_category = Food_category::find($id);
        if(!$food_category){
            return  $this->sendNotOk('Invalid ID','304');
        }

        if(isset($request->title))
        {
            $food_category->title = $request->title;
        }
        if(isset($request->image))
        {
            $food_category->image = $request->image;
        }
        if(isset($request->status))
        {
            $food_category->status = $request->status;
        }
       $saved = $food_category->save();

        if ($saved) {
            return  $this->sendOk($food_category,'Food category Updated Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  

    }
    

    /*
    *food category status update
    *
    * @return \Illuminate\Http\Response
    *
    * http://localhost:8003/api/v1/foodCategoriesStatusUpdate/{id}
    * METHOD: GET
    *JSON INPUT FORMAT

           {
               
       
               "status": "active",
               
           }

    */
   public function foodCategoriesStatusUpdate(Request $request, $id)
   {   
       $validator = Validator::make($request->all(), [
          
           
           'status'        => 'in:active,inactive',
          
           
       ]);

       if($validator->fails())
       {
           return  $this->sendError('Validation Failed',$validator->messages());
       }  
        $food_category = Food_category::find($id);
        if(!$food_category){
           return  $this->sendNotOk('Invalid ID','304');
       }

       $food_category->status = $request->status;
       $saved = $food_category->save();

       if ($saved) {
           return  $this->sendOk($food_category,'food_category status Updated Successfully','309');  
       }

      return  $this->sendNotOk('We Cannot Process Your Request','308');  

   }


   /**
     * Delete. - food category
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/v1/foodCategoriesDestroy/{id}
     * METHOD: GET
     *
     */
    public function foodCategoriesDestroy($id)
    {
       $foodCategory = Food_category::find($id);
       if(!$foodCategory)
       {
        return  $this->sendNotOk('There is no Cake category','308');   
       }
       $deleted = $foodCategory->delete();
        if ($deleted) {
            return  $this->sendResponse('Cake Category deleted Successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','309');  

    }
}
