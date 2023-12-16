<?php

namespace App\Console\Commands;

use App\Branch;
use App\City;
use App\Company;
use App\Country_code;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MigrateBranchesFromIndia extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:branches-india';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'import cities and branches and companies from chicking india db';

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
                    $newCity->country_id = 1;
                    $newCity->title = $city->title;
                    $newCity->longitude = $city->longitude;
                    $newCity->latitude = $city->latitude;
                    $newCity->status = $city->status;
                    $newCity->save();
                }
            }

            $companies = DB::connection('mysql_main')->table('companies')->oldest('id')->where('deleted_at', NULL)->get();
            foreach($companies as $company){
                // Saving company
                if(!Company::where('company_name', $company->company_name)->exists()){
                    $newCompany = new Company();
                    $newCompany->company_name = $company->company_name;
                    $newCompany->unique_id  = $company->unique_id;
                    $newCompany->status  = $company->status;
                    $newCompany->enc_key  = $company->enc_key;
                    $newCompany->is_online_payment_enabled  = $company->is_online_payment_enabled;
                    $newCompany->save();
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
                    $newBranch->currency  = 'INR';
                    $newBranch->image  = 'branch/' . $branch->image;
                    $newBranch->outlet_code  = $branch->outlet_code;

                    $oldCompany = DB::connection('mysql_main')->table('companies')->where('id', $branch->company_id)
                                    ->first();
                    if($oldCompany){
                        $newCompany = Company::where('company_name', $oldCompany->company_name)->first();
                        $newBranch->company_id  = $newCompany->id;
                    }


                    $newBranch->online_payment_enabled  = $branch->online_payment_enabled;
                    $newBranch->save();
                }
            }

            DB::commit();
        }
        catch(\Exception $e){
            DB::rollback();
            Log::error('MigrateBranchesFromIndia', [$e]);
            dd($e);
        }
    }
}
