<?php

namespace App\Services;

use App\Wallet;
use App\Transaction;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function credit(Wallet $wallet, float $amount, ?string $description = null): Transaction
    {
        return DB::transaction(function () use ($wallet, $amount, $description) {
            // Update wallet balance
            $wallet->balance += $amount;
            $wallet->save();

            // Create a transaction record
            return $wallet->transactions()->create([
                'amount' => $amount,
                'type' => 'credit',
                'description' => $description,
            ]);
        });
    }

    public function debit(Wallet $wallet, float $amount, ?string $description = null): Transaction
    {
        return DB::transaction(function () use ($wallet, $amount, $description) {
            if ($wallet->balance < $amount) {
                throw new Exception('Insufficient balance');
            }

            // Update balance
            $wallet->balance -= $amount;
            $wallet->save();

            // Create transaction
            return $wallet->transactions()->create([
                'amount' => $amount,
                'type' => 'debit',
                'description' => $description,
            ]);
        });
    }
}