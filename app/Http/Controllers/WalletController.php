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
use Illuminate\Support\Facades\Log;
use App\Wallet;
use App\Transaction;
use App\PaymentsDetail;
use App\Order;
use DB;

class WalletController extends ApiBaseController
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
        log::info("start wallet api");
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();

        // ✅ SAFE wallet creation
        $wallet = $user->wallet()->firstOrCreate([
            'user_id' => $user->id
        ]);

        $profile = User_profile::where('user_id', $user->id)->first();

        try {

            // ✅ 1. UNIQUE REFERENCE (used for callback matching)
            $referenceId = 'WALLET_' . $user->id . '_' . time();

            // ✅ 2. CREATE TRANSACTION FIRST
            $transaction = $wallet->transactions()->create([
                'user_id'      => $user->id,
                'amount'       => $request->amount,
                'status'       => 'pending',
                'type'         => 'credit',
                'description'  => "added wallet amount from app",
                'description_ar'  => "تمت إضافة مبلغ المحفظة من التطبيق",
                'reference_id' => $referenceId,
            ]);

            // ✅ 3. FIX COUNTRY CODE (IMPORTANT FIX)
            $countryCode = $user->countrycode->country_code ?? '966';

            // remove + if exists (MyFatoorah requirement)
            $countryCode = str_replace('+', '', $countryCode);

            // ✅ 4. PAYLOAD (MyFatoorah strict format)
            $data = [
                'CustomerName'       => $profile->name ?? $user->name ?? 'Unknown',
                'DisplayCurrencyIso' => 'SAR',
                'CustomerEmail'      => $user->email ?? 'noemail@example.com',
                'InvoiceValue'       => (float) $request->amount,

                'CallBackUrl'        => route('wallet.fatoorahCallback'),
                'ErrorUrl'           => route('wallet.fatoorahCallback'),

                'MobileCountryCode'  => $countryCode,
                'CustomerMobile'     => $user->mobileno ?? '0000000000',

                'Language'           => 'en',

                // 🔥 CRITICAL FOR MATCHING CALLBACK
                'CustomerReference'  => $referenceId,
            ];

            Log::info('Wallet MF Payload', $data);

            // ✅ 5. CREATE INVOICE
            $response = $this->mfObj->getInvoiceURL($data, 0);

            Log::info('Wallet MF Response', (array) $response);

            // ❌ SAFETY CHECK
            if (!isset($response['invoiceURL'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice URL missing from MyFatoorah'
                ], 400);
            }

            // ✅ 6. STORE MF DATA
            $transaction->update([
                'invoice_id' => $response['invoiceId'] ?? null,
                'invoice_url' => $response['invoiceURL'] ?? null,
            ]);

            // (optional but recommended)
            // you can also store payment_url
            // 'payment_url' => $response['invoiceURL'] ?? null,

            // ✅ 7. REDIRECT USER TO PAYMENT
            return response()->json([
                'status' => 'ok',
                'message' => 'Payment initialized successfully',
                'invoice_url' => $response['invoiceURL'] ?? null,
                'invoice_id' => $response['invoiceId'] ?? null,
                'reference_id' => $referenceId,
            ]);
        } catch (\Exception $e) {

            Log::error('Wallet Credit Error', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Payment initialization failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function fatoorahCallback(Request $request)
    {
        Log::info("start fatoorahCallback api", [$request]);

        try {

            $paymentId = $request->get('paymentId') ?? $request->get('PaymentId');
            Log::info("paymentID", [$paymentId]);

            if (!$paymentId) {
                return redirect()->away(url('/fatoorah/cancelled')); // NEW CHANGE
            }

            // Verify payment from MyFatoorah
            $response = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            Log::info('MF CALLBACK RESPONSE', (array)$response);

            $referenceId = $response->CustomerReference ?? null;
            $invoiceId   = $response->InvoiceId ?? null;
            $status      = strtolower($response->InvoiceStatus ?? '');

            // Find transaction
            $transaction = null;

            if ($referenceId) {
                $transaction = Transaction::where('reference_id', $referenceId)->first();
            }

            if (!$transaction && $invoiceId) {
                $transaction = Transaction::where('invoice_id', $invoiceId)->first();
            }

            if (!$transaction) {
                $transaction = Transaction::where('payment_id', $paymentId)->first();
            }

            if (!$transaction) {
                return redirect()->away(url('/fatoorah/cancelled')); // NEW CHANGE
            }

            $wallet = $transaction->wallet;

            if (!$wallet) {
                return redirect()->away(url('/fatoorah/cancelled')); // NEW CHANGE
            }

            /*
            |--------------------------------------------------------------------------
            | SUCCESS FLOW
            |--------------------------------------------------------------------------
            */
            if ($status === 'paid') {

                DB::beginTransaction();

                if ($transaction->status !== 'success') {

                    $transaction->update([
                        'status'     => 'success',
                        'payment_id' => $paymentId,
                        'invoice_id' => $invoiceId ?? $transaction->invoice_id,
                    ]);

                    $wallet->increment('balance', $transaction->amount);
                }

                DB::commit();

                // NEW CHANGE: WebView redirect (like package buying)
                return redirect()->away(url('/fatoorah/success'));
            }

            /*
            |--------------------------------------------------------------------------
            | FAILURE FLOW
            |--------------------------------------------------------------------------
            */
            if (in_array($status, ['failed', 'expired', 'cancelled'])) {

                if ($transaction->status === 'pending') {
                    $transaction->update([
                        'status'     => 'failed',
                        'payment_id' => $paymentId
                    ]);
                }

                // NEW CHANGE: redirect instead of JSON error
                return redirect()->away(url('/fatoorah/cancelled'));
            }

            /*
            |--------------------------------------------------------------------------
            | UNKNOWN STATUS
            |--------------------------------------------------------------------------
            */

            // NEW CHANGE: redirect instead of JSON error
            return redirect()->away(url('/fatoorah/cancelled'));

        } catch (\Exception $e) {

            // NEW CHANGE: safer rollback
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Callback Error', [
                'error' => $e->getMessage()
            ]);

            return redirect()->away(url('/fatoorah/cancelled')); // NEW CHANGE
        }
    }

    public function fatoorahCallback1(Request $request)
    {
        log::info("start fatoorahCallback api",[$request]);
        try {
            $paymentId = $request->get('paymentId') ?? $request->get('PaymentId');
            log::info("paymentID",[$paymentId]);

            if (!$paymentId) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Missing Payment ID'
                ]);
            }

            // 🔥 STEP 1: VERIFY PAYMENT FROM MYFATOORAH
            $response = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            log::info('MF CALLBACK RESPONSE', (array) $response);

            $referenceId  = $response->CustomerReference ?? null;
            $invoiceId    = $response->InvoiceId ?? null;
            $status       = strtolower($response->InvoiceStatus ?? '');

            // 🔴 STEP 2: FIND TRANSACTION (LIKE ORDER SYSTEM)
            $transaction = null;

            if ($referenceId) {
                $transaction = Transaction::where('reference_id', $referenceId)->first();
            }

            if (!$transaction && $invoiceId) {
                $transaction = Transaction::where('invoice_id', $invoiceId)->first();
            }

            if (!$transaction) {
                $transaction = Transaction::where('payment_id', $paymentId)->first();
            }

            if (!$transaction) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaction not found'
                ]);
            }

            $wallet = $transaction->wallet;

            if (!$wallet) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Wallet not found'
                ]);
            }

            // 🔥 STEP 3: SUCCESS FLOW
            if ($status === 'paid') {

                DB::beginTransaction();

                if ($transaction->status !== 'success') {

                    $transaction->update([
                        'status' => 'success',
                        'payment_id' => $paymentId,
                        'invoice_id' => $invoiceId ?? $transaction->invoice_id,
                    ]);

                    $wallet->increment('balance', $transaction->amount);
                }

                DB::commit();

                return response()->json([
                    'status' => 'ok',
                    'message' => 'Wallet credited successfully',
                    'balance' => $wallet->balance
                ]);
            }

            // 🔥 STEP 4: FAILURE FLOW
            if (in_array($status, ['failed', 'expired', 'cancelled'])) {

                if ($transaction->status === 'pending') {
                    $transaction->update([
                        'status' => 'failed',
                        'payment_id' => $paymentId
                    ]);
                }

                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment failed',
                    'status_detail' => $status
                ]);
            }

            // 🔥 STEP 5: UNKNOWN STATUS
            return response()->json([
                'status' => 'error',
                'message' => 'Unknown payment status',
                'status_detail' => $status
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            \Log::error('Callback Error', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Callback failed'
            ]);
        }
    }



    public function getPaymentStatus($id)
    {
        try {

            // 🔴 STEP 1: FIND TRANSACTION (REFERENCE FIRST)
            $transaction = Transaction::where('reference_id', $id)
                ->orWhere('invoice_id', $id)
                ->orWhere('payment_id', $id)
                ->first();

            if (!$transaction) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Transaction not found',
                    'statuscode' => 404,
                ], 404);
            }

            // 🔥 STEP 2: BUILD LOOKUP FOR MYFATOORAH
            $lookupKey = null;
            $lookupType = null;

            if ($transaction->invoice_id) {
                $lookupKey = $transaction->invoice_id;
                $lookupType = 'InvoiceId';
            } elseif ($transaction->payment_id) {
                $lookupKey = $transaction->payment_id;
                $lookupType = 'PaymentId';
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'No payment reference found'
                ]);
            }

            // 🔥 STEP 3: CALL MYFATOORAH
            $response = $this->mfObj->getPaymentStatus($lookupKey, $lookupType);

            $status     = strtolower($response->InvoiceStatus ?? '');
            $invoiceId  = $response->InvoiceId ?? null;
            $paymentId  = $response->PaymentId ?? null;

            // 🔥 STEP 4: UPDATE TRANSACTION
            if ($status === 'paid') {

                if ($transaction->status !== 'success') {

                    DB::beginTransaction();

                    $transaction->update([
                        'status' => 'success',
                        'invoice_id' => $invoiceId ?? $transaction->invoice_id,
                        'payment_id' => $paymentId ?? $transaction->payment_id,
                    ]);

                    $transaction->wallet->increment('balance', $transaction->amount);

                    DB::commit();
                }

            } elseif (in_array($status, ['failed', 'expired', 'cancelled'])) {

                if ($transaction->status === 'pending') {
                    $transaction->update(['status' => 'failed']);
                }
            }

            // 🔥 STEP 5: RESPONSE
            $transaction->refresh();

            return response()->json([
                'status' => 'ok',
                'payment_status' => $status,
                'transaction_status' => $transaction->status,
                'invoice_id' => $transaction->invoice_id,
                'reference_id' => $transaction->reference_id,
                'amount' => $transaction->amount,
                'balance' => optional($transaction->wallet)->balance,
            ]);

        } catch (\Exception $e) {

            \Log::error('getPaymentStatus error', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch status'
            ]);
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