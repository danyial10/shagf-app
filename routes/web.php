<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RazorpayPaymentController;
// use App\Http\Controllers\GoogleCalendarController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', 'Web\HomeController@index')->name('/');
Route::get('/categories', 'Web\CategoryPageController@index')->name('categories');
Route::get('/categories/{slug}', 'Web\CategoryPageController@show')->name('products');
Route::get('/categories/{categorySlug}/{productSlug}', 'Web\CategoryPageController@productDetails')->name('product-details');
Route::get('/brands', 'Web\CategoryPageController@brands')->name('brands');
Route::get('/brands/{brandSlug}', 'Web\CategoryPageController@showBrand')->name('brand-product-list');
Route::get('/brands/{brandSlug}/{productSlug}', 'Web\CategoryPageController@showBrandProduct')->name('brand-product');
Route::get('payNow/{id}', 'RazorPayController@payWithRazorpay')->name('payNow');



Route::get('/cart', 'Web\CartController@index')->name('cart');
Route::get('/order-success', 'Web\CartController@orderSuccess')->name('order-success');
Route::get('/signin', 'Web\HomeController@login')->name('signin');
Route::get('/signup', 'Web\HomeController@signup')->name('signup');
Route::get('/account', 'Web\HomeController@myaccount')->name('account');

Route::get('/gotoCategory/{category_id}', 'Web\HomeController@gotoCategory')->name('gotoCategory');
Route::get('/gotoProduct/{product_id}', 'Web\HomeController@gotoProduct')->name('gotoProduct');

Route::get('/PaymentStatus/success', function () {
    return view('paymentStatus');
})->name('/PaymentStatus/success');

Route::get('/PaymentStatus/failed', function () {
    return view('paymentStatus');
})->name('/PaymentStatus/failed');
// Route::get('/Payment/{id}', function () {
//     return view('payment');
// });

Route::get('/myfatoorah', 'MyFatoorahController@index')->name('myfatoorah.pay');
// Safety net for paid-but-stuck online/Tamara orders whose browser callback never fired.
// Hit every couple minutes by a server cron. Guarded by a static key.
Route::get('/myfatoorah/reconcile', 'MyFatoorahController@reconcilePendingPayments')->name('myfatoorah.reconcile');
Route::get('/wallet/fatoorah/callback', 'WalletController@fatoorahCallback')->name('wallet.fatoorahCallback');
Route::get('/wallet/myfatoorah/error', 'WalletController@fatoorahError')->name('wallet.fatoorahError');


Route::get('/Payment/{id}', 'CommonController@paymentview');
Route::post('/changePaymentStatus', 'OrderController@changePaymentStatus');
Route::get('/terms','SettingsController@getTerms');
Route::get('/privacy', 'Web\HomeController@privacy');
Route::get('/refunds', 'Web\HomeController@refunds');
Route::get('/cancellations', 'Web\HomeController@cancellations');
Route::get('/delivery', 'Web\HomeController@delivery');
Route::get('/about', 'Web\HomeController@about');
Route::get('/contact', 'Web\HomeController@contact');


// https://laravelcode.com/index.php/post/how-to-set-multi-authentication-in-jwt

Route::get('ngenius-payment', function () {
   return view('ngenius-payment');
});

Route::get('ngenius-payment/payment-link', function () {
   return (new \App\Helpers\Ngenius())->generatePaymentLink();
});

Route::get('ngenius-payment/reference', function (\Illuminate\Http\Request $request) {
    $reference = "dd8ae417-c7f6-4921-92f8-641e81849b8b";
   return (new \App\Helpers\Ngenius())->reference($reference);
});

//card order payment
Route::get('payNowCardFPay/{id}', 'CardOrderController@payNowCardFPay')->name('payNowCardFPay');
Route::post('paymentCardResponseUrl', 'CardOrderController@paymentCardResponseUrl')->name('paymentCardResponseUrl');
Route::post('processCardPayment', 'CardOrderController@processCardPayment')->name('processCardPayment');
Route::get('cardTrnStatusReq', 'CardOrderController@meTrnStatusReq')->name('meTrnStatusReq');
Route::post('cardTrnStausSuccess', 'CardOrderController@meTrnStausSuccess')->name('meTrnStausSuccess');

Route::get('fcardpay-success', function () {
    return view('fpaycards.payment-success');
})->name('fcardpay-success');
Route::get('fcardpay-failed', function () {
    return view('fpaycards.payment-failed');
})->name('fcardpay-failed');
//end card order payment

Route::get('ccavenue-india/process/{id}', 'CcavRequestHandlerController@processPayemnt');
Route::post('ccavenue-india/after-payment', 'CcavResponseHandlerController@afterPayment');
Route::get('ccavenue-india/success', 'CcavResponseHandlerController@successWeb')->name('CCAvenueSuccess');
Route::get('ccavenue-india/cancelled', 'CcavResponseHandlerController@cancelWeb')->name('CCAvenueCancelled');
Route::get('ccavenue-india/mobile-web/success', 'CcavResponseHandlerController@successMobileWeb')->name('CCAvenueSuccessMobile');
Route::get('ccavenue-india/mobile-web/cancelled', 'CcavResponseHandlerController@cancelMobileWeb')->name('CCAvenueCancelledMobile');

Route::get('ccavenue-uae/process/{id}', 'CcavRequestHandlerController@processPayemntUae');
Route::post('ccavenue-uae/after-payment', 'CcavResponseHandlerController@afterPaymentUae');
Route::get('ccavenue-uae/success', 'CcavResponseHandlerController@successWebUae')->name('CCAvenueSuccessUae');
Route::get('ccavenue-uae/cancelled', 'CcavResponseHandlerController@cancelWebUae')->name('CCAvenueCancelledUae');
Route::get('ccavenue-uae/mobile-web/success', 'CcavResponseHandlerController@successMobileWebUae')->name('CCAvenueSuccessUaeMobile');
Route::get('ccavenue-uae/mobile-web/cancelled', 'CcavResponseHandlerController@cancelMobileWebUae')->name('CCAvenueCancelledUaeMobile');

Route::get('fatoorah/process/{id}', 'FatoorahController@processPayemnt');
Route::post('fatoorah/after-payment', 'FatoorahController@afterPayment');
Route::get('fatoorah/success', 'FatoorahController@successWeb')->name('FatoorahSuccess');
Route::get('fatoorah/cancelled', 'FatoorahController@cancelWeb')->name('FatoorahCancel');

Route::get('/google-auth', 'MeetingController@redirectToGoogle');
Route::get('/oauth2callback', 'MeetingController@handleGoogleCallback');
Route::post('/api/create-meeting', 'MeetingController@create');
