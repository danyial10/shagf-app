<?php

namespace App\Http\Controllers;

use Validator;
use Carbon\Carbon;
use App\Cake_category;
use App\Cake;
use App\Brand;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\SubCategory;

class BrandController extends ApiBaseController
{
    public function listAllBrands()
    {
        $brands = Brand::select('id', 'title')->where('status', 'active')->get();
        if ($brands->isEmpty()) {

            return  $this->sendNotOk('No Brands Added', '305');
        }

        return  $this->sendOk($brands, 'Brands fetched Successfully', '304');
    }

    public function listActiveBrands()
    {
        $brands = Brand::select('id', 'title')->where('status', 'active')->get();
        if ($brands->isEmpty()) {

            return  $this->sendNotOk('No Brands Added', '305');
        }

        return  $this->sendOk($brands, 'Brands fetched Successfully', '304');
    }
    public function brandStoreAndUpdate(Request $request,$id)
    { //return $request->all();
        $brand=Brand::find($id);
        if($brand==null)
        {
            $slugexist= Brand::select('id')->where('slug','=',$request->slug)->count();
            if($slugexist>0)
            {
               return  $this->sendNotOk('Slug Already exist', '308');
            }
            // $brand_create=Brand::Create(['title'=>$request->name,'image'=>$request->logo,'status'=>$request->status,'slug'=>$request->slug]);
            $brand_new = new Brand;
            $brand_new->title = $request->name;
            $brand_new->image = $request->logo;
            $brand_new->status = $request->status;
            $brand_new->slug = $request->slug;
            $brand_new->save();
            return $this->sendOk($brand_new, 'Brand Created Successfully', '304');
        }
        else
        {
            $slugexist= Brand::select('id')->where('slug','=',$request->slug)->where('id','!=',$id)->count();
            if($slugexist>0)
            {
              return  $this->sendNotOk('Slug Already exist', '308');
            }
            $brand_update=Brand::where('id',$id)->Update(['title'=>$request->name,'image'=>$request->logo,'status'=>$request->status,'slug'=>$request->slug]);
            return $this->sendOk($brand_update, 'Brand Updated Successfully', '304');
        }

    }
    public function brandList()
    {
        $brands=Brand::where('deleted_at',null)->paginate(15);
        return $this->sendOk($brands, 'Brand Fetched Successfully', '304');
    }
    public function brandShow($id)
    {
        $brand=Brand::where('id',$id)->first();
        return $this->sendOk($brand, 'Brand Fetched Successfully', '304');

    }
    public function brandStatusUpdate(Request $request,$id)
    {
        $brand=Brand::find($id);
        if(isset($brand))
        {
            $brand_update=Brand::where('id',$id)->Update(['status'=>$request->status]);
            return $this->sendOk($brand_update, 'Brand Updated Successfully', '304');
        }
        else
        {
            $this->sendNotOk('No Brand found','302');

        }

    }
    public function brandDestroy($id)
    {
        $product=Cake::where('brand_id',$id)->where('deleted_at',null)->first();
        if($product==null)
        {
            $brand=Brand::where('id',$id)->delete();
            return $this->sendOk($brand, 'Brand Deleted Successfully', '304');
        }
        else
        {
            $this->sendNotOk('Cannot delete the brand','302');
        }
    }
}
