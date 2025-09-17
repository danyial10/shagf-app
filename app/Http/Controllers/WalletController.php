<?php

namespace App\Http\Controllers;
use App\Http\Controllers\ApiBaseController as ApiBaseController;

use App\Http\Controllers;
use App\Services\WalletService;
use Illuminate\Http\Request;
use App\Exceptions\InsufficientBalanceException;

class WalletController extends ApiBaseController
{
    protected $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    // Get wallet balance
    public function showwallet(Request $request)
    {
        $wallet = $request->user()->wallet;
        return response()->json([
            'message' => 'Wallet fetched successfully',
            'balance' => $wallet ? $wallet->balance : 0,
        ]);
    }

    // Credit wallet
    public function credit(Request $request)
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
    public function debit(Request $request)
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