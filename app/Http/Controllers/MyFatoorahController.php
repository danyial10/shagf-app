<?php

namespace App\Http\Controllers;

use App\Order;
use App\CartGroup;
use App\PaymentsDetail;
use App\User;
use App\Device_token;

use App\Helpers\TinyUrlHelper;

use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDF;
use Illuminate\Support\Facades\Storage;

class MyFatoorahController extends Controller {

    public $mfObj;

    /**
     * create MyFatoorah object
     */
    public function __construct() {
        Log::info('currency' .  config('myfatoorah.country_iso'));
        $this->mfObj = new PaymentMyfatoorahApiV2(config('myfatoorah.api_key'), config('myfatoorah.country_iso'), config('myfatoorah.test_mode'));
    }


    /**
     * Create MyFatoorah invoice
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request) {
        $order = Order::with('user', 'user.countrycode')->where('id', $request->order_id)->first();
        if($order) {
            try {
                $paymentMethodId = 0; // 0 for MyFatoorah invoice or 1 for Knet in test mode
    
                $curlData = $this->getPayLoadData($order);
                $data     = $this->mfObj->getInvoiceURL($curlData, $paymentMethodId);
            } catch (\Exception $e) {
                Log::error('myfatoorah rerror ' . $e->getMessage());
            }
            // return $response;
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
        $callbackURL = route('myfatoorah.callback');
        
        return [
            'CustomerName'       => $order->name,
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
            return $this->handle($data);
        //} catch (\Exception $e) {
            Log::error('myfatoorah rerror ' . $e->getMessage());
            //$response = ['IsSuccess' => 'false', 'Message' => $e->getMessage()];
        //}
    }
    
    public function handle($data) {
        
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
                        $qr = (new OrderController())->generateZATCAQRCode($order);
        
                        // Generate PDF
                        $pdf = PDF::loadView('pdf.order', compact('order', 'qr'));
                    
                        // Set the directory path
                        $directoryPath = 'app/public/customers/';
                
                    
                        // Save PDF to storage folder
                        $pdfFileName = $order->order_id . '.pdf';
                        $pdf->save(storage_path($directoryPath . '/' . $pdfFileName));
                    
                        // Optionally, you can also save the file path in the database or return the path for further use.
                        $order->invoice = 'storage/customers/' . $pdfFileName;
                        $order->payment_status_id="2";
                        $order->order_status_id=1;
                        $order->save();
                        
                        CartGroup::where('user_id', $order->user_id)->delete();
                        
                        // send notification start.
                        $sendData['customer_tokens'] = Device_token::where('user_id', $order->user_id)->pluck('token')->toArray();
                        $package_name = $order['orderitems'][0]['item_name'];
                        $customer_name = $customer['userprofile']['name'];
                        $invoice_no = $data->CustomerReference;
                        $invoice_url = env('APP_URL') . $order->invoice;
                        $invoice_url_short = TinyUrlHelper::shorten($invoice_url);;
                        $customer_care_email = "customercare@shagfapp.com";
                        
                        if($customer['userprofile']['name'] == 'ar') {
                            $message = "مرحبًا " . $customer_name . "، شكرًا لشرائك مجموعة " . $package_name . ". رقم الفاتورة الخاصة بك هو " . $invoice_no . " (" . $invoice_url_short . "). لأي مساعدة يرجى الاتصال بنا على " . $customer_care_email . ".";

                        } else {
                            $message = "Hello $customer_name, Thank you for purchasing $package_name. Your Invoice#$invoice_no ($invoice_url_short). For any assistance please contact us at $customer_care_email";
                        }
                        
                    
                        $sendData['sms'] = true;
                        $sendData['email'] = true;
                        $sendData['push'] = true;
                        $sendData['customer'] = $customer;
                        $sendData['message'] = $message;
                        $sendData['subject'] = "Shagf - Package purchased";
                        (new CommonController())->SendNotification($sendData);
                        // send notification end
                        
                        
                        return redirect()->route('FatoorahSuccess');
                    } else if ($data->InvoiceStatus == 'Failed') {
                        $order->payment_status_id="3";
                        $order->save();
                        return redirect()->route('FatoorahCancel');
                    } else if ($data->InvoiceStatus == 'Expired') {
                        $order->payment_status_id="5";
                        $order->save();
                        return redirect()->route('FatoorahCancel');
                    } else {
                        $order->payment_status_id="6";
                        $order->save();
                        return redirect()->route('FatoorahCancel');
                    }
                } else {
                    Log::info('myfatoorah no order ' . $data->CustomerReference);
                    return redirect()->route('FatoorahCancel');
                }

            }
            Log::info('myfatoorah no response ');
            return redirect()->route('FatoorahCancel');
    }

}
