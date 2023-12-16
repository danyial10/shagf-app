<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('user_types')->truncate();
        
        App\UserType::create([
            'name' => 'super admin',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'admin',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'pos',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'manager',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'driver',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'customer',
            'status' => 'active'
        ]);
        App\UserType::create([
            'name' => 'doctor',
            'status' => 'active'
        ]);
    }
}
