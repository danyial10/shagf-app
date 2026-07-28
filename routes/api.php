<?php
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\RazorpayPaymentController;
    use Illuminate\Support\Facades\Log;
    use Pusher\Pusher;

Route::get('/generate-google-token', function () {
    $client = new \Google_Client();
     $client->setAuthConfig(storage_path('app/google-credentials.json'));
        $client->addScope(Google_Service_Calendar::CALENDAR);
    $client->setAccessType('offline');
    $client->setPrompt('consent');

    $authUrl = $client->createAuthUrl();

    return response()->json([
        'status' => 200,
        'message' => 'Open this URL in your browser to authorize Google API',
        'auth_url' => $authUrl
    ]);
});
Route::any('/shagf-agent', function () {
    return require base_path('shagf-agent.php');
});


Route::post('/broadcasting/auth', function (Request $request) {

    try {
        $user = JWTAuth::parseToken()->authenticate();

        auth()->setUser($user);
        // STEP 3: broadcast auth response
        $response = Broadcast::auth($request);

        return $response;


    } catch (\Exception $e) {

        Log::error('Broadcast auth failed', [
            'message' => $e->getMessage(),
        ]);

        return response()->json(['message' => 'Unauthorized'], 403);
    }
});

Route::post('/pusher/webhook', 'PusherWebhookController@handle');



// Chicking open Routes

Route::get('listAllCountryCodes', 'CountryCodeController@listAllCountryCodes');
Route::post('updatecountry/{id}','CountryCodeController@updatecountry');
Route::get('showcountry/{id}','CountryCodeController@showcountry');
Route::post('otpForRegisteredUser', 'OtpLogController@otpForRegisteredUser');

Route::get('popularDishes', 'CakeController@popularDishes');
Route::post('getNearbyOutlets', 'CityController@getNearbyOutlets');
Route::get('listAllCakeCategory', 'CakeCategoryController@listAllCakeCategory');
Route::post('resendOtp',  'OtpLogController@resendOtp');
Route::post('calculate-distance',  'CommonController@calculateDistance');
Route::post('check-ios-version',  'CommonController@checkIosVersion');

//Customer Api

Route::get('settings/symptoms', 'SymptomController@index');

Route::prefix('customer')->group(function() {

    Route::post('/send-message', 'ChatController@sendMessage');
    Route::get('/chat-history/{receiver_id}', 'ChatController@getChatHistoryByReceiver');


    //adhoc sms,email,notification
    Route::post('promotional-message','CustomerController@promotionalMessage');
    // Route::post('upload-promotional-message','CustomerController@uploadPromotionalMessage');
    //get all promotioanl message
    Route::get('promotional-messages','CustomerController@getPromotionalMessages');
    //delivery report for a queued campaign (polled by the admin UI)
    Route::get('promotional-campaign/{id}','CustomerController@promotionalCampaignStatus');
    Route::get('promotional-campaigns-list','CustomerController@promotionalCampaignsList');
    Route::post('reset-password','CustomerController@resetPassword');

    //starting date freezing and transfer api
     Route::post('account-freeze-session-wise','CustomerController@freezeAccountSessionWise');
     Route::post('account-freeze-session-wise-teacher','CustomerController@freezeAccountSessionWiseteacher');
     Route::post('/request-trainer-change', 'CustomerController@requestTrainerChange');

    // Init
    Route::get('settings', 'SettingsController@commonSettings');
    Route::get('languages', 'LanguagesTranslationController@downloadLanguages');
    Route::get('get-languages', 'LanguagesTranslationController@getLanguages');
    Route::post('nearest-store-old', 'BranchController@getNearStoreNew');
    Route::post('nearest-store', 'ServiceableLocationController@getNearStore');
    
    // Auth
    Route::post('get-help', 'SettingsController@getHelp');
    Route::get('countries', 'CountryCodeController@countries');
    Route::get('cities/{id}', 'CityController@ShowCities');
    Route::get('goals', 'GoalController@goals');
    Route::get('edu-goals', 'GoalController@edugoals');
    Route::get('countries-deliverable', 'CountryCodeController@deliverableCountries');
    
    Route::post('login', 'UserAccountController@userLogin');
    Route::post('terms', 'SettingsController@showTerms');
    Route::post('privacypolicy', 'SettingsController@privacypolicy');
    Route::post('nowyourrights', 'SettingsController@nowyourrights');
    Route::post('register-user', 'UserAccountController@userRegister');
    Route::post('register-step-1', 'UserAccountController@registerStep1');
    Route::post('resend-otp', 'UserAccountController@registerResendOtp');
    Route::post('register-step-2', 'UserAccountController@registerStep2');
    Route::post('register-step-3', 'UserAccountController@registerStep3');
    Route::post('forgot-password', 'UserAccountController@forgotPassword');
    Route::post('update-password', 'UserAccountController@PasswordChange');

    Route::post('/update-device-token', 'UserAccountController@updateDeviceToken');
    Route::post('biometric-register','UserAccountController@registerBiometric');
    Route::post('verify-biometric','UserAccountController@verifyBiometricLogin');
    Route::get('get-key/{id}','UserAccountController@getkey');

    Route::post('/get-started', 'UserAccountController@getStarted');
    Route::post('/verify-otp', 'UserAccountController@verifyOtp');
    Route::post('/verify-login', 'UserAccountController@verifylogin');
    Route::post('/loginresend-otp', 'UserAccountController@loginresendotp');
    
    Route::get('banners/{type}/{layout}', 'BannerController@banners');
    Route::get('edu-banners/{type}/{layout}', 'BannerController@edubanners');
   
    Route::post('/login-page/impression', 'AnalyticsController@recordImpression');
    Route::post('/login-page/banner-click', 'AnalyticsController@recordClick');
    Route::get('/login-page/stats', 'AnalyticsController@getStats');
    
    Route::group(['middleware' => ['jwt.auth']], function() {

        Route::get('/refresh-qblox', 'RefreshQbloxController@refresh');
        Route::post('/register', 'UserAccountController@customerRegister');
        Route::post('book-doctor', 'ServiceBookingDoctorController@store');
        Route::post('my-doctor-booking', 'ServiceBookingDoctorController@index');
        Route::post('my-doctor-booking-details/{id}', 'ServiceBookingDoctorController@show');
        Route::post('booking-payment', 'ServiceBookingDoctorController@bookingPayment');

        Route::get('/favourite', 'FavoriteProductController@favoriteProducts');
        Route::get('/remove-favourite/{id}', 'FavoriteProductController@removeFavourite');
        Route::post('/upload-prescription', 'UserProfileController@uploadPrescription');
        Route::get('/prescriptions', 'UserProfileController@prescriptionsIndex');
        Route::get('/download-prescription/{id}', 'UserProfileController@prescriptionsDownload');
        Route::get('/available-doctor', 'DoctorController@availableDoctor');
        
        
        
        // Route::post('add-to-cart', 'CartController@addToCart');
        Route::post('add-to-cart', 'CartController@addToCustomerCart');
        Route::post('add-to-cartcustom', 'CartController@addToCustompacakge');
        Route::get('show-cart', 'CartController@showCustomerCartProducts');
        Route::get('cart-summary', 'CartController@cartSummary');
        Route::get('cart-summarycustom', 'CartController@cartsummarycustom');
        Route::get('cart-count', 'CartController@cartCount');
        Route::post('place-order', 'OrderStoreController@placeOrder');
        Route::post('custom-place-order', 'OrderStoreController@customplaceOrder');
        Route::post('teacher-place-order', 'OrderStoreController@placeOrderteacher');
        Route::get('edit-customer-starting-days/{id}', 'OrderStoreController@editCustomerStartingDays');

        Route::get('remove-product/{id}', 'CartController@removeProduct');
        Route::post('add-notes', 'CartController@addNotes');
        Route::post('apply-promocode', 'PromoCodeController@applyPromocode');
        Route::post('apply-promocodecustom', 'PromoCodeController@applyPromocodecustom');
        Route::get('remove-promocode', 'PromoCodeController@removePromocode');

         ///pos
        Route::post('/card-details', 'CardsController@cardDetails');
        Route::post('/card-link-start', 'CardsController@cardLinkStart');
        Route::post('/card-link', 'CardsController@cardLink');
        Route::post('/redeem-start', 'CardsController@redeemStart');
        Route::post('/card-check', 'CardsController@cardCheck');
        ///card order
        Route::post('/card/order', 'CardOrderController@cardOrders');
        Route::post('/card/add-balance', 'CardOrderController@addBalance');
        Route::post('/card/payment-status', 'CardOrderController@orderStatus');
        Route::post('/networkPaymentIntent', 'OrderStoreController@networkPaymentIntent');
        Route::post('/payment-status-network', 'PaymentController@checkPaymentStatus');
        Route::post('/payment-status', 'PaymentController@checkPaymentOtherStatus');
        
        Route::get('ccavenue-india/payment-status/{order_id}', 'CcavResponseHandlerController@paymentStatus');
        
        Route::get('ccavenue-uae/payment-status/{order_id}', 'CcavResponseHandlerController@paymentStatusUae');
        
        Route::get('delete','UserAccountController@customerDelete');
        
        // Home
        Route::get('next-session', 'ServiceProviderSlotController@nextSession');
        Route::get('free-session', 'ServiceProviderSlotController@freeSession');
        Route::get('free-session-teacher', 'ServiceProviderSlotController@freeSessionteacher');
        Route::get('next-session-teacher', 'ServiceProviderSlotController@nextSessionteacher');
        Route::get('session-confirmation-pending', 'ServiceProviderSlotController@pendingSessions');
        Route::get('session-confirmation-pending-teacher', 'ServiceProviderSlotController@pendingSessionsteacher');
        Route::post('confirm-session', 'ServiceProviderSlotController@confirmSession');
        Route::post('rate-session', 'ServiceProviderSlotController@rateSession');
        Route::post('reject-session', 'ServiceProviderSlotController@rejectSession');
        Route::post('confirm-session-teacher', 'ServiceProviderSlotController@confirmSessionteacher');
        Route::post('rate-session-teacher', 'ServiceProviderSlotController@rateSessionteacher');
        
        // products
        Route::get('products/{id}/{branch_id?}', 'CakeCategoryController@listCakesByCategoryAndStore');
        Route::get('product-details/{id}/{cart_id}', 'ProductItemController@productDetails');
        Route::get('porductslist','CakeCategoryController@productlist');

        // Checkout
        Route::post('add-address', 'UserAddressController@addAddress');
        Route::get('my-address', 'UserAddressController@listAllAddress');
        Route::post('update-address/{id}', 'UserAddressController@updateAddress');
        Route::get('delete-address/{id}', 'UserAddressController@deleteAddress');
        
        // My Bookings
        Route::get('ongoing-orders', 'OrderController@listOnGoingOrders');
        Route::get('past-orders', 'OrderController@listPastOrders');
        Route::get('order/{id}', 'OrderController@listOrderbyID');
        
        // schedule sessions
        Route::get('sessions/{order_id}', 'ServiceProviderSlotController@getSessions');
        Route::get('session/{session_id}', 'ServiceProviderSlotController@getSessionDetails');
        Route::get('slots/{order_id}', 'ServiceProviderSlotController@getSlots');
        Route::post('schedule-session', 'ServiceProviderSlotController@scheduleSession');
        Route::post('reschedule-session', 'ServiceProviderSlotController@rescheduleSession');
        Route::get('return-reasons', 'OrderReturnController@getAllReturnReason');
        Route::post('cancel-session', 'ServiceProviderSlotController@cancelSession');

        Route::get('getcustomerprices', 'ServiceProviderController@getcustomerprices');
        Route::post('getpricessessions', 'ServiceProviderController@getpricessessions');

        Route::get('sessions-teacher/{order_id}', 'ServiceProviderSlotController@getSessionsteacher');
        Route::get('session-teacher/{session_id}', 'ServiceProviderSlotController@getSessionDetailsteacher');
        Route::get('slots-teacher/{order_id}', 'ServiceProviderSlotController@getSlotsteacher');
        Route::post('schedule-session-teacher', 'ServiceProviderSlotController@scheduleSessionteacher');
        Route::post('reschedule-session-teacher', 'ServiceProviderSlotController@rescheduleSessionteacher');
        Route::post('cancel-session-teacher', 'ServiceProviderSlotController@cancelSessionteacher');


         //Transfer session

        Route::post('session-transfer', 'ServiceProviderSlotController@sessionTransfer');
        Route::post('free-session-transfer', 'ServiceProviderSlotController@freesessionTransfer');
        Route::get('recipient-details/{phone_number}', 'ServiceProviderSlotController@getRecipientDetails');

          // Gyms
        Route::get('getNearestGyms', 'ServiceProviderSlotController@getNearestGyms');
        Route::post('saveUserLocation', 'ServiceProviderSlotController@saveUserLocation');
        Route::get('autoAssigntrainer/{orderId}', 'OrderStoreController@autoAssigntrainer');
        
        // my profile
        Route::get('profile', 'UserProfileController@getProfileDetails');
        // my body measurements (read-only; recorded by the trainer)
        Route::get('get-health-profile', 'UserProfileController@getMyHealthProfile');
        Route::post('notificationUpdatecustomer', 'UserAccountController@notificationUpdatecustomer');
        Route::post('update-name', 'CustomerController@updateName');
        Route::post('upload-file', 'CustomerController@uploadfile');
        Route::post('remove-file/{id}', 'CustomerController@removefile');
        Route::post('update-email', 'CustomerController@updateEmail');
        Route::post('update-gender', 'CustomerController@updateGender');
        Route::post('update-dob', 'CustomerController@updateDob');
        Route::post('update-mobile', 'CustomerController@updateMobile');
        Route::post('update-mobile-verify', 'CustomerController@updateMobileVerify');
        Route::post('update-image', 'CustomerController@updatePhoto');
        Route::post('update-city', 'CustomerController@updateCity');
        Route::post('update-nationality', 'CustomerController@updateNationality');
        Route::post('update-govtid', 'CustomerController@updateGovtID');
        
        // my goals
        Route::get('my-goals', 'UserGoalController@index');
        Route::get('edu-my-goals', 'UserGoalController@eduindex');
        
        // settings / language
        Route::post('set-language', 'CustomerController@setLanguage');


        Route::post('addNewProductPackagecustomer', 'CakeController@addNewProductPackagecustomer');

        Route::get('viewnotification','CustomerController@viewnotification');
        Route::post('updateNotificationStatus','CustomerController@updateNotificationStatus');
        Route::post('notificationdestroy','CustomerController@notificationdestroy');
        Route::get('singlenotificationview/{id}','CustomerController@singlenotificationview');

        Route::get('newnotification','CustomerController@newnotification');

        Route::post('saveanalytics','CustomerController@saveanalytics');

        Route::get('showwallethistroy', 'WalletController@showwallethistroy');
        Route::get('walletbalance', 'WalletController@showwallet');
        Route::post('credit', 'WalletController@credit');
        Route::post('debit', 'WalletController@debit');
        Route::get('transactions', 'WalletController@transactions');  
        Route::post('wallet-refund', 'WalletController@walletrefund');  

        Route::post('add-question','UserProfileController@addQuestion');      
        Route::get('view-question','UserProfileController@viewquestion');      
        Route::get('view-allquestion','UserProfileController@viewallquestion');   
        Route::get('viewfeaturedata','UserAccountController@viewfeaturedata'); 
        Route::post('send-trainer-request','UserAccountController@sendtrianerrequest');
        Route::get('viewrequest/{order_id}','UserAccountController@viewrequest');
    });
    Route::get('banners/{type}/{layout}/{store_id}', 'BannerController@StoreBanners');
    Route::post('search-product', 'CakeCategoryController@searchProduct');
    Route::get('blog', ['as' => 'blog', 'uses' => 'AdminBlogController@blogListCustomer']);
    Route::get('blog/{id}', ['as' => 'showBlog', 'uses' => 'AdminBlogController@show']);
    Route::get('offers', 'NotificationController@PromotionalNotificationList');
    Route::get('offers/{store_id}', 'NotificationController@StorePromotionalNotificationList');
    Route::get('promo-codes', 'PromoCodeController@customerPromocode');
    
    Route::get('stores/{id}', 'CityController@ShowBranches');
    Route::get('store/{id}', 'BranchController@branchesShow');
    // Route::get('products/{id}/{branch_id?}', 'CakeCategoryController@products');
    
    Route::get('featured-products/{id}', 'CakeController@featuredProducts');
    Route::get('featured-categories/{id}/{store_id}', 'CakeCategoryController@listAllProductCategoryNew');
    Route::get('featured-categories-edu/{id}/{store_id}', 'CakeCategoryController@listAllProductCategoryNewedu');
    Route::get('categories/{store_id}', 'CakeCategoryController@listAllCakeCategoryNew');
    Route::get('educategories/{store_id}', 'CakeCategoryController@edulistAllCakeCategoryNewedu');
    Route::get('viewcategories','CakeCategoryController@viewcategories');
});


