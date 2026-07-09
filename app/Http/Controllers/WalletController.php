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
use Illuminate\Support\Facades\URL;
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
        Log::info("wallet credit start");

        $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $user = $request->user();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );

        $profile = User_profile::where('user_id', $user->id)->first();

        try {

            // 🔥 SAME PATTERN AS ORDER
            $referenceId = 'WALLET_' . $user->id . '_' . time();

            // 🔥 create pending transaction
            $transaction = Transaction::create([
                'user_id'      => $user->id,
                'wallet_id'    => $wallet->id,
                'amount'       => $request->amount,
                'type'         => 'credit',
                'status'       => 'pending',
                'description'  => 'wallet topup',
                'reference_id' => $referenceId,
            ]);

            $countryCode = str_replace('+', '', $user->countrycode->country_code ?? '966');

            $data = [
                'CustomerName'       => $profile->name ?? $user->name,
                'InvoiceValue'       => (float) $request->amount,
                'DisplayCurrencyIso' => 'SAR',
                'CustomerEmail'      => $user->email,
                'CallBackUrl' => URL::secure('wallet/fatoorah/callback'),
                'ErrorUrl'    => URL::secure('wallet/fatoorah/callback'),

                'MobileCountryCode'  => $countryCode,
                'CustomerMobile'     => $user->mobileno,

                'Language'           => 'en',

                // 🔥 CRITICAL (SAME AS ORDER SYSTEM)
                'CustomerReference'  => $referenceId,
            ];

            Log::info('wallet getPayLoadData', [$data]);

            $response = $this->mfObj->getInvoiceURL($data, 0);

            Log::info('wallet getInvoiceURL', [$response]);

            if (!isset($response['invoiceURL'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice URL missing'
                ], 400);
            }

            $transaction->update([
                'invoice_id'  => $response['invoiceId'] ?? null,
                'payment_url' => $response['invoiceURL'] ?? null,
            ]);

            return response()->json([
                'status'       => 'ok',
                'data' => [
                    'payment_url'  => $response['invoiceURL'],
                    'reference_id' => $referenceId,
                ],
            ]);

        } catch (\Exception $e) {

            Log::error('wallet credit error', [$e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ]);
        }
    }

    public function fatoorahCallback(Request $request)
    {
        Log::info("wallet callback hit", [$request->all()]);

        try {

            $paymentId = $request->paymentId ?? $request->PaymentId;

            Log::info("wallet paymentId", [$paymentId]);

            if (!$paymentId) {
                return redirect(URL::secure('fatoorah/cancelled'));
            }

            // SAME AS PACKAGE FLOW
            $data = $this->mfObj->getPaymentStatus($paymentId, 'PaymentId');

            Log::info('wallet getPaymentStatus', [(array)$data]);

            return $this->handle($data);

        } catch (\Exception $e) {

            Log::error('wallet callback error', [$e->getMessage()]);

            return redirect(URL::secure('fatoorah/cancelled'));
        }
    }

    public function handle($data)
    {
        if (!$data) {
            Log::info("wallet empty callback");
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $referenceId = $data->CustomerReference ?? null;
        $invoiceId   = $data->InvoiceId ?? null;
        $status      = strtolower($data->InvoiceStatus ?? '');

        Log::info("wallet handle", [$referenceId, $status]);

        $transaction = Transaction::where('reference_id', $referenceId)->first();

        if (!$transaction) {
            Log::info("wallet transaction not found");
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        $wallet = Wallet::find($transaction->wallet_id);

        if (!$wallet) {
            return redirect(URL::secure('fatoorah/cancelled'));
        }

        // prevent duplicate processing
        if ($transaction->status === 'success') {
            Log::info("wallet already processed");
            return redirect(URL::secure('fatoorah/success'));
        }

        DB::beginTransaction();

        try {

            if ($status === 'paid') {

                $amount = $transaction->amount ?? $data->InvoiceValue ?? 0;

                if ($amount <= 0) {
                    throw new \Exception('Invalid amount');
                }

                $transaction->update([
                    'status'     => 'success',
                    'payment_id' => $invoiceId,
                    'amount'     => $amount
                ]);

                $wallet = Wallet::where('id', $transaction->wallet_id)
                    ->lockForUpdate()
                    ->first();

                $wallet->increment('balance', $amount);

                DB::commit();

                Log::info("wallet credited success", [$amount]);

                return redirect(URL::secure('fatoorah/success'));
            }

            if (in_array($status, ['failed', 'expired', 'cancelled'])) {

                $transaction->update([
                    'status' => 'failed',
                    'payment_id' => $invoiceId
                ]);

                DB::commit();

                return redirect(URL::secure('fatoorah/cancelled'));
            }

            DB::commit();

            return redirect(URL::secure('fatoorah/cancelled'));

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('wallet handle error', [$e->getMessage()]);

            return redirect(URL::secure('fatoorah/cancelled'));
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


    public function adminwallethistroy($id)
    {
        $data = Transaction::where('user_id',$id)->get();

        return  $this->sendOk($data,'Wallet Histroy fetched Successfully','309');

    }

    public function walletcredit(Request $request, $id)
    {
        $user = JWTAuth::parseToken()->authenticate();
        $usertype = UserType::where('id', $user->id)->first();

        // Check if the record doesn't exist, or if the role name is not 'super-admin'
        if (!$usertype || $usertype->name !== 'super admin') 
        { 
            return $this->sendNotOk("You don't have permission to access this module.", '302');
        }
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
}

?>
