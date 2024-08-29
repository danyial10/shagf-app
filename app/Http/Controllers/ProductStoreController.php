<?php

namespace App\Http\Controllers;

use App\Branch;
use App\Cake;
use App\ProductStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductStoreController extends ApiBaseController
{
    public function branches(Request $request)
    {
        $search = $request->search;

        $query = Branch::query();

        if(isset($search)){
            $query->where('title', 'LIKE', "%{$search}%");
        }

        $branches = $query->where('city_id', $request->city_id)->get();

        return $this->sendOk($branches, 'Branches were fetched successfully', 200);
    }

    public function products(Request $request)
    {
        $products = Cake::get()->where("country_code_id", 3);
        return $this->sendOk($products, 'Products were fetched successfully', 200);
    }

    public function branchProducts($branchId)
    {
        $branchProductIds = ProductStore::where('branch_id', $branchId)->pluck('cake_id')->toArray();
        $products = Cake::whereIn('id', $branchProductIds)->get();
        return $this->sendOk($products, 'Branch Products were fetched successfully', 200);
    }

    public function countryProducts($countryId)
    {
        $products = Cake::where('country_code_id', $countryId)->get();
        return $this->sendOk($products, 'Branch Products were fetched successfully', 200);
    }

    public function saveProductsToStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'products' => 'required|array',
            'products.*' => 'required|exists:cakes,id',
        ]);

        if($validator->fails()){
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        ProductStore::where('branch_id', $request->branch_id)->delete();
        foreach($request->products as $cakeId){
            ProductStore::updateOrCreate([
                'branch_id' => $request->branch_id,
                'cake_id' => $cakeId,
            ],[
                'branch_id' => $request->branch_id,
                'cake_id' => $cakeId,
                'status' => 'active'
            ]);
        }

        return $this->sendResponse('Successfully saved products to branch', 200);
    }
    
    public function bulkSaveProductsToStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'products' => 'required|array',
            'products.*' => 'required|exists:cakes,id',
            'to' => 'required|exists:branches,id'
        ]);

        if($validator->fails()){
            return  $this->sendError('Validation Failed',$validator->messages());
        }  
        for($i=$request->branch_id;$i<=$request->to;$i++) {
            ProductStore::where('branch_id', $i)->delete();
            foreach($request->products as $cakeId){
                ProductStore::updateOrCreate([
                    'branch_id' => $i,
                    'cake_id' => $cakeId,
                ],[
                    'branch_id' => $i,
                    'cake_id' => $cakeId,
                    'status' => 'active'
                ]);
            }
        }
        
        return $this->sendResponse('Successfully saved products to branch', 200);
        
    }
}