Route::prefix('service-provider')->group(function() {
    Route::post('get-started', 'ServiceProviderController@getStarted');
    Route::post('verify-otp', 'ServiceProviderController@verifyOtp');
    Route::post('login', 'ServiceProviderController@login');
    Route::post('register-trainer', 'ServiceProviderController@trainerRegister');
    Route::post('register-trainer-1', 'ServiceProviderController@trainerregisterStep1');
    Route::post('register-trainer-2', 'ServiceProviderController@trainerregisterStep2');
    Route::post('register-trainer-3', 'ServiceProviderController@trainerregisterStep3');
    Route::post('register-trainer-resend', 'ServiceProviderController@trainerregisterResendOtp');
    Route::post('login-trainer-resend-otp', 'ServiceProviderController@trainerresendotp');
    Route::get('languages', 'LanguagesTranslationController@spDownloadLanguages');
    Route::post('forgot-password', 'ServiceProviderController@forgotPassword');
    Route::post('update-password', 'ServiceProviderController@updatePassword');
    Route::post('employee-request', 'ServiceProviderController@employeerequest');
    Route::get('employee-viewrequest', 'ServiceProviderController@employeeviewrequest');
    Route::get('viewleavetype', 'ServiceProviderController@viewleavetype');

    Route::group(['middleware' => ['jwt.auth']], function() {
        Route::post('/live-location', 'ServiceProviderSlotController@trainerLiveLocation');
        Route::post('update-expo-token', 'ServiceProviderController@updateExpoToken');
        Route::get('/next-session', 'ServiceProviderSlotController@spNextSession');
        Route::get('/sessions', 'ServiceProviderSlotController@spSessions');
        Route::get('/sessions2', 'ServiceProviderSlotController@spSessions2');
        Route::get('/slots', 'ServiceProviderSlotController@spGetSlots');
        Route::post('/update-session-status', 'ServiceProviderSlotController@spUpdateSessionStatus');
        Route::post('/spUpdateSessionnotes', 'ServiceProviderSlotController@spUpdateSessionnotes');
        Route::get('/summary', 'ServiceProviderSlotController@spSummary');
        Route::get('/slots-detail', 'ServiceProviderSlotController@getSpSlotsByStatus');
        Route::get('/session-detail', 'ServiceProviderSlotController@getSpSlotsByStatusDetail');
        Route::get('/membership-detail', 'ServiceProviderSlotController@getSpSlotsBymembershipDetail');
        Route::get('/client-detail', 'ServiceProviderSlotController@coachClientDetail');
        Route::get('/team-member', 'ServiceProviderSlotController@spteammember');
        Route::get('/singlereportview/{id}', 'ServiceProviderSlotController@singlereportview');
        Route::get('/team-lead-report', 'ServiceProviderSlotController@teamleadreport');
        Route::get('/refresh-qblox', 'RefreshQbloxController@refresh');
        Route::get('booking', 'ServiceBookingController@index');
        Route::get('booking-details/{id}', 'ServiceBookingController@show');
        Route::post('confirm-booking', 'ServiceBookingController@confirmBooking');
        Route::post('cancel-booking/{booking_id}', 'ServiceBookingController@cancelBooking');
        Route::post('search-doctors', 'DoctorController@search');
        Route::get('profile', 'ServiceProviderController@spProfile');
        Route::post('update-language', 'ServiceProviderController@updateLanguage');
        Route::post('/create-meeting', 'MeetingController@create'); // meeting link by moeed
        Route::post('book-demo-session', 'MeetingController@bookDemoSession');
        Route::get('demo-session-details', 'MeetingController@sessionDetail');
        Route::post('change-new-freelance-status', 'ServiceProviderController@changeNewFreelanceStatus');
        Route::post('customer/health-profile', 'ServiceProviderController@createHealthProfile');
        Route::get('get-health-profile', 'ServiceProviderController@getHealthProfile');
        Route::get('health-profile-history', 'ServiceProviderController@getHealthProfileHistory');
        Route::get('customer-detail-extra', 'ServiceProviderSlotController@getCustomerDetailExtra');
        Route::post('session-plan', 'ServiceProviderSlotController@updateSessionPlan');
        Route::get('customer-packages', 'ServiceProviderSlotController@getCustomerPackages');
        Route::get('order-plan', 'ServiceProviderSlotController@getOrderPlan');
        Route::post('order-plan', 'ServiceProviderSlotController@saveOrderPlan');
        Route::get('health-profile/pdf', 'ServiceProviderController@getHealthProfilePdf');

        Route::get('delete','UserAccountController@trainerDelete');



    });

});

