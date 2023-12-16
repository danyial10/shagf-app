<?php

use Illuminate\Database\Seeder;

class CountryCodesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker\Factory::create();
       
        
            App\Country_code::create([
                
                'country_code' => '+91',
                'status' => 'active',
                'sms_provider_id' => 1,
                'payment_gateway_id' => 1
            ]);
            // App\Country_code::create([
                
            //     'country_code'       => '+971',
            //     'status'  	 => 'active',
                
            // ]);
    }
}
