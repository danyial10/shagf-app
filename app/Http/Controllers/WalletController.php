<?php

namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

use App\Http\Controllers;
use JWTAuth;
use App\User_profile;
use App\Services\WalletService;
use App\Services\FatrooahService;
use Illuminate\Http\Request;
use App\Exceptions\InsufficientBalanceException;
use MyFatoorah\Library\PaymentMyfatoorahApiV2;
use App\Wallet;
use App\Transactions;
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

    public function showwallet()
    {   
        $user = JWTAuth::parseToken()->toUser();
        $data = Wallet::where('user_id',$user->id)->first();

        return  $this->sendOk($data, 'Wallet Show Successfully', '304');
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
            
            $data = [
                'CustomerName'       => $profile->name ?? $user->name ?? 'Unknown User',
                'DisplayCurrencyIso' => 'SAR',
                'MobileCountryCode'  => '+966',
                'CustomerMobile'     => $user->mobileno ?? '00000000',
                'CustomerEmail'      => $profile->email ?? $user->email ?? 'noemail@example.com',
                'InvoiceValue'       => $request->amount,
                'CallBackUrl'        => route('wallet.callback'),
                'ErrorUrl'           => route('wallet.error'),
                'Language'           => 'en',
                'CustomerReference'  => $wallet->id,
                'UserDefinedField'   => $request->description ?? 'Wallet top-up',
            ];

            
            $payment = $this->mfObj->getInvoiceURL($data);

            
            return response()->json([
                'status'       => 'ok',
                'message'      => 'Payment initialized successfully.',
                'data' => [
                    'payment_url' => $payment['invoiceURL'] ?? null,
                    'invoice_id'  => $payment['invoiceId'] ?? null,
                    'amount'      => $request->amount,
                    'balance'     => $wallet->balance,
                ],
                'statuscode' => 200,
            ], 200);

        } catch (\Exception $e) {
            
            return response()->json([
                'status'  => 'error',
                'message' => 'Payment initialization failed.',
                'error'   => $e->getMessage(),
                'statuscode' => 422,
            ], 422);
        }
    }


    /**
     * Callback from MyFatoorah after payment completion
     */
    public function fatrooahCallback1(Request $request)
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

    public function fatoorahCallback(Request $request)
    {
        try {
            $payload = $request->all();

            // 🔹 Try to extract payment/invoice ID from all possible fields
            $paymentId = $payload['paymentId']
                ?? $payload['PaymentId']
                ?? $payload['InvoiceId']
                ?? ($payload['Data']['InvoiceId'] ?? null)
                ?? null;

            if (!$paymentId) {
                Log::error('MyFatoorah Callback Missing Payment ID', ['payload' => $payload]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment ID or Invoice ID not found.',
                    'statuscode' => 400,
                ], 400);
            }

            // 🔹 Fetch payment status
            $data = $this->mfObj->getPaymentStatus($paymentId, 'InvoiceId');

            // 🔹 Handle successful payment
            if (isset($data->InvoiceStatus) && $data->InvoiceStatus === 'Paid') {
                DB::beginTransaction();

                $walletId = $data->CustomerReference ?? null;
                if (!$walletId) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Missing wallet reference.',
                        'statuscode' => 400,
                    ], 400);
                }

                $wallet = Wallet::find($walletId);
                if (!$wallet) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Wallet not found.',
                        'statuscode' => 404,
                    ], 404);
                }

                // 🔹 Prevent duplicate processing
                $exists = $wallet->transactions()->where('reference_id', $data->InvoiceId)->exists();
                if ($exists) {
                    DB::rollBack();
                    return response()->json([
                        'status' => 'ok',
                        'message' => 'Payment already processed.',
                        'data' => [
                            'invoice_id' => $data->InvoiceId,
                            'balance' => $wallet->balance,
                        ],
                        'statuscode' => 200,
                    ], 200);
                }

                // 🔹 Credit wallet
                $wallet->balance += $data->InvoiceValue;
                $wallet->save();

                // 🔹 Log transaction
                $wallet->transactions()->create([
                    'amount' => $data->InvoiceValue,
                    'type' => 'credit',
                    'description' => 'Top-up via MyFatoorah',
                    'reference_id' => $data->InvoiceId,
                    'status' => 'success',
                ]);

                DB::commit();

                return response()->json([
                    'status' => 'ok',
                    'message' => 'Wallet credited successfully.',
                    'data' => [
                        'invoice_id' => $data->InvoiceId,
                        'amount' => $data->InvoiceValue,
                        'balance' => $wallet->balance,
                    ],
                    'statuscode' => 200,
                ], 200);
            }

            // 🔹 Handle payment failure
            return response()->json([
                'status' => 'error',
                'message' => 'Payment not successful.',
                'data' => [
                    'status' => $data->InvoiceStatus ?? 'Unknown',
                    'invoice_id' => $data->InvoiceId ?? null,
                ],
                'statuscode' => 400,
            ], 400);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('MyFatoorah Callback Error:', ['message' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment callback failed.',
                'error' => $e->getMessage(),
                'statuscode' => 422,
            ], 422);
        }
    }



    public function getPaymentStatus($id)
    {

        // Try to find as Order
        $order = Order::find($id);
        if ($order) {
            return $this->sendOk($order->paymentStatus, 'Order Payment Status Fetched', '304');
        }

        // Try to find as Wallet Transaction
        $transaction = Transaction::where('reference_id', $id)->first();
        if ($transaction) {
            return response()->json([
                'type' => 'wallet',
                'status' => $transaction->status,
                'amount' => $transaction->amount,
                'message' => 'Wallet Payment Status Fetched Successfully'
            ]);
        }

        return response()->json(['error' => 'No order or wallet transaction found'], 404);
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
            return response()->json([
                'status' => 'error',
                'message' => 'Wallet not found.',
                'statuscode' => 404,
            ], 404);
        }

        
        if ($wallet->balance < $request->amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient wallet balance.',
                'data' => [
                    'current_balance' => $wallet->balance,
                    'requested_amount' => $request->amount,
                ],
                'statuscode' => 400,
            ], 400);
        }

        try {
            DB::beginTransaction();

            
            $wallet->balance -= $request->amount;
            $wallet->save();

            
            $wallet->transactions()->create([
                'amount' => $request->amount,
                'type' => 'debit',
                'description' => $request->description ?? 'Wallet debit',
                'status' => 'success',
            ]);

            DB::commit();

            
            return response()->json([
                'status' => 'ok',
                'message' => 'Wallet debited successfully.',
                'data' => [
                    'amount' => $request->amount,
                    'balance' => $wallet->balance,
                    'description' => $request->description ?? 'Wallet debit',
                ],
                'statuscode' => 200,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to debit wallet.',
                'error' => $e->getMessage(),
                'statuscode' => 422,
            ], 422);
        }
    }



    public function fatoorahError(Request $request)
    {
        

        return response()->json([
            'status' => 'error',
            'message' => 'Payment was cancelled or failed.',
            'data' => $request->all(),
            'statuscode' => 400,
        ], 400);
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