Route::prefix('teacher')->group(function() {
    Route::post('get-started', 'ServiceProviderController@getStarted');
    Route::post('verify-otp-teacher', 'ServiceProviderController@verifyOtpteacher');
    Route::post('teacher-login', 'ServiceProviderController@teacherlogin');
    Route::post('register-teacher', 'ServiceProviderController@teacherRegister');
    Route::post('register-teacher-1', 'ServiceProviderController@teacherregisterStep1');
    Route::post('register-teacher-2', 'ServiceProviderController@teacherregisterStep2');
    Route::post('register-teacher-3', 'ServiceProviderController@teacherregisterStep3');
    Route::post('register-teacher-resend', 'ServiceProviderController@teacherregisterResendOtp');
    Route::post('login-teacher-resend-otp', 'ServiceProviderController@teacherresendotp');
    Route::get('languages', 'LanguagesTranslationController@spDownloadLanguages');
    Route::post('forgot-password-teacher', 'ServiceProviderController@forgotPasswordteacher');
    Route::post('update-password-teacher', 'ServiceProviderController@updatePasswordteacher');
    Route::post('employee-request-teacher', 'ServiceProviderController@employeerequestteacher');
    Route::get('employee-viewrequest-teacher', 'ServiceProviderController@employeeviewrequestteacher');
    Route::get('viewleavetypeteacher', 'ServiceProviderController@viewleavetypeteacher');

    Route::group(['middleware' => ['jwt.auth']], function() {
        Route::post('update-expo-token-teacher', 'ServiceProviderController@updateExpoTokenteacher');
        Route::get('/next-session-teacher', 'ServiceProviderSlotController@spNextSessionteacher');
        Route::get('/sessions-teacher', 'ServiceProviderSlotController@spSessionsteacher');
        Route::get('/slots-teacher', 'ServiceProviderSlotController@spGetSlotsteacher');
        Route::post('/update-session-status-teacher', 'ServiceProviderSlotController@spUpdateSessionStatusteacher');
        Route::post('/spUpdateSessionnotesteacher', 'ServiceProviderSlotController@spUpdateSessionnotesteacher');
        Route::get('/summaryteacher', 'ServiceProviderSlotController@spSummaryteacher');
        Route::get('/slots-detail-teacher', 'ServiceProviderSlotController@getSpSlotsByStatusteacher');
        Route::get('/session-detail-teacher', 'ServiceProviderSlotController@getSpSlotsByStatusDetailteacher');
        Route::get('/membership-detail-teacher', 'ServiceProviderSlotController@getSpSlotsBymembershipDetailteacher');
        Route::get('/client-detail-teacher', 'ServiceProviderSlotController@coachClientDetailteacher');
        Route::get('/team-member-teacher', 'ServiceProviderSlotController@spteammemberteacher');
        Route::get('/singlereportviewteacher/{id}', 'ServiceProviderSlotController@singlereportviewteacher');
        Route::get('/team-lead-report-teacher', 'ServiceProviderSlotController@teamleadreportteacher');
        Route::get('teacherprofile', 'ServiceProviderController@teacherprofile');
        Route::post('update-language-teacher', 'ServiceProviderController@updateLanguageteacher');
        Route::post('/create-meeting-teacher', 'MeetingController@createteacher'); // meeting link by moeed
        Route::post('book-demo-session-teacher', 'MeetingController@bookDemoSessionteacher');
        Route::get('demo-session-details-teacher', 'MeetingController@sessionDetailteacher');
        Route::post('change-new-freelance-status-teacher', 'ServiceProviderController@changeNewFreelanceStatusteacher');
        Route::post('customer/health-profile-teacher', 'ServiceProviderController@createHealthProfileteacher');
        Route::get('get-health-profile-teacher', 'ServiceProviderController@getHealthProfileteacher');
        Route::get('health-profile-teacher/pdf', 'ServiceProviderController@getHealthProfilePdfteacher');

        Route::get('delete-teacher','UserAccountController@teacherDelete');



    });

});

// old apis
Route::group(['middleware' => ['jwt.auth']], function() {
    Route::get('viewDefaultAddress', 'UserAddressController@viewDefaultAddress');
    
});

// old admin apis
Route::prefix('admin')->group(function() {
    Route::group(['middleware' => ['jwt.auth']], function() {
        Route::post('transfer-package','ServiceProviderSlotController@adminTransferPackage');
        Route::post('upload-promotional-message', 'CustomerController@uploadPromotionalMessage');
        Route::get('get-promotionl-files', 'CustomerController@getPromotionlMessageFiles');
        Route::get('download-promotionl-file/{id}', 'CustomerController@downloadPromotionalFile');
        Route::get('delete-promotionl-file/{id}', 'CustomerController@deletePromotionalMessageFile');
        Route::get('delete-promotionl-message/{id}', 'CustomerController@deletePromotionalMessage');
        Route::post('orders/failed/send-xml', 'OrderController@sendXMLfailedOrders');
        Route::post('create-team', 'ServiceProviderController@createTeam');
        Route::post('assign-trainer-role', 'ServiceProviderController@assignTrainerLeaderRole');
        Route::get('get-teamleaders', 'ServiceProviderController@getTeamLeaders');
        Route::get('get-trainer-leader/{id}', 'ServiceProviderController@getTrainerLeader');
        Route::post('set-trainer-leader', 'ServiceProviderController@setTrainerLeader');
        Route::get('get-trainers', 'ServiceProviderController@getTrainers');
        Route::get('my-team/{id}', 'ServiceProviderController@myTeam');
        Route::get('all-team', 'ServiceProviderController@allTeams');
        Route::get('remove-team/{id}', 'ServiceProviderController@removeTeam');
        Route::get('remove-teamleaders/{id}', 'ServiceProviderController@removeteamleaders');
        // Route::post('assign-teamlead', 'ServiceProviderController@assignTeamlead');
        // Route::post('assign-new-leader', 'ServiceProviderController@reassignTeamToNewLeader');
        // Route::post('change-follower-leader', 'ServiceProviderController@reassignSingleFollower');
        // Route::post('remove-follower', 'ServiceProviderController@removeFollowerFromTeam');
        Route::post('send-messages-on-csv', 'CustomerController@sendMessagesOnCsvNumbers');
        Route::get('/login-page/stats', 'AnalyticsController@getStats');
    });
});


///Forgot password for driver and manager
Route::post('store/forgotPassword', 'AdminController@forgotPassword');
Route::post('store/PasswordChange', 'AdminController@PasswordChange');
Route::post('driver/forgotPassword', 'DriverController@forgotPassword');
Route::post('driver/PasswordChange', 'DriverController@getStarted');

Route::get('listAllProductCategory/{id}', 'CakeCategoryController@listAllProductCategory');
Route::post('SearchCategory', 'CakeCategoryController@SearchCategoryWithImmediateParent');
Route::get('SearchCategoryProductBrand/{query}', 'CakeCategoryController@SearchCategoryProductBrand');

Route::get('getParentCategory/{id}', 'CakeCategoryController@SearchCategoryWithParents');

Route::get('listProductSubCategory/{id}', 'CakeCategoryController@listProductSubCategory');

Route::get('featuredCategoriesWithProducts/{layout}', 'CakeCategoryController@featuredCategoriesWithProducts');

Route::get('listAllBrands', 'BrandController@listAllBrands');
Route::get('listActiveBrands', 'BrandController@listActiveBrands');

Route::get('displayCakeById/{id}', 'CakeController@displayCakeById');
Route::get('listAllProductOptions/{id}', 'ProductItemController@listAllProductOptions');
Route::get('listAllAddons/{id}', 'ProductAddonController@listAllAddons');
Route::get('showDeliveryCharge', 'DeliveryAreaController@showDeliveryCharge');
Route::get('viewAllDeliveryArea', 'DeliveryAreaController@viewAllDeliveryArea');

Route::get('sendNewSMS/{mobile}', 'CommonController@sendSMSUAEtest2');



Route::get('listCakesByCategory/{id}', 'CakeCategoryController@listCakesByCategory');
Route::get('listProductByCategory/{id}', 'CakeCategoryController@listProductByCategory');
Route::get('listProductByCategoryAndBrand/{category_id}/{brand_id}', 'CakeCategoryController@listProductByCategoryAndBrand');
Route::get('listProductByCategoryAndSort/{category_id}/{sort_type}', 'CakeCategoryController@listProductByCategoryAndSort');


Route::post('listProductBySearch', 'CakeCategoryController@listProductBySearch');


Route::get('listAllSubCategory', 'CakeCategoryController@listAllSubCategory');
Route::get('listSubCategoryByCategory/{id}', 'CakeCategoryController@listSubCategoryByCategory');
Route::get('listAllMainCategory', 'CakeCategoryController@listAllMainCategory');

Route::get('customer/related-products/{id}', 'CakeCategoryController@listFiveProductUnderCategory');

Route::get('listFullSub/{id}', 'CakeCategoryController@listFullSub');

Route::get('cakeCategoriesShow/{id}', 'CakeCategoryController@cakeCategoriesShow');


//end Chicking open Routes




// Route::post('auth/userlogin', 'AdminController@userLogin');

// Route::post('auth/adminlogin', 'AdminController@adminLogin');
Route::post('logout', ['as' => 'auth.logout','uses' => 'AdminController@logout']);




Route::get('/testimonials', 'TestimonialController@testimonials');
Route::get('/timing', 'ProductItemController@timing');
Route::get('/getDeliverySchedules', 'DeliveryScheduleController@getDeliverySchedules');


Route::post('/getLatestAppVersion', 'SettingsController@getLatestAppVersion');

Route::get('/oldtiming', 'ProductItemController@oldtiming');



Route::get('foodCategories', 'FoodCategoryController@categories');
Route::get('listFoodItems/{id}', 'FoodItemController@listFoodItems');
Route::get('listDeliverPartners', 'DeliveryPartnerController@listDeliverPartners');
Route::get('listAllCakes', 'CakeController@listAllCakes');

Route::get('showCallus', 'SettingsController@showCallus');


Route::get('showAboutus', 'SettingsController@showAboutus');
Route::post('showPrivacyPolicy', 'SettingsController@showPrivacyPolicy');
Route::get('showRefundPolicy', 'SettingsController@showRefundPolicy');
Route::get('showCancelPolicy', 'SettingsController@showCancelPolicy');
Route::get('showDeliveryAndShipPolicy', 'SettingsController@showDeliveryAndShipPolicy');
Route::get('ShowCities', 'CityController@ShowCities');
Route::get('ShowBranches/{id}', 'CityController@ShowBranches');
Route::get('showAndroidVersion', 'SettingsController@showAndroidVersion');
Route::get('showIOSVersion', 'SettingsController@showIOSVersion');
Route::get('getInstantDeliveryCharge', 'SettingsController@displayInstantDeliveryCharge');
Route::get('page/global-order', 'SettingsController@globalOrderPage');





