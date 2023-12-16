<?php


namespace App\Helpers;




use App\OnlinePayment;
use App\Order;
use Razorpay\Api\Api;

class PaymentGateways
{
    public function razorpay($id)
    {
        $order = Order::find($id);

        if (!$order) {
            abort(404, 'Page Not Found');
        }

        if ($order->paymentStatus->title == "Success" || $order->paymentStatus->title == "Cash on Delivery" ) {
            abort(404, 'Page Not Found');
        }

        $api = new Api(Config::get('custom.razor_key'),Config::get('custom.razor_secret'));

        $fullAmountBefore = $order->total_price;
        $fullAmount = $order->total_price * 100;

        if ($order->payment_details->isNotEmpty()) {
            $lastAttempt = $order->payment_details->last();
            if ($lastAttempt->payment_status == "pending") {
                $payment = OnlinePayment::find($lastAttempt->id);
            } else {
                $payment = new OnlinePayment;
                $payment->order_id = $order->id;
                $payment->razor_order_id = "order_id";
                $payment->amount =   $fullAmountBefore;
                $payment->payment_status = "pending";

                $payment->currency = "INR";
                $payment->save();
            }
        } else {
            $payment = new OnlinePayment;
            $payment->order_id = $order->id;
            $payment->razor_order_id = "order_id";
            $payment->amount =   $fullAmountBefore;
            $payment->payment_status = "pending";

            $payment->currency = "INR";
            $payment->save();
        }

        $RazorOrder  = $api->order->create(array('receipt' => $payment->id, 'amount' => $fullAmount, 'currency' => $payment->currency)); // Creates order
        $payment->razor_order_id = $RazorOrder['id'];
        $payment->save();

        return $payment;
    }

    public function ccavenue()
    {

    }

    public function federalBank()
    {

    }

}
