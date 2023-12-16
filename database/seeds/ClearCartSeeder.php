<?php

use App\CartAddon;
use App\CartItem;
use App\CartItemAttribute;
use App\CartNew;
use Illuminate\Database\Seeder;

class ClearCartSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        CartNew::truncate();
        CartAddon::truncate();
        CartItem::truncate();
        CartItemAttribute::truncate();
    }
}
