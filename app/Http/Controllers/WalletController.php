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

    public function showwallethistroy()
    {   
        $user = JWTAuth::parseToken()->toUser();
        $data = Transaction::where('user_id',$user->id)->get();

        return  $this->sendOk($data, 'Wallet Histroy Show Successfully', '304');
    }
    
    public function credit1(Request $request)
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

            DB::beginTransaction();

            // ✅ STEP 1: Create transaction FIRST
            $transaction = $wallet->transactions()->create([
                'user_id'      => $user->id,
                'amount'       => $request->amount,
                'status'       => 'pending',
                'type'         => 'credit',
                'description'  => $request->description ?? 'Wallet top-up',
            ]);

            // 🔥 IMPORTANT: use stable reference (LIKE ORDER SYSTEM)
            $referenceId = 'wallet_' . $transaction->id;

            $transaction->update([
                'reference_id' => $referenceId,
            ]);

            // ✅ STEP 2: MyFatoorah payload
            $data = [
                'CustomerName'       => $profile->name ?? $user->name,
                'DisplayCurrencyIso' => 'SAR',
                'MobileCountryCode'  => '966',   // 🔥 FIXED (NO +)
                'CustomerMobile'     => $user->mobileno ?? '00000000',
                'CustomerEmail'      => $profile->email ?? $user->email,
                'InvoiceValue'       => $request->amount,

                // 🔥 SAME PATTERN AS ORDER (IMPORTANT)
                'CallBackUrl'        => route('wallet.fatoorahCallback'),
                'ErrorUrl'           => route('wallet.fatoorahError'),

                'Language'           => 'en',

                // 🔥 CRITICAL KEY
                'CustomerReference'  => $referenceId,

                'UserDefinedField'   => $request->description ?? 'Wallet top-up',
            ];

            // ✅ STEP 3: Create invoice
            $payment = $this->mfObj->getInvoiceURL($data);

            // ❌ DO NOT store payment_id (useless in live)
            $transaction->update([
                'invoice_id'  => $payment['invoiceId'] ?? null,
                'payment_url' => $payment['invoiceURL'] ?? null,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'ok',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'reference_id'   => $referenceId,
                    'invoice_id'     => $transaction->invoice_id,
                    'payment_url'    => $transaction->payment_url,
                    'amount'         => $transaction->amount,
                ]
            ]);

        } catch (\Exception $e) {

            DB::rollBack();

            \Log::error('Wallet Credit Error', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Payment initialization failed'
            ]);
        }
    }

    public function fatoorahCallback1(Request $request)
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

    

public function getPaymentStatus2($id)
{
    try {

        $transaction = Transaction::where('id', $id)
            ->orWhere('reference_id', $id)
            ->first();

        if (!$transaction) {
            return response()->json(['status' => 'error']);
        }

        if ($transaction->invoice_id) {

            $mf = $this->mfObj->getPaymentStatus(
                $transaction->invoice_id,
                'InvoiceId'
            );

            $status = strtolower($mf->InvoiceStatus ?? '');

            if ($status === 'paid' && $transaction->status !== 'success') {

                $transaction->update(['status' => 'success']);

                if ($transaction->wallet) {
                    $transaction->wallet->increment('balance', $transaction->amount);
                }

            } elseif (in_array($status, ['failed', 'expired', 'cancelled'])) {

                $transaction->update(['status' => 'failed']);
            }
        }

        return response()->json([
            'status' => 'ok',
            'transaction' => $transaction
        ]);

    } catch (\Exception $e) {

        \Log::error('Status Error', ['error' => $e->getMessage()]);

        return response()->json(['status' => 'error']);
    }
}

