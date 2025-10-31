<?php

namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

use App\Http\Controllers;
use App\User_profile;
use App\Services\WalletService;
use App\Services\FatrooahService;
use Illuminate\Http\Request;
use App\Exceptions\InsufficientBalanceException;
use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use DB;

class WalletController extends ApiBaseController
{
    protected $walletService;

    public function __construct(WalletService $walletService, FatrooahService $fatrooahService)
    {
        $this->walletService = $walletService;

        $this->mfObj = new PaymentMyfatoorahApiV2(
            config('myfatoorah.api_key'),
            config('myfatoorah.country_iso'),
            config('myfatoorah.test_mode')
        );
    }

    public function credit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();
        $wallet = $user->wallet ?? $user->wallet()->create();
        $profile = User_profile::where('user_id', $wallet->user_id)->first();

        try {
            // MyFatoorah parameters
            $data = [
                'CustomerName'       => $profile->name ?? $user->name ?? 'Unknown User',
                'DisplayCurrencyIso' => 'KWD',
                'MobileCountryCode'  => '+965',
                'CustomerMobile'     => $user->mobileno ?? '00000000',
                'CustomerEmail'      => $profile->email ?? $user->email ?? 'noemail@example.com',
                'InvoiceValue'       => $request->amount,
                'CallBackUrl'        => route('wallet.callback'),
                'ErrorUrl'           => route('wallet.error'),
                'Language'           => 'en',
                'CustomerReference'  => $wallet->id,
                'UserDefinedField'   => $request->description ?? 'Wallet top-up',
            ];

            // Create payment request via MyFatoorah SDK
            $payment = $this->mfObj->getInvoiceURL($data);

            return response()->json([
                'message'      => 'Payment initialized successfully',
                'payment_url'  => $payment['invoiceURL'] ?? null,
                'invoice_id'   => $payment['invoiceId'] ?? null,
                'balance'      => $wallet->balance,
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * Callback from MyFatoorah after payment completion
     */
    public function fatrooahCallback(Request $request)
    {
        try {
            $paymentId = $request->input('paymentId');
            if (!$paymentId) {
                return response()->json(['error' => 'Payment ID not found'], 400);
            }

            $data = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            if ($data->InvoiceStatus === 'Paid') {
                DB::beginTransaction();

                $walletId = $data->CustomerReference;
                $wallet = Wallet::find($walletId);

                if (!$wallet) {
                    return response()->json(['error' => 'Wallet not found'], 404);
                }

                // Credit wallet balance
                $wallet->balance += $data->InvoiceValue;
                $wallet->save();

                // Record transaction
                $wallet->transactions()->create([
                    'amount' => $data->InvoiceValue,
                    'type' => 'credit',
                    'description' => 'Top-up via MyFatoorah',
                    'status' => 'success',
                ]);

                DB::commit();

                return response()->json([
                    'message' => 'Wallet credited successfully',
                    'invoice_id' => $data->InvoiceId,
                    'amount' => $data->InvoiceValue,
                    'balance' => $wallet->balance,
                ]);
            }

            return response()->json(['error' => 'Payment not successful'], 400);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

   
    public function debit(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();
        $wallet = $user->wallet;

        if (!$wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        if ($wallet->balance < $request->amount) {
            return response()->json(['error' => 'Insufficient wallet balance'], 400);
        }

        try {
            DB::beginTransaction();

            // Deduct balance
            $wallet->balance -= $request->amount;
            $wallet->description = $request->description;
            $wallet->save();

            // Record transaction
            $wallet->transactions()->create([
                'amount' => $request->amount,
                'type' => 'debit',
                'description' => $request->description ?? 'Wallet debit',
                'status' => 'success',
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Wallet debited successfully',
                'amount' => $request->amount,
                'balance' => $wallet->balance,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }



    public function fatoorahError(Request $request)
    {
        return response()->json(['error' => 'Payment failed or canceled.'], 400);
    }

    
    // Credit wallet
    public function credit1(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);
        
        $wallet = $request->user()->wallet ?? $request->user()->wallet()->create();

        $transaction = $this->walletService->credit(
            $wallet,
            $request->amount,
            $request->description
        );

        return response()->json([
            'message' => 'Wallet credited successfully',
            'transaction' => $transaction,
            'balance' => $wallet->balance,
        ], 201);
    }

    // Debit wallet
    public function debit1(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $wallet = $request->user()->wallet;

        if (!$wallet) {
            return response()->json(['error' => 'Wallet not found'], 404);
        }

        try {
            $transaction = $this->walletService->debit(
                $wallet,
                $request->amount,
                $request->description
            );
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Wallet debited successfully',
            'transaction' => $transaction,
            'balance' => $wallet->balance,
        ]);
    }

    
}





?>