<?php
use Illuminate\Support\Facades\Route;
    
// Open routes
Route::post('get-started', 'UserAccountController@getStarted');
Route::post('verify-otp', 'UserAccountController@verifyOtp');
Route::post('nearest-store', 'BranchController@getNearStore');
    
// JWT Routes
Route::group(['middleware' => ['jwt.auth']], function() {
    Route::post('register', 'UserAccountController@customerRegister');
        
    Route::get('categories/{store_id}', 'CakeCategoryController@listAllCakeCategoryNew');
    Route::get('products/{id}/{branch_id?}', 'CakeCategoryController@listCakesByCategoryAndStore');
    Route::get('product-details/{id}/{cart_id}', 'ProductItemController@productDetails');
        
    Route::post('add-to-cart', 'CartController@addToCustomerCart');
    Route::get('my-address', 'UserAddressController@listAllAddress');
    Route::post('add-address', 'UserAddressController@addAddress');
    Route::post('place-order', 'OrderStoreController@placeOrder');
    Route::get('ccavenue-india/payment-status/{order_id}', 'CcavResponseHandlerController@paymentStatus');
});
