<?php

use Illuminate\Database\Seeder;

class PaymentStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        App\PaymentStatus::create([
            'title'       => 'Pending',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Success',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Failure',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Aborted',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Invalid',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Security Error',
          
        ]);
        App\PaymentStatus::create([
            'title'       => 'Cash on Delivery',
          
        ]);
           
            
           

           
            
    }
}
