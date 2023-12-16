<?php

namespace App\Http\Controllers;
use App\Food_category;
use App\Food_item;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Http\Request;
use Validator;
class FoodItemController extends ApiBaseController
{
    /**
     * Display a listing of  food_items.
     * URL: http://localhost:8003/api/listFoodItems/{id}
     * METHOD: GET
	 *
		
     * 
     *
     * @return \Illuminate\Http\Response
     */

    public function listFoodItems($id)
    {
        $foodCategory=Food_category::find($id);
        $food_items =  $foodCategory->food_items;
        if($food_items->isEmpty())
        {
            return $this->sendNotOk('No food_items under this category', '302'); 
        }
        $filtered = $food_items->reject(function ($food) {
            // dump($cake->status == "inactive" );
            return $food->status ==="inactive";
        });
        if($filtered->isEmpty()){
            return  $this->sendNotOk('No Active Cakes Under this category','308');  
        }
        return $this->sendOk($filtered->toArray(), 'food_items retrieved successfully.','301');
    }

    /**
     * Display a listing of the resource. - Food item
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/foodItemList
     * METHOD: GET
     *
     */
    public function foodItemList()
    {
        
        $foodItem = Food_item::orderBy('id', 'DESC')->paginate(30)->toArray();
        return  $this->sendOk($foodItem,'foodItem  fetched Successfully','304');  

    }
    /**
     * Cake  store
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/foodItemStore
     * METHOD: post
     *JSON INPUT FORMAT

           {
            "title": "enim",
			"image": "sample.jpg",
			
			"food_category_id": "5",
			"status" : "active", 
		}

     */
    public function foodItemStore(Request $request)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'required|max:255|string',
            'image' => ['required', 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
            'status'        => 'required|in:active,inactive',
            'food_category_id' =>'required|integer',
            
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
       
        $id = $request->food_category_id;
        $food_item = new Food_item;
        $food_item->title = $request->title;
        $food_item->image = $request->image;
       
        $food_item->status = $request->status;

        $food_category = Food_category::find($id);
        if(!$food_category){
            return  $this->sendNotOk('Invalid category','301');
        }
        $saved_food = $food_category->food_items()->save($food_item);
        if( !$saved_food){
            return  $this->sendNotOk('We Cannot Process Your Request','308');  
        }
        
        
       
            return  $this->sendOk($food_item,'Food item Added Successfully','304');  
       
     

    }


    /**
     * .
     * Display a specific cake
     *.
     * URL: http://localhost:8003/api/displayFoodItemById/{id}
     * METHOD: GET.
     *
     * @return \Illuminate\Http\Response
     */


    public function displayFoodItemById($id)
    {
        $food_item = Food_item::with('foodcategory')->find($id);
      
        
        if(!$food_item)
        {
            return  $this->sendNotOk('Unable to fetch the data','301');
        }
        return  $this->sendOk($food_item->toArray(),'FoodItem fetched Successfully','302');

    }


    /**
     * Cake  update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/cakeUpdate/{id}
     * METHOD: POST
     *JSON INPUT FORMAT

          {
            "title": "enim",
			"image": "sample.jpg",
			
			"cake_category_id": "3",
			"status" : "active", 
			
		
		}

     */
    public function EditFoodItemById(Request $request,$id)
    {   
        $validator = Validator::make($request->all(), [
           
            'title' 						=> 'max:255|string',
            'image' => [ 'regex:/\.(jpg|jpeg|png|gif)(?:[\?\#].*)?$/i'],
           
            'status'        => 'in:active,inactive',
            'food_category_id' =>'required|integer',
            
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        } 

       
       
        $food_item = Food_item::find($id);
        if (!$food_item) {
            return  $this->sendNotOk('Invalid Cake id','301');
        }
        if(isset($request->title)){
          $food_item->title = $request->title;
        }
        if(isset($request->image)){
            $food_item->image = $request->image;
          }
       
          if(isset($request->status)){
            $food_item->status = $request->status;
          }
        
        
        $food_category = Food_category::find($request->food_category_id);
        if(!$food_category){
            return  $this->sendNotOk('Invalid category','301');
        }
        $saved_food = $food_category->food_items()->save($food_item);
        if( !$saved_food){
            return  $this->sendNotOk('We Cannot Process Your Request','308');  
        }
       
            return  $this->sendOk($food_item,'Fooditem updated Successfully','304');  
        

    }


    /* 
     * food status update
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/foodItemStatusUpdate/{id}
     * METHOD: post
     *JSON INPUT FORMAT
     {
         status : "active"
     }
*/
public function foodItemStatusUpdate(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
      
        'status'        => 'in:active,inactive',
    ]);

    if($validator->fails())
    {
        return  $this->sendError('Validation Failed',$validator->messages());
    }  
     $food_item = Food_item::find($id);
     if(!$food_item){
        return  $this->sendNotOk('Invalid ID','304');
    }

    $food_item->status = $request->status;
    $saved = $food_item->save();

    if ($saved) {
        return  $this->sendOk($food_item,'Food status Updated Successfully','309');  
    }

   return  $this->sendNotOk('We Cannot Process Your Request','308');  

    

   
}

   /* 
     * food  Delete
     *
     * @return \Illuminate\Http\Response
     *
     * http://localhost:8003/api/foodItemDestroy/{id}
     * METHOD: get
     *JSON INPUT FORMAT
*/
public function foodItemDestroy($id)
{
    $food_item = Food_item::find($id);
   if(!$food_item)
   {
    return  $this->sendNotOk('Invalid food ID ','308');   
   }
   $deleted = $food_item->delete();
    if ($deleted) {
        return  $this->sendResponse('Food item deleted Successfully','304');  
    }

   return  $this->sendNotOk('We Cannot Process Your Request','309');  
}
}
