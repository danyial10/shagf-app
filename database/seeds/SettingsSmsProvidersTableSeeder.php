<?php

use Illuminate\Database\Seeder;

class SettingsSmsProvidersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\SettingsSmsProvider::create([
            'name' => \App\SettingsSmsProvider::MSG91,
            ]);

        \App\SettingsSmsProvider::create([
            'name' => \App\SettingsSmsProvider::TEXT_LOCAL,
        ]);

        \App\SettingsSmsProvider::create([
            'name' => \App\SettingsSmsProvider::TWILIO,
        ]);

        \App\SettingsSmsProvider::create([
            'name' => \App\SettingsSmsProvider::XPRESS_SMS,
        ]);
    }
}
