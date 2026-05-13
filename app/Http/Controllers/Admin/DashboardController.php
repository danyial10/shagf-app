<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\User;
use App\Order;
use App\ServiceProviderSlot;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function recentActivities()
    {
        try {

            $activities = collect();

            $latestUser = User::with('userprofile')
                ->where('type', 6)
                ->latest('created_at')
                ->first();

            if ($latestUser) {

                $customerName = optional($latestUser->userprofile)->name ?? 'Customer';

                $activities->push([
                    'type'          => 'signup',
                    'title'         => 'New Customer Signup',
                    'message'       => $customerName . ' joined as a new customer',
                    'customer_name' => $customerName,
                    'time'          => $latestUser->created_at->diffForHumans(),
                    'created_at'    => $latestUser->created_at->timestamp,
                ]);
            }

            $completedSession = ServiceProviderSlot::with('customer.userprofile')
                ->where('status', 'completed')
                ->latest('updated_at')
                ->first();

            if ($completedSession) {

                $customerName = optional(optional($completedSession->customer)->userprofile)->name ?? 'Customer';

                $activities->push([
                    'type'          => 'session_completed',
                    'title'         => 'Session Completed',
                    'message'       => $customerName . ' completed session',
                    'customer_name' => $customerName,
                    'time'          => $completedSession->updated_at->diffForHumans(),
                    'created_at'    => $completedSession->updated_at->timestamp,
                ]);
            }

            $latestPayment = Order::with('user.userprofile')
                ->where('payment_option', 'online-payment')
                ->where('order_status_id', 1)
                ->orderBy('id', 'desc')
                ->first();

            if ($latestPayment) {

                $customerName = optional(optional($latestPayment->user)->userprofile)->name ?? 'Customer';

                $amount = $latestPayment->total_price ?? 0;

                $activities->push([
                    'type'          => 'payment',
                    'title'         => 'Payment Received',
                    'message'       => 'Payment of SAR ' . $amount . ' received from ' . $customerName,
                    'customer_name' => $customerName,
                    'amount'        => $amount,
                    'time'          => $latestPayment->created_at->diffForHumans(),
                    'created_at'    => $latestPayment->created_at->timestamp,
                ]);
            }

            $activities = $activities
                ->sortByDesc('created_at')
                ->values();

            return response()->json([
                'success' => true,
                'message' => 'Recent activities fetched successfully',
                'data'    => $activities
            ]);

        } catch (\Exception $e) {

            Log::error("recentActivities error : " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}