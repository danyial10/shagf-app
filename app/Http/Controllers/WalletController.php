<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
use JWTAuth;
use App\User_profile;
use App\Services\WalletService;
use App\Services\FatrooahService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Exceptions\InsufficientBalanceException;
use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use App\Wallet;
use App\Transaction;
use App\PaymentsDetail;
use App\Order;
use DB;
use Illuminate\Support\Facades\Log;

class WalletController extends ApiBaseController
{
    protected $walletService;
    protected $fatrooahService;
    protected $mfObj;

    public function __construct(WalletService $walletService, FatrooahService $fatrooahService)
    {
        $this->walletService = $walletService;
        $this->fatrooahService = $fatrooahService;

        $this->mfObj = new PaymentMyfatoorahApiV2(
            config('myfatoorah.api_key'),
            config('myfatoorah.country_iso'),
            config('myfatoorah.test_mode')
        );
    }

    // -------------------------
    // WALLET VIEW
    // -------------------------
    public function showwallet()
    {
        $user = JWTAuth::parseToken()->toUser();

        Log::info('Wallet Fetch', ['user_id' => $user->id]);

        $data = Wallet::where('user_id', $user->id)->first();

        return $this->sendOk($data, 'Wallet Show Successfully', '304');
    }

    public function showwallethistroy()
    {
        $user = JWTAuth::parseToken()->toUser();

        Log::info('Wallet History Fetch', ['user_id' => $user->id]);

        $data = Transaction::where('user_id', $user->id)->latest()->get();

        return $this->sendOk($data, 'Wallet History Show Successfully', '304');
    }

    // -------------------------
    // CREDIT INITIATE PAYMENT
    // -------------------------
    public function credit(Request $request)
    {
        Log::info('Wallet Credit INIT START', [
            'request' => $request->all()
        ]);

        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();

        Log::info('Wallet Credit USER', [
            'user_id' => $user->id,
            'mobile' => $user->mobileno ?? null
        ]);

        $wallet = $user->wallet ?? $user->wallet()->create();
        $profile = User_profile::where('user_id', $wallet->user_id)->first();

        try {
            $referenceId = uniqid('ref_', true);

            $transaction = $wallet->transactions()->create([
                'user_id' => $user->id,
                'amount' => $request->amount,
                'status' => 'pending',
                'type' => 'credit',
                'description' => $request->description ?? 'Wallet top-up',
                'reference_id' => $referenceId,
            ]);

            Log::info('Wallet Transaction CREATED', [
                'transaction_id' => $transaction->id,
                'reference_id' => $referenceId
            ]);

            $data = [
                'CustomerName' => $profile->name ?? $user->name ?? 'Unknown',
                'DisplayCurrencyIso' => 'SAR',
                'MobileCountryCode' => '+966',
                'CustomerMobile' => $user->mobileno ?? '00000000',
                'CustomerEmail' => $profile->email ?? $user->email ?? 'noemail@example.com',
                'InvoiceValue' => $request->amount,
                'CallBackUrl' => route('wallet.fatoorahCallback'),
                'ErrorUrl' => route('wallet.fatoorahError'),
                'Language' => 'en',
                'CustomerReference' => $referenceId,
                'UserDefinedField' => $request->description ?? 'Wallet top-up',
            ];

            Log::info('MyFatoorah REQUEST', $data);

            $payment = $this->mfObj->getInvoiceURL($data);

            Log::info('MyFatoorah RESPONSE', [
                'response' => $payment
            ]);

            $transaction->update([
                'invoice_id' => $payment['invoiceId'] ?? null,
                'payment_url' => $payment['invoiceURL'] ?? null,
                'payment_id' => $payment['paymentId'] ?? null,
            ]);

            return response()->json([
                'status' => 'ok',
                'message' => 'Payment initialized successfully',
                'data' => $payment
            ]);

        } catch (\Exception $e) {

            Log::error('Wallet Credit INIT FAILED', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment initialization failed',
                'error' => $e->getMessage()
            ], 422);
        }
    }

    // -------------------------
    // CALLBACK (IMPORTANT)
    // -------------------------
    public function fatoorahCallback(Request $request)
    {
        Log::info('MYFATOORAH CALLBACK HIT', [
            'request' => $request->all()
        ]);

        try {
            $paymentId = $request->get('paymentId') ?? $request->get('PaymentId');

            Log::info('Callback PaymentID', ['paymentId' => $paymentId]);

            if (!$paymentId) {
                Log::error('Missing Payment ID in callback');
                return response()->json(['status' => 'error', 'message' => 'Missing Payment ID'], 400);
            }

            $response = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            Log::info('MyFatoorah STATUS RESPONSE', [
                'response' => $response
            ]);

            $invoiceStatus = strtolower($response->InvoiceStatus ?? '');

            $transaction = Transaction::where('invoice_id', $response->InvoiceId ?? null)
                ->orWhere('reference_id', $response->CustomerReference ?? null)
                ->first();

            if (!$transaction) {
                Log::warning('Transaction NOT FOUND in callback');
                return response()->json(['status' => 'error', 'message' => 'Transaction not found'], 404);
            }

            $wallet = Wallet::firstOrCreate(
                ['user_id' => $transaction->user_id],
                ['balance' => 0]
            );

            DB::beginTransaction();

            if ($invoiceStatus === 'paid') {

                Log::info('PAYMENT SUCCESS - CREDITING WALLET');

                $transaction->update(['status' => 'success']);

                $old = $wallet->balance;
                $wallet->balance += $transaction->amount;
                $wallet->save();

                DB::commit();

                Log::info('WALLET UPDATED SUCCESSFULLY', [
                    'old_balance' => $old,
                    'new_balance' => $wallet->balance
                ]);

                return response()->json([
                    'status' => 'ok',
                    'message' => 'Wallet credited'
                ]);
            }

            $transaction->update(['status' => 'failed']);

            DB::commit();

            Log::warning('PAYMENT FAILED', [
                'status' => $invoiceStatus
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment failed',
                'status_raw' => $invoiceStatus
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('CALLBACK ERROR', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // -------------------------
    // ERROR CALLBACK
    // -------------------------
    public function fatoorahError(Request $request)
    {
        Log::warning('MYFATOORAH ERROR CALLBACK', [
            'request' => $request->all()
        ]);

        $paymentId = $request->get('paymentId');

        $transaction = Transaction::where('invoice_id', $paymentId)
            ->orWhere('payment_id', $paymentId)
            ->first();

        if ($transaction) {
            $transaction->update(['status' => 'failed']);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Payment failed or cancelled'
        ]);
    }
}