<?php

use Illuminate\Database\Seeder;

class DeliveryScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        App\DeliverySchedule::create([
            'from'       => '9:00 AM',
            'to'       => "12:00 PM",
           
            
        ]);

        App\DeliverySchedule::create([
            'from'       => '12:00 PM',
            'to'       => "03:00 PM",
           
            
        ]);

        App\DeliverySchedule::create([
            'from'       => '03:00 PM',
            'to'       => "06:00 PM",
           
            
        ]);
    }
}
