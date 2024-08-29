<?php

namespace App\Http\Controllers;

use App\Order;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\OrderItemList;
use App\OrderItemListAddon;

class OrderSegregationController extends ApiBaseController
{
   public function postSegregate(Request $request){
       


        $schedule_date = Carbon::parse($request->date)->format('Y-m-d');

        $orders = Order::with('orderitems','orderitems.order_item_addon_relation','orderitems.product','orderitems.product.categories')->where(['schedule_date'=>$schedule_date])->get();
        $data['order_total_count'] = $orders->count();


       $order_slot1 = Order::where(['schedule_date'=>$schedule_date,'schedule_from'=>'9:00 AM'])->get();
       $order_slot2 = Order::where(['schedule_date'=>$schedule_date,'schedule_from'=>'12:00 PM'])->get();
       $order_slot3 = Order::where(['schedule_date'=>$schedule_date,'schedule_from'=>'03:00 PM'])->get();


       $data['slot1_orders_count'] =  $order_slot1->count();
       $data['slot2_orders_count'] =  $order_slot2->count();
       $data['slot3_orders_count'] =  $order_slot3->count();

      
      $categoryList = [];
  
         foreach($orders as $key=> $order){
  
          foreach($order->orderitems as $item){
  
  
              foreach($item->product->categories as $category){
  
                 $categoryList[]= $category;
           
                  
              }
  
          }
  
         }
  
  
         $orderItems = [];
         foreach($orders as $key=> $order){
  
          foreach($order->orderitems as $item){
  
              $item['category'] = $item->product->categories[0]->id;
              $item['addon_id'] = $item->order_item_addon_relation[0]->id;
              $orderItems[] = $item;
  
          }
         }

         $sortedOrderitems = collect($orderItems);
  
  
         $sortedCategory = collect($categoryList)->groupBy('id');
       
         $result =[];
         foreach($sortedCategory as $key => $cat){
           $result[$cat[0]->title] =$sortedOrderitems->where('category',$key);
         }
  
       



        $addonList = [];

        foreach($orders as $key=> $order){
  
         foreach($order->orderitems as $item){


            foreach($item->order_item_addon_relation as $addon){
               
            }
 
            $addonList[] = $addon;
 
         }
 
        }

        $sortedAddon = collect($addonList)->groupBy('id');

        $resultAddon = [];

        foreach($sortedAddon as $key => $addon){

        
         $resultAddon[$key] = collect($orderItems)->where('addon_id',$key);
        }


       





  



     
   }
}
