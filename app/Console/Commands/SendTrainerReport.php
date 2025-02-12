<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Mail\TrainerReportMail;
use App\ServiceProviderSlot;
use Carbon\Carbon;

class SendTrainerReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'trainer:send-report';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate trainer report and send via email daily';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $serviceProviders = ServiceProviderSlot::with(['serviceProviderProfile', 'orders'])->get();

        foreach ($serviceProviders as $serviceProvider) {
            $this->downloadTrainerList($serviceProvider);
        }

        $this->info('Trainer reports sent successfully.');
    }

    public function downloadTrainerList($service_provider)
    {

        $fileName = 'trainer_data_' . now()->format('Y-m-d_H-i-s') . '.csv';
        $filePath = 'public/' . $fileName; // Path inside storage/app/public/

        // Ensure public disk directory exists
        if (!Storage::disk('public')->exists('/')) {
            Storage::disk('public')->makeDirectory('/');
        }

        // Open a temporary stream to write CSV
        $stream = fopen('php://temp', 'w');

        // Write trainer details
        fputcsv($stream, ['Trainer ID:', $service_provider->id, 'Trainer Name:', $service_provider->serviceProviderProfile->name ?? 'N/A']);
        fputcsv($stream, ['', 'Date From:', now()->subDays(30)->toDateString(), 'Date To:', now()->toDateString()]);
        fputcsv($stream, []); // Blank line

        // Column headers
        fputcsv($stream, ['', 'Free Sessions', '', '', '', '', '', 'Paid Sessions', '', '', '', '']);
        fputcsv($stream, ['Customer', 'Booked', 'Scheduled', 'Delivered', 'Cancelled', 'Rejected', '',
            'Booked', 'Scheduled', 'Delivered', 'Cancelled', 'Rejected']);

        // Ensure orders data is iterable
        if (!empty($service_provider->orders) && is_iterable($service_provider->orders)) {
            foreach ($service_provider->orders as $order) {
                fputcsv($stream, [
                    $order['user_name'] ?? 'N/A',
                    $order['free_sessions'] ?? 0,
                    $order['scheduled_free_sessions'] ?? 0,
                    $order['delivered_free_sessions'] ?? 0,
                    $order['cancelled_free_sessions'] ?? 0,
                    $order['rejected_free_sessions'] ?? 0,
                    '',
                    $order['user_count'] ?? 0,
                    $order['scheduled_paid_sessions'] ?? 0,
                    $order['delivered_paid_sessions'] ?? 0,
                    $order['cancelled_paid_sessions'] ?? 0,
                    $order['rejected_paid_sessions'] ?? 0,
                ]);
            }
        } else {
            \Log::warning('Orders data is empty or invalid for service provider ID: ' . $service_provider->id);
        }

        // Save CSV to storage
        rewind($stream);
        Storage::disk('public')->put($fileName, stream_get_contents($stream));
        fclose($stream);

        // Send email if trainer has an email
        if (!empty($service_provider->serviceProviderProfile->email)) {
            $email = $service_provider->serviceProviderProfile->email;
            $name = $service_provider->serviceProviderProfile->name ?? 'N/A';
            // Send email with the attachment
            Mail::to($email)->send(new TrainerReportMail(storage_path('app/public/' . $fileName), $fileName, $email, $name));
        }

        return true;
    }

}