// Route::group(['middleware' => ['jwt.auth']], function() {

    //////////////////////////////////
    //////Updated 16-05-2019/////////
    /////////////////////////////////

    //Chicking jwt user roots
  //  Route::get('getRewards', 'OrderController@getRewards');
   Route::get('wallet', 'OrderController@getRewards');
   Route::get('wallet-balance', 'OrderController@walletBalance');
    Route::post('updateUserStatus', 'UserProfileController@updateUserStatus');

   
    
    Route::post('userProfileUpdate/{id}', 'UserProfileController@userProfileUpdate');
    

    
    
    Route::post('changeAddress/{id}', 'UserAddressController@changeAddress');
    Route::post('changeDefaultAddress/{id}', 'UserAddressController@changeDefaultAddress');
    Route::get('deleteAddress/{id}', 'UserAddressController@deleteAddress');
    Route::post('orderStore', 'OrderController@orderStoreWithCustomization');
    Route::get('listOrders', 'OrderController@listOrders');
    
    
    Route::get('listFavoriteOrders', 'OrderController@listFavoriteOrders');
    
    // Track order status
    Route::get('getOrderStatusbyID/{id}', 'OrderController@getOrderStatusbyID');
    // Track order status
    Route::post('addNewOrderRating', 'OrderRatingController@addNewOrderRating');
    Route::get('DisplayRatingbyID/{id}', 'OrderRatingController@DisplayRatingbyID');
    Route::get('GeneralNotificationList', 'NotificationController@GeneralNotificationwithoutDate');
    
    Route::post('NotificationStatusUpdate/{id}', 'NotificationController@NotificationStatusUpdate');
    Route::post('updateDeviceToken', 'DeviceTokenController@updateDeviceToken');

    // Product store management
    Route::post('saveProductsToStore', 'ProductStoreController@saveProductsToStore');

    //Add to Cart
    Route::post('addToCart', 'CartController@addToCarOld');
    Route::post('updateAddonQty', 'CartController@updateAddonQty');
    Route::post('addToCartAllProducts', 'CartController@addToCartAllProducts');
    Route::post('addToCartSingleAddon', 'CartController@addToCartSingleAddon');
    Route::get('showsCartProducts', 'CartController@showsCartProducts');
    Route::get('removeCartProduct/{id}', 'CartController@removeCartProduct');
    Route::get('removeCartAddon/{id}', 'CartController@removeCartAddon');
    Route::get('removeAllCartProducts', 'CartController@removeAllCartProducts');

    // End Chicking jwt user roots


    Route::post('ProfileUpdate/{id}', 'UserProfileController@ProfileUpdate');

    Route::post('ChangeToNewNumber', 'UserAccountController@ChangeToNewNumber');
    Route::post('OtpForMobileChange', 'OtpLogController@OtpForMobileChange');
    Route::post('changePassword', 'UserAccountController@changePassword');

    Route::post('checkPromocode', 'PromoCodeController@checkPromocode');
    Route::get('getNewOtp', 'OtpLogController@getNewOtp');
    Route::post('mobileNumberChange', 'UserAccountController@mobileNumberChange');
    Route::get('getPaymentStatus/{id}', 'OrderController@getPaymentStatus');
     Route::get('showContactus', 'SettingsController@showContactus');
Route::post('contactUsStore', 'MessageController@contactUsStore');
Route::get('messageShow/{id}', 'MessageController@messageShow');

Route::get('viewFirstAddress', 'UserAddressController@viewFirstAddress');





Route::get('NotificationList', 'NotificationController@NotificationList');



Route::post('checkPromocode', 'PromoCodeController@checkPromocode');

Route::get('sizeDisplay/{shape}', 'SizeController@sizeDisplay');
Route::post('toppingsDisplay', 'ToppingController@toppingsDisplay');
Route::post('basesDisplay', 'BaseController@basesDisplay');
Route::get('showDesignCharge', 'SettingsController@showDesignCharge');
Route::post('uploadImage', 'ImageUploadController@uploadImage');
Route::post('feedbackStore', 'FeedbackController@feedbackStore');
Route::post('/addDeviceInfo', 'DeviceInformationController@addDeviceInfo');

Route::get('cancelOrder/{id}', 'OrderController@cancelOrder');

//favorite products
Route::get('addProductTOFavorite/{id}', 'CakeController@addProductTOFavorite');
Route::get('removeProductFromFavorite/{id}', 'CakeController@removeProductFromFavorite');
Route::get('checkFavorite/{id}', 'CakeController@checkFavorite');

Route::post('store-return', 'OrderReturnController@store');
Route::get('return-history/{id}', 'OrderReturnController@getReturnHistory');
Route::get('return-list', 'OrderReturnController@ReturnLists');
Route::post('change-return-status/{id}', 'OrderReturnController@changeReturnStatus');

