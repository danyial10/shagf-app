<?php

use Illuminate\Database\Seeder;

class PosDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        App\User::create([
            'mobileno' => '8129527289' ,
            'password' => bcrypt('202cb962ac59075b964b07152d234b70'),
            'type' => 3,
            'status' => 'active',
            'country_code_id' =>'1',
        ]);
    }
}
