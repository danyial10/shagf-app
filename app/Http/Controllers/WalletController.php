<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use App\Wallet;
use App\Transaction;
use JWTAuth;

class WalletController extends Controller
{
    public $mfObj;

    public function __construct()
    {
        $this->mfObj = new PaymentMyfatoorahApiV2(
            config('myfatoorah.api_key'),
            config('myfatoorah.country_iso'),
            config('myfatoorah.test_mode')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREDIT (INIT PAYMENT) - WEB FLOW
    |--------------------------------------------------------------------------
    */
    public function credit(Request $request)
    {
        Log::info("=== WALLET CREDIT START ===", $request->all());

        $user = JWTAuth::parseToken()->toUser();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        $referenceId = 'WALLET_' . uniqid();

        try {

            DB::beginTransaction();

            $transaction = Transaction::create([
                'user_id'      => $user->id,
                'wallet_id'    => $wallet->id,
                'amount'       => (float)$request->amount,
                'type'         => 'credit',
                'status'       => 'pending',
                'reference_id' => $referenceId,
                'description'  => $request->description ?? 'Wallet Topup'
            ]);

            // 🔥 SAME STYLE AS YOUR ORDER MODULE
            $callbackURL = URL::secure('wallet/fatoorah/callback');

            $payload = [
                'CustomerName'       => $user->name ?? 'User',
                'InvoiceValue'       => (float)$request->amount,
                'DisplayCurrencyIso' => 'SAR',
                'CustomerEmail'      => $user->email,
                'CallBackUrl'        => $callbackURL,
                'ErrorUrl'           => $callbackURL,
                'MobileCountryCode'  => $user->country_code ?? '+966',
                'CustomerMobile'     => $user->mobileno,
                'Language'           => 'en',
                'CustomerReference'  => $referenceId,
            ];

            Log::info("MF WALLET PAYLOAD", $payload);

            $paymentMethodId = 0;

            $data = $this->mfObj->getInvoiceURL($payload, $paymentMethodId);

            Log::info("MF WALLET INVOICE RESPONSE", $data);

            if (!isset($data['invoiceURL'])) {
                throw new \Exception("Invoice URL missing");
            }

            $transaction->update([
                'invoice_id'  => $data['invoiceId'] ?? null,
                'payment_url' => $data['invoiceURL'],
                'payment_id'  => $data['paymentId'] ?? null
            ]);

            DB::commit();

            // 🔥 WEB REDIRECT (IMPORTANT)
            return redirect()->away($data['invoiceURL']);

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error("WALLET CREDIT ERROR", [
                'error' => $e->getMessage()
            ]);

            return redirect(URL::secure('fatoorah/cancelled'));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | CALLBACK (AFTER OTP)
    |--------------------------------------------------------------------------
    */
    public function fatoorahCallback()
    {
        Log::info("=== WALLET CALLBACK START ===", request()->all());

        try {

            $paymentId = request('paymentId') ?? request('PaymentId');

            Log::info("CALLBACK PAYMENT ID", [$paymentId]);

            if (!$paymentId) {
                return redirect(URL::secure('fatoorah/cancelled'));
            }

            $data = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            Log::info("MF CALLBACK RESPONSE", (array)$data);

            return $this->handle($data);

        } catch (\Exception $e) {

            Log::error("CALLBACK ERROR", [
                'error' => $e->getMessage()
            ]);

            return redirect(URL::secure('fatoorah/cancelled'));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | HANDLE RESPONSE (SAME STYLE AS ORDER MODULE)
    |--------------------------------------------------------------------------
    */
    private function handle($data)
    {
        if (!$data) {
            Log::info("EMPTY CALLBACK RESPONSE");
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $referenceId = $data->CustomerReference ?? null;
        $status      = $data->InvoiceStatus ?? null;

        Log::info("HANDLE WALLET RESPONSE", [
            'reference' => $referenceId,
            'status' => $status
        ]);

        $transaction = Transaction::where('reference_id', $referenceId)->first();

        if (!$transaction) {
            Log::error("TRANSACTION NOT FOUND", [$referenceId]);
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        if ($transaction->status == 'success') {
            Log::info("ALREADY SUCCESS", [$referenceId]);
            return redirect(URL::secure('fatoorah/success'));
        }

        DB::beginTransaction();

        if ($status == 'Paid') {

            $wallet = Wallet::find($transaction->wallet_id);

            if (!$wallet) {
                Log::error("WALLET NOT FOUND", [$transaction->wallet_id]);
                DB::rollBack();
                return redirect(URL::secure('fatoorah/cancelled'));
            }

            $wallet->balance += $transaction->amount;
            $wallet->save();

            $transaction->status = 'success';
            $transaction->save();

            DB::commit();

            Log::info("WALLET CREDIT SUCCESS", [
                'user_id' => $wallet->user_id,
                'amount' => $transaction->amount
            ]);

            return redirect(URL::secure('fatoorah/success'));
        }

        $transaction->status = 'failed';
        $transaction->save();

        DB::commit();

        Log::warning("WALLET PAYMENT FAILED", [
            'status' => $status,
            'reference' => $referenceId
        ]);

        return redirect(URL::secure('fatoorah/cancelled'));
    }

    /*
    |--------------------------------------------------------------------------
    | ERROR URL
    |--------------------------------------------------------------------------
    */
    public function fatoorahError()
    {
        Log::warning("WALLET ERROR CALLBACK", request()->all());

        return redirect(URL::secure('fatoorah/cancelled'));
    }
}