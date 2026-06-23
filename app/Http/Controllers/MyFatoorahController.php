<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Order;
use App\CartGroup;
use App\PaymentsDetail;
use App\User;
use App\Device_token;
use App\Helpers\TinyUrlHelper;
use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use Illuminate\Support\Facades\DB;
use PDF;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Carbon\Carbon;

class MyFatoorahController extends Controller {

    public $mfObj;

    /**
     * create MyFatoorah object
     */
    public function __construct() {
        //Log::info('currency' .  config('myfatoorah.country_iso'));
        $this->mfObj = new PaymentMyfatoorahApiV2(config('myfatoorah.api_key'), config('myfatoorah.country_iso'), config('myfatoorah.test_mode'));
    }


    /**
     * Create MyFatoorah invoice
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request) {

        $order = Order::with('user', 'user.countrycode')->where('id', $request->order_id)->first();

        $expiresAt = $order->payment_link_expires_at ? Carbon::parse($order->payment_link_expires_at) : null;

        log::info("expiry date",[$expiresAt,Carbon::now()]);
        if ($expiresAt && Carbon::now()->greaterThan($expiresAt)) {
            return response()->json([
                'status' => 'expired',
                'message' => 'Payment link has expired.'
            ], 410);
        }
       
        if($order) {
            $data = null;
            try {
                $paymentMethodId = 0; // 0 for MyFatoorah invoice or 1 for Knet in test mode

                $curlData = $this->getPayLoadData($order);

                Log::info('myfatoorah getPayLoadData', [$curlData]);
                $data     = $this->mfObj->getInvoiceURL($curlData, $paymentMethodId);

                Log::info('myfatoorah getInvoiceURL', [$data]);
            } catch (\Exception $e) {
                Log::error('myfatoorah rerror ' . $e->getMessage());
            }
           
            // return $response;
            if (!isset($data['invoiceURL'])) {
                return response()->json(['error' => 'Invoice URL is missing'], 400);
            }
            return redirect()->away($data['invoiceURL']);
        } else {
            return 'invalid order_id';
        }
        
    }

    
    /**
     * 
     * @param int|string $orderId
     * @return array
     */
    private function getPayLoadData1($order = null) {
        $callbackURL = URL::secure('myfatoorah/callback');
        
        return [
            'CustomerName'       => $order->user->userprofile->name,
            'InvoiceValue'       => $order->total_price,
            'DisplayCurrencyIso' => 'SAR',
            'CustomerEmail'      => $order->user->email,
            'CallBackUrl'        => $callbackURL,
            'ErrorUrl'           => $callbackURL,
            'MobileCountryCode'  => $order->user->countrycode->country_code,
            'CustomerMobile'     => $order->user->mobileno,
            'Language'           => 'en',
            'CustomerReference'  => $order->order_id,
            'SourceInfo'         => 'Laravel ' . app()::VERSION . ' - MyFatoorah Package ' . MYFATOORAH_LARAVEL_PACKAGE_VERSION
        ];
    }

     private function getPayLoadData($order = null) {
        $callbackURL = URL::secure('myfatoorah/callback');
        
        return [
            'CustomerName'       => $order->user->userprofile->name,
            'InvoiceValue'       => $order->total_price,
            'DisplayCurrencyIso' => 'SAR',
            'CustomerEmail'      => $order->user->email,
            'CallBackUrl'        => $callbackURL,
            'ErrorUrl'           => $callbackURL,
            'MobileCountryCode'  => $order->user->countrycode->country_code,
            'CustomerMobile'     => $order->user->mobileno,
            'Language'           => 'en',
            'CustomerReference'  => $order->order_id, 
            
            // CRUCIAL FOR TAMARA: Always returned intact at the root across ALL workflows
            'UserDefinedField'   => $order->order_id, 
            
            'SourceInfo'         => 'Laravel ' . app()::VERSION . ' - MyFatoorah Package ' . MYFATOORAH_LARAVEL_PACKAGE_VERSION
        ];
    }