Route::prefix('admin')->group( function () {
    //selling package through admin panel
    Route::post('selling-package','OrderController@sellingPackage');
    Route::post('/selling-package-apply-promo-selling', 'OrderController@SellingPackageApplyPromoCode');

    Route::get('pending-selling-package', 'OrderController@PendingSellingPackage');
    Route::get('viewpaymentgateway','OrderStoreController@viewpaymentgateway');
    Route::get('activgateway/{id}','OrderStoreController@activgateway');
    Route::post('updategateway/{id}','OrderStoreController@updategateway');

    // sales
    Route::get('view-buddies/{order_id}', 'OrderController@adminOrderBuddies');
    Route::get('active-trainers', 'ServiceProviderController@adminServiceProvidersActive')->middleware('jwt.auth');
    Route::get('active-teacher', 'ServiceProviderController@adminactiveteacher')->middleware('jwt.auth');
    Route::get('active-trainers-zone/{id}', 'ServiceProviderController@adminServiceProvidersActivezone')->middleware('jwt.auth');
    Route::get('active-trainers-zone-teacher/{id}', 'ServiceProviderController@adminServiceProvidersActivezoneteacher')->middleware('jwt.auth');
    Route::post('getaddresstrainermatch', 'ServiceProviderController@getaddresstrainermatch')->middleware('jwt.auth');
    Route::post('getaddressteachermatch', 'ServiceProviderController@getaddressteachermatch')->middleware('jwt.auth');
    Route::post('update-trainer', 'OrderController@adminUpdateTrainer');
    Route::post('unassign-trainer', 'OrderController@adminUnassignTrainer');
    Route::post('update-expiry', 'OrderController@adminUpdateExpiry');
    Route::post('update-expiry-teacher', 'OrderController@adminUpdateExpiryteacher');
    Route::post('update-session-status', 'ServiceProviderSlotController@adminUpdateSessionStatus');
    Route::post('update-session-status-teacher', 'ServiceProviderSlotController@adminUpdateSessionStatusteacher');
    Route::get('order-refund/{order_id}', 'OrderController@adminOrderRefund');
    Route::post('update-demo-session', 'MeetingController@updateDemoSession');
    Route::post('freeze-package','CustomerController@adminFreezePackage');
    Route::post('freeze-package-teacher','CustomerController@adminFreezePackageteacher');

    Route::get('showanalytics','ServiceProviderController@showanalytics');

    Route::post('saveticket','ServiceProviderController@saveticket');
    Route::get('showticket','ServiceProviderController@showticket');
    Route::post('updateticketstatus/{id}','ServiceProviderController@updateticketstatus');
    Route::post('updateticket/{id}','ServiceProviderController@updateticket');

    Route::post('assigntask','ServiceProviderController@assigntask');

    Route::post('walletcredit/{id}', 'WalletController@walletcredit');
    Route::get('wallethistroy/{id}', 'WalletController@adminwallethistroy');
    Route::post('customernote','UserAccountController@customernotes');
    Route::get('customerviewnote/{id}','UserAccountController@customerviewnote');

    // help
    Route::get('help-requests', 'HelpRequestController@adminHelpRequests');
    
    // slots
    Route::get('bookings', 'ServiceProviderSlotController@adminBookingsList')->middleware('jwt.auth');
    Route::get('packages/{user_id}', 'OrderController@adminPackagesCustomer');
    Route::get('custompackages/{user_id}', 'OrderController@custompackages');
    Route::get('slots/{trainer_id}', 'ServiceProviderSlotController@adminTrainerSlots');
    Route::post('reschedule-session', 'ServiceProviderSlotController@adminRescheduleSession');
    Route::post('schedule-session-admin', 'ServiceProviderSlotController@adminscheduleSession');
    Route::post('schedule-session-teacheradmin', 'ServiceProviderSlotController@adminscheduleSessionteacher');
    Route::post('reschedule-session-teacher', 'ServiceProviderSlotController@adminRescheduleSessionteacher');
    Route::get('session-status', 'ServiceProviderSlotController@session_status');
    Route::get('view-parq/{order_id}', 'OrderController@adminOrderParq');
    Route::get('view-parqquestion/{order_id}', 'OrderController@adminquestionParq');
    Route::post('new-session', 'ServiceProviderSlotController@adminAddSession');
    Route::post('new-session-teacher', 'ServiceProviderSlotController@adminAddSessionteacher');
    
    // countries
    Route::get('countries', 'CountryCodeController@adminCountriesList');
    Route::post('update-country-status/{id}', 'CountryCodeController@CountryStatusUpdate');
    
    // translations
    Route::get('translations', 'LanguagesTranslationController@adminTranslationsList');
    Route::get('translations-pages', 'LanguagesTranslationController@adminTranslationsPages');
    Route::post('update-translations-page', 'LanguagesTranslationController@adminUpdateTranslationsPage');
    Route::get('delete-translations-page/{id}', 'LanguagesTranslationController@admindeleteTranslationsPage');
    Route::get('componentshow', 'LanguagesTranslationController@admincomponentshowpage');
    Route::post('add-translations-page', 'LanguagesTranslationController@adminAddTranslationsPage');
    Route::get('viewPermission', 'UserAccountController@viewPermission');
    Route::get('FullProductList', 'CakeController@FullProductList');
    Route::get('BannersList', 'BannerController@BannersList');
    Route::get('usersLists', 'UserAccountController@usersLists')->middleware('jwt.auth');

    // CRM — sales ownership, follow-ups, bookings
    Route::get('crm/reps', 'CrmController@getReps')->middleware('jwt.auth');
    Route::post('crm/reps', 'CrmController@syncReps')->middleware('jwt.auth');
    Route::post('crm/distribute', 'CrmController@distribute')->middleware('jwt.auth');
    Route::get('crm/assignments', 'CrmController@assignments')->middleware('jwt.auth');
    Route::get('crm/distribution', 'CrmController@distribution')->middleware('jwt.auth');
    Route::get('crm/customer/{id}', 'CrmController@customer')->middleware('jwt.auth');
    Route::post('crm/followup', 'CrmController@addFollowup')->middleware('jwt.auth');
    Route::post('crm/book', 'CrmController@book')->middleware('jwt.auth');
    Route::post('crm/reassign', 'CrmController@reassign')->middleware('jwt.auth');
    Route::get('crm/user-name/{id}', 'CrmController@userName')->middleware('jwt.auth');
    Route::post('crm/reset', 'CrmController@resetAssignments')->middleware('jwt.auth');
    Route::get('crm/metric/{key}', 'CrmController@metric')->middleware('jwt.auth');
    Route::get('crm/excluded', 'CrmController@excludedList')->middleware('jwt.auth');
    Route::post('crm/excluded', 'CrmController@excludeAdd')->middleware('jwt.auth');
    Route::delete('crm/excluded/{id}', 'CrmController@excludeRemove')->middleware('jwt.auth');
    Route::get('ongoingorderLists', 'OrderController@ongoingorderLists')->middleware('jwt.auth');
    Route::post('saveColumnPreferences','OrderController@saveColumnPreferences')->middleware('jwt.auth');
    Route::post('getSelectedColumns','OrderController@getSelectedColumns')->middleware('jwt.auth');
    Route::get('PromoCodeShow', 'PromoCodeController@PromoCodeShow');
    Route::get('coupontrack/{id}', 'PromoCodeController@coupontrack');
    Route::get('PromoCodeDestroy/{id}', 'PromoCodeController@PromoCodeDestroy');
    Route::get('foodCategoriesList', 'CakeCategoryController@foodCategoriesList');
    Route::get('fullCitiesList', 'CityController@fullCitiesList');
     Route::post('generateotp', 'UserAccountController@generateotp');
    //Banner
    Route::post('bannerStore', 'BannerController@bannerStore');
    Route::get('bannerShow/{id}', 'BannerController@bannerShow');
    Route::post('bannerEdit/{id}', 'BannerController@bannerEdit');
    Route::post('bannerStatusUpdate/{id}', 'BannerController@bannerStatusUpdate');

   // Products

    Route::get('DisplayAllProductDetails/{id}', 'ProductItemController@DisplayAllProductDetails');
    Route::post('addNewProductPackage', 'CakeController@addNewProductPackage');
    Route::post('editProductPackage', 'CakeController@editProductPackage');

    // cutomer 
    Route::get('userView/{id}', 'UserAccountController@userView');
    Route::get('customer-plans/{user_id}', 'ServiceProviderSlotController@getCustomerPlansAdmin');
    Route::post('update-session-plan', 'ServiceProviderSlotController@updateSessionPlanAdmin');
    Route::get('customer-packages', 'ServiceProviderSlotController@getCustomerPackages');
    Route::get('order-plan', 'ServiceProviderSlotController@getOrderPlan');
    Route::post('order-plan', 'ServiceProviderSlotController@saveOrderPlan');
    Route::get('freezehistroy/{order_id}', 'UserAccountController@freezehistroy');
    Route::get('users-matching-zone/{id}', 'UserAccountController@matchingZone');

    Route::get('users-matching-zone-by-address/{id}', 'UserAccountController@matchingZoneByAddress');

    Route::post('userEdit/{id}', 'UserAccountController@userEdit');
    Route::post('customer-profile-field/{id}', 'UserAccountController@updateCustomerProfileField');
    Route::post('customeradd', 'UserAccountController@customeradd');
    Route::post('notificationUpdate/{id}', 'UserAccountController@notificationUpdate');
    Route::post('usersStatusUpdate/{id}', 'UserAccountController@usersStatusUpdate');
    Route::post('usersStatusUpdatetest/{id}', 'UserAccountController@usersStatusUpdatetest');
    Route::post('usersunverifiedUpdate/{id}', 'UserAccountController@usersunverifiedUpdate');
    Route::post('freelance-update-status/{id}', 'UserAccountController@freelanceUpdateStatus');
    Route::post('change-pkg-starting-date','OrderController@changePackageStartingDate');
    Route::get('get-queue-customer', 'ServiceProviderSlotController@getQueueCustomer');

    //health measurement

    Route::post('customer-health-profile', 'ServiceProviderController@addCustomerHealthProfile');
    Route::post('edit-customer-health-profile', 'ServiceProviderController@editCustomerHealthProfile');



    //cake
    Route::post('cakeStore', 'CakeController@cakeStore');
    Route::post('cakeUpdate/{id}', 'CakeController@cakeUpdate');
    Route::get('cakeDestroy/{id}', 'CakeController@cakeDestroy');
    Route::get('cakeShow/{id}', 'CakeController@cakeShow');
    Route::post('cakeStatusUpdate/{id}', 'CakeController@cakeStatusUpdate');
    Route::post('cakeStatusUpdatetest/{id}', 'CakeController@cakeStatusUpdatetest');
    Route::post('cakeCategoriesStore', 'CakeCategoryController@cakeCategoriesStore');
    Route::post('cakeCategoriesUpdate/{id}', 'CakeCategoryController@cakeCategoriesUpdate');
    Route::post('cakeCategoriesStatusUpdate/{id}', 'CakeCategoryController@cakeCategoriesStatusUpdate');
    Route::get('activeProductList', 'CakeController@activeProductList');
    Route::get('inactiveProductList', 'CakeController@inactiveProductList');
    Route::get('CakeNameList', 'CakeController@CakeNameList');

    //session

    Route::get('activesession', 'ServiceProviderSlotController@activesession')->middleware('jwt.auth');
    Route::get('inactivesession', 'ServiceProviderSlotController@inactivesession')->middleware('jwt.auth');

    //sales

    Route::get('activesubscrption', 'OrderController@activesubscrption')->middleware('jwt.auth');
    Route::get('inactivesubscrption', 'OrderController@inactivesubscrption')->middleware('jwt.auth');

    // citites

    Route::get('CitiesShow/{id}', 'CityController@CitiesShow');
    Route::post('cityStore', 'CityController@cityStore');
    Route::post('citiesUpdate/{id}', 'CityController@citiesUpdate');
    Route::post('CityStatusUpdate/{id}', 'CityController@CityStatusUpdate');

    //Promocode

    Route::post('PromoCodeStore', 'PromoCodeController@PromoCodeStore');
    Route::post('BundlePromoCodeStore', 'PromoCodeController@BundlePromoCodeStore');
    Route::post('PromoCodeStatusUpdate/{id}', 'PromoCodeController@PromoCodeStatusUpdate');
    Route::get('PromocodeView/{id}', 'PromoCodeController@PromocodeView');
    Route::post('promoCodeEdit/{id}', 'PromoCodeController@promoCodeEdit');

    // address

    Route::post('addressUpdate/{id}', 'UserAccountController@addressUpdate');
    Route::get('addressdelete/{id}', 'UserAccountController@addressdelete');
    Route::post('addressadd/{id}', 'UserAccountController@addressadd');
    Route::post('addressupdateadmin/{id}', 'UserAccountController@addressupdateadmin');
    Route::post('updatehealtprofile/{id}', 'UserAccountController@updatehealtprofile');
     Route::post('addhealtprofile', 'UserAccountController@addhealtprofile');
    Route::post('addhealtprofileedu', 'UserAccountController@addhealtprofileedu');
    Route::post('updatehealtprofileedu/{id}', 'UserAccountController@updatehealtprofileedu');

    //image upload

    Route::post('insertImage', 'CommonController@insertImage');

    // SMS Customization
    Route::get('adminsmsList', 'SMSCustomizationController@adminsmsList');
    Route::post('adminUpdatesmsPage', 'SMSCustomizationController@adminUpdatesmsPage');
    Route::get('adminsms', 'SMSCustomizationController@adminsms');
    Route::post('adminUpdatecustomsms', 'SMSCustomizationController@adminUpdatecustomsms');
    Route::get('admincustomsmsList', 'SMSCustomizationController@admincustomsmsList');
    
    // goals
    Route::get('goals', 'GoalController@adminGoalsList');
    Route::get('goal/{goal_id}', 'GoalController@adminGoal');
    Route::post('update-goal/{goal_id}', 'GoalController@adminUpdateGoal');
    Route::post('update-goal-status/{goal_id}', 'GoalController@adminGoalStatusUpdate');
    Route::post('add-goal', 'GoalController@adminAddGoal');
    
    // leads
    Route::get('leads', 'LeadController@index');
    Route::post('add-lead', 'LeadController@store');
    Route::post('update-lead/{id}', 'LeadController@update');
    Route::get('delete-lead/{id}', 'LeadController@destroy');
    Route::post('import', 'LeadController@import');
    
    // settings > cancel reasons
    Route::get('cancel-reasons', 'SettingReturnReasonController@adminCancelReasonsList');
    Route::get('cancel-reason/{goal_id}', 'SettingReturnReasonController@adminCancelReason');
    Route::post('update-cancel-reason/{goal_id}', 'SettingReturnReasonController@adminUpdateCancelReason');
    Route::post('update-cancel-reason-status/{goal_id}', 'SettingReturnReasonController@adminCancelReasonStatusUpdate');
    Route::post('add-cancel-reason', 'SettingReturnReasonController@adminAddCancelReason');
    
    // service locations
    Route::get('/service-locations', 'ServiceableLocationController@index');
    Route::post('/add-service-location', 'ServiceableLocationController@store');
    Route::post('/update-service-location/{id}', 'ServiceableLocationController@update');
    Route::get('/service-location/{id}', 'ServiceableLocationController@show');
    
    // settings
    Route::get('/settings', 'SettingsController@settings');
    Route::post('/update-settings', 'SettingsController@updateSettings');
    
    // Service Providers
    Route::get('service-providers', 'ServiceProviderController@adminServiceProviders')->middleware('jwt.auth');
    Route::get('trainerzone', 'ServiceProviderController@trainerzone');
    Route::get('zone-coverage', 'ServiceProviderController@zoneCoverage')->middleware('jwt.auth');
    Route::get('trainerzoneview/{id}', 'ServiceProviderController@trainerzoneview');
    Route::post('addtrainerzone','ServiceProviderController@addtrainerzone');
    Route::post('updatetrainerzone/{id}','ServiceProviderController@updatetrainerzone');
    Route::post('add-service-provider', 'ServiceProviderController@adminAddServiceProvider');
    Route::get('gettrainer', 'ServiceProviderController@gettrainer');
    Route::get('service-provider/{id}', 'ServiceProviderController@adminViewServiceProvider');
    Route::get('service-provider-trianerkpi/{id}', 'ServiceProviderController@admintrainerkpireport');
    Route::post('update-service-provider/{id}', 'ServiceProviderController@adminUpdateServiceProvider');
    Route::post('trainerStatusUpdate/{id}', 'ServiceProviderController@trainerStatusUpdate');

    Route::get('viewteammember/{id}','ServiceProviderSlotController@viewteammember');

    Route::get('service-provider-trianerreport/{id}', 'ServiceProviderController@admintrianerreport');

    Route::post('add-teacher', 'ServiceProviderController@adminAddteacher');
    Route::post('update-teacher/{id}', 'ServiceProviderController@adminUpdateteacher');
    Route::get('view-teacher','ServiceProviderController@adminviewteacher');
    Route::get('singleteacherview/{id}','ServiceProviderController@adminsingleteacherview');
    Route::post('allowfreesessionteacher/{teacher_id}', 'ServiceProviderController@allowfreesessionteacher');
    Route::post('teacherStatusUpdate/{id}', 'ServiceProviderController@teacherStatusUpdate');
    Route::post('add-slot-teacher', 'ServiceProviderSlotController@adminAddSlotteacher');
    Route::post('update-slot-teacher', 'ServiceProviderSlotController@adminupdateSlotteacher');
    Route::get('delete-slot-teacher/{slot_id}', 'ServiceProviderSlotController@adminDeleteSlotteacher');
    Route::post('bulkdeleteslotsteacher/{teacher_id}', 'ServiceProviderSlotController@bulkdeleteslotsteacher');
    Route::get('slotsteacher/{teacher_id}', 'ServiceProviderSlotController@adminslotsteacher');
    Route::get('teacherslots/{teacher_id}', 'ServiceProviderSlotController@adminteacherSlots');
    Route::post('update-teacher', 'OrderController@adminUpdateTeacher');


    Route::get('view-employee-request', 'ServiceProviderController@adminviewemployeerequest');
    Route::post('leave-type', 'ServiceProviderController@adminleavetype');
    Route::post('update-leave-type/{id}', 'ServiceProviderController@adminupdateleavetype');
    Route::get('view-leave-type', 'ServiceProviderController@adminviewleavetype');
    Route::post('addcustomprices', 'ServiceProviderController@addcustomprices');
    Route::post('updatecustomprices/{id}', 'ServiceProviderController@updatecustomprices');
    Route::get('getcustomprices', 'ServiceProviderController@getcustomprices');
    Route::get('deletecustomprices/{id}', 'ServiceProviderController@deletecustomprices');
    Route::post('updatekpireport/{id}', 'ServiceProviderController@updatekpireport');
    Route::get('getkpireport', 'ServiceProviderController@getkpireport');
    Route::post('savekpireport', 'ServiceProviderController@savekpireport');
    Route::get('teamleadreport/{id}', 'ServiceProviderController@teamleadreport');

    Route::post('savebadge','UserAccountController@savebadge');
    Route::post('updatebadge/{id}','UserAccountController@updatebadge');
    Route::get('getbadge','UserAccountController@getbadge');
    Route::post('assignbadge','UserAccountController@assignbadge');
    Route::post('update-employee-request/{id}', 'ServiceProviderController@adminupdateemployeerequest');

    Route::post('update-service-providerfreelancer/{id}', 'ServiceProviderController@adminUpdateServiceProviderfreelancer');

    Route::post('allowfreesession/{service_provider_id}', 'ServiceProviderController@allowfreesession');
    Route::post('downloadTrainerList', 'ServiceProviderController@downloadTrainerList');
    Route::post('delete-service-provider/{id}', 'ServiceProviderController@adminDeleteServiceProvider');
    Route::get('service-provider/slots/{id}', 'ServiceProviderSlotController@adminServiceProviderSlots');
     Route::get('adminServiceProvidersubscription/slots/{id}', 'ServiceProviderSlotController@adminServiceProvidersubscription');
    Route::post('service-provider/add-slot', 'ServiceProviderSlotController@adminServiceProviderAddSlot');
    Route::post('service-provider/update-slot', 'ServiceProviderSlotController@adminServiceProviderUpdateSlot');
    Route::get('service-provider/delete-slot/{slot_id}', 'ServiceProviderSlotController@adminServiceProviderDeleteSlot');
    Route::get('service-provider/delete-profile/{id}', 'ServiceProviderSlotController@adminServiceProviderDeleteprofile');
    Route::post('service-provider/bulkdeleteslots/{service_provider_id}', 'ServiceProviderSlotController@bulkdeleteslots');

    Route::get('service-bookings', 'ServiceBookingController@index');
    Route::post('update-service-booking/{id}', 'ServiceBookingController@update');
    Route::get('service-booking/{id}', 'ServiceBookingController@show');
    Route::post('delete-service-booking/{id}', 'ServiceBookingController@destroy');

    Route::get('settings/symptoms', 'SymptomController@index');
    Route::post('settings/add-symptom', 'SymptomController@store');
    Route::post('settings/update-symptom/{id}', 'SymptomController@update');
    Route::post('settings/delete-symptom/{id}', 'SymptomController@destroy');

    Route::get('show/branches', 'ProductStoreController@branches');
    Route::get('show/products', 'ProductStoreController@products');
    Route::get('show/countryProducts/{country_id}', 'ProductStoreController@countryProducts');
    Route::get('show/products/{id}', 'ProductStoreController@branchProducts');
    Route::post('products/store', 'ProductStoreController@saveProductsToStore')->name('products.store');
    
    Route::post('products/store/bulk', 'ProductStoreController@bulkSaveProductsToStore');

    Route::post('supersearch','UserAccountController@supersearch');

    Route::get('dashboard','Admin\DashboardController@dashboard');
    Route::get('recent-activities', 'Admin\DashboardController@recentActivities');
    Route::get('quick-stats', 'Admin\DashboardController@quickStats');
    Route::get('top-trainers', 'Admin\DashboardController@topTrainers');
    Route::get('revenue-overview', 'Admin\DashboardController@revenueOverview');
    Route::post('assistant/chat', 'Admin\AssistantController@chat')->middleware('jwt.auth');
    Route::get('salemanage','Admin\DashboardController@salemanage');
    Route::get('customermanage','Admin\DashboardController@customermanage');
    Route::get('sessionmanage','Admin\DashboardController@sessionmanage');

    Route::post('addfeature','UserAccountController@addfeature');
    Route::post('updatefeature/{id}','UserAccountController@updatefeature');
    Route::get('viewfeature','UserAccountController@viewfeature');
    Route::get('singleviewfeature/{id}','UserAccountController@singleviewfeature');

    Route::get('viewtrainerrequest','UserAccountController@viewtrainerrequest');
    Route::get('singletrainerrequest/{id}','UserAccountController@singletrainerrequest');
    Route::post('updatetrainerrequest/{id}','UserAccountController@updatetrainerrequest');



});


