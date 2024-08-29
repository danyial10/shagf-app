<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
  /**
   * Run the database seeds.
   *
   * @return void
   */
  public function run()
  {
    $this->call(AvailableDayTableSeeder::class);
    $this->call(SettingsTableSeeder::class);
    $this->call(SettingsPaymentGatewaysTableSeeder::class);
    $this->call(SettingsSmsProvidersTableSeeder::class);
    $this->call(CountryCodesTableSeeder::class);
    $this->call(DeliveryScheduleSeeder::class);
    $this->call(UserTypeSeeder::class);
    $this->call(PosDataSeeder::class);

    // admin seed
    $this->call(UsersTableSeeder::class);
  }
}
