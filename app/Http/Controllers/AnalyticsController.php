<?php

namespace App\Http\Controllers;

use App\LoginPageStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AnalyticsController extends Controller
{
    public function recordImpression(Request $request)
    {
        $request->validate([
            'device_token' => 'required|string',
        ]);

        $deviceToken = $request->device_token;
        $date = now()->toDateString();

        $stat = LoginPageStat::firstOrCreate(
            [
                'device_token' => $deviceToken,
                'device_name' => $request->device_name,
                'user_region' => $request->user_region,
                'date' => $date,
                'banner_id' => null,
            ],
            ['impressions' => 0, 'clicks' => 0]
        );

        $stat->increment('impressions');

        return response()->json([
            'success' => true,
            'message' => 'Login page impression recorded'
        ]);
        
    }
    
    public function recordClick(Request $request)
    {
        $request->validate([
            'device_token' => 'required|string',
            'banner_id' => 'required|integer|exists:banners,id'
        ]);

        $bannerId = $request->banner_id;
        $deviceToken = $request->device_token;
        $date = now()->toDateString();

        $stat = LoginPageStat::firstOrCreate(
            [
                'device_token' => $deviceToken,
                'device_name' => $request->device_name,
                'user_region' => $request->user_region,
                'date' => $date,
                'banner_id' => $bannerId,
            ],
            ['impressions' => 0, 'clicks' => 0]
        );

        $stat->increment('clicks');

        return response()->json([
            'success' => true,
            'message' => 'Banner click recorded'
        ]);
    }
    public function getStats()
    {
        $totalImpressions = LoginPageStat::whereNull('banner_id')->sum('impressions');

        $totalClicks = LoginPageStat::whereNotNull('banner_id')->sum('clicks');

        $perDayDeviceStats = LoginPageStat::select(
            'device_token',
            'date',
            DB::raw('SUM(impressions) as impressions'),
            DB::raw('SUM(clicks) as clicks')
        )
            ->groupBy('device_token', 'date')
            ->orderBy('date', 'desc')
            ->get();

        $deviceTotals = LoginPageStat::select(
            'device_token',
            DB::raw('SUM(impressions) as total_impressions'),
            DB::raw('SUM(clicks) as total_clicks')
        )
            ->groupBy('device_token')
            ->get();

        return response()->json([
            'success' => true,
            'total_impressions' => $totalImpressions,
            'total_clicks' => $totalClicks,
            'per_day_device_stats' => $perDayDeviceStats,
            'device_totals' => $deviceTotals,
        ]);
    }
}