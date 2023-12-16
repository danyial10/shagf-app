<?php

use Illuminate\Database\Seeder;

class AvailableDayTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        App\AvailableDay::create([
            'day'       => 'Sunday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Monday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Tuesday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Wednesday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Thursday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Friday',
          
        ]);
        App\AvailableDay::create([
            'day'       => 'Saturday',
          
        ]);
        
    }
}
