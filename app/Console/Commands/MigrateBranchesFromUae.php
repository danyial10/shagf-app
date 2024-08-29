<?php

namespace App\Console\Commands;

use App\Branch;
use App\City;
use App\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MigrateBranchesFromUae extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:branches-uae';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'import cities and branches from chicking uae';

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
        // cities 
        // branches 
        // companies

         // Test database connection
         try {
            DB::connection('mysql_main')->getPdo();
        } catch (\Exception $e) {
            die("Could not connect to the database.  Please check your configuration.");
        }
        
        try{
            $cities = DB::connection('mysql_main')->table('cities')->oldest('id')->where('deleted_at', NULL)->get();

            DB::beginTransaction();
            foreach($cities as $city){
                // Saving city
                if(!City::where('title', $city->title)->exists()){
                    $newCity = new City();
                    $newCity->country_id = 3;
                    $newCity->title = $city->title;
                    $newCity->longitude = $city->longitude;
                    $newCity->latitude = $city->latitude;
                    $newCity->status = $city->status;
                    $newCity->save();
                }
            }

            $branches = DB::connection('mysql_main')->table('branches')->oldest('id')->where('deleted_at', NULL)->get();
            foreach($branches as $branch){
                // Saving city
                if(!Branch::where('title', $branch->title)->exists()){
                    $newBranch = new Branch();
                    $newBranch->title = $branch->title;
                    $newBranch->address = $branch->address;
                    $newBranch->mobile = $branch->mobile;
                    $newBranch->longitude = $branch->longitude;
                    $newBranch->latitude = $branch->latitude;
                    $newBranch->status = $branch->status;

                    $oldCity = DB::connection('mysql_main')->table('cities')->where('id', $branch->city_id)
                                ->first();
                    $newCity = City::where('title', $oldCity->title)->first();
                    $newBranch->city_id  = $newCity->id;

                    $newBranch->opening_time  = '10:00:00';
                    $newBranch->closing_time  = '23:00:00';
                    $newBranch->online_payment  = 'yes';
                    $newBranch->cod  = 'yes';
                    $newBranch->pickup  = 'yes';
                    $newBranch->shop_closed  = 'no';
                    $newBranch->currency  = 'AED';
                    $newBranch->image  = 'branch/' . $branch->image;
                    $newBranch->outlet_code  = $branch->outlet_code;
                    $newBranch->company_id  = 1;
                    $newBranch->online_payment_enabled  = 1;
                    $newBranch->save();
                }
            }

            DB::commit();
        }
        catch(\Exception $e){
            DB::rollback();
            Log::error('MigrateBranchesFromUae', [$e]);
            dd($e);
        }
    }
}
