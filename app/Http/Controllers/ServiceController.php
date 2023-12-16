<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

class ServiceController extends ApiBaseController
{
    public function index(Request $request)
    {
        $services = Services::get();
        if(!$services->isEmpty())
        {
        return  $this->sendOk($services,'fetched successfully', '200');
        }
        return  $this->sendNotOk('No services found', '202');
    }
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:services',
            'status'  => 'required|in:active,inactive',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
		 }
         try{
            $service = new Services;
            $service->name = $request->name;
            $service->status = $request->status;
            $res = $service->save();
            if($res) {
                return  $this->sendResponse('Added successfully', '200');
            }
        }
        catch(Exception $e)
        {
            return  $this->sendNotOk('Service add failed', '201');
        }
    }
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|unique:services,id,'.$id,
            'status'  => 'required|in:active,inactive',
         ]);
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
		 }
         try{
            $service = Services::find($id);
            if($service) {
                $service->name = $request->name;
                $service->status = $request->status;
                $res = $service->save();
                if($res) {
                    return  $this->sendResponse('Updated successfully', '200');
                }
            } else {
                return  $this->sendNotOk('Service not found', '201');
            }
            
        }
        catch(Exception $e)
        {
            return  $this->sendNotOk('Service update failed', '201');
        }
    }
    public function destroy($id)
    {
        try{
            Services::find($id)->delete();
            return  $this->sendResponse('Deleted successfully', '200');
        } catch (\Exception $e){
            return  $this->sendNotOk('failed to delete', '201');
        }
    }
}
