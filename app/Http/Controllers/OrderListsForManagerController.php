<?php

namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use JWTAuth;
use App\Order;
use App\Order_item;
use Illuminate\Http\Request;
use App\Cake;
use Validator;
use App\User;

class OrderListsForManagerController extends ApiBaseController
{

    public function assignOrderToDriver(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'driver_id' => 'required|integer',
            'order_id'  => 'required|integer',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $driver = User::where('type',5)->find($request->driver_id);

        if(!$driver)
        {
            return  $this->sendNotOk('User is not a driver', '204');
        }

        //asssigning order to the driver
        $order = Order::find($request->order_id);
        // dd($order);
        if($order && ($order->order_status_id == 1 || $order->order_status_id == 2 || $order->order_status_id == 3))
        {
            $order->assigned_to = $request->driver_id;
            $order->order_status_id = 4;
            $order->save();

            //sending notitfication to driver
            //for image
            $order_item = Order_item::where('order_id',$order->id)->first();
            $imageName = $order_item->image;
            if($imageName)
            {
                $driver_notification = (new NotificationController)->sendNotificationToDriver($order->id,$imageName,$request->driver_id);
            }
            return  $this->sendResponse('Assigned Successfully', '200');
        }
        else
        {
            return  $this->sendNotOk('Order not found', '202');
        }
    }

    public function driversLists()
    {
        $drivers = User::with('countrycode:id,country_code','driverProfile')->where([['type',5],['status','active']])
                    ->select('id','mobileno','type','country_code_id')
                    ->get();

        if(!$drivers->isEmpty())
        {
            return  $this->sendOk($drivers,'fetched successfully', '200');
        }
        return  $this->sendNotOk('No drivers found', '202');
    }

    public function managerChangeProductStatus(Request $request,$id)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        $user = JWTAuth::parseToken()->toUser();
        $option = Cake::find($id);

        if (!$option) {
            return $this->sendNotOk('Product not found', '301');
        }

        $option->status = $request->status;

        if ($option->save()) {
            return $this->sendOk($option, 'Product Option Status changed Successfully', '302');
        }
    }
}
