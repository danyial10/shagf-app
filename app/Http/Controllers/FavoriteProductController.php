<?php

namespace App\Http\Controllers;

use App\FavoriteProduct;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Http\Request;
use JWTAuth;
use Illuminate\Support\Facades\Log;

class FavoriteProductController extends ApiBaseController
{
    public function favoriteProducts()
    {
        $user = JWTAuth::parseToken()->toUser();
        $favoriteProducts = FavoriteProduct::with('cakes')
                            ->where('user_id', $user->id)
                            ->get();
                            
        //Log::info('$favoriteProducts', [$favoriteProducts]);
        
        if ($favoriteProducts->isEmpty()) {
            return  $this->sendNotOk('There is no favorite products','200');
        }

        return  $this->sendOk($favoriteProducts,'Favorite products fetched Successfully', '200');
    }

    public function removeFavourite($id)
    {
        $user = JWTAuth::parseToken()->toUser();
        
        $favoriteProduct = FavoriteProduct::with('cakes')
                        ->where('cake_id', $id)
                        ->where('user_id', $user->id)
                        ->first();

        if (!$favoriteProduct) {
            return  $this->sendNotOk('There is no favorite products','200');
        }

        $favoriteProduct->delete();

        return  $this->sendOk($favoriteProduct->toArray(),'Favorite products removed Successfully', '200');
    }

}
