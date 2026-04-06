<?php

namespace App\Http\Controllers;

use App\LoginPageStat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class AnalyticsController extends ApiBaseController
{
    public function recordImpression(Request $request)
    {
        $request->validate([
            'device_id' => 'required|string',
        ]);

        $date = now()->toDateString();

        $stat = LoginPageStat::firstOrCreate(
            [
                'device_id' => $request->device_id,
                'guest_id' => $request->guest_id,
                'device_name' => $request->device_name,
                'user_region' => $request->user_region,
                'date' => $date,
                'banner_id' => null,
                'brand' => $request->brand,
                'system_name' => $request->system_name,
                'system_version' => $request->system_version,
                'manufacturer' => $request->manufacturer,
                'is_emulator' => $request->is_emulator,
                'unique_id' => $request->unique_id,
                'app_version' => $request->app_version,
                'build_number' => $request->build_number,
                'readable_version' => $request->readable_version,
                'screen' => $request->screen

            ],
            ['impressions' => 0, 'clicks' => 0]
        );

        $stat->increment('impressions');
        return  $this->sendOk(null, 'Login page impression recorded', '200');

        // return response()->json([
        //     'success' => true,
        //     'message' => 'Login page impression recorded'
        // ]);

    }
    
    public function recordClick(Request $request)
    {
        $request->validate([
            'device_id' => 'required|string',
            'banner_id' => 'required|integer|exists:banners,id'
            
        ]);

      
        $date = now()->toDateString();

        $stat = LoginPageStat::firstOrCreate(
            [
                'device_id'=>$request->device_id,
                'guest_id' => $request->guest_id,
                'device_name' => $request->device_name,
                'user_region' => $request->user_region,
                'date' => $date,
                'banner_id' => $request->banner_id,
                'brand'=>$request->brand,
                'system_name'=>$request->system_name,
                'system_version'=>$request->system_version,
                'manufacturer'=>$request->manufacturer,
                'is_emulator'=>$request->is_emulator,
                'unique_id'=>$request->unique_id,
                'app_version'=>$request->app_version,
                'build_number'=>$request->build_number,
                'readable_version'=>$request->readable_version,
                'screen' => $request->screen,



            ],
            ['impressions' => 0, 'clicks' => 0]
        );

        $stat->increment('clicks');
        return  $this->sendOk(null, 'Banner click recorded', '200');
        // return response()->json([
        //     'success' => true,
        //     'message' => 'Banner click recorded'
        // ]);
    }
    public function getStats()
    {
        $totalImpressions = LoginPageStat::whereNull('banner_id')->sum('impressions');

        $totalClicks = LoginPageStat::whereNotNull('banner_id')->sum('clicks');

        $perDayDeviceStats = LoginPageStat::select(
            'id',
            'device_id',
            'device_name',
            'date',
            'manufacturer',
            'is_emulator',
            'unique_id',
            'guest_id',
            'app_version',
            'build_number',
            'readable_version',
            'screen',
            
            DB::raw('SUM(impressions) as impressions'),
            DB::raw('SUM(clicks) as clicks')
        )
            ->groupBy('device_id', 'date')
            ->orderBy('date', 'desc')
            ->get();

        $deviceTotals = LoginPageStat::select(
            'id',
            'device_id',
            'device_name',
            'date',
            'manufacturer',
            'is_emulator',
            'unique_id',
            'guest_id',
            'app_version',
            'build_number',
            'readable_version',
            'screen',
            DB::raw('SUM(impressions) as total_impressions'),
            DB::raw('SUM(clicks) as total_clicks')
        )
            ->groupBy('device_id')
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