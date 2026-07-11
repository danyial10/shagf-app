<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Jobs\CheckUserLocation;
use App\Jobs\SendEventnotification;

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
        \App\Console\Commands\SendPackageExpiryEmails::class,
        \App\Console\Commands\AutoConfirmSessions::class,
        \App\Console\Commands\AutoDeactivatePromoPackages::class,
         \App\Console\Commands\AutoDeactivateCategory::class,
        \App\Console\Commands\ProcessPromotionalCampaigns::class,
        \App\Console\Commands\PurgeInvalidDeviceTokens::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('emails:send-expiry-alerts')->daily();
        $schedule->job(new SendEventnotification)->daily();
        $schedule->command('trainer:send-report')->daily();
        $schedule->command('autoconfirm:sessions')->cron('0 */6 * * *');
        $schedule->command('packages:auto-deactivate')->everyMinute();
        $schedule->command('category:auto-deactivate')->everyMinute();
        $schedule->command('promo:process-campaigns')->everyMinute()->withoutOverlapping();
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
