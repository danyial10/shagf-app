<?php

use App\SettingsModule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('settings_modules')->truncate();

        SettingsModule::create([
            'name' => 'value_plus_card',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'loyalty_points',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'referral_points',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'wallet',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'quickblox',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'store_locator',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'scheduled_delivery',
            'status' => 'active'
        ]);
        SettingsModule::create([
            'name' => 'takeaway',
            'status' => 'active'
        ]);

    }
}
