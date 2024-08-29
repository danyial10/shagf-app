<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use App\Settings;
use App\Banner;
use App\Cake_category;
use App\Cake;
use App\Testimonial;

class HomeController extends Controller
{
  public function index()
  {
     return "API Engine : OK";
  }

  public function login()
  {
    return view('pages.login');
  }
  public function signup()
  {
    return view('pages.register');
  }
  public function myaccount()
  {
    return view('pages.my-account');
  }

  public function gotoCategory($id)
  {
    $category = Cake_category::where('id', $id)->where('status', 'active')->first();
    if ($category) {
      // return $category;
      return \Redirect::route('categories', [$category->slug]);
    } else {
      return \Redirect::route('categories');
    }
  }

  public function gotoProduct($id)
  {
    $product = Cake::where('id', $id)->where('status', 'active')->with('categories')->first();
    // return response()->json($product);
    if ($product) {
      if (count($product->categories) > 0) {

        return \Redirect::route('product-details', [$product->categories[0]->slug, $product->slug]);
      } else {
        return \Redirect::route('categories');
      }
    } else {
      return \Redirect::route('categories');
    }
  }

  public function privacy()
  {
    $details    =  Settings::where('attribute_name','Privacy Policy')
       ->first();
    return view('pages.privacy', compact('details'));
  }
  public function refunds()
  {
    $details    =  Settings::where('attribute_name','Refund Policy')
       ->first();
    return view('pages.refunds', compact('details'));
  }
  public function cancellations()
  {
    $details    =  Settings::where('attribute_name','Cancel Policy')
       ->first();
    return view('pages.cancellations', compact('details'));
  }
  public function delivery()
  {
    $details    =  Settings::where('attribute_name','Ship and Delivery Policy')
       ->first();
    return view('pages.delivery', compact('details'));
  }
  public function about()
  {
    $details    =  Settings::where('attribute_name','about_us')
       ->first();
    return view('pages.about', compact('details'));
  }
  public function contact()
  {
    
    return view('pages.contact');
  }
}