// });



Route::get('listImportedProducts', 'CakeController@listImportedProducts');

Route::get('getAllProductSelectList', 'CakeController@getAllProductSelectList');
Route::post('SearchAvailableProduct', 'CakeController@SearchAvailableProduct');
Route::post('linkProductWithImported', 'CakeController@linkProductWithImported');
Route::post('AddProductOptionWithImported', 'CakeController@AddProductOptionWithImported');
Route::get('getImportedItemById/{id}', 'CakeController@getImportedItemById');






Route::post('adminLogin', 'AdminController@adminLogin');
Route::get('sendTesting', 'NotificationController@send');

Route::post('posUserLogin', 'AdminController@posUserLogin');

Route::group(['middleware' => ['jwt.auth','posuser']], function() {

Route::post('updateProdutDetails', 'CakeController@updateProdutDetails');
});

/////////////////////////////////////////////////
/////////////// For admin //////////////////////
///////////////////////////////////////////////

 Route::post('sendTestUae', 'commonController@sendTestUae');
 Route::post('sendSMSTest', 'commonController@sendSMSTest');
 Route::get('downloadOrderPdf/{id}', 'OrderController@downloadOrderPdf');
 //Route::post('promotionsStore', 'NotificationController@promotionsStore');
 Route::post('promotionsStore', 'NotificationController@promotionsStore');
