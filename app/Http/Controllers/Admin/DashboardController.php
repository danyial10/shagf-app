<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\User;
use App\Order;
use Carbon\Carbon;
use App\ServiceProviderSlot;
use DB;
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

    public function quickStats(Request $request)
    {
        try {

            $startDate = $request->start_date;
            $endDate   = $request->end_date;

            $trainerQuery = User::query();
            $pendingOrderQuery = Order::query();
            $leadQuery = User::query();
            $packageQuery = Order::query();

            if ($startDate && $endDate) {

                $trainerQuery->whereBetween(
                    'created_at',
                    [$startDate . ' 00:00:00', $endDate . ' 23:59:59']
                );

                $pendingOrderQuery->whereBetween(
                    'created_at',
                    [$startDate . ' 00:00:00', $endDate . ' 23:59:59']
                );

                $leadQuery->whereBetween(
                    'created_at',
                    [$startDate . ' 00:00:00', $endDate . ' 23:59:59']
                );

                $packageQuery->whereBetween(
                    'created_at',
                    [$startDate . ' 00:00:00', $endDate . ' 23:59:59']
                );

            } elseif ($startDate) {

                $trainerQuery->whereDate('created_at', '>=', $startDate);
                $pendingOrderQuery->whereDate('created_at', '>=', $startDate);
                $leadQuery->whereDate('created_at', '>=', $startDate);
                $packageQuery->whereDate('created_at', '>=', $startDate);

            } elseif ($endDate) {

                $trainerQuery->whereDate('created_at', '<=', $endDate);
                $pendingOrderQuery->whereDate('created_at', '<=', $endDate);
                $leadQuery->whereDate('created_at', '<=', $endDate);
                $packageQuery->whereDate('created_at', '<=', $endDate);
            }

            $activeTrainers = $trainerQuery
                ->where('type', 7)
                ->where('status', 'active')
                ->count();

            $pendingRequests = $pendingOrderQuery
                ->whereNull('service_provider_id')
                ->where('order_status_id', 1)
                ->count();

            $newLeads = $leadQuery
                ->where('type', 24)
                ->where('status', 'active')
                ->count();

            $totalPackages = $packageQuery
                ->where('order_status_id', 1)
                ->whereDate('expiry_date', '>=', Carbon::today())
                ->count();

            return response()->json([
                'success' => true,
                'message' => 'Quick stats fetched successfully',
                'data' => [
                    [
                        'title' => 'Active Trainers',
                        'count' => $activeTrainers
                    ],
                    [
                        'title' => 'Pending Requests',
                        'count' => $pendingRequests
                    ],
                    [
                        'title' => 'New Leads',
                        'count' => $newLeads
                    ],
                    [
                        'title' => 'Total Packages',
                        'count' => $totalPackages
                    ]
                ]
            ]);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function topTrainers(Request $request)
    {
        try {

            Log::info('topTrainers API Start');

            $month = $request->month ?? Carbon::now()->month;
            $year  = $request->year ?? Carbon::now()->year;

            Log::info('Month and Year', [
                'month' => $month,
                'year'  => $year
            ]);

            // Check total completed sessions
            $completedSessions = ServiceProviderSlot::where('status', 'completed')->count();

            Log::info('Total completed sessions count', [
                'count' => $completedSessions
            ]);

            // Check completed sessions month wise
            $monthlyCompletedSessions = ServiceProviderSlot::where('status', 'completed')
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->count();

            Log::info('Monthly completed sessions count', [
                'count' => $monthlyCompletedSessions
            ]);

            // Main Query
            $topTrainers = ServiceProviderSlot::with([
                'serviceProvider.serviceProviderProfile'
            ])
                ->select(
                    'service_provider_id',
                    DB::raw('COUNT(id) as total_sessions')
                )
                ->whereNotNull('service_provider_id')
                ->where('status', 'completed')
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->groupBy('service_provider_id')
                ->orderByDesc('total_sessions')
                ->take(10)
                ->get();

            Log::info('Top Trainers Raw Data', [
                'data' => $topTrainers->toArray()
            ]);

            $data = $topTrainers->map(function ($trainer, $index) use ($month) {

                Log::info('Single Trainer Data', [
                    'trainer_id' => $trainer->service_provider_id,
                    'total_sessions' => $trainer->total_sessions
                ]);

                $profile = optional($trainer->serviceProvider)->serviceProviderProfile;

                Log::info('Trainer Profile Data', [
                    'profile' => $profile
                ]);

                return [
                    'rank' => $index + 1,
                    'trainer_id' => $trainer->service_provider_id,
                    'trainer_name' => optional($profile)->name ?? '',
                    'sessions_completed' => $trainer->total_sessions,
                    'month' => Carbon::create()->month($month)->format('F'),
                    'rating' => (float) (optional($profile)->rating ?? 0)
                ];
            });

            Log::info('Final Response Data', [
                'data' => $data
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Top trainers fetched successfully',
                'data' => $data
            ], 200);

        } catch (\Exception $e) {

            Log::error('topTrainers API Error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}