<?php

use Illuminate\Database\Seeder;

class SettingsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker\Factory::create();

        App\Settings::create([
            'attribute_name'       => 'Delivery Charge',
            'attribute_value'       => '0',


         ]);
        App\Settings::create([
            'attribute_name'       => 'Call_us',
            'attribute_value'       => '123456789',


        ]);
        App\Settings::create([
            'attribute_name'       => 'Terms',
            'attribute_value'       => $faker->text,


        ]);

        App\Settings::create([
            'attribute_name'       => 'Privacy Policy',
            'attribute_value'       => $faker->text,


        ]);

        App\Settings::create([
            'attribute_name'       => 'Refund Policy',
            'attribute_value'       => $faker->text,


        ]);

        App\Settings::create([
            'attribute_name'       => 'Cancel Policy',
            'attribute_value'       => $faker->text,


        ]);

        App\Settings::create([
            'attribute_name'       => 'Ship and Delivery Policy',
            'attribute_value'       => $faker->text,


        ]);
        App\Settings::create([
            'attribute_name'       => 'Contact_us',
            'attribute_value'       => '600 59 59 58',


        ]);
        App\Settings::create([
            'attribute_name'       => 'about_us',
            'attribute_value'       => $faker->text,


        ]);
        App\Settings::create([
            'attribute_name'       => 'about_us_image',
            'attribute_value'       => 'about.jpg',


        ]);
         App\Settings::create([
            'attribute_name'       => 'design_charge',
            'attribute_value'       => '50',


        ]);

        App\Settings::create([
            'attribute_name'       => 'opening_time',
            'attribute_value'       => '09:00',


        ]);

        App\Settings::create([
            'attribute_name'       => 'closing_time',
            'attribute_value'       => '08:00',


        ]);

        App\Settings::create([
            'attribute_name'       => 'opening_time_section',
            'attribute_value'       => 'AM',


        ]);

        App\Settings::create([
            'attribute_name'       => 'closing_time_section',
            'attribute_value'       => 'PM',


        ]);



         App\Settings::create([
            'attribute_name'       => 'minimum_order_amount',
            'attribute_value'       => '10',


        ]);
        App\Settings::create([
            'attribute_name'       => 'play_store_link',
            'attribute_value'       => 'https://play.google.com/store',


        ]);
        App\Settings::create([
            'attribute_name'       => 'app_store_link',
            'attribute_value'       => 'https://www.apple.com/in/ios/app-store',


        ]);


          App\Settings::create([
            'attribute_name'       => 'android app version',
            'attribute_value'       => '1.0.70',


        ]);

        App\Settings::create([
            'attribute_name'       => 'android app version priority',
            'attribute_value'       => 'critical',


        ]);

        App\Settings::create([
            'attribute_name'       => 'ios app version',
            'attribute_value'       => '1.0.46',


        ]);

        App\Settings::create([
            'attribute_name'       => 'ios app version priority',
            'attribute_value'       => 'minor',


        ]);


          App\Settings::create([
            'attribute_name'       => 'delivery no of days',
            'attribute_value'       => '3',
        
        
        ]);

        App\Settings::create([
          'attribute_name'       => 'instant_delivery_charge',
          'attribute_value'       => '3',
      ]);

    }
}
