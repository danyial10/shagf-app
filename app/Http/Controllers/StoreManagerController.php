<?php

namespace App\Http\Controllers;

use App\User;
use App\StoreUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class StoreManagerController extends ApiBaseController
{
    public function storeManagersLists(Request $request, StoreUser $user)
    {

        $users = StoreUser::with('store','user')
        // ->select('id','mobileno','type','country_code_id','created_at','atus')
        ->paginate(15);

        if(!$users->isEmpty())
        {
        return  $this->sendOk($users,'fetched successfully', '200');
        }
        return  $this->sendNotOk('No managers found', '202');
    }


    public function managerStatusUpdate(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'status'        => 'in:active,inactive',
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $user = User::find($id);
         if(!$user){
            return  $this->sendNotOk('Invalid ID','304');
        }

        $user->status = $request->status;

        if ($user->save()) {
            return  $this->sendOk($user,'status Updated Successfully','309');
        }
       return  $this->sendNotOk('We Cannot Process Your Request','308');
    }


    
    public function addManager(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:10,11',
            'password'  => 'required',
		    'confirm_password'  => 'required|same:password',
            'store_id' => 'required'

        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        //checking number already exists for drivers
        $mobile_exists = User::where([['mobileno',$request->mobileno],['type',4]])->count();
        if($mobile_exists > 0)
        {
            return  $this->sendNotOk('Mobile number is already taken', '203');
        }

        DB::beginTransaction();
        try{
            //creating new manager
            $manager = new User;
            $manager->country_code_id = $request->country_code_id;
            $manager->mobileno = $request->mobileno;
            $manager->password = bcrypt($request->confirm_password);
            $manager->status = 'active';
            $manager->type = 4;
            $manager->save();

            //creating store manager
            $store_user = new StoreUser();
            $store_user->store_id = $request->store_id;
            $store_user->user_id = $manager->id;//yes or no
            $store_user->save();

            DB::commit();
            return  $this->sendResponse('Added successfully', '200');
        }
        catch(Exception $e)
        {
            DB::rollback();
            return  $this->sendNotOk('Manager add failed', '201');
        }
    }

    public function managerShow($id)
    {
        $manager=StoreUser::with('user','user.countrycode','store')
        ->where('id',$id)
        ->first();
        return  $this->sendOk($manager,'fetched successfully', '200');

    }

    public function updateManager(Request $request,$id)
    {

        $validator = Validator::make($request->all(), [
            'mobileno' => 'required|digits_between:10,11',
            'store_id' => 'required'

        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }

        $mobile_exists = User::where([['mobileno',$request->mobileno],['type',4]])->count();
        if($mobile_exists > 0)
        {
            return  $this->sendNotOk('Mobile number is already taken', '203');
        }

        $manager =StoreUser::find($id);

        if($manager)
        {
            $manager->store_id = $request->store_id;
            $manager->save();

            $manager->user()->update(['mobileno'=>$request->mobileno]);
            return  $this->sendOk($manager,'Updated successfully', '200');
        }
    }

    public function managerDestory($id)
    {
        $manager = StoreUser::find($id);
       
        if($manager->delete() && $manager->user()->delete())
        {
            return  $this->sendResponse('Deleted successfully', '200');
        }
        return  $this->sendNotOk('Manager not found', '202');
    }
}
