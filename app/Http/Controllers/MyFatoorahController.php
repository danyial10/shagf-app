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

        switch ($invoiceStatus) {
            case 'Paid':
                // Crucial: Update and save the statuses immediately!
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                $order->save();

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

        // LOOK FOR TAMARA: Check root property AND deeply loop inside nested transactions payload
        $paymentGateway = $data->PaymentGateway ?? null;
        $isTamara = false;

        if (isset($data->InvoiceTransactions) && is_array($data->InvoiceTransactions)) {
            foreach ($data->InvoiceTransactions as $transaction) {
                $method = strtolower($transaction->PaymentGateway ?? $transaction->PaymentMethod ?? '');
                if (str_contains($method, 'tamara')) {
                    $isTamara = true;
                    $paymentGateway = 'tamara';
                    break;
                }
            }
        }

        if (!$isTamara && $paymentGateway) {
            if (str_contains(strtolower($paymentGateway), 'tamara')) {
                $isTamara = true;
                $paymentGateway = 'tamara';
            }
        }

        // Clean up amount formatting string symbols if present
        $invoiceAmount = (float) str_replace([',', ' '], '', $data->InvoiceValue ?? 0);
        $invoiceStatus = trim($data->InvoiceStatus ?? '');

        // Save payment details
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $data->InvoiceId ?? null,
            'bank_ref_no' => $data->InvoiceReference ?? null,
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['Paid', 'Authorized']) ? "success" : 'failed',
            'status_message' => json_encode($data)
        ]);

        // Fall through switch block accommodating BNPL Authorization captures
        switch ($invoiceStatus) {
            case 'Paid':
            case 'Authorized':
                // Crucial: Update and save the statuses immediately!
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                // Keep 'tamara' if previously saved during placement or identified in webhook
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Update matching duplicate order statuses cleanly
                try {
                    Order::where('order_id', $customerReference)
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching order statuses: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Isolated Try-Catch: Notification issues won't break database metrics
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
    public function handle($data) 
    {
        if (!$data) {
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // Fallback chain: look for CustomerReference first, then InvoiceReference
        $customerReference = $data->CustomerReference ?? $data->InvoiceReference ?? null;

        Log::info('myfatoorah response for reference ' . ($customerReference ?? 'N/A'), [$data]);

        if (!$customerReference) {
            Log::error('MyFatoorah response missing both CustomerReference and InvoiceReference');
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // Robust Query: Look up by order_id OR match against potential bank reference tracking fields
        $order = Order::with('orderitems')
            ->where('order_id', $customerReference)
            ->orWhere('order_id', $data->InvoiceReference ?? null)
            ->first();

        if (!$order) {
            Log::info('myfatoorah no order found for reference: ' . $customerReference);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $customerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // LOOK FOR TAMARA: Check root property AND deeply loop inside nested transactions payload
        $paymentGateway = $data->PaymentGateway ?? null;
        $isTamara = false;

        if (isset($data->InvoiceTransactions) && is_array($data->InvoiceTransactions)) {
            foreach ($data->InvoiceTransactions as $transaction) {
                $method = strtolower($transaction->PaymentGateway ?? $transaction->PaymentMethod ?? '');
                if (str_contains($method, 'tamara')) {
                    $isTamara = true;
                    $paymentGateway = 'tamara';
                    break;
                }
            }
        }

        if (!$isTamara && $paymentGateway) {
            if (str_contains(strtolower($paymentGateway), 'tamara')) {
                $isTamara = true;
                $paymentGateway = 'tamara';
            }
        }

        // Clean up amount formatting string symbols if present
        $invoiceAmount = (float) str_replace([',', ' '], '', $data->InvoiceValue ?? 0);
        $invoiceStatus = trim($data->InvoiceStatus ?? '');

        // Save payment details
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $data->InvoiceId ?? null,
            'bank_ref_no' => $data->InvoiceReference ?? null,
            'amount' => $invoiceAmount,
            'order_status' => in_array($invoiceStatus, ['Paid', 'Authorized']) ? "success" : 'failed',
            'status_message' => json_encode($data)
        ]);

        // Fall through switch block accommodating BNPL Authorization captures
        switch ($invoiceStatus) {
            case 'Paid':
            case 'Authorized':
                // Crucial: Update and save the statuses immediately!
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                
                // Keep 'tamara' if previously saved during placement or identified in webhook
                if ($isTamara || strtolower($order->payment_option) === 'tamara') {
                    $order->payment_option = 'tamara';
                } else {
                    $order->payment_option = $paymentGateway ?? $order->payment_option ?? 'online-payment'; 
                }
                $order->save();

                // Update matching duplicate order statuses cleanly using the derived reference keys
                try {
                    Order::where(function($query) use ($customerReference, $data) {
                            $query->where('order_id', $customerReference)
                                  ->orWhere('order_id', $data->InvoiceReference ?? null);
                        })
                        ->where('order_status_id', 0)
                        ->update([
                            'payment_status_id' => 2,
                            'order_status_id' => 1,
                            'payment_option' => $order->payment_option
                        ]);
                } catch (\Exception $e) {
                    Log::error('Error updating matching order statuses: ' . $customerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Isolated Try-Catch: Notification issues won't break database metrics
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
