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
use Illuminate\Support\Facades\Log;

class WalletController extends ApiBaseController
{
    protected $walletService;
    protected $fatrooahService;

    public function __construct(WalletService $walletService, FatrooahService $fatrooahService)
    {
        $this->walletService = $walletService;
        $this->fatrooahService=$fatrooahService;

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

    public function showwallethistroy()
    {   
        $user = JWTAuth::parseToken()->toUser();
        $data = Transaction::where('user_id',$user->id)->get();

        return  $this->sendOk($data, 'Wallet Histroy Show Successfully', '304');
    }
    
    public function credit(Request $request)
    {
        log::info("credit start");
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();
        log::info("credit user",[$user]);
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
                'CallBackUrl' => str_replace('http://', 'https://', route('wallet.fatoorahCallback')),
                'ErrorUrl'    => str_replace('http://', 'https://', route('wallet.fatoorahError')),
                'Language'           => 'en',
                'CustomerReference'  => $referenceId,
                'UserDefinedField'   => $request->description ?? 'Wallet top-up',
            ];

            // Step 3️⃣ Create invoice via MyFatoorah SDK
            $payment = $this->mfObj->getInvoiceURL($data);
            log::info("credit payment",[$payment]);
           

            // Step 4️⃣ Save invoice info
            $transaction->update([
                'invoice_id'  => $payment['invoiceId'] ?? null,
                'payment_url' => $payment['invoiceURL'] ?? null,
                'payment_id'  => $payment['paymentId'] ?? null,
            ]);

            // Step 5️⃣ Return data
            return response()->json([
                'status'  => 'ok',
                'message' => 'Payment initialized successfully.',
                'data'    => [
                    'payment_url'  => $payment['invoiceURL'] ?? null,
                    'invoice_id'   => $payment['invoiceId'] ?? null,
                    'payment_id'  => $payment['paymentId'] ?? null,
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
        \Log::info("myf callback start");

        try {
            $paymentId = $request->get('paymentId') ?? $request->get('PaymentId');
            \Log::info("credit paymentId", [$paymentId]);

            if (!$paymentId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Missing Payment ID.',
                    'statuscode' => 400,
                ]);
            }

            // Fetch payment status from MyFatoorah
            $response = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            $invoiceId   = $response->InvoiceId ?? null;
            $referenceId = $response->CustomerReference ?? null;

            // ✅ SAFE NORMALIZATION (IMPORTANT)
            $invoiceStatus = strtoupper(
                $response->Data->Invoice->Status
                ?? $response->InvoiceStatus
                ?? ''
            );

            $transactionStatus = strtoupper(
                $response->Data->Transaction->Status
                ?? ''
            );

            \Log::info("MF Invoice Status", [
                'invoice_status' => $invoiceStatus,
                'transaction_status' => $transactionStatus
            ]);

            $invoiceValue = $response->InvoiceValue ?? 0;

            // Find transaction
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

            // Fetch wallet
            $wallet = $transaction->wallet_id
                ? Wallet::find($transaction->wallet_id)
                : Wallet::where('user_id', $transaction->user_id)->first();

            if (!$wallet) {
                \Log::error('❌ No wallet found for user', ['user_id' => $transaction->user_id]);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Wallet not found for user.',
                    'statuscode' => 404,
                ]);
            }

            /*
            ---------------------------------------------------------
            ✅ SUCCESS CONDITION (FIXED PROPERLY FOR MYFATOORAH)
            ---------------------------------------------------------
            */
            if (
                in_array($invoiceStatus, ['PAID']) ||
                in_array($transactionStatus, ['SUCCESS'])
            ) {

                DB::beginTransaction();

                try {

                    $transaction->update(['status' => 'success']);

                    $oldBalance = $wallet->balance;
                    $wallet->balance = $oldBalance + $transaction->amount;
                    $wallet->save();

                    DB::commit();

                    \Log::info('✅ Wallet credited', [
                        'user_id' => $wallet->user_id,
                        'old_balance' => $oldBalance,
                        'added' => $transaction->amount,
                        'new_balance' => $wallet->balance,
                    ]);

                    return response()->json([
                        'status' => 'ok',
                        'message' => 'Wallet credited successfully.',
                    ]);

                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            }

            /*
            ---------------------------------------------------------
            ❌ FAILURE / CANCELLED
            ---------------------------------------------------------
            */
            $transaction->update(['status' => 'failed']);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment was cancelled or failed.',
                'data' => [
                    'paymentId' => $paymentId,
                    'invoice_id' => $invoiceId,
                    'reference_id' => $transaction->reference_id ?? null,
                    'status' => $invoiceStatus ?: $transactionStatus,
                ],
                'statuscode' => 400
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            \Log::error('🚨 Fatoorah Callback Error', [
                'error' => $e->getMessage()
            ]);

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
            log::info("payment status",[$paymentStatus]);

            $invoiceStatus = $paymentStatus['InvoiceStatus'] ?? null;
            log::info("payment invoice",[$invoiceStatus]);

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

                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                $file->move($destinationPath, $fileName);
                $wallet->file = "images/wallet/$fileName";
            }

            $wallet->type = $request->type;
            $wallet->balance += $request->amount;
            $wallet->description = $request->description;
            $wallet->save();

            Transaction::create([
                'user_id'     => $id,
                'wallet_id'   => $wallet->id,
                'amount'      => $request->amount,
                'type'        => 'credit', // or $request->type
                'description' => $request->description,
                'file'        => $wallet->file ?? null,
                'status'        => "Success",
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet Data Save Successfully.',
                'balance' => $wallet->balance,
            ]);

        } else {

            // Create wallet if not exists
            $wallet = Wallet::create([
                'user_id' => $id,
                'balance' => $request->amount,
            ]);

            
            Transaction::create([
                'user_id'     => $id,
                'wallet_id'   => $wallet->id,
                'amount'      => $request->amount,
                'type'        => 'credit',
                'description' => $request->description ?? 'Initial credit',
                'status'        => "Success",
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Wallet created and credited successfully.',
                'balance' => $wallet->balance,
            ]);
        }
    }

    public function adminwallethistroy($id)
    {
        $data = Transaction::where('user_id',$id)->get();

        return  $this->sendOk($data,'Wallet Histroy fetched Successfully','309');

    }


    public function walletrefund1(Request $request)
    {
        DB::beginTransaction();

        try {
            // 1️⃣ Validate request
            $request->validate([
                'order_id' => 'required|integer|exists:orders,id',
                'refund_amount' => 'nullable|numeric|min:0',
            ]);

            // 2️⃣ Lock order (prevents double refund race condition)
            $order = Order::where('id', $request->order_id)
                ->lockForUpdate()
                ->first();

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
                    'success' => true,
                    'message' => 'Order already refunded',
                    'data' => null
                ], 200);
            }

            // 4️⃣ Determine refund amount
            $refundAmount = (float) ($request->refund_amount ?? $order->total_price);

            // ✅ Proper validations
            if ($refundAmount <= 0) {
                 return response()->json([
                    'success' => true,
                    'message' => 'Invalid Refund Amount',
                    'data' => null
                ], 200);
            }

            if ($refundAmount > (float) $order->total_price) {
                 return response()->json([
                    'success' => true,
                    'message' => 'Refund amount exceeds order total price',
                    'data' => null
                ], 200);
            }

            // 5️⃣ (Optional) Payment gateway refund
            // IMPORTANT: Only continue if this succeeds
            
            // $response = $this->refund($payment->tracking_id, $refundAmount, 'InvoiceId'); 
            // if (!$response['success']) {
            //     return response()->json([
            //         'success' => true,
            //         'message' => 'Payment Refund Fail',
            //         'data' => null
            //     ], 200);
            // }
            

            // 6️⃣ Credit wallet
            $transactionData = null;

            if ($request->credit_to_wallet ?? true) {

                $userProfile = User_profile::where('user_id', $order->user_id)
                    ->lockForUpdate()
                    ->first();

                if (!$userProfile) {
                    throw new \Exception('User wallet not found');
                }

                // 💰 Update wallet
                $userProfile->wallet += $refundAmount;
                $userProfile->save();

                // 🧾 Save transaction
                $transactionData = Transaction::create([
                    'user_id'     => $order->user_id,
                    'order_id'    => $order->id,
                    'amount'      => $refundAmount,
                    'type'        => 'credit',
                    'source'      => 'refund',
                    'description' => 'Refund credited to wallet',
                    'status'      => 'Success',
                    'reference_id'=> 'REF-' . time() . '-' . $order->id // optional but useful
                ]);
            }

            // 7️⃣ Update order
            $order->is_refunded   = 1;
            $order->refund_status = 'Success';
            $order->save();

            DB::commit();

            // 8️⃣ Wallet balance
            $walletBalance = User_profile::where('user_id', $order->user_id)->value('wallet');

            return response()->json([
                'success' => true,
                'message' => 'Refund processed successfully',
                'data' => [
                    'order_id' => $order->id,
                    'refund_amount' => $refundAmount,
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

    public function walletrefund(Request $request)
{
    DB::beginTransaction();

    try {
        // 1️⃣ Validate request
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
            'refund_amount' => 'nullable|numeric|min:0',
        ]);

        // 2️⃣ Lock order
        $order = Order::where('id', $request->order_id)
            ->lockForUpdate()
            ->first();

        $payment = PaymentsDetail::where('order_id', $order->id)->first();

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment record not found for this order',
                'data' => null
            ], 404);
        }

        // 3️⃣ Already refunded check
        if ($order->is_refunded) {
            return response()->json([
                'success' => true,
                'message' => 'Order already refunded',
                'data' => null
            ], 200);
        }

        // 4️⃣ Refund amount
        $refundAmount = (float) ($request->refund_amount ?? $order->total_price);

        if ($refundAmount <= 0) {
            return response()->json([
                'success' => true,
                'message' => 'Invalid Refund Amount',
                'data' => null
            ], 200);
        }

        if ($refundAmount > (float) $order->total_price) {
            return response()->json([
                'success' => true,
                'message' => 'Refund amount exceeds order total price',
                'data' => null
            ], 200);
        }

        // 5️⃣ Wallet update (FIXED ✅)
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $order->user_id],
            ['balance' => 0]
        );

        // 🔒 lock wallet row
        $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();

        $wallet->balance += $refundAmount;
        $wallet->description = "Wallet Refund Amount";
        $wallet->type = "Refund";
        $wallet->save();

        // 🧾 Transaction
        $transactionData = Transaction::create([
            'user_id'     => $order->user_id,
            'order_id'    => $order->id,
            'amount'      => $refundAmount,
            'type'        => 'credit',
            'source'      => 'refund',
            'description' => 'Refund credited to wallet',
            'status'      => 'Success',
            'reference_id'=> 'REF-' . time() . '-' . $order->id
        ]);

        // 6️⃣ Update order
        $order->is_refunded   = 1;
        $order->refund_status = 'Success';
        $order->save();

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Refund processed successfully',
            'data' => [
                'order_id' => $order->id,
                'refund_amount' => $refundAmount,
                'wallet_balance' => $wallet->balance,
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