Route::group(['middleware' => ['jwt.auth','roleaccess']], function() {

     //card import
 Route::post('/card/import', 'CardsImportController@cardImport');
///pdf invoice

Route::get('download-orders/{date}', 'InvoiceController@DisplayOrderby');
Route::post('import-delivery-data', 'InvoiceController@uploadDeliveryArea');

Route::post('uploadProductOptionPrice', 'CakeController@uploadProductOptionPrice');
Route::post('uploadCsv', 'CakeController@uploadCsv');

    Route::get('downloadExcel/{date}', 'OrderController@downloadExcel');
    Route::post('downloadOrderDelivered', 'OrderController@downloadExcelOrderDelivered');
    Route::post('downloadOrderCancelled', 'OrderController@downloadExcelOrderCancelled');

    Route::get('downloadPendingList', 'UserAccountController@downloadPendingList');
    Route::post('downloadOrderList', 'OrderController@downloadOrderList');

    Route::post('order/bulkStatusUpdate', 'OrderController@bulkStatusUpdate');

    Route::post('orderStatusUpdate/{id}', 'OrderController@orderStatusUpdate');
    // change orders scheduled date and time
    Route::post('updateScheduledDateTime/{id}', 'OrderController@updateScheduledDateTime');
    // change orders scheduled date and time

   
    Route::get('foodCategoriesbyID/{id}', 'CakeCategoryController@foodCategoriesbyID');
    Route::get('cakeCategoriesDestroy/{id}', 'CakeCategoryController@cakeCategoriesDestroy');
    
    
    Route::post('addonStatusUpdate/{id}', 'CakeController@addonStatusUpdate');
    Route::get('cakeList', 'CakeController@cakeList');
   
    Route::post('FullProductListFilter', 'CakeController@FullProductListFilter');
    Route::post('uploadAndUpdatePackagesList', 'CakeController@uploadAndUpdatePackagesList');


    Route::get('inactiveFullProductList', 'CakeController@inactiveFullProductList');
    Route::post('inactiveFullProductListFilter', 'CakeController@inactiveFullProductListFilter');

    Route::post('cakePopularityUpdate/{id}', 'CakeController@cakePopularityUpdate');
    Route::get('foodCategoryList', 'FoodCategoryController@foodCategoryList');
    Route::get('foodCategoriesSelectList', 'FoodCategoryController@foodCategoriesSelectList');
    Route::post('foodCategoryStore', 'FoodCategoryController@foodCategoryStore');
    Route::get('foodCategoriesShow/{id}', 'FoodCategoryController@foodCategoriesShow');
    Route::post('foodCategoriesUpdate/{id}', 'FoodCategoryController@foodCategoriesUpdate');
    Route::post('foodCategoriesStatusUpdate/{id}', 'FoodCategoryController@foodCategoriesStatusUpdate');
    Route::get('foodCategoriesDestroy/{id}', 'FoodCategoryController@foodCategoriesDestroy');
    Route::get('foodItemList', 'FoodItemController@foodItemList');
    Route::post('foodItemStore', 'FoodItemController@foodItemStore');
    Route::get('displayFoodItemById/{id}', 'FoodItemController@displayFoodItemById');
    Route::post('EditFoodItemById/{id}', 'FoodItemController@EditFoodItemById');
    Route::post('foodItemStatusUpdate/{id}', 'FoodItemController@foodItemStatusUpdate');
    Route::get('foodItemDestroy/{id}', 'FoodItemController@foodItemDestroy');
    Route::get('deliveryPartnerList', 'DeliveryPartnerController@deliveryPartnerList');
    Route::post('deliveryPartnerStore', 'DeliveryPartnerController@deliveryPartnerStore');
    Route::get('deliveryPartnerShow/{id}', 'DeliveryPartnerController@deliveryPartnerShow');
    Route::post('deliveryPartnerEdit/{id}', 'DeliveryPartnerController@deliveryPartnerEdit');
    Route::post('deliveryPartnerStatusUpdate/{id}', 'DeliveryPartnerController@deliveryPartnerStatusUpdate');
    Route::get('deliveryPartnerDestroy/{id}', 'DeliveryPartnerController@deliveryPartnerDestroy');

    Route::get('foodBannersList', 'BannerController@foodBannersList');
    Route::get('cakeBannersList', 'BannerController@cakeBannersList');
    
    Route::get('bannerDestroy/{id}', 'BannerController@bannerDestroy');
   //Meta management
    Route::get('metaList', 'MetaDataController@metaList');
    Route::post('metaStore', 'MetaDataController@metaStore');
    Route::get('metaShow/{id}', 'MetaDataController@metaShow');
    Route::post('metaEdit/{id}', 'MetaDataController@metaEdit');
    Route::get('metaDestroy/{id}', 'MetaDataController@metaDestroy');

    //Brand Management
    Route::post('brandStoreAndUpdate/{id}','BrandController@brandStoreAndUpdate');
    Route::get('brandList','BrandController@brandList');
    Route::get('brandShow/{id}','BrandController@brandShow');
    Route::post('brandStatusUpdate/{id}','BrandController@brandStatusUpdate');
    Route::get('brandDestroy/{id}','BrandController@brandDestroy');

    //Driver Management
    Route::post('managerDriversLists','DriverController@managerDriversLists');
    Route::post('addDriver','DriverController@addDriver');
    Route::get('driverShow/{id}','DriverController@driverShow');
    Route::post('updateDriver/{id}','DriverController@updateDriver');
    Route::post('driverDestory/{id}','DriverController@driverDestory');
    Route::post('driverStatusUpdate/{id}','DriverController@driverStatusUpdate');


        //Managers
    Route::post('storeManagersLists','StoreManagerController@storeManagersLists');
    Route::post('managerStatusUpdate/{id}','StoreManagerController@managerStatusUpdate');
    Route::post('addManager','StoreManagerController@addManager');
    Route::post('updateManager/{id}','StoreManagerController@updateManager');
    Route::post('managerDestory/{id}','StoreManagerController@managerDestory');
    Route::get('managerShow/{id}','StoreManagerController@managerShow');

 
    Route::get('ordersearchLists/{id}', 'OrderController@ordersearchLists');

    Route::get('usersList', 'UserAccountController@usersList');
    Route::get('pendingusersList', 'UserAccountController@pendingusersList');

    Route::get('pendinguserList', 'UserAccountController@pendinguserList');
    Route::get('downloadUserList', 'UserAccountController@downloadUserList');

    Route::get('userssearchLists/{id}', 'UserAccountController@userssearchLists');
    Route::get('pendingusersearchList/{id}', 'UserAccountController@pendingusersearchList');

    Route::get('deviceInfo/{id}', 'DeviceInformationController@deviceInfo');
    Route::get('Viewuserrole', 'UserAccountController@Viewuserrole');
    Route::post('saverole', 'UserAccountController@saverole');
    Route::post('editrole/{id}', 'UserAccountController@editrole');
    Route::post('savePermission', 'UserAccountController@savePermission');
    Route::post('updatePermission', 'UserAccountController@updatePermission');
    Route::get('userDestroy/{id}', 'UserAccountController@userDestroy');
    Route::post('saveuser', 'UserAccountController@saveuser');
    Route::post('updateuser/{id}', 'UserAccountController@updateuser');
    Route::get('viewuser', 'UserAccountController@viewuser');
    Route::get('userdetail/{id}', 'UserAccountController@userdetail');
    Route::post('statusUpdateuser/{id}', 'UserAccountController@statusUpdateuser');
    Route::post('deleteuser/{id}', 'UserAccountController@deleteuser');


    Route::get('userAddressView/{id}', 'UserAccountController@userAddressView');
    
    Route::get('orderList', 'OrderController@orderList');
    Route::get('orderLists', 'OrderController@orderLists');
    Route::get('pendingorderList', 'OrderController@pendingorderList');
    Route::get('paymentfailedorderList', 'OrderController@paymentfailedorderList');
    Route::get('ongoingorderList', 'OrderController@ongoingorderList');
    Route::get('cancelledorderList', 'OrderController@cancelledorderList');
    Route::get('pastorderList', 'OrderController@pastorderList');

    Route::get('pendingorderLists', 'OrderController@pendingorderLists');
    Route::get('paymentfailedorderLists', 'OrderController@paymentfailedorderLists');
    Route::get('cancelledorderLists', 'OrderController@cancelledorderLists');
    Route::get('pastorderLists', 'OrderController@pastorderLists');

    Route::get('pendingordersearchLists/{id}', 'OrderController@pendingordersearchLists');
    Route::get('paymentfailedordersearchLists/{id}', 'OrderController@paymentfailedordersearchLists');
    Route::get('ongoingordersearchLists/{id}', 'OrderController@ongoingordersearchLists');
    Route::get('cancelledordersearchLists/{id}', 'OrderController@cancelledordersearchLists');
    Route::get('pastordersearchLists/{id}', 'OrderController@pastordersearchLists');

    Route::get('adminDetails', 'AdminController@adminDetails');
    Route::get('orderDestroy/{id}', 'OrderController@orderDestroy');

    Route::get('deleteCakeAttribute/{id}', 'Cakecontroller@deleteCakeAttribute');
    Route::get('orderView/{id}', 'OrderController@orderView');
    Route::get('DisplayDeliveryCharge', 'SettingsController@DisplayDeliveryCharge');
    Route::post('UpdateDeliveryCharge', 'SettingsController@UpdateDeliveryCharge');
    Route::get('promotionsList', 'NotificationController@promotionsList');
    Route::get('promotionsDestroy/{id}', 'NotificationController@promotionsDestroy');
    Route::get('promotionsShow/{id}', 'NotificationController@promotionsShow');

    Route::get('cakepromotionsList', 'NotificationController@cakepromotionsList');
    Route::get('cakepromotionsShow/{id}', 'NotificationController@cakepromotionsShow');
    Route::get('activeCakeSelectList', 'NotificationController@activeCakeSelectList');
    Route::post('exportToExcel', 'PromoCodeController@exportToExcel');
    Route::get('getBundleCouponCode', 'PromoCodeController@getBundleCouponCode');
    Route::post('uploadPdf', 'PromoCodeController@uploadPdf');
    Route::get('getPromoCodePdf/{id}', 'PromoCodeController@getPromoCodePdf');
    Route::get('childCodeDestroy/{id}', 'PromoCodeController@childCodeDestroy');
    Route::post('childCodeEdit/{id}', 'PromoCodeController@childCodeEdit');
    Route::post('updateCakeAttribute/{id}', 'CakeController@updateCakeAttribute');
    Route::post('addCustomization', 'SizeController@addCustomization');
    Route::post('UpdateDesignCharge', 'SettingsController@UpdateDesignCharge');
    Route::post('updateAboutUs', 'SettingsController@updateAboutUs');
    Route::post('updateContactUs', 'SettingsController@updateContactUs');
    Route::post('updateIOSVersion', 'SettingsController@updateIOSVersion');
    Route::post('updateAndroidVersion', 'SettingsController@updateAndroidVersion');
    Route::post('updateCallUs', 'SettingsController@updateCallUs');
    Route::post('updateTerms', 'SettingsController@updateTerms');
    Route::get('citySelectList', 'CityController@citySelectList');
    
    Route::get('cityDestroy/{id}', 'CityController@cityDestroy');
    
    
    Route::get('branchList', 'BranchController@branchList');
    Route::get('branchesShow/{id}', 'BranchController@branchesShow');
    Route::get('branchDestroy/{id}', 'BranchController@branchDestroy');
    Route::get('orderItemShow/{id}', 'OrderController@orderItemShow');
    Route::post('addNewStore', 'BranchController@branchStore');
    Route::post('branchUpdate/{id}', 'BranchController@branchUpdate');
    Route::post('BranchStatusUpdate/{id}', 'BranchController@BranchStatusUpdate');
    Route::post('branch/bulk-update', 'BranchController@bulkUpdateStores');
    Route::post('country/bulk-update', 'CountryCodeController@bulkUpdateCountries');

    Route::get('feedbackList', 'FeedbackController@feedbackList');
    Route::get('sizeList/{shape}', 'SizeController@sizeList');
    Route::get('baseList/{shape}', 'Basecontroller@baseList');
    Route::get('toppingList/{shape}', 'ToppingController@toppingList');




    Route::post('order-segregate', 'OrderSegregationController@postSegregate');





    // Added 29-11-2018






    Route::get('cakeCategoriesSelectList', 'CakeCategoryController@cakeCategoriesSelectList');
    Route::get('cakeCategoriesList', 'CakeCategoryController@cakeCategoriesList');
    
    Route::post('bulk-update-available-days', 'CakeController@bulkUpdateAvailableDays');
    Route::get('commonItemList', 'CommonItemController@commonItemList');
    Route::get('commonItemAttributeList', 'CommonItemController@commonItemAttributeList');
    Route::get('commonItemAttributeValueList', 'CommonItemController@commonItemAttributeValueList');
    Route::get('commonItemAttributeValueListByID/{id}', 'CommonItemController@commonItemAttributeValueListByID');
    Route::get('commonAddonList', 'CommonItemController@commonAddonList');

    Route::get('addonDestroybyId/{id}', 'ProductItemController@addonDestroybyId');
    Route::get('attributeValueDestroybyId/{id}', 'ProductItemController@attributeValueDestroybyId');
    Route::get('attributeDestroybyId/{id}', 'ProductItemController@attributeDestroybyId');
    Route::get('itemDestroybyId/{id}', 'ProductItemController@itemDestroybyId');

    Route::get('DisplayAllProductOptions/{id}', 'ProductItemController@DisplayAllProductOptions');
    

    Route::get('DisplayAllProductOptionsWithCategory/{id}', 'ProductItemController@DisplayAllProductOptionsWithCategory');
    Route::get('DisplayOrderbyID/{id}', 'OrderController@DisplayOrderbyID');
    Route::get('AddonList', 'CommonItemController@AddonList');
    Route::get('destroyCommonAddon/{id}', 'CommonItemController@destroyCommonAddon');
    Route::post('CommonAddonStore', 'CommonItemController@CommonAddonStore');
    Route::post('commonAddonEdit', 'CommonItemController@commonAddonEdit');
    Route::post('commonAddonStatusUpdate/{id}', 'CommonItemController@commonAddonStatusUpdate');
    Route::get('AttributeList', 'CommonAttributeController@AttributeList');
    Route::get('destroyCommonAttribute/{id}', 'CommonAttributeController@destroyCommonAttribute');
    Route::post('commonAttributeStatusUpdate/{id}', 'CommonAttributeController@commonAttributeStatusUpdate');
    Route::post('CommonAttributeStore', 'CommonAttributeController@CommonAttributeStore');
    Route::post('commonAttributeEdit', 'CommonAttributeController@commonAttributeEdit');



Route::get('AttributeValueList', 'CommonAttributeValueController@AttributeValueList');
Route::get('destroyCommonAttributeValue/{id}', 'CommonAttributeValueController@destroyCommonAttributeValue');
Route::post('CommonAttributeValueStore', 'CommonAttributeValueController@CommonAttributeValueStore');
Route::post('commonAttributeValueEdit', 'CommonAttributeValueController@commonAttributeValueEdit');
Route::get('ListallCommonItems', 'CommonItemController@ListallCommonItems');
Route::get('destroyCommonItem/{id}', 'CommonItemController@destroyCommonItem');
Route::post('CommonItemStore', 'CommonItemController@CommonItemStore');
Route::post('commonItemEdit', 'CommonItemController@commonItemEdit');
Route::post('ChangeAdminPassword', 'AdminController@ChangeAdminPassword');


Route::get('orderStatusTesting', 'Ordercontroller@orderStatusTesting');
Route::get('xmlGenerate/{id}', 'CommonController@xmlGenerate');
Route::get('displayCancelPolicy', 'SettingsController@displayCancelPolicy');
Route::post('updateCancelPolicy', 'SettingsController@updateCancelPolicy');
Route::get('displayRefundPolicy', 'SettingsController@displayRefundPolicy');
Route::post('updateRefundPolicy', 'SettingsController@updateRefundPolicy');
Route::get('displayDeliveryPolicy', 'SettingsController@displayDeliveryPolicy');
Route::post('updateDeliveryPolicy', 'SettingsController@updateDeliveryPolicy');
Route::get('displayPrivacyPolicy', 'SettingsController@displayPrivacyPolicy');
Route::post('updatePrivacyPolicy', 'SettingsController@updatePrivacyPolicy');
Route::get('orderStatusList', 'OrderController@orderStatusList');


Route::get('DeliveryScheduleList', 'SettingsController@DeliveryScheduleList');
Route::get('destroyDeliverySchedule/{id}', 'SettingsController@destroyDeliverySchedule');
Route::get('DeliveryAreaList', 'DeliveryAreaController@DeliveryAreaList');
Route::post('deliveryAreaStatusUpdate/{id}', 'DeliveryAreaController@deliveryAreaStatusUpdate');
Route::get('destroyDeliveryLocation/{id}', 'DeliveryAreaController@destroyDeliveryLocation');
Route::post('DeliveryAreaEdit', 'DeliveryAreaController@DeliveryAreaEdit');
Route::post('DeliveryAreaValueStore', 'DeliveryAreaController@DeliveryAreaValueStore');
Route::get('MessageList', 'MessageController@MessageList');
Route::get('MessageLists', 'MessageController@MessageLists');
Route::get('MessagesearchLists/{id}', 'MessageController@MessagesearchLists');
Route::get('RatingList', 'OrderRatingController@RatingList');
Route::get('availableDaysList', 'AvailableDayController@availableDaysList');
Route::post('newAttributeValueStore', 'CommonItemController@newAttributeValueStore');



Route::get('viewAttributeValue/{id}', 'CommonItemController@viewAttributeValue');
Route::post('commonValueEditWithID/{id}', 'CommonItemController@commonValueEditWithID');
Route::get('DisplayTiming', 'SettingsController@DisplayTiming');
Route::post('updateTiming', 'SettingsController@updateTiming');
Route::post('updateDeliveySchedule', 'SettingsController@updateDeliveySchedule');
Route::get('listAllPaymentStatus/{id}', 'OrderController@listAllPaymentStatus');
Route::get('/testimonials/all', 'TestimonialController@displayAll');

Route::post('/testimonials/create', 'TestimonialController@create');
Route::get('/testimonials/destroy/{id}', 'TestimonialController@destroy');
Route::get('/testimonials/show/{id}', 'TestimonialController@show');
Route::post('/testimonials/update/{id}', 'TestimonialController@update');
Route::post('/testimonials/statusUpdate/{id}', 'TestimonialController@statusUpdate');


Route::post('UpdateMinOrderAmount', 'SettingsController@UpdateMinOrderAmount');
Route::post('UpdateInstantDeliveryCharge', 'SettingsController@UpdateInstantDeliveryCharge');
Route::post('UpdatePlastoreLink', 'SettingsController@UpdatePlastoreLink');

Route::post('UpdateAppstoreLink', 'SettingsController@UpdateAppstoreLink');

Route::get('displayAppstoreLink', 'SettingsController@displayAppstoreLink');

Route::get('displayMinOrderAmount', 'SettingsController@displayMinOrderAmount');

Route::get('displayInstantDeliveryCharge', 'SettingsController@displayInstantDeliveryCharge');

Route::get('displayPlastoreLink', 'SettingsController@displayPlastoreLink');

//company module added 12-11-2022 by Rahul

Route::get('getAllCompanies', 'CompanyController@getAllCompanies');
Route::get('getActiveCompanies', 'CompanyController@getActiveCompanies');
Route::get('getCompanyById/{id}', 'CompanyController@getCompanyById');
Route::get('changeCompanyStatus/{id}', 'CompanyController@changeCompanyStatus');
Route::get('deleteCompany/{id}', 'CompanyController@deleteCompany');
Route::get('changeCompanyPaymentStaus/{id}', 'CompanyController@changeCompanyPaymentStaus');
Route::post('storeCompany', 'CompanyController@storeCompany');
Route::post('updateCompany', 'CompanyController@updateCompany');

Route::get('changeBranchPaymentStaus/{id}', 'BranchController@changeBranchPaymentStaus');

});



