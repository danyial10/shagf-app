<?php

namespace App\Http\Controllers\Admin;

use App\Cake;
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

            $month = $request->month ?? Carbon::now()->month;
            $year  = $request->year ?? Carbon::now()->year;

            // Check total completed sessions
            $completedSessions = ServiceProviderSlot::where('status', 'completed')->count();

            // Check completed sessions month wise
            $monthlyCompletedSessions = ServiceProviderSlot::where('status', 'completed')
                ->whereMonth('date', $month)
                ->whereYear('date', $year)
                ->count();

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
                ->take(5)
                ->get();

            $data = $topTrainers->map(function ($trainer, $index) use ($month) {
                $profile = optional($trainer->serviceProvider)->serviceProviderProfile;

                return [
                    'rank' => $index + 1,
                    'trainer_id' => $trainer->service_provider_id,
                    'trainer_name' => optional($profile)->name ?? '',
                    'sessions_completed' => $trainer->total_sessions,
                    'month' => Carbon::create()->month($month)->format('F')
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Top trainers fetched successfully',
                'data' => $data
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function revenueOverview(Request $request)
    {
        try {
            $year = $request->year ?? Carbon::now()->year;
            $months = range(1, 12);

            $revenueData = [];
            $sessionData = [];

            foreach ($months as $month) {

                $revenue = Order::where('order_status_id', 1)
                    ->where('payment_option', 'online-payment')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $month)
                    ->sum('total_price');

                $sessions = ServiceProviderSlot::where('status', 'completed')
                    ->whereYear('created_at', $year)
                    ->whereMonth('created_at', $month)
                    ->count();

                $revenueData[] = (float) $revenue;
                $sessionData[] = (int) $sessions;
            }

            $response = [
                'labels' => ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],
                'revenue' => $revenueData,
                'sessions' => $sessionData
            ];

            return response()->json([
                'success' => true,
                'message' => 'Revenue overview fetched successfully',
                'data' => $response
            ]);

        } catch (\Exception $e) {

            Log::error('Revenue Overview Error', [
                'message' => $e->getMessage(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
    public function salemanage()
    {
        $currentMonth = Carbon::now();

        // Total sales (successful) in current month
        $sales = Order::whereIn('payment_status_id', [2, 7])
            ->whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->count();

        // Total payment (successful) in current month
        $totalPayment = Order::whereIn('payment_status_id', [2, 7])
            ->whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->sum('actual_total');

        // Pending payments in current month
        $pendingSale = Order::whereIn('payment_status_id', [0, 1])
            ->whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year)
            ->sum('actual_total');

        // Average sale (successful) in current month
        $avgSale = $sales > 0 ? round($totalPayment / $sales, 2) : 0;

        return response()->json([
            'status' => 200,
            'message' => 'Sales Data fetched successfully',
            'data' => [
                'total_sales'     => $sales,
                'total_payment'   => (float) $totalPayment,
                'pending_payment' => (float) $pendingSale,
                'avg_sale'        => (float) $avgSale,
            ]
        ], 200);
    }

    public function customermanage()
    {
        $user = User::where('status','active')->where('type',6)->count();
        $pendinguser = User::where('status','inactive')->where('type',6)->count();
        $totaluser = User::where('type',6)->count();
        $thismonthusers = User::where('type', 6)
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)->count();

        return response()->json([
            'status' => 200,
            'message' => 'Customer Data fetched successfully',
            'data' => [
                'total_users' => $totaluser,
                'active_users' => $user,
                'pending_users' => $pendinguser,
                'current_month' => $thismonthusers,
            ]
        ], 200);
    }

    public function sessionmanage()
    {
        $completedsessions = ServiceProviderSlot::whereIn('status',['confirmed','completed'])->count();

        $todaysessions = ServiceProviderSlot::where('status','scheduled')
            ->whereDate('date', Carbon::today())->count();

        $activesessions = ServiceProviderSlot::where('status','scheduled')->count();

        $avgduration = ServiceProviderSlot::whereIn('status', ['confirmed', 'completed'])
            ->avg('session_duration_minutes');


        return response()->json([
            'status' => 200,
            'message' => 'Sessions Data fetched successfully',
            'data' => [
                'completed_sessions' => $completedsessions,
                'today_sessions' => $todaysessions,
                'active_sessions' => $activesessions,
                'avg_duration' => $avgduration,
            ]
        ], 200);
    }
    public function dashboard(Request $request)
    {
        $startDate = $request->start_date;
        $endDate = $request->end_date;

        $userQuery = User::where('type', 6);
        $trainerQuery = User::where('type', 7);
        $orderQuery = Order::query();
        $slotQuery = ServiceProviderSlot::query();
        $cakeQuery = Cake::query();

        // Date filter
        if ($startDate && $endDate) {
            $userQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $trainerQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $orderQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $slotQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $cakeQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        } elseif ($startDate) {
            $userQuery->whereDate('created_at', '>=', $startDate);
            $trainerQuery->whereDate('created_at', '>=', $startDate);
            $orderQuery->whereDate('created_at', '>=', $startDate);
            $slotQuery->whereDate('created_at', '>=', $startDate);
            $cakeQuery->whereDate('created_at', '>=', $startDate);
        } elseif ($endDate) {
            $userQuery->whereDate('created_at', '<=', $endDate);
            $trainerQuery->whereDate('created_at', '<=', $endDate);
            $orderQuery->whereDate('created_at', '<=', $endDate);
            $slotQuery->whereDate('created_at', '<=', $endDate);
            $cakeQuery->whereDate('created_at', '<=', $endDate);
        }

        $user = (clone $userQuery)->where('status', 'active')->count();

        $pendinguser = (clone $userQuery)->where('status', 'verified')->count();

        $trainer = (clone $trainerQuery)->where('status', 'active')->count();

        // ✅ TOTAL SALES (WITH FILTER)
        $sales = (clone $orderQuery)
            ->where('order_status_id', 1)
            ->whereIn('payment_status_id', [2, 7])
            ->count();

        $sessions = (clone $slotQuery)
            ->whereIn('status', ['scheduled'])
            ->count();

        // ✅ FREE PACKAGE (WITH FILTER)
        $freeTrialSessionOrders = (clone $orderQuery)
            ->where('package_id', 384)
            ->count();

        $freesessionCompleted = (clone $slotQuery)
            ->whereIn('status', ['completed', 'confirmed'])
            ->whereHas('order', function ($q) {
                $q->where('package_id', 384);
            })
            ->count();

        // ✅ EXPIRED SALES (WITH FILTER)
        $expiredSales = (clone $orderQuery)
            ->where('order_status_id', 1)
            ->whereIn('payment_status_id', [2, 7])
            ->where('payment_option', '!=', 'Free')
            ->where('expiry_date', '<=', Carbon::now())
            ->count();

        $totalpayment = (clone $orderQuery)
            ->where('order_status_id', 1)
            ->whereIn('payment_status_id', [2, 7])
            ->sum('total_price');

        $totalpackages = (clone $cakeQuery)
            ->where('status', 'active')
            ->count();

        // ✅ ACTIVE SALES (WITH FILTER)
//        $activeSales = (clone $orderQuery)
//            ->where('order_status_id', 1)
//            ->whereIn('payment_status_id', [2, 7])
//            ->where('expiry_date', '>=', Carbon::now())
//            ->count();
        $activeSales = (clone $orderQuery)
            ->where('order_status_id', 1)
            ->whereIn('payment_status_id', [2, 7])
            ->where('expiry_date', '>=', Carbon::now())
            ->when($startDate && $endDate, function ($q) use ($startDate, $endDate) {
                $q->whereBetween('date_of_purchase', [
                    $startDate . ' 00:00:00',
                    $endDate . ' 23:59:59'
                ]);
            })
            ->when($startDate && !$endDate, function ($q) use ($startDate) {
                $q->whereDate('date_of_purchase', '>=', $startDate);
            })
            ->when(!$startDate && $endDate, function ($q) use ($endDate) {
                $q->whereDate('date_of_purchase', '<=', $endDate);
            })
            ->count();
        $pendingRequests = (clone $orderQuery)
            ->where('order_status_id', 1)
            ->where('payment_status_id', 1)
            ->where('payment_option', '!=', 'Free')
            ->whereNull('service_provider_id')
            ->count();

        return response()->json([
            'status' => 200,
            'message' => 'Dashboard data fetched successfully',
            'data' => [
                'active_users' => $user,
                'pending_users' => $pendinguser,
                'active_trainer' => $trainer,
                'total_sales' => $sales,
                'total_sessions' => $sessions,
                'total_payment' => (float) $totalpayment,
                'total_package' => $totalpackages,
                'free_package' => $freeTrialSessionOrders,
                'free_session_completed' => $freesessionCompleted,
                'expire_sale' => $expiredSales,
                'active_sale' => $activeSales,
                'pending_requests' => $pendingRequests,
            ]
        ], 200);
    }
    public function dashboard11(Request $request)
    {
        $startDate = $request->start_date;
        $endDate = $request->end_date;

        $userQuery = User::where('type', 6);
        $trainerQuery = User::where('type', 7);
        $orderQuery = Order::query();
        $slotQuery = ServiceProviderSlot::query();
        $cakeQuery = Cake::query();

        // Date filter
        if ($startDate && $endDate) {
            $userQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $trainerQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $orderQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $slotQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            $cakeQuery->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        } elseif ($startDate) {
            $userQuery->whereDate('created_at', '>=', $startDate);
            $trainerQuery->whereDate('created_at', '>=', $startDate);
            $orderQuery->whereDate('created_at', '>=', $startDate);
            $slotQuery->whereDate('created_at', '>=', $startDate);
            $cakeQuery->whereDate('created_at', '>=', $startDate);
        } elseif ($endDate) {
            $userQuery->whereDate('created_at', '<=', $endDate);
            $trainerQuery->whereDate('created_at', '<=', $endDate);
            $orderQuery->whereDate('created_at', '<=', $endDate);
            $slotQuery->whereDate('created_at', '<=', $endDate);
            $cakeQuery->whereDate('created_at', '<=', $endDate);
        }

        $user = (clone $userQuery)->where('status', 'active')->count();

        $pendinguser = (clone $userQuery)->where('status', 'verified')->count();

        $trainer = (clone $trainerQuery)->where('status', 'active')->count();

        $sales = (clone $orderQuery)
            ->whereIn('payment_status_id', [2, 7])
            ->count();

        $sessions = (clone $slotQuery)
            ->whereIn('status', ['scheduled'])
            ->count();

        $freeTrialSessionOrders = (clone $orderQuery)
            ->where('package_id', 384)
            ->count();

        $freesessionCompleted = (clone $slotQuery)
            ->whereIn('status', ['completed', 'confirmed'])
            ->whereHas('order', function ($q) {
                $q->where('package_id', 384);
            })
            ->count();

        $expiredSales = (clone $orderQuery)
            ->whereIn('payment_status_id', [2, 7])
            ->where('expiry_date', '<=', Carbon::now())
            ->count();

        $totalpayment = (clone $orderQuery)
            ->whereIn('payment_status_id', [2, 7])
            ->sum('total_price');

        $totalpackages = (clone $cakeQuery)
            ->where('status', 'active')
            ->count();

        $activeSales = (clone $orderQuery)
            ->whereIn('payment_status_id', [2, 7])
            ->where('expiry_date', '>=', Carbon::now())
            ->count();

        return response()->json([
            'status' => 200,
            'message' => 'Dashboard data fetched successfully',
            'data' => [
                'active_users' => $user,
                'pending_users' => $pendinguser,
                'active_trainer' => $trainer,
                'total_sales' => $sales,
                'total_sessions' => $sessions,
                'total_payment' => (float) $totalpayment,
                'total_package' => $totalpackages,
                'free_package' => $freeTrialSessionOrders,
                'free_session_completed' => $freesessionCompleted,
                'expire_sale' => $expiredSales,
                'active_sale' => $activeSales,
                'active_member' => $activeSales,
            ]
        ], 200);
    }
}