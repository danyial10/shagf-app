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
        //try {
            $paymentId = request('paymentId');
            $data      = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');
            Log::info('myfatoorah getPaymentStatus ', [$data]);
            return $this->($data);
        //} catch (\Exception $e) {
            Log::error('myfatoorah rerror ' . $e->getMessage());
            //$response = ['IsSuccess' => 'false', 'Message' => $e->getMessage()];
        //}
    }
    
    public function handle1($data) {
        
            if($data){
                
                Log::info('myfatoorah reponse for order_id ' . $data->CustomerReference, [$data]);
                $order = Order::with('orderitems')->where('order_id', $data->CustomerReference)->first();
                
                $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();
                
                if($order && $order->payment_status_id != 2){
                    PaymentsDetail::create([
                        'order_id' => $order->id,
                        'tracking_id' => $data->InvoiceId,
                        'bank_ref_no' => $data->InvoiceReference,
                        'amount' => $data->InvoiceValue,
                        'order_status' => $data->InvoiceStatus == "Paid" ? "success" : $data->InvoiceStatus,
                        'status_message' => json_encode($data)
                    ]);
                    
                    if ($data->InvoiceStatus == 'Paid') {
                        Log::info('myfatoorah paid ');
                        $pdf = (new OrderController())->downloadOrderPdf($order->order_id, true);
                        $invoice_url = env('APP_URL') . $pdf;
                        

                        if (isset($data->PaymentGateway) && strtolower($data->PaymentGateway) === 'Tamara') {
                            $order->payment_status_id = 2;   
                            $order->order_status_id = 1;  
                           

                        } else {
                            
                            $order->payment_status_id = 2;   // Completed
                            $order->order_status_id = 1;     // Order active
        
                        }   

                        $order->save();
                        
                        try {
                            $orderOthers = Order::where('order_id', $data->CustomerReference)->where('order_status_id', 0)->get();
                            foreach($orderOthers as $orderOther) {
                                $orderOther->payment_status_id="2";
                                $orderOther->order_status_id=1;
                                $orderOther->save();
                            }
                        } catch (\Exception $e) {
                            // Handle the exception
                            Log::error('Error updating order status : ' . $data->CustomerReference . ' -- ' . $e->getMessage());
                        }
                        
                        CartGroup::where('user_id', $order->user_id)->delete();
                        
                        // send notification start.
                        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
                        $package_name = $order['orderitems'][0]['item_name'];
                        $customer_name = $customer['userprofile']['name'];
                        
                        $invoice_no = $data->CustomerReference;
                        $invoice_url_short = TinyUrlHelper::shorten($invoice_url);;
                        $customer_care_email = "customercare@shagfapp.com";
                        
                        // if($customer['userprofile']['language'] == 'ar') {
                        //     $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short . "). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";

                        // } else {
                        //     $message = "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no ($invoice_url_short). For any assistance please contact us at $customer_care_email";
                        // }
                        

                        if ($customer['userprofile']['language'] == 'ar') {
                            // Arabic message
                            $message = getTranslation(
                                'messages.purchase_message', // Translation key
                                'ar',                          // Arabic language
                                [
                                    'customer_name'     => $customer_name,
                                    'package_name'      => $package_name,
                                    'invoice_no'        => $invoice_no,
                                    'invoice_url_short' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );
                        } else {
                            // English message
                            $message = getTranslation(
                                'messages.purchase_message', // Translation key
                                'en',                          // English language
                                [
                                    'customer_name'     => $customer_name,
                                    'package_name'      => $package_name,
                                    'invoice_no'        => $invoice_no,
                                    'invoice_url_short' => $invoice_url_short,
                                    'customer_care_email' => $customer_care_email,
                                ]
                            );
                        }

                    
                        $sendData['sms'] = true;
                        $sendData['email'] = true;
                        $sendData['push'] = true;
                        $sendData['customer'] = $customer;
                        $sendData['message'] = $message;
                        $sendData['subject'] = "Shagf - Package purchased";
                        (new CommonController())->SendNotification($sendData);
                        
                        try {
                            $user_id = $order->user_id;
                            $customer_email = $customer['email'];
                            $customer_mobile = $customer['mobileno'];
                            $messageAdmin = "New package ($package_name) purchased by user ($user_id, $customer_name, $customer_email, $customer_mobile) is purchased.";
                            $sendDataAdmin['email'] = true;
                            $sendDataAdmin['message'] = $messageAdmin;
                            $sendDataAdmin['subject'] = "New Order";
                            (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                        } catch (\Exception $e) {
                            // Handle the exception
                            // You can log the error or perform any other action needed
                            // For example, logging the error:
                            Log::error('Error sending notification to admin: ' . $e->getMessage());
                        }
                        // send notification end
                        
                        
                        // return redirect()->route('FatoorahSuccess');
                        return redirect(URL::secure('fatoorah/success'));
                    } else if ($data->InvoiceStatus == 'Failed') {
                        $order->payment_status_id="3";
                        $order->save();
                        return redirect(URL::secure('fatoorah/cancelled'));
                    } else if ($data->InvoiceStatus == 'Expired') {
                        $order->payment_status_id="5";
                        $order->save();
                        return redirect(URL::secure('fatoorah/cancelled'));
                    } else {
                        $order->payment_status_id="6";
                        $order->save();
                        return redirect(URL::secure('fatoorah/cancelled'));
                    }
                } else {
                    Log::info('myfatoorah no order ' . $data->CustomerReference);
                    return redirect(URL::secure('fatoorah/cancelled'));
                }

            }
            Log::info('myfatoorah no response ');
            return redirect(URL::secure('fatoorah/cancelled'));
    }
    
    public function handle2($data) 
    {
        if (!$data) {
            Log::info('myfatoorah no response');
            return redirect(URL::secure('fatoorah/cancelled'));
        }
        $invoiceStatus = strtolower(trim($data->InvoiceStatus ?? ''));
        $transactionStatus = strtolower(trim($data->focusTransaction->TransactionStatus ?? ''));

        $isPaid = ($invoiceStatus === 'paid' || $transactionStatus === 'succss' || $transactionStatus === 'success');

        Log::info('myfatoorah response for order_id ' . $data->CustomerReference, [$data]);

        $order = Order::with('orderitems')->where('order_id', $data->CustomerReference)->first();
        if (!$order) {
            Log::info('myfatoorah no order ' . $data->CustomerReference);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $customer = User::with('userprofile', 'countrycode')->where('id', $order->user_id)->first();

        // Avoid duplicate payment processing
        if ($order->payment_status_id == 2) {
            Log::info('Order already paid: ' . $data->CustomerReference);
            return redirect(URL::secure('fatoorah/success'));
        }

        // Save payment details
        PaymentsDetail::create([
            'order_id' => $order->id,
            'tracking_id' => $data->InvoiceId,
            'bank_ref_no' => $data->InvoiceReference,
            'amount' => $data->InvoiceValue,
            'order_status' => $data->InvoiceStatus == "Paid" ? "success" : $data->InvoiceStatus,
            'status_message' => json_encode($data)
        ]);

        // Update order status based on invoice status
        switch ($isPaid ? 'Paid' : $data->InvoiceStatus) {
            case 'Paid':
                $order->payment_status_id = 2; // Completed
                $order->order_status_id = 1;   // Active
                $order->payment_option = $data->PaymentGateway ?? $order->payment_option; // Store actual gateway (Tamara, MyFatoorah, etc.)
                $order->save();
                DB::table('orders')
                    ->where('id', $order->id)
                    ->update([
                        'payment_status_id' => 2,
                        'order_status_id' => 1,
                        'payment_option' => $data->PaymentGateway ?? $order->payment_option,
                        'updated_at' => now()
                    ]);
                log::info('ORDER UPDATED SUCCESSFULLY TAMARA', [
                    'order_id' => $order->id,
                    'payment_status_id' => $order->payment_status_id
                ]);

                // Update any other pending orders with same order_id
                try {
                    $orderOthers = Order::where('order_id', $data->CustomerReference)->where('order_status_id', 0)->get();
                    foreach ($orderOthers as $orderOther) {
                        $orderOther->payment_status_id = 2;
                        $orderOther->order_status_id = 1;
                        $orderOther->save();
                    }
                } catch (\Exception $e) {
                    Log::error('Error updating order status: ' . $data->CustomerReference . ' -- ' . $e->getMessage());
                }

                // Clear cart
                CartGroup::where('user_id', $order->user_id)->delete();

                // Send notifications
                $package_name = $order->orderitems[0]['item_name'] ?? 'Package';
                $customer_name = $customer['userprofile']['name'];
                $invoice_no = $data->CustomerReference;
                $invoice_url = env('APP_URL') . (new OrderController())->downloadOrderPdf($order->order_id, true);
                $invoice_url_short = TinyUrlHelper::shorten($invoice_url);
                $customer_care_email = "customercare@shagfapp.com";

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
                try {
                    $messageAdmin = "New package ($package_name) purchased by user ({$order->user_id}, $customer_name, {$customer['email']}, {$customer['mobileno']}).";
                    $sendDataAdmin = [
                        'email' => true,
                        'message' => $messageAdmin,
                        'subject' => "New Order"
                    ];
                    (new CommonController())->SendNotificationAdmin($sendDataAdmin);
                } catch (\Exception $e) {
                    Log::error('Error sending notification to admin: ' . $e->getMessage());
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
