<?php

namespace App\Console\Commands;

use App\User_address;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateAddressBulk extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'address:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update address from lat lng';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $addresses = User_address::whereNull('address')->take(50)->get();
        foreach($addresses as $address) {
            $url = "https://geocode.maps.co/reverse?lat=" . $address->latitude . "&lon=" . $address->longitude;

            // init the resource
            $ch = curl_init();
            curl_setopt_array($ch, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => false
            ));
    
    
            //Ignore SSL certificate verification
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    
    
            //get response
            $result = curl_exec($ch);
            $result = json_decode($result);
            if(isset($result->display_name)) {
                Log::info("update address curl success" . $url , [$result->display_name]);
                $address->address = $result->display_name;
                $address->save();
            }
            
            //Print error if any
            if (curl_errno($ch)) {
                Log::info("update address curl error" , [curl_error($ch)]);
            }
    
            curl_close($ch);
        }
    }
}