    /**
     * Get MyFatoorah payment information
     * 
     * @return \Illuminate\Http\Response
     */
    public function callback() {
        try {
            $paymentId = request('paymentId');
            $data      = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');
            Log::info('myfatoorah getPaymentStatus ', [$data]);
            
            // Pass the status payload cleanly to your refactored handle method
            return $this->handle($data);
            
        } catch (\Exception $e) {
            Log::error('myfatoorah error in callback: ' . $e->getMessage());
            return redirect(URL::secure('fatoorah/cancelled'));
        }
    }
    

    public function handle3($data) 
    {
        if (!$data) {
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // 1. Resolve Order Reference safely (supporting Object or Array)
        $dataObj = is_array($data) ? (object)$data : $data;
        
        $customerReference = $dataObj->UserDefinedField ?? $dataObj->CustomerReference ?? $dataObj->InvoiceReference ?? null;

        // Deep scan nested transactions if root reference is missing
        if (!$customerReference && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                if (!empty($tx->CustomerReference)) {
                    $customerReference = $tx->CustomerReference;
                    break;
                }
            }
        }

        Log::info('myfatoorah processing order reference: ' . ($customerReference ?? 'N/A'), [(array)$data]);

        if (!$customerReference) {
            Log::error('MyFatoorah payload missing order identification tokens');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // 2. Database Lookup
        $order = Order::with('orderitems')->where('order_id', $customerReference)->first();

        if (!$order) {
            Log::info('myfatoorah table update aborted. Order not found for id: ' . $customerReference);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // 3. STRICT TAMARA DETECTION (Checks both array elements and objects flawlessly)
        $isTamara = false;
        $paymentGateway = $dataObj->PaymentGateway ?? null;

        // Check root gateway string first
        if ($paymentGateway && str_contains(strtolower($paymentGateway), 'tamara')) {
            $isTamara = true;
        }

        // Check nested transaction objects/arrays
        if (!$isTamara && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                
                $gateway = $tx->PaymentGateway ?? '';
                $method = $tx->PaymentMethod ?? '';
                
                $combinedString = strtolower($gateway . '|' . $method);
                
                if (str_contains($combinedString, 'tamara')) {
                    $isTamara = true;
                    break;
                }
            }
        }

        $invoiceAmount = (float) str_replace([',', ' '], '', $dataObj->InvoiceValue ?? 0);
        $invoiceStatus = trim($dataObj->InvoiceStatus ?? '');

        // Save payment details log row
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $dataObj->InvoiceId ?? null,
            'bank_ref_no' => $dataObj->InvoiceReference ?? null,
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['Paid', 'Authorized']) ? "success" : 'failed',
            'status_message' => json_encode($data)
        ]);

        // 4. Update order states
        switch ($invoiceStatus) {
            case 'Paid':
            case 'Authorized':
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                // Explicitly force 'tamara' if flagged by detector or if pre-saved
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Clear matched duplicates table records
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching duplicate records: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Notify System
                try {
                    $package_name = $order->orderitems[0]['item_name'] ?? 'Package';
                    $customer_name = $customer['userprofile']['name'] ?? 'Customer';
                    $invoice_no = $customerReference;
                    $invoice_url = env('APP_URL') . (new OrderController())->downloadOrderPdf($order->order_id, true);
                    $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                    $customer_care_email = "info@shagfapp.com";

                    $message = getTranslation(
                        'messages.purchase_message',
                        $customer['userprofile']['language'] ?? 'en',
                        [
                            'customer_name' => $customer_name,
                            'package_name' => $package_name,
                            'invoice_no' => $invoice_no,
                            'invoice_url_short' => $invoice_url_short,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $sendData = [
                        'sms' => true,
                        'email' => true,
                        'push' => true,
                        'customer' => $customer,
                        'message' => $message,
                        'subject' => "Shagf - Package purchased",
                        'customer_tokens' => Device_token::where('user_id', $order->user_id)->pluck('token')->toArray()
                    ];
                    (new CommonController())->SendNotification($sendData);

                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name).";
                    $sendDataAdmin = [
                        'email' => true,
                        'message' => $messageAdmin,
                        'subject' => "New Order"
                    ];
                    (new CommonController())->SendNotificationAdmin($sendDataAdmin);

                } catch (\Exception $e) {
                    Log::error('Notification dispatch failed for Order Reference: ' . $customerReference . ' Error: ' . $e->getMessage());
                }

                return redirect(URL::secure('fatoorah/success'));

            case 'Failed':
                $order->payment_status_id = 3;
                break;
            case 'Expired':
                $order->payment_status_id = 5;
                break;
            default:
                $order->payment_status_id = 6;
                break;
        }

        $order->save();
        return redirect(URL::secure('fatoorah/cancelled'));
    }

    public function handle4($data) 
    {
        if (!$data) {
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // 1. Resolve Order Reference safely (supporting Object or Array)
        $dataObj = is_array($data) ? (object)$data : $data;
        
        // CRUCIAL RESOLUTION: Force the system to use custom-defined fields containing your original database order_id
        $customerReference = null;

        if (!empty($dataObj->UserDefinedField)) {
            $customerReference = $dataObj->UserDefinedField;
        } elseif (!empty($dataObj->CustomerReference)) {
            $customerReference = $dataObj->CustomerReference;
        }

        // Deep scan nested transactions if root reference elements are empty
        if (!$customerReference && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                if (!empty($tx->CustomerReference)) {
                    $customerReference = $tx->CustomerReference;
                    break;
                }
            }
        }

        // ABSOLUTE FALLBACK: Only use MyFatoorah's InvoiceReference if your local reference metrics are totally absent
        if (!$customerReference && !empty($dataObj->InvoiceReference)) {
            $customerReference = $dataObj->InvoiceReference;
        }

        Log::info('myfatoorah processing order reference: ' . ($customerReference ?? 'N/A'), [(array)$data]);

        if (!$customerReference) {
            Log::error('MyFatoorah payload missing order identification tokens');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // 2. Database Lookup
        $order = Order::with('orderitems')->where('order_id', $customerReference)->first();

        if (!$order) {
            Log::error('myfatoorah table update aborted. Order NOT found for resolved reference ID: ' . $customerReference);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // 3. STRICT TAMARA DETECTION (Checks both array elements and objects flawlessly)
        $isTamara = false;
        $paymentGateway = $dataObj->PaymentGateway ?? null;

        // Check root gateway string first
        if ($paymentGateway && str_contains(strtolower($paymentGateway), 'tamara')) {
            $isTamara = true;
        }

        // Check nested transaction objects/arrays
        if (!$isTamara && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                
                $gateway = $tx->PaymentGateway ?? '';
                $method = $tx->PaymentMethod ?? '';
                
                $combinedString = strtolower($gateway . '|' . $method);
                
                if (str_contains($combinedString, 'tamara')) {
                    $isTamara = true;
                    break;
                }
            }
        }

        $invoiceAmount = (float) str_replace([',', ' '], '', $dataObj->InvoiceValue ?? 0);
        
        // Normalize casing to lowercase to safely bypass any case sensitivity issues ("Paid" vs "paid")
        $invoiceStatus = strtolower(trim($dataObj->InvoiceStatus ?? ''));

        // Save payment details log row
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $dataObj->InvoiceId ?? null,
            'bank_ref_no' => $dataObj->InvoiceReference ?? null, // Will accurately save '2026002355' for administrative records
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['paid', 'authorized']) ? "success" : 'failed',
            'status_message' => json_encode($data)
        ]);

        // 4. Update order states
        switch ($invoiceStatus) {
            case 'paid':
            case 'authorized':
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                // Explicitly force 'tamara' if flagged by detector or if pre-saved
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Clear matched duplicates table records
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching duplicate records: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Notify System
                try {
                    $package_name = $order->orderitems[0]['item_name'] ?? 'Package';
                    $customer_name = $customer['userprofile']['name'] ?? 'Customer';
                    $invoice_no = $customerReference;
                    $invoice_url = env('APP_URL') . (new OrderController())->downloadOrderPdf($order->order_id, true);
                    $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                    $customer_care_email = "info@shagfapp.com";

                    $message = getTranslation(
                        'messages.purchase_message',
                        $customer['userprofile']['language'] ?? 'en',
                        [
                            'customer_name' => $customer_name,
                            'package_name' => $package_name,
                            'invoice_no' => $invoice_no,
                            'invoice_url_short' => $invoice_url_short,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $sendData = [
                        'sms' => true,
                        'email' => true,
                        'push' => true,
                        'customer' => $customer,
                        'message' => $message,
                        'subject' => "Shagf - Package purchased",
                        'customer_tokens' => Device_token::where('user_id', $order->user_id)->pluck('token')->toArray()
                    ];
                    (new CommonController())->SendNotification($sendData);

                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name).";
                    $sendDataAdmin = [
                        'email' => true,
                        'message' => $messageAdmin,
                        'subject' => "New Order"
                    ];
                    (new CommonController())->SendNotificationAdmin($sendDataAdmin);

                } catch (\Exception $e) {
                    Log::error('Notification dispatch failed for Order Reference: ' . $customerReference . ' Error: ' . $e->getMessage());
                }

                return redirect(URL::secure('fatoorah/success'));

            case 'failed':
                $order->payment_status_id = 3;
                break;
            case 'expired':
                $order->payment_status_id = 5;
                break;
            default:
                Log::warning("MyFatoorah unexpected fallback status encountered: [{$invoiceStatus}] for reference ID: {$customerReference}");
                $order->payment_status_id = 6;
                break;
        }

        $order->save();
        return redirect(URL::secure('fatoorah/cancelled'));
    }

    public function handle5($data) 
    {
        if (!$data) {
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // 1. Resolve Order Reference safely (supporting Object or Array)
        $dataObj = is_array($data) ? (object)$data : $data;
        
        $customerReference = null;

        if (!empty($dataObj->UserDefinedField)) {
            $customerReference = $dataObj->UserDefinedField;
        } elseif (!empty($dataObj->CustomerReference)) {
            $customerReference = $dataObj->CustomerReference;
        }

        // Deep scan nested transactions if root reference elements are empty
        if (!$customerReference && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                if (!empty($tx->CustomerReference)) {
                    $customerReference = $tx->CustomerReference;
                    break;
                }
            }
        }

        Log::info('myfatoorah processing initial order reference: ' . ($customerReference ?? 'N/A'));

        // 2. Database Lookup & Smart Fallback Evaluation
        $order = null;

        if ($customerReference) {
            $order = Order::with('orderitems')->where('order_id', $customerReference)->first();
        }

        // ADVANCED TAMARA/FALLBACK DEFENSER: If order isn't found by direct reference,
        // look it up via our historic tracking IDs or bank references.
        if (!$order) {
            Log::warning('Order not found via direct reference. Attempting historic ledger fallback parsing...');
            
            $trackingId = $dataObj->InvoiceId ?? null;
            $bankRefNo = $dataObj->InvoiceReference ?? null;

            $previousPaymentLog = PaymentsDetail::where(function($query) use ($trackingId, $bankRefNo) {
                if ($trackingId) $query->orWhere('tracking_id', $trackingId);
                if ($bankRefNo) $query->orWhere('bank_ref_no', $bankRefNo);
            })->first();

            if ($previousPaymentLog && $previousPaymentLog->order_id) {
                $order = Order::with('orderitems')->find($previousPaymentLog->order_id);
                if ($order) {
                    // Re-assign the correct reference identifier for tracking/logs
                    $customerReference = $order->order_id;
                    Log::info('Order successfully recovered via ledger records: ' . $customerReference);
                }
            }
        }

        // Ultimate abort if no fallback paths yielded an order target
        if (!$order) {
            Log::error('myfatoorah table update aborted. Order NOT found for resolved reference ID: ' . ($customerReference ?? 'Unknown'), [(array)$data]);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // 3. STRICT TAMARA DETECTION
        $isTamara = false;
        $paymentGateway = $dataObj->PaymentGateway ?? null;

        if ($paymentGateway && str_contains(strtolower($paymentGateway), 'tamara')) {
            $isTamara = true;
        }

        if (!$isTamara && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                
                $gateway = $tx->PaymentGateway ?? '';
                $method = $tx->PaymentMethod ?? '';
                
                $combinedString = strtolower($gateway . '|' . $method);
                
                if (str_contains($combinedString, 'tamara')) {
                    $isTamara = true;
                    break;
                }
            }
        }

        $invoiceAmount = (float) str_replace([',', ' '], '', $dataObj->InvoiceValue ?? 0);
        $invoiceStatus = strtolower(trim($dataObj->InvoiceStatus ?? ''));

        // Save/Update payment details log row securely
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $dataObj->InvoiceId ?? null,
            'bank_ref_no' => $dataObj->InvoiceReference ?? null,
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['paid', 'authorized']) ? "success" : 'failed',
            'status_message' => json_encode($data)
        ]);

        // 4. Update order states
        switch ($invoiceStatus) {
            case 'paid':
            case 'authorized':
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Clear matched duplicates table records
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching duplicate records: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Notify System
                try {
                    $package_name = $order->orderitems[0]['item_name'] ?? 'Package';
                    $customer_name = $customer['userprofile']['name'] ?? 'Customer';
                    $invoice_no = $customerReference;
                    $invoice_url = env('APP_URL') . (new OrderController())->downloadOrderPdf($order->order_id, true);
                    $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                    $customer_care_email = "info@shagfapp.com";

                    $message = getTranslation(
                        'messages.purchase_message',
                        $customer['userprofile']['language'] ?? 'en',
                        [
                            'customer_name' => $customer_name,
                            'package_name' => $package_name,
                            'invoice_no' => $invoice_no,
                            'invoice_url_short' => $invoice_url_short,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $sendData = [
                        'sms' => true,
                        'email' => true,
                        'push' => true,
                        'customer' => $customer,
                        'message' => $message,
                        'subject' => "Shagf - Package purchased",
                        'customer_tokens' => Device_token::where('user_id', $order->user_id)->pluck('token')->toArray()
                    ];
                    (new CommonController())->SendNotification($sendData);

                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name).";
                    $sendDataAdmin = [
                        'email' => true,
                        'message' => $messageAdmin,
                        'subject' => "New Order"
                    ];
                    (new CommonController())->SendNotificationAdmin($sendDataAdmin);

                } catch (\Exception $e) {
                    Log::error('Notification dispatch failed for Order Reference: ' . $customerReference . ' Error: ' . $e->getMessage());
                }

                return redirect(URL::secure('fatoorah/success'));

            case 'failed':
                $order->payment_status_id = 3;
                break;
            case 'expired':
                $order->payment_status_id = 5;
                break;
            default:
                Log::warning("MyFatoorah unexpected fallback status encountered: [{$invoiceStatus}] for reference ID: {$customerReference}");
                $order->payment_status_id = 6;
                break;
        }

        $order->save();
        return redirect(URL::secure('fatoorah/cancelled'));
    }

    public function handle($data) 
    {
        if (!$data) {
            // App-side redirection passes data over URL query strings instead of a request body
            $data = request()->all();
        }

        // 1. Resolve Data Object Layer
        $rawObj = is_array($data) ? (object)$data : $data;
        
        // APP-SIDE EXTRACTOR: Pull query identifiers directly from the URL if the body is empty
        $paymentId = request()->query('paymentId') ?? request()->query('Id') ?? $rawObj->paymentId ?? $rawObj->InvoiceId ?? null;
        $fallbackReference = request()->query('CustomerReference') ?? request()->query('customer_reference') ?? null;

        // Extract elements out of MyFatoorah's nested 'Data' layer if it's a webhook call
        if (isset($rawObj->Data)) {
            $dataObj = is_array($rawObj->Data) ? (object)$rawObj->Data : $rawObj->Data;
        } else {
            $dataObj = $rawObj;
        }
        
        $customerReference = null;

        if (!empty($dataObj->UserDefinedField)) {
            $customerReference = $dataObj->UserDefinedField;
        } elseif (!empty($dataObj->CustomerReference)) {
            $customerReference = $dataObj->CustomerReference;
        } elseif ($fallbackReference) {
            $customerReference = $fallbackReference;
        }

        // Deep scan nested transactions if root reference elements are empty
        if (!$customerReference && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                if (!empty($tx->CustomerReference)) {
                    $customerReference = $tx->CustomerReference;
                    break;
                }
            }
        }

        Log::info('myfatoorah processing initial order reference: ' . ($customerReference ?? 'N/A') . ' | Payment ID: ' . ($paymentId ?? 'N/A'));

        // 2. Database Lookup & Smart Fallback Evaluation
        $order = null;

        if ($customerReference) {
            $order = Order::with('orderitems')->where('order_id', $customerReference)->first();
        }

        // Direct Lookup via alternate Invoice Reference mappings 
        $bankRefNo = $dataObj->InvoiceReference ?? request()->query('InvoiceReference') ?? null;
        $trackingId = $dataObj->InvoiceId ?? $paymentId;

        if (!$order && $bankRefNo) {
            $order = Order::with('orderitems')->where('order_id', $bankRefNo)->first(); 
            if ($order) {
                $customerReference = $order->order_id;
            }
        }

        // STANDALONE APP-SIDE FALLBACK: Query the PaymentsDetail log table using the incoming tracking token
        if (!$order && $trackingId) {
            Log::warning('Direct order lookup empty. Processing standalone tracking log evaluation...');
            
            $previousPaymentLog = PaymentsDetail::where(function($query) use ($trackingId, $bankRefNo) {
                if ($trackingId) $query->orWhere('tracking_id', $trackingId);
                if ($bankRefNo) $query->orWhere('bank_ref_no', $bankRefNo);
            })->first();

            if ($previousPaymentLog && $previousPaymentLog->order_id) {
                $order = Order::with('orderitems')->find($previousPaymentLog->order_id);
                if ($order) {
                    $customerReference = $order->order_id;
                    Log::info('Order successfully recovered via tracking logs: ' . $customerReference);
                }
            }
        }

        // Ultimate abort if no fallback paths yielded an order target
        if (!$order) {
            Log::error('myfatoorah table update aborted. Order NOT found for resolved reference ID: ' . ($customerReference ?? 'Unknown'), [(array)$data]);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return $this->handleFinalAppRedirection($order, 'success');
        }

        // 3. STRICT TAMARA DETECTION
        $isTamara = false;
        $paymentGateway = $dataObj->PaymentGateway ?? request()->query('payment_gateway') ?? null;

        if ($paymentGateway && str_contains(strtolower($paymentGateway), 'tamara')) {
            $isTamara = true;
        }

        if (!$isTamara && isset($dataObj->InvoiceTransactions)) {
            foreach ($dataObj->InvoiceTransactions as $transaction) {
                $tx = is_array($transaction) ? (object)$transaction : $transaction;
                
                $gateway = $tx->PaymentGateway ?? '';
                $method = $tx->PaymentMethod ?? '';
                
                $combinedString = strtolower($gateway . '|' . $method);
                
                if (str_contains($combinedString, 'tamara')) {
                    $isTamara = true;
                    break;
                }
            }
        }

        $invoiceAmount = (float) str_replace([',', ' '], '', $dataObj->InvoiceValue ?? request()->query('amount') ?? 0);
        
        // Explicitly parse success status indicators from MyFatoorah query variables
        $rawStatus = $dataObj->InvoiceStatus ?? request()->query('status') ?? request()->query('InvoiceStatus') ?? '';
        $invoiceStatus = strtolower(trim($rawStatus));

        // If redirecting from the app, MyFatoorah often sends 'success' or 1 directly in query strings
        if (empty($invoiceStatus) && (request()->query('status') == 'success' || request()->has('paymentId'))) {
            $invoiceStatus = 'paid';
        }

        // Save/Update payment details log row securely
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $trackingId,
            'bank_ref_no' => $bankRefNo,
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['paid', 'authorized', 'success']) ? "success" : 'failed',
            'status_message' => json_encode(array_merge((array)$data, request()->all()))
        ]);

        // 4. Update order states
        switch ($invoiceStatus) {
            case 'paid':
            case 'authorized':
            case 'success':
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Clear matched duplicates table records
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching duplicate records: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Notify System
                try {
                    $package_name = $order->orderitems[0]['item_name'] ?? 'Package';
                    $customer_name = $customer['userprofile']['name'] ?? 'Customer';
                    $invoice_no = $customerReference;
                    $invoice_url = env('APP_URL') . (new OrderController())->downloadOrderPdf($order->order_id, true);
                    $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                    $customer_care_email = "info@shagfapp.com";

                    $message = getTranslation(
                        'messages.purchase_message',
                        $customer['userprofile']['language'] ?? 'en',
                        [
                            'customer_name' => $customer_name,
                            'package_name' => $package_name,
                            'invoice_no' => $invoice_no,
                            'invoice_url_short' => $invoice_url_short,
                            'customer_care_email' => $customer_care_email,
                        ]
                    );

                    $sendData = [
                        'sms' => true,
                        'email' => true,
                        'push' => true,
                        'customer' => $customer,
                        'message' => $message,
                        'subject' => "Shagf - Package purchased",
                        'customer_tokens' => Device_token::where('user_id', $order->user_id)->pluck('token')->toArray()
                    ];
                    (new CommonController())->SendNotification($sendData);

                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name).";
                    $sendDataAdmin = [
                        'email' => true,
                        'message' => $messageAdmin,
                        'subject' => "New Order"
                    ];
                    (new CommonController())->SendNotificationAdmin($sendDataAdmin);

                } catch (\Exception $e) {
                    Log::error('Notification dispatch failed for Order Reference: ' . $customerReference . ' Error: ' . $e->getMessage());
                }

                return $this->handleFinalAppRedirection($order, 'success');

            case 'failed':
                $order->payment_status_id = 3;
                break;
            case 'expired':
                $order->payment_status_id = 5;
                break;
            default:
                Log::warning("MyFatoorah unexpected fallback status encountered: [{$invoiceStatus}] for reference ID: {$customerReference}");
                $order->payment_status_id = 6;
                break;
        }

        $order->save();
        return $this->handleFinalAppRedirection($order, 'cancelled');
    }


    private function handleFinalAppRedirection($order, $status)
    {
        return redirect(URL::secure('fatoorah/' . $status));
    }


    
    public function refund1($order) {
        $url = "https://api-sa.myfatoorah.com/v2/MakeRefund";
        $body = [
            "Key" => $order['paymentDetails']['tracking_id'] ?? null,
            "KeyType" => "invoiceid",
            "RefundChargeOnCustomer" => false,
            "ServiceChargeOnCustomer" => false,
            "Amount" => $order['paymentDetails']['amount'],
            "Comment" => "full refund to customer",
            "AmountDeductedFromSupplier" => 0,
            "CurrencyIso" => "SAR"
        ];

        $ch = curl_init();
        $authorization = "Authorization: Bearer " . config('myfatoorah.api_key');
      curl_setopt($ch, CURLOPT_URL, $url);
      curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Accept: application/json',
        'Content-Type: application/json',
        $authorization
      ));
      curl_setopt($ch, CURLOPT_HEADER, 0);
      $payLoad = json_encode($body);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
      curl_setopt($ch, CURLOPT_POSTFIELDS, $payLoad);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

      // Timeout in seconds
      curl_setopt($ch, CURLOPT_TIMEOUT, 30);
      curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
      $response =  curl_exec($ch);
      Log::info("refund response", [$response]);
      return $response;
    }

    public function refund($order) {
       
    $url = "https://api-sa.myfatoorah.com/v2/MakeRefund";
    $body = [
        "Key" => $order['paymentDetails']['tracking_id'] ?? null,
        "KeyType" => "invoiceid",
        "RefundChargeOnCustomer" => false,
        "ServiceChargeOnCustomer" => false,
        "Amount" => $order['paymentDetails']['amount'] ?? 0,
        "Comment" => "full refund to customer",
        "AmountDeductedFromSupplier" => 0,
        "CurrencyIso" => "SAR"
    ];

    if (empty($body['Key'])) {
        Log::error("Missing tracking ID for refund.");
        return null;
    }

    $ch = curl_init();
    $authorization = "Authorization: Bearer " . config('myfatoorah.api_key');
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json',
        $authorization
    ]);
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        Log::error('Refund API cURL Error: ' . curl_error($ch));
        curl_close($ch);
        return null;
    }

    curl_close($ch);

    $decoded = json_decode($response, true);

    Log::info("Refund response", [$decoded]);

    if (isset($decoded['IsSuccess']) && $decoded['IsSuccess'] === true) {
        return $decoded;
    }

    Log::error("Refund failed response", [$decoded]);
    return null;
}


}
