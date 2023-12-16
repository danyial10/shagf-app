<?php

use Illuminate\Database\Seeder;

class SettingsPaymentGatewaysTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\SettingsPaymentGateway::updateOrCreate(['name' => \App\SettingsPaymentGateway::STRIPE],[
            'name' => \App\SettingsPaymentGateway::STRIPE,
            'status' => "active",
        ]);

        \App\SettingsPaymentGateway::updateOrCreate(['name'=> \App\SettingsPaymentGateway::FEDERAL_BANK],[
            'name' => \App\SettingsPaymentGateway::FEDERAL_BANK,
            'status' => "active",
        ]);

        \App\SettingsPaymentGateway::updateOrCreate(['name' =>\App\SettingsPaymentGateway::CCAVENUE],[
            'name' => \App\SettingsPaymentGateway::CCAVENUE,
            'status' => "active",
        ]);

        \App\SettingsPaymentGateway::updateOrCreate(['name'=> \App\SettingsPaymentGateway::RAZORPAY],[
            'name' => \App\SettingsPaymentGateway::RAZORPAY,
            'status' => "active",
        ]);
        \App\SettingsPaymentGateway::updateOrCreate(['name'=> \App\SettingsPaymentGateway::NETWORK_PAYMENT],[
            'name' => \App\SettingsPaymentGateway::NETWORK_PAYMENT,
            'status' => "active",
        ]);
        
    }
}
