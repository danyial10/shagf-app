<?php

namespace App\Console\Commands;

use App\Branch;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class UpdateStores extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stores:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $this->info("Checking store times...");
        
        $branches = Branch::where('status', 'active')->with(['city', 'city.country'])->get();
        
        $data = [];
        foreach($branches as $branch) {
            $current_timestamp = Carbon::now()->timestamp;
            $t = Carbon::now()->setTimezone($branch->city->country->time_zone);
            $t =$t->toTimeString();
            $branch_open = $branch->opening_time;
            $branch_close = $branch->closing_time;
            
            if ($t > $branch_open && $t < $branch_close)
            {
               //Log::info('store cron - open', [$t, $branch_open, $branch_close]);
               $branch->shop_closed = "no";
            } else {
                //Log::info('store cron - close', [$t, $branch_open, $branch_close]);
                $branch->shop_closed = "yes";
            }
            $branch->save();
        }
        
        
        $this->info("store updated!");
    }
}
