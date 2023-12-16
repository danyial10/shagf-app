<?php

namespace App\Console\Commands;
use Illuminate\Support\Facades\Log;
use App\Cake;
use App\ProductAddon;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CakeStatusChange extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cakestatus:change';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Change the status of cake';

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
        $cakes=Cake::where('status','active')->get();
         foreach( $cakes as  $cake){
             $product_add_ons=ProductAddon::where('cake_id',$cake->id)->get();
          
             $i=0;
              if(count($product_add_ons)>0){
                //  Log::info("product_add_ons count",[count($product_add_ons)]);
              
                 foreach(  $product_add_ons as   $product_add_on){
                    // Log::info("product_add_ons id",[$product_add_on->id]);
                    // Log::info("product_status",[$product_add_on->status]);

                     if(  $product_add_on->status=='inactive'){
                         $i++;
  
                     }
     
                 }
                //  Log::info("countd",[$i]);

                 ///change status of cake
                 if(count($product_add_ons)==$i){
                     $cake->status='inactive';
                     $cake->save();
     
                 }
                }
     
         }

    }
}
