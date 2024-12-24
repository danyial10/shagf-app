<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Jobs\CheckUserLocation;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        'App\Console\Commands\OrderStatusChange',
        // 'App\Console\Commands\PaymentStatusChange',
        // 'App\Console\Commands\CakeStatusChange',
        // 'App\Console\Commands\MigrateFromIndiaDatabase',
        // 'App\Console\Commands\MigrateFromUaeDatabase',
        // 'App\Console\Commands\MigrateBranchesFromIndia',
        // 'App\Console\Commands\MigrateBranchesFromUae',
        // 'App\Console\Commands\UpdateStores',
        // 'App\Console\Commands\UpdateAddressBulk'
         Commands\GetNearestGyms::class,

    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    // protected function schedule(Schedule $schedule)
    // {
    //     // $schedule->command('inspire')
    //     //          ->hourly();

    //     $schedule->command('orderstatus:change')
    //               ->everyMinute();
    //     $schedule->job(new CheckUserLocation)->everyMinute();

    // //     $schedule->command('paymentstatus:change')
    // //                ->everyMinute();

    // //    $schedule->command('cakestatus:change')
    // //               ->everyFiveMinutes();       
    //     // $schedule->command('stores:update')->everyFifteenMinutes();
    //     // $schedule->command('address:update')->everyMinute();
    // }

    protected function schedule(Schedule $schedule)
    {
        $schedule->job(new CheckUserLocation)->everyFifteenMinutes();
    }

    /**
     * Register the Closure based commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        require base_path('routes/console.php');
    }

}
