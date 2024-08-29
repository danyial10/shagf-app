<?php

namespace App\Console\Commands;
use App\Order;
use App\Notification;
use App\Device_token;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class OrderStatusChange extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orderstatus:change';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status of order';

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
        //Log::info('cron started');
        $placedOrders = Order::
            where('expiry_date','<', Carbon::now())
            ->where('order_status_id', 1)
            ->get(); 
        if($placedOrders->isNotEmpty()){
            foreach($placedOrders as $placedOrder){
                $placedOrder->order_status_id = 3;
                $placedOrder->save();
            }
        }
    }
}
