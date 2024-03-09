<?php

use Illuminate\Database\Seeder;

class UsersTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        App\User::create([
            'mobileno' => '9876543210' ,
            'password' => bcrypt('202cb962ac59075b964b07152d234b70'),
            'type' => 6,
            'status' => 'active',
            'country_code_id' =>'1',
        ]);
    }
}
