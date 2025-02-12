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
         \App\Console\Commands\SendTrainerReport::class,
          \App\Console\Commands\DownloadTrainerList::class,

    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
    //     // $schedule->command('inspire')
    //     //          ->hourly();

        // $schedule->command('orderstatus:change')
        //           ->everyMinute();
        $schedule->job(new CheckUserLocation)->everyMinute();
        $schedule->command('email:send-trainer-report')->monthly();
        $schedule->command('trainer:download-list')->monthlyOn(1, '00:00');
         $schedule->command('trainer:send-report')->monthlyOn(1, '00:00');

    // //     $schedule->command('paymentstatus:change')
    // //                ->everyMinute();

    // //    $schedule->command('cakestatus:change')
    // //               ->everyFiveMinutes();       
    //     // $schedule->command('stores:update')->everyFifteenMinutes();
    //     // $schedule->command('address:update')->everyMinute();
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
