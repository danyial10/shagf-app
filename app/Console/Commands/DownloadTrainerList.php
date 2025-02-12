<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\ServiceProviderSlot;
use App\Http\Controllers\ServiceProviderController; // Replace with the actual controller

class DownloadTrainerList extends Command
{
    // Command signature
    protected $signature = 'trainer:download-list';
    
    // Description of the command
    protected $description = 'Automatically download trainer list every month';

    public function handle()
    {
        $service_providers = ServiceProviderSlot::with(['serviceProviderProfile', 'orders'])->get();

        foreach ($service_providers as $service_provider) {
            $controller = new ServiceProviderController(); // Replace with actual controller instance
            $controller->downloadTrainerList($service_provider);
        }

        $this->info('Trainer list download task executed successfully.');
    }
}



?>