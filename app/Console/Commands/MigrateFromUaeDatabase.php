<?php

namespace App\Console\Commands;

use App\Cake;
use App\Cake_category;
use App\CommonAddon;
use App\CommonAttribute;
use App\CommonAttributeValue;
use App\CommonItem;
use App\ProductAddon;
use App\ProductItem;
use App\ProductItemAttribute;
use App\ProductItemAttributeValue;
use App\ProductProductCategory;
use App\AvailableDaysCake;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class MigrateFromUaeDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:products-uae';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import products from secondary db';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        // Test database connection
        try {
            DB::connection('mysql_main')->getPdo();
        } catch (\Exception $e) {
            die("Could not connect to the database.  Please check your configuration.");
        }
        
        try{
            $cakes = DB::connection('mysql_main')->table('cakes')->oldest('id')->where('deleted_at', NULL)->get();

            DB::beginTransaction();
            foreach($cakes as $oldcake){
                // Saving Cake
                $newCake = new Cake();
                $newCake->title = $oldcake->title;
                $newCake->image = 'images/cakes/' . $oldcake->image;
                $newCake->description = $oldcake->description;
                $newCake->ingredients = $oldcake->ingredients;
                $newCake->status = $oldcake->status;

                // Saving cake category to cake_categories
                $oldCakeCategory = DB::connection('mysql_main')->table('cake_categories')->where('id', $oldcake->cake_category_id)->first();
                if($oldCakeCategory){
                    $newCakeCategory = Cake_category::firstOrCreate([
                        'title' => $oldCakeCategory->title,
                         'country_code_id' => 3
                    ],[
                        'title' => $oldCakeCategory->title,
                        'image' => $oldCakeCategory->image,
                        'status' => $oldCakeCategory->status,
                        'sorting_order' => $oldCakeCategory->sorting_order,
                        'country_code_id' => 3
                    ]);
                }
                $newCake->is_popular = $oldcake->is_popular;
                $newCake->price = $oldcake->price;
                $newCake->code = $oldcake->code;
                $newCake->available_from = $oldcake->available_from;
                $newCake->available_to = $oldcake->available_to;
                $newCake->from_time = $oldcake->from_time;
                $newCake->to_time = $oldcake->to_time;
                $newCake->from_time_section = $oldcake->from_time_section;
                $newCake->to_time_section = $oldcake->to_time_section;
                $newCake->type = 'Combo';
                $newCake->vat = 0.00;
                $newCake->country_code_id = 3; // 3 is for UAE
                $newCake->save();
                
                // saving available dates
                $oldAvailableDaysCakes = DB::connection('mysql_main')->table('available_days_cakes')->where('cake_id', $oldcake->id)->get();
                foreach($oldAvailableDaysCakes as $oldAvailableDaysCake){
                    $newAvailableDaysCake = new AvailableDaysCake();
                    $newAvailableDaysCake->available_day_id = $oldAvailableDaysCake->available_day_id;
                    $newAvailableDaysCake->cake_id = $newCake->id;
                    $newAvailableDaysCake->save();
                }

                // Saving to product_product_categories
                $newProductCategory = new ProductProductCategory();
                $newProductCategory->cake_id = $newCake->id;
                $newProductCategory->cake_category_id = $newCakeCategory->id;
                $newProductCategory->save();

                // Saving to product_addons
                $oldProductAddons = DB::connection('mysql_main')->table('product_addons')->where('cake_id', $oldcake->id)->where('deleted_at', null)->get();
                foreach($oldProductAddons as $oldProductAddon){
                    $newProductAddon = new ProductAddon();
                    $newProductAddon->cake_id = $newCake->id;
                    $newProductAddon->price = $oldProductAddon->price;
    
                    // saving to common addons table
                    $oldCommonAddon = DB::connection('mysql_main')->table('common_addons')
                                    ->where('id', $oldProductAddon->common_addon_id)->first();
                    if($oldCommonAddon){
                        $newCommonAddon = CommonAddon::firstOrCreate([
                            'title' => $oldCommonAddon->title,
                            'country_code_id' => 3
                        ],[
                            'title' => $oldCommonAddon->title,
                            'price' => $oldCommonAddon->price,
                            'status' => $oldCommonAddon->status,
                            'code' => $oldCommonAddon->code,
                            'addon_gst' => 0.00,
                            'country_code_id' => 3
                        ]);
                    }
                    $newProductAddon->common_addon_id = $newCommonAddon->id;
                    $newProductAddon->save();
                }

                // Saving to product_items
                $oldProductItems = DB::connection('mysql_main')->table('product_items')->where('cake_id', $oldcake->id)->where('deleted_at', null)->get();
                foreach($oldProductItems as $oldProductItem){
                    $newProductItem = new ProductItem();
                    $newProductItem->cake_id = $newCake->id;

                    $oldCommonItem = DB::connection('mysql_main')->table('common_items')->where('id', $oldProductItem->item_id)->first();
                    $newCommonItem = CommonItem::firstOrCreate([
                        'title' => $oldCommonItem->title,
                        'country_code_id' => 3
                    ],[
                        'title' => $oldCommonItem->title,
                        'image' => 'images/cakes/' . $oldCommonItem->image,
                        'code' => $oldCommonItem->code,
                        'country_code_id' => 3
                    ]);
                    
                    $newProductItem->item_id = $newCommonItem->id; 
                    $newProductItem->qty = $oldProductItem->qty; 
                    $newProductItem->save(); 

                    // Saving to product_item_attributes
                    $oldProductItemAttributes = DB::connection('mysql_main')->table('product_item_attributes')
                                                ->where('product_item_id', $oldProductItem->id)->where('deleted_at', null)->get();
                    foreach($oldProductItemAttributes as $oldProductItemAttribute){
                        $newProductItemAttribute = new ProductItemAttribute();
                        $newProductItemAttribute->product_item_id = $newProductItem->id;

                        // Saving to common_attributes
                        $oldCommonAttribute = DB::connection('mysql_main')->table('common_attributes')
                                                ->where('id', $oldProductItemAttribute->common_attribute_id)->first();
                        $newCommonAttribute = CommonAttribute::firstOrCreate([
                            'title' => $oldCommonAttribute->title,
                            'country_code_id' => 3
                        ],[
                            'title' => $oldCommonAttribute->title,
                            'country_code_id' => 3
                        ]);

                        $newProductItemAttribute->common_attribute_id = $newCommonAttribute->id;
                        $newProductItemAttribute->save();

                        // Saving to product_item_attribute_values
                        $oldProductItemAttributeValues = DB::connection('mysql_main')->table('product_item_attribute_values')
                                                ->where('product_item_attribute_id', $oldProductItemAttribute->id)->where('deleted_at', null)->get();

                        foreach($oldProductItemAttributeValues as $oldProductItemAttributeValue){
                            $newProductItemAttributeValue = new ProductItemAttributeValue();
                            $newProductItemAttributeValue->product_item_attribute_id = $newProductItemAttribute->id;

                            // Saving to product_item_attribute_values
                            $oldCommonAttributeValue = DB::connection('mysql_main')->table('common_attribute_values')
                                                        ->where('id', $oldProductItemAttributeValue->common_value_id)->first();
                            if($oldCommonAttributeValue){
                                $newCommonAttributeValue = CommonAttributeValue::firstOrCreate([
                                    'title' => $oldCommonAttributeValue->title,
                                    'common_attribute_id' => $newCommonAttribute->id,
                                    'country_code_id' => 3
                                ],[
                                    'title' => $oldCommonAttributeValue->title,
                                    'common_attribute_id' => $newCommonAttribute->id,
                                    'code' => $oldCommonAttributeValue->code,
                                    'country_code_id' => 3
                                ]);
                            }
                            $newProductItemAttributeValue->common_value_id = $newCommonAttributeValue->id;
                            $newProductItemAttributeValue->price = $oldProductItemAttributeValue->price;
                            $newProductItemAttributeValue->save();
                        }
                    }
                }
            }
            DB::commit();

            $this->info("Cakes and related data was imported successfully");
        }
        catch(\Exception $e){
            dd($e);
            Log::error('migrateProducts', [$e]);
            DB::rollback();
        }
    }
}
