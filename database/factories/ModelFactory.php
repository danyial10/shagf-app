<?php

/*
|--------------------------------------------------------------------------
| Model Factories
|--------------------------------------------------------------------------
|
| Here you may define all of your model factories. Model factories give
| you a convenient way to create models for testing and seeding your
| database. Just tell the factory how a default model should look.
|
*/

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(App\User::class, function (Faker\Generator $faker) {
    static $password;

    return [
        'mobileno' => $faker->unique()->numberBetween(9600000001,9999999999) ,
        'password' => $password ?: $password = bcrypt('202cb962ac59075b964b07152d234b70'),
        'type' => 0,
        'status' => "active",
    ];
});


$factory->define(App\Role::class, function (Faker\Generator $faker) {
    static $password;

    return [
        'mobileno' => $faker->unique()->numberBetween(9600000001,9999999999) ,
        'password' => $password ?: $password = bcrypt('202cb962ac59075b964b07152d234b70'),
        'type' => 0,
        'status' => "active",
    ];
});