public function getPaymentStatus($id)
{
    try {

        // 🔥 STEP 1: Find transaction
        $transaction = Transaction::where('id', $id)
            ->orWhere('reference_id', $id)
            ->first();

        if (!$transaction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaction not found'
            ]);
        }

        // 🔥 STEP 2: Ensure invoice exists
        if (!$transaction->invoice_id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invoice ID missing'
            ]);
        }

        // 🔥 STEP 3: Call MyFatoorah
        $mf = $this->mfObj->getPaymentStatus(
            $transaction->invoice_id,
            'InvoiceId'
        );

        $invoiceStatus = strtolower($mf->InvoiceStatus ?? '');
        $invoiceValue  = $mf->InvoiceValue ?? 0;

        $wallet = $transaction->wallet;

        DB::beginTransaction();

        // 🔥 STEP 4: SUCCESS CASE
        if ($invoiceStatus === 'paid') {

            // prevent duplicate credit
            if ($transaction->status !== 'success') {

                $oldBalance = $wallet->balance ?? 0;

                $transaction->update(['status' => 'success']);

                if ($wallet) {
                    $wallet->balance = $oldBalance + $transaction->amount;
                    $wallet->save();
                }

                \Log::info('✅ Wallet credited (STATUS API)', [
                    'transaction_id'   => $transaction->id,
                    'invoice_id'       => $transaction->invoice_id,
                    'previous_balance' => $oldBalance,
                    'added_amount'     => $transaction->amount,
                    'new_balance'      => $wallet->balance ?? 0,
                ]);
            }

        }

        // 🔴 FAILED CASE
        elseif (in_array($invoiceStatus, ['failed', 'expired', 'cancelled'])) {

            if ($transaction->status !== 'failed') {
                $transaction->update(['status' => 'failed']);
            }

            \Log::warning('❌ Payment failed (STATUS API)', [
                'transaction_id' => $transaction->id,
                'invoice_id'     => $transaction->invoice_id,
                'status'         => $invoiceStatus
            ]);
        }

        DB::commit();

        // 🔥 STEP 5: RESPONSE
        return response()->json([
            'status' => 'ok',
            'data' => [
                'transaction_id' => $transaction->id,
                'invoice_id'     => $transaction->invoice_id,
                'reference_id'   => $transaction->reference_id,
                'amount'         => $transaction->amount,
                'payment_status' => $invoiceStatus ?: $transaction->status,
                'wallet_balance' => $wallet->balance ?? 0,
            ]
        ]);

    } catch (\Exception $e) {

        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        \Log::error('❌ Status Error', [
            'error' => $e->getMessage()
        ]);

        return response()->json([
            'status' => 'error',
            'message' => 'Something went wrong'
        ]);
    }
}



    public function getPaymentStatus1($id)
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



    public function fatoorahError1(Request $request)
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

    public function fatoorahError2(Request $request)
{
    try {

        $paymentId = $request->get('paymentId') ?? $request->get('Id');
        dd($paymentId);

        if (!$paymentId) {
            return response()->json(['status' => 'error']);
        }

        // 🔥 convert paymentId → invoiceId
        $mf = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

        $invoiceId = $mf->InvoiceId ?? null;

        if (!$invoiceId) {
            return response()->json(['status' => 'error']);
        }

        $transaction = Transaction::where('invoice_id', $invoiceId)->first();

        if ($transaction && $transaction->status !== 'success') {
            $transaction->update(['status' => 'failed']);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Payment failed'
        ]);

    } catch (\Exception $e) {
        dd($e);

        \Log::error('Error Callback Failed', ['error' => $e->getMessage()]);

        return response()->json(['status' => 'error']);
    }
}

public function fatoorahError(Request $request)
{
    try {

        $paymentId = $request->get('paymentId') ?? $request->get('Id');

        if (!$paymentId) {
            \Log::error('❌ Error Callback: Missing paymentId');
            return response()->json(['status' => 'error']);
        }

        \Log::warning('⚠️ MyFatoorah Error Callback Hit', [
            'paymentId' => $paymentId,
            'request'   => $request->all()
        ]);

        // 🔥 STEP 1: Convert paymentId → invoiceId
        $mf = null;

        try {
            $mf = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');
        } catch (\Exception $e) {
            \Log::error('❌ MF API failed in Error callback', [
                'paymentId' => $paymentId,
                'error'     => $e->getMessage()
            ]);
        }

        $invoiceId = $mf->InvoiceId ?? null;
        $status    = strtolower($mf->InvoiceStatus ?? '');

        if (!$invoiceId) {
            \Log::error('❌ InvoiceId not found in Error callback', [
                'paymentId' => $paymentId
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Invoice not found'
            ]);
        }

        // 🔥 STEP 2: Find transaction
        $transaction = Transaction::where('invoice_id', $invoiceId)->first();

        if (!$transaction) {
            \Log::error('❌ Transaction not found in Error callback', [
                'invoice_id' => $invoiceId
            ]);

            return response()->json(['status' => 'error']);
        }

        DB::beginTransaction();

        // 🔴 STEP 3: Mark as failed ONLY if not already success
        if ($transaction->status !== 'success') {

            $transaction->update(['status' => 'failed']);

            \Log::warning('❌ Payment marked failed', [
                'transaction_id' => $transaction->id,
                'invoice_id'     => $invoiceId,
                'status'         => $status ?: 'unknown',
                'paymentId'      => $paymentId
            ]);
        } else {
            \Log::info('ℹ️ Skipped error update (already success)', [
                'transaction_id' => $transaction->id
            ]);
        }

        DB::commit();

        return response()->json([
            'status'  => 'error',
            'message' => 'Payment failed or cancelled',
            'data'    => [
                'invoice_id' => $invoiceId,
                'status'     => $status
            ]
        ]);

    } catch (\Exception $e) {

        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        \Log::error('❌ Error Callback Exception', [
            'error' => $e->getMessage()
        ]);

        return response()->json(['status' => 'error']);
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
