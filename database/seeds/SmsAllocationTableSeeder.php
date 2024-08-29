<?php

use Illuminate\Database\Seeder;

class SmsAllocationTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       
            App\Sms_allocation::create([
                'sms_allocated'       => '100000000',
                'sms_counter'       => '0',
                
                
            ]);
        }
    
}
