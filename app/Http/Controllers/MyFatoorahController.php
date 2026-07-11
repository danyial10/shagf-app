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

                // Persist the MyFatoorah InvoiceId so paid-but-stuck orders can be
                // reconciled later (Tamara's async/app-redirect flow often means the
                // browser callback never fires). getPaymentStatus() only accepts
                // InvoiceId/PaymentId as key types, never CustomerReference.
                if (isset($data['invoiceId'])) {
                    $order->mf_invoice_id = $data['invoiceId'];
                    $order->save();
                }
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
            Log::info('-------------------CallBack-(1)--------------------------');
            Log::info('MYFATOORAH CALLBACK HIT', [
                'paymentId' => request('paymentId'),
                'all_request' => request()->all()
            ]);
            Log::info('---------------------CallBack-(1)------------------------');
            
            $paymentId = request('paymentId');
            $data      = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');
            

            Log::info('---------------------CallBack-(2)------------------------');
            $invoiceStatus = trim($data->InvoiceStatus);
            Log::info('MF KEY FIELDS', [
                'CustomerReference' => $data->CustomerReference ?? null,
                'InvoiceReference' => $data->InvoiceReference ?? null,
                'InvoiceId' => $data->InvoiceId ?? null,
                'InvoiceStatus' => $data->InvoiceStatus ?? null,
            ]);
            Log::info('---------------------CallBack-(2)------------------------');
 
            Log::info('---------------------CallBack-(3)------------------------');
            Log::info('FULL MYFATOORAH RESPONSE', [
                'payload_ENCODED' => json_encode($data),
                'payload' => $data,
            ]);
            Log::info('---------------------CallBack-(3)------------------------');
            
            // Pass the status payload cleanly to your refactored handle method
            return $this->handle($data);
            
        } catch (\Exception $e) {
            Log::error('myfatoorah error in callback: ' . $e->getMessage());
            return redirect(URL::secure('fatoorah/cancelled'));
        }
    }
    
    /**
     * Reconcile paid-but-stuck orders.
     *
     * MyFatoorah activation relies on the browser-redirect callback, but Tamara is
     * async (authorize -> later capture) and redirects into its own app, so the
     * customer often never returns and the callback never fires -> the order stays
     * Pending even though the gateway shows it Paid. A server cron hits this endpoint
     * every couple of minutes: it re-checks every recent pending order that has a
     * stored InvoiceId and runs the normal activation path for any the gateway now
     * reports as Paid. Idempotent (handle() no-ops on already-paid orders).
     *
     * GET /myfatoorah/reconcile?key=...[&dry=1][&days=N]
     */
    public function reconcilePendingPayments(Request $request) {
        $expectedKey = env('MF_RECONCILE_KEY', 'SHAGF_RECONCILE_9x27');
        if (!hash_equals($expectedKey, (string) $request->query('key'))) {
            return response()->json(['error' => 'unauthorized'], 403);
        }

        $dryRun    = filter_var($request->query('dry', false), FILTER_VALIDATE_BOOLEAN);
        $sinceDays = max(1, (int) $request->query('days', 3));

        $pending = Order::whereNull('deleted_at')
            ->where('payment_status_id', 1) // Pending
            ->where('order_status_id', 0)   // not yet placed
            ->whereNotNull('mf_invoice_id')
            ->where('created_at', '>=', Carbon::now()->subDays($sinceDays))
            ->orderBy('id', 'desc')
            ->get();

        $checked   = [];
        $activated = [];

        foreach ($pending as $order) {
            try {
                $data   = $this->mfObj->getPaymentStatus((string) $order->mf_invoice_id, 'InvoiceId');
                $status = trim($data->InvoiceStatus ?? '');
                $checked[] = [
                    'order'      => $order->id,
                    'reference'  => $order->order_id,
                    'invoice_id' => $order->mf_invoice_id,
                    'status'     => $status,
                ];

                if (strtolower($status) === 'paid') {
                    if (!$dryRun) {
                        // Run the exact same activation path as the live callback.
                        $this->handle($data);
                    }
                    $activated[] = $order->order_id;
                }
            } catch (\Exception $e) {
                Log::error('myfatoorah reconcile error for order ' . $order->id
                    . ' invoice ' . $order->mf_invoice_id . ': ' . $e->getMessage());
            }
        }

        Log::info('myfatoorah reconcile run', [
            'dry'       => $dryRun,
            'scanned'   => $pending->count(),
            'activated' => $activated,
        ]);

        return response()->json([
            'dry_run'   => $dryRun,
            'scanned'   => $pending->count(),
            'activated' => $activated,
            'checked'   => $checked,
        ]);
    }

    public function handle1($data)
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
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        Log::info('myfatoorah response for order_id ' . ($data->CustomerReference ?? 'N/A'), [$data]);

        $customerReference = $data->CustomerReference ?? null;
        if (!$customerReference) {
            Log::error('MyFatoorah response missing CustomerReference');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $order = Order::with('orderitems')->where('order_id', $customerReference)->first();
        if (!$order) {
            Log::info('myfatoorah no order ' . $customerReference);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // LOOK FOR TAMARA: Check root property OR deeply inspect nested transactions
        $paymentGateway = $data->PaymentGateway ?? null;
        if (!$paymentGateway && isset($data->InvoiceTransactions) && is_array($data->InvoiceTransactions) && count($data->InvoiceTransactions) > 0) {
            $paymentGateway = $data->InvoiceTransactions[0]->PaymentGateway ?? $data->InvoiceTransactions[0]->PaymentMethod ?? null;
        }

        // Save payment details
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $data->InvoiceId ?? null,
            'bank_ref_no' => $data->InvoiceReference ?? null,
            'amount' => $data->InvoiceValue ?? null,
            'order_status' => ($data->InvoiceStatus == "Paid") ? "success" : ($data->InvoiceStatus ?? 'failed'),
            'status_message' => json_encode($data)
        ]);

        $invoiceStatus = trim($data->InvoiceStatus);

        Log::info('----------------OUTSIDE Starting of SWITCH--------------------');
        Log::info('MF STATUS CHECK', [
            'invoice_id' => $data->InvoiceId ?? null,
            'invoice_status' => $data->InvoiceStatus ?? null,
            'payment_gateway' => $data->PaymentGateway ?? null
        ]);
        Log::info('----------------OUTSIDE Starting of SWITCH--------------------');
        
        switch ($invoiceStatus) {
            case 'Paid':
                // Crucial: Update and save the statuses immediately!
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                $order->save();

                Log::info('----------------INSIDE SWITCH CASE-PAID--------------------');
                Log::info('ORDER UPDATED', [
                    'id' => $order->id,
                    'order_id' => $order->order_id,
                    'payment_status_id' => $order->payment_status_id
                ]);
                Log::info('----------------INSIDE SWITCH CASE-PAID--------------------');

                // Update matching duplicate order statuses cleanly
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching order statuses: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Isolated Try-Catch: Notification issues won't break the database transaction anymore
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

                    // Notify admin
                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name, " . ($customer['email'] ?? 'N/A') . ", " . ($customer['mobileno'] ?? 'N/A') . ").";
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
                Log::info('----------------INSIDE SWITCH CASE-Failed--------------------');
                Log::info('ORDER UPDATED', [
                    'id' => $order->id,
                    'order_id' => $order->order_id,
                    'payment_status_id' => $order->payment_status_id
                ]);
                Log::info('----------------INSIDE SWITCH CASE-Failed--------------------');
                $order->payment_status_id = 3;
                break;
            case 'Expired':
                Log::info('----------------INSIDE SWITCH CASE-Expired--------------------');
                Log::info('ORDER UPDATED', [
                    'id' => $order->id,
                    'order_id' => $order->order_id,
                    'payment_status_id' => $order->payment_status_id
                ]);
                Log::info('----------------INSIDE SWITCH CASE-Expired--------------------');
                $order->payment_status_id = 5;
                break;
            default:
                Log::info('----------------INSIDE SWITCH CASE-Default--------------------');
                Log::info('ORDER UPDATED', [
                    'id' => $order->id,
                    'order_id' => $order->order_id,
                    'payment_status_id' => $order->payment_status_id
                ]);
                Log::info('----------------INSIDE SWITCH CASE-Default--------------------');
                $order->payment_status_id = 6;
                break;
        }

        $order->save();
        Log::info('---------------- END Of Handle Method --------------------');
        Log::info('ORDER UPDATED', [
            'id' => $order->id,
            'order_id' => $order->order_id,
            'payment_status_id' => $order->payment_status_id
        ]);
        Log::info('---------------- END Of Handle Method --------------------');
        return redirect(URL::secure('fatoorah/cancelled'));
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