//Route::post('ContactUsMessage', 'SettingsController@ContactUsMessage');

Route::get('TimecheckExample', 'CommonController@TimecheckExample');

// Route::get('processPayment/{id}', 'CcavRequestHandlerController@processPayemnt')->name('processPayment');
// Route::post('afterpayment', 'CcavResponseHandlerController@index');
// Route::post('cancelpayment', 'CcavResponseHandlerController@cancelPayment');

Route::get('PaymentCompleted', function(){
    return view('PaymentCompleted');
})->name('PaymentCompleted');

Route::get('PaymentCancelled', function(){
    return view('PaymentCancelled');
})->name('PaymentCancelled');

Route::get('PaymentFailed', function(){
    return view('PaymentFailed');
})->name('PaymentFailed');





Route::get('processPayment/{id}', 'RazorpayController@processPayment')->name('processPayment');
Route::post('payment', 'RazorpayController@payment')->name('payment');

Route::post('cancelpayment', 'RazorpayController@cancelpayment')->name('cancelpayment');



// Route::post('afterpayment', 'CcavResponseHandlerController@index');
// Route::post('cancelpayment', 'CcavResponseHandlerController@cancelPayment');

//Manager Routes
// Route::post('managerLogin', 'Manager\ManagerController@managerLogin');

// Route::group(['middleware' => ['jwt.auth', 'manageraccess'],'prefix' => 'manager', 'namespace' => 'Manager'], function () {

//         Route::get('pendingOrders','ManagerController@pendingOrders');
//         Route::post('pendingOrdersByDate','ManagerController@pendingOrdersByDate');
//         Route::get('scheduledOrders','ManagerController@scheduledOrders');
//         Route::get('ongoingOrders','ManagerController@ongoingOrders');
//         Route::get('orderDetails/{id}', 'ManagerController@orderDetails');
//         Route::post('orderStatusUpdate/{id}', 'ManagerController@orderStatusUpdate');

// });

//driver Routes
Route::post('driverLogin', 'DriverController@driverLogin');

Route::group(['middleware' => ['jwt.auth','driverCheck']], function() {

    //Driver Assigned Orders
    Route::get('driver/driverAssignedOrders', 'DriverController@driverAssignedOrders');

    //Driver Views Order in detail
    Route::get('driver/driverViewsOrder/{id}', 'DriverController@driverViewsOrder');

    //Driver order status update
    Route::post('driver/driverOrderStatusUpdate/{id}', 'DriverController@driverOrderStatusUpdate');

    //Driver gets past orders that he has done
    Route::get('driver/driverPastOrders', 'DriverController@driverPastOrders');

    //Driver Statuses lists
    Route::get('driver/driverStatusesList', 'DriverController@driverStatusesList');
    //customer call api 
    Route::post('driver/call-customer', 'Driver\CallApiController@callCustomer');

});

// store login
Route::post('storeLogin', 'AdminController@storeLogin');

Route::group(['middleware' => ['jwt.auth','manager_access']], function() {
    Route::get('/store/listPendingOrders', 'OrderController@store_listPendingOrders');
    Route::post('/store/listpendingOrdersByDate','OrderController@listpendingOrdersByDate');
    Route::get('/store/listIntransitOrders', 'OrderController@store_listIntransitOrders');
    Route::get('/store/listScheduledOrders', 'OrderController@store_listScheduledOrders');
    Route::get('/store/getOrderbyID/{id}', 'OrderController@store_getOrderbyID');

    Route::get('/store/getAllOrderStatus', 'OrderController@store_getAllOrderStatus');
    Route::post('/store/changeOrderStatus/{id}', 'OrderController@store_changeOrderStatus');

    Route::get('store/getAllProducts', 'CakeCategoryController@store_allProducts');
    Route::post('store/getProductsBySearch', 'CakeCategoryController@store_listProductBySearch');
    Route::get('store/getProductAddons/{id}', 'ProductItemController@store_getProductAddons');
    Route::post('/store/changeAddonStatus/{id}', 'ProductItemController@store_changeAddonStatus');
    Route::post('/store/updateAddonDetails/{id}', 'ProductItemController@store_updateAddonDetails');
    Route::post('/store/updateProductDetails/{id}', 'ProductItemController@store_updateProductDetails');
    Route::post('/store/changeProductStatus/{id}', 'ProductItemController@store_changeProductStatus');
    Route::post('updateProductPrice/{id}', 'ProductItemController@updateProductPrice');

    Route::post('/store/assignOrderToDriver','OrderListsForManagerController@assignOrderToDriver');
    Route::get('/store/driversLists','OrderListsForManagerController@driversLists');
    // Route::post('updateProductAddonPrice/{id}', 'ProductItemController@updateProductAddonPrice');

    Route::get('/store/getAddonList', 'CommonItemController@commonAddonList');

});

Route::group(['middleware' => ['jwt.auth'],'prefix' => 'admin'], function () {
    Route::post('create-service', 'ServiceController@store');
    Route::post('update-service/{id}', 'ServiceController@update');
    Route::post('delete-service/{id}', 'ServiceController@destroy');
    Route::get('services', 'ServiceController@index');
    Route::get('blog', ['as' => 'blogList', 'uses' => 'AdminBlogController@blogList']);
    Route::post('new-blog', ['as' => 'newBlog', 'uses' => 'AdminBlogController@create']);
    Route::post('update-blog/{id}', ['as' => 'updateBlog', 'uses' => 'AdminBlogController@update']);
    Route::post('update-blog-status/{id}', ['as' => 'updateBlogStatus', 'uses' => 'AdminBlogController@statusUpdate']);
    Route::get('show-blog/{id}', ['as' => 'showBlog', 'uses' => 'AdminBlogController@show']);
    Route::get('delete-blog/{id}', ['as' => 'deleteBlog', 'uses' => 'AdminBlogController@destroy']);    
});    
//webhook
Route::post('stripe/webhook', 'PaymentController@stripeWebHook');
Route::post('razorpay/webhook', 'PaymentController@razorpayWebHook');
Route::post('ngenius/webhook', 'PaymentController@ngeniusWebHook');
Route::post('uae/webhook', 'CcavResponseHandlerController@uaeWebhook');

//pos/
Route::post('pos/login', 'Pos\PosLoginController@posLogin')->name('posLogin');
Route::group(['prefix' => 'pos','middleware' => ['jwt.auth', 'roleaccess']], function () {

    Route::post('add-balance-otp', 'Pos\PosController@addBalanceSms')->name('addBalanceSms');
    Route::post('add-balance', 'Pos\PosController@cardAddBalance')->name('cardAddBalance');
    Route::post('activate-start', 'Pos\PosController@activateStart')->name('posStart');
    Route::post('activate', 'Pos\PosController@cardActivate')->name('posActivate');
    Route::post('card-verify', 'Pos\PosController@cardVerify')->name('cardVerify');
    Route::post('redeem', 'Pos\PosController@cardRedeem')->name('posRedeem');
    Route::post('card-block', 'Pos\PosController@cardBlock')->name('cardBlock');
    Route::post('redeem-cancel', 'Pos\PosController@redeemCancel')->name('redeemCancel');
    Route::post('card-transactions', 'Pos\PosController@cardTransaction')->name('cardTransaction');
    
    Route::post('order/bulk-status-update', 'OrderController@posBulkStatusUpdate');

});
