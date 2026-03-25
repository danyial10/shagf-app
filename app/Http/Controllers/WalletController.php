<?php
namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Http\Controllers;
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
            $referenceId = uniqid('ref_', true);

            // Step 1️⃣ Create pending transaction
            $transaction = $wallet->transactions()->create([
                'user_id'      => $user->id,
                'amount'       => $request->amount,
                'status'       => 'pending',
                'type'         => 'credit',
                'description'  => $request->description ?? 'Wallet top-up',
                'reference_id' => $referenceId,
            ]);

            // Step 2️⃣ Build payment data
            $data = [
                'CustomerName'       => $profile->name ?? $user->name ?? 'Unknown User',
                'DisplayCurrencyIso' => 'SAR',
                'MobileCountryCode'  => '+966',
                'CustomerMobile'     => $user->mobileno ?? '00000000',
                'CustomerEmail'      => $profile->email ?? $user->email ?? 'noemail@example.com',
                'InvoiceValue'       => $request->amount,
                'CallBackUrl'        => route('wallet.fatoorahCallback'),
                'ErrorUrl'           => route('wallet.fatoorahError'),
                'Language'           => 'en',
                'CustomerReference'  => $referenceId,
                'UserDefinedField'   => $request->description ?? 'Wallet top-up',
            ];

            // Step 3️⃣ Create invoice via MyFatoorah SDK
            $payment = $this->mfObj->getInvoiceURL($data);

            // Step 4️⃣ Save invoice info
            $transaction->update([
                'invoice_id'  => $payment['invoiceId'] ?? null,
                'payment_url' => $payment['invoiceURL'] ?? null,
            ]);

            // Step 5️⃣ Return data
            return response()->json([
                'status'  => 'ok',
                'message' => 'Payment initialized successfully.',
                'data'    => [
                    'payment_url'  => $payment['invoiceURL'] ?? null,
                    'invoice_id'   => $payment['invoiceId'] ?? null,
                    'reference_id' => $referenceId,
                    'amount'       => $transaction->amount,
                    'balance'      => $wallet->balance,
                ],
                'statuscode' => 200,
            ]);

        } catch (\Exception $e) {
            // dd($e);
            \Log::error('MyFatoorah init failed', ['error' => $e->getMessage()]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Payment initialization failed.',
                'error'   => $e->getMessage(),
                'statuscode' => 422,
            ], 422);
        }
    }

    public function fatoorahCallback(Request $request)
    {
        try {
            $paymentId = $request->get('paymentId') ?? $request->get('PaymentId');

            if (!$paymentId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Missing Payment ID.',
                    'statuscode' => 400,
                ]);
            }

            // 🔹 Fetch payment status from MyFatoorah
            $response = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            $invoiceId     = $response->InvoiceId ?? null;
            $referenceId   = $response->CustomerReference ?? null;
            $invoiceStatus = strtolower($response->InvoiceStatus ?? '');
            $invoiceValue  = $response->InvoiceValue ?? 0;

            // 🔹 Find transaction (by invoice or reference)
            $transaction = Transaction::where('invoice_id', $invoiceId)
                ->orWhere('reference_id', $referenceId)
                ->first();

            if (!$transaction) {
                \Log::warning('💡 Transaction not found during callback', compact('invoiceId', 'referenceId'));
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaction not found.',
                    'statuscode' => 404,
                ]);
            }

            // 🔹 Fetch wallet safely (try by wallet_id first, fallback to user_id)
            $wallet = null;

            if ($transaction->wallet_id) {
                $wallet = Wallet::find($transaction->wallet_id);
            }

            if (!$wallet) {
                $wallet = Wallet::where('user_id', $transaction->user_id)->first();
            }

            // 🔸 Make sure we never create a new wallet if one already exists
            if (!$wallet) {
                \Log::error('❌ No wallet found for user', ['user_id' => $transaction->user_id]);
                return response()->json([
                    'status' => 'error',
                    'message' => 'Wallet not found for user.',
                    'statuscode' => 404,
                ]);
            }

            // ✅ Process payment
            if ($invoiceStatus === 'paid') {
                DB::beginTransaction();

                $transaction->update(['status' => 'success']);

                $oldBalance = $wallet->balance;
                $wallet->balance = $oldBalance + $transaction->amount;
                $wallet->save();

                DB::commit();

                \Log::info('✅ Wallet updated successfully.', [
                    'user_id' => $wallet->user_id,
                    'wallet_id' => $wallet->id,
                    'previous_balance' => $oldBalance,
                    'added_amount' => $transaction->amount,
                    'new_balance' => $wallet->balance,
                ]);

                return response()->json([
                    'status'  => 'ok',
                    'message' => 'Wallet credited successfully.',
                    'data'    => [
                        'invoice_id' => $invoiceId,
                        'amount'     => $invoiceValue,
                        'balance'    => $wallet->balance,
                    ],
                    'statuscode' => 200,
                ]);
            }

            // 🔹 Handle failed or cancelled payments
            $transaction->update(['status' => 'failed']);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment failed or cancelled.',
                'data' => [
                    'invoice_id' => $invoiceId,
                    'status' => $invoiceStatus,
                ],
                'statuscode' => 400,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('🚨 Fatoorah Callback Error', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Callback failed.',
                'error' => $e->getMessage(),
                'statuscode' => 422,
            ]);
        }
    }


    public function getPaymentStatus($id)
    {
        try {
            // 🔹 Find wallet transaction by reference_id, invoice_id, or payment_id
            $transaction = Transaction::where('reference_id', $id)
                ->orWhere('invoice_id', $id)
                ->orWhere('payment_id', $id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'No wallet transaction found',
                    'statuscode' => 404,
                ], 404);
            }

            // 🔹 Check status from MyFatoorah
            $paymentStatus = $this->mfObj->getPaymentStatus($transaction->invoice_id, 'InvoiceId');
            $invoiceStatus = $paymentStatus['InvoiceStatus'] ?? null;

            // 🔹 Auto-update transaction and wallet
            if ($invoiceStatus === 'Paid' && $transaction->status !== 'success') {
                $transaction->update(['status' => 'success']);
                $wallet = $transaction->wallet;
                $wallet->increment('balance', $transaction->amount);
            } elseif (in_array($invoiceStatus, ['Failed', 'Expired', 'Cancelled'])) {
                $transaction->update(['status' => 'failed']);
            }

            // 🔹 Return status
            return response()->json([
                'status'       => 'ok',
                'type'         => 'wallet',
                'payment_status' => $invoiceStatus ?? $transaction->status,
                'transaction_status' => $transaction->status,
                'invoice_id'   => $transaction->invoice_id,
                'reference_id' => $transaction->reference_id,
                'amount'       => $transaction->amount,
                'balance'      => $transaction->wallet->balance,
                'message'      => 'Wallet payment status fetched successfully.',
                'statuscode'   => 200,
            ], 200);

        } catch (\Exception $e) {
            \Log::error('MyFatoorah getPaymentStatus error', ['error' => $e->getMessage()]);

            return response()->json([
                'status'     => 'error',
                'message'    => 'Failed to fetch payment status.',
                'error'      => $e->getMessage(),
                'statuscode' => 422,
            ], 422);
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
        $paymentId = $request->get('paymentId');

        // Try to find transaction by paymentId or invoiceId
        $transaction = Transaction::where('invoice_id', $paymentId)
            ->orWhere('payment_id', $paymentId)
            ->first();

        if ($transaction) {
            $transaction->update(['status' => 'failed']);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Payment was cancelled or failed.',
            'data' => [
                'paymentId' => $paymentId,
                'reference_id' => $transaction->reference_id ?? null,
            ],
            'statuscode' => 400,
        ]);
    }

    public function walletcredit(Request $request, $id)
    {
        
       
        $wallet = Wallet::where('user_id', $id)->first();

        if ($wallet) {
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . 'file' . uniqid() . '.' . $file->getClientOriginalExtension();
                $destinationPath = public_path('images/wallet');
                if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);
                $file->move($destinationPath, $fileName);
                $wallet->file = "images/wallet/$fileName";
            }
            $wallet->type = $request->type;
            $wallet->balance += $request->amount;
            $wallet->description = $request->description;
            $wallet->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet Data Save Successfully.',
                'balance' => $wallet->balance,
            ]);
        } else {
            // If wallet not found, optionally create one
            $wallet = Wallet::create([
                'user_id' => $id,
                'balance' => $request->amount,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet created and credited successfully.',
                'balance' => $wallet->balance,
            ]);
        }
    }


    public function refundToWallet1($orderId)
    {
        DB::beginTransaction();

        try {
            $order = Order::find($orderId);
            dd($order);
            if (!$order) return $this->sendNotOk('Order not found', 404);
            if ($order->is_refunded) return $this->sendNotOk('Already refunded', 400);

            $refundAmount = $order->total_price;

            $this->mfObj->refund($paymentId, $refundAmount);
            if (!$response['success']) return $this->sendNotOk('Refund failed', 500);

            // Wallet + transaction
            $this->walletService->creditWallet($order->user_id, $refundAmount, $order->id, 'Refund via MyFatoorah');

            // Update order
            $order->is_refunded = 1;
            $order->refund_amount = $refundAmount;
            $order->refund_status = 'success';
            $order->save();

            DB::commit();

            return $this->sendOk([], 'Refund added to wallet successfully', 200);

        } catch (\Exception $e) {
            DB::rollback();
            return $this->sendNotOk($e->getMessage(), 500);
        }
    }

    public function walletrefund2(Request $request)
    {
        DB::beginTransaction();

        try {
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
                'refund_amount' => 'nullable|numeric|min:0',
                'credit_to_wallet' => 'nullable|boolean'
            ]);

            $order = Order::find($request->order_id);
            $payment = PaymentsDetail::where('order_id', $order->id)->first();


            if ($order->is_refunded) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order already refunded',
                    'data' => null
                ], 400);
            }

            // Determine refund amount
            $refundAmount = $request->refund_amount ?? $order->total_price;

            // Call MyFatoorah refund
            $response = $this->mfObj->refund($payment->tracking_id, $refundAmount);
            dd($response);
            if (!$response['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund failed via MyFatoorah',
                    'data' => $response['error'] ?? null
                ], 500);
            }

            $transactionData = null;

            // Credit to wallet if requested
            if ($request->credit_to_wallet ?? true) {
                $transactionData = $this->walletService->creditWallet(
                    $order->user_id,
                    $refundAmount,
                    $order->id,
                    'Refund via MyFatoorah'
                );
            }

            // Update order status
            $order->is_refunded = 1;
            $order->refund_amount = $refundAmount;
            $order->refund_status = 'success';
            $order->save();

            DB::commit();

            $walletBalance = User_profile::where('user_id', $order->user_id)->value('wallet');

            return response()->json([
                'success' => true,
                'message' => 'Refund processed successfully',
                'data' => [
                    'order_id' => $order->id,
                    'refund_amount' => $refundAmount,
                    'wallet_balance' => $walletBalance,
                    'transaction' => $transactionData
                ]
            ], 200);

        } catch (\Exception $e) {
            dd($e);
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Refund process failed: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    public function walletrefund(Request $request)
    {
        DB::beginTransaction();

        try {
            // 1️⃣ Validate request
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
                'refund_amount' => 'nullable|numeric|min:0',
                'credit_to_wallet' => 'nullable|boolean'
            ]);

            // 2️⃣ Fetch order and payment details
            $order = Order::find($request->order_id);
            $payment = PaymentsDetail::where('order_id', $order->id)->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment record not found for this order',
                    'data' => null
                ], 404);
            }

            // 3️⃣ Check if already refunded
            if ($order->is_refunded) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order already refunded',
                    'data' => null
                ], 400);
            }

            // 4️⃣ Determine refund amount
            $refundAmount = $request->refund_amount ?? $order->total_price;

            // 5️⃣ Call MyFatoorah refund
            $response = $this->refund($payment->tracking_id, $refundAmount, 'InvoiceId'); 

            if (!$response['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Refund failed via MyFatoorah',
                    'data' => $response['error'] ?? null
                ], 500);
            }

            // 6️⃣ Credit wallet if requested
            $transactionData = null;
            if ($request->credit_to_wallet ?? true) {
                $transactionData = $this->walletService->creditWallet(
                    $order->user_id,
                    $refundAmount,
                    $order->id,
                    'Refund via MyFatoorah'
                );
            }

            // 7️⃣ Update order status
            $order->is_refunded = 1;
            $order->refund_amount = $refundAmount;
            $order->refund_status = 'success';
            $order->save();

            DB::commit();

            // 8️⃣ Get updated wallet balance
            $walletBalance = User_profile::where('user_id', $order->user_id)->value('wallet');

            return response()->json([
                'success' => true,
                'message' => 'Refund processed successfully',
                'data' => [
                    'order_id' => $order->id,
                    'refund_amount' => $refundAmount,
                    'wallet_balance' => $walletBalance,
                    'transaction' => $transactionData
                ]
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Refund process failed: ' . $e->getMessage(),
                'data' => null
            ], 500);
        }
    }

    
    public function refund($key, $amount, $keyType = 'PaymentId')
    {
        try {
            $url = "https://api.myfatoorah.com/v2/MakeRefund";

            $data = [
                "KeyType" => $keyType,
                "Key" => $key, // ✅ fixed
                "Amount" => $amount,
                "Comment" => "Refund to wallet"
            ];

            $headers = [
                "Authorization: Bearer " . config('myfatoorah.api_key'),
                "Content-Type: application/json"
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $result = curl_exec($ch);

            if (curl_errno($ch)) {
                throw new \Exception(curl_error($ch));
            }

            curl_close($ch);

            $response = json_decode($result, true);

            if (isset($response['IsSuccess']) && $response['IsSuccess']) {
                return ['success' => true, 'data' => $response];
            }

            return ['success' => false, 'error' => $response];

        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    

    
}





?>