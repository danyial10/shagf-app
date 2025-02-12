<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ServiceProvider;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use App\Mail\TrainerReportMail;
use App\ServiceProviderSlot;
use Carbon\Carbon;

class SendTrainerReport extends Command
{
    protected $signature = 'trainer:send-report';
    protected $description = 'Send trainer report email after one month automatically';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle1()
    {

        // Fetch trainers who have reports older than 30 days
        $oneMonthAgo = Carbon::now()->subMonth()->toDateString();
        $serviceProviders = ServiceProviderSlot::with('serviceProviderProfile', 'orders')
            ->whereHas('orders', function ($query) use ($oneMonthAgo) {
                $query->whereDate('created_at', '<=', $oneMonthAgo);
            })
            ->get();

        foreach ($serviceProviders as $service_provider) {
            $fileName = 'trainer_data_' . now()->format('Y-m-d_H-i-s') . '.csv';
            $filePath = 'public/' . $fileName; // Path inside storage/app/public/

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

            // Write service provider order details
            foreach ($service_provider->orders as $order) {
                fputcsv($stream, [
                    $order['user_name'],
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
                    '',
                ]);
            }

            // Save CSV to storage
            rewind($stream);
            Storage::disk('public')->put($fileName, stream_get_contents($stream));
            fclose($stream);

            // Email the file if email exists
            if (isset($service_provider->serviceProviderProfile->email)) {
                $email = $service_provider->serviceProviderProfile->email;
                $name = $service_provider->serviceProviderProfile->name ?? 'N/A';
                Mail::to($email)->send(new TrainerReportMail(storage_path('app/public/' . $fileName), $fileName, $email, $name));
            }

            $this->info("Report sent to " . ($service_provider->serviceProviderProfile->email ?? 'N/A'));
        }

        return 0;
    }

     public function handle()
    {
        Log::info('Trainer report generation started.');

        // Get all service providers
        $service_providers = ServiceProvider::with('serviceProviderProfile', 'orders')->get();

        foreach ($service_providers as $service_provider) {
            if (!$service_provider->serviceProviderProfile || empty($service_provider->serviceProviderProfile->email)) {
                Log::warning("Trainer ID {$service_provider->id} has no valid email.");
                continue;
            }

            // Generate CSV file
            $fileName = 'trainer_data_' . Carbon::now()->format('Y-m-d_H-i-s') . '.csv';
            $filePath = 'public/' . $fileName;

            // Open a temporary stream
            $stream = fopen('php://temp', 'w');

            // Write trainer details
            fputcsv($stream, ['Trainer ID:', $service_provider->id, 'Trainer Name:', $service_provider->serviceProviderProfile->name ?? 'N/A']);
            fputcsv($stream, ['', 'Date From:', Carbon::now()->subDays(30)->toDateString(), 'Date To:', Carbon::now()->toDateString()]);
            fputcsv($stream, []); // Blank line

            // Column headers
            fputcsv($stream, ['', 'Free Sessions', '', '', '', '', '', 'Paid Sessions', '', '', '', '']);
            fputcsv($stream, ['Customer', 'Booked', 'Scheduled', 'Delivered', 'Cancelled', 'Rejected', '',
                'Booked', 'Scheduled', 'Delivered', 'Cancelled', 'Rejected']);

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

            // Save CSV to storage
            rewind($stream);
            Storage::disk('public')->put($fileName, stream_get_contents($stream));
            fclose($stream);

            // Send email
            $email = $service_provider->serviceProviderProfile->email;
            $name = $service_provider->serviceProviderProfile->name ?? 'N/A';
            $fileFullPath = storage_path('app/public/' . $fileName);

            Mail::to($email)->send(new TrainerReportMail($fileFullPath, $fileName, $email, $name));

            Log::info("Trainer report sent to: {$email}");
        }

        Log::info('Trainer report generation completed.');
    }


}
