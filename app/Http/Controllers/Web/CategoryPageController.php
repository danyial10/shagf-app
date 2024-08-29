<?php

namespace App\Http\Controllers\Web;

use App\Cake_category;
use App\Cake;
use App\Brand;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CategoryPageController extends Controller
{
  public function index()
  {
    $categories = Cake_category::where('status', 'active')
      ->doesnthave('category')
      ->orderBy('sorting_order', 'ASC')
      ->get();

    return view('pages.categories', compact('categories'));
  }
  public function show(Request $request, $slug)
  {

    $category = Cake_category::where('slug', $slug)->withCount('cakes')->first();
    $categories = Cake_category::with('sub_category', 'sub_category.sub_category')
      ->orderBy('sorting_order', 'ASC')
      ->where('status', 'active')
      ->get();
    $categoryId = $category->id;
    if ($request->has('sort')) {
      switch ($request->sort) {
        case 'a-z':
          $products =  $category->getProducts()
            ->with([
              'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
              },
            ])
            ->where('status', 'active')
            ->orderBy('title', 'ASC')
            ->paginate(24);
          break;
        case 'z-a':
          $products =  $category->getProducts()
            ->with([
              'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
              },
            ])
            ->where('status', 'active')
            ->orderBy('title', 'DESC')
            ->paginate(24);
          break;
        case 'newest':
          $products =  $category->getProducts()
            ->with([
              'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
              },
            ])
            ->where('status', 'active')
            ->orderBy('created_at', 'ASC')
            ->paginate(24);
          break;
        case 'popular':
          $products =  $category->getProducts()
            ->with([
              'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
              },
            ])
            ->where('status', 'active')
            ->orderBy('title', 'ASC')
            ->paginate(24);
          break;

        default:
          $products =  $category->getProducts()
            ->with([
              'addons.addon_details' => function ($q) {
                $q->select('id', 'title');
              },
            ])
            ->where('status', 'active')
            ->paginate(24);
          break;
      }
    } else {
      $products =  $category->getProducts()
        ->with([
          'addons.addon_details' => function ($q) {
            $q->select('id', 'title');
          },
        ])
        ->where('status', 'active')
        ->paginate(24);
    }
    return view('pages.products', compact('category', 'products', 'categories'));
  }
  public function productDetails($categorySlug, $productSlug)
  {
    $product = Cake::where('slug', $productSlug)->with([
      'addons.addon_details' => function ($q) {
        $q->select('id', 'title');
      },
    ])->with('category', 'categories')->first();
    if ($product == null) {
      return view('errors.404');
    }
    if (count($product->categories) != 0) {
      $category = Cake_category::where('slug', $categorySlug)->first();
      $categoryId = $category->id;
      $products =  $category->getProducts()
        ->with([
          'addons.addon_details' => function ($q) {
            $q->select('id', 'title');
          },
        ])
        ->where('status', 'active')
        ->take(10)
        ->get();
      if (count($products) < 6) {
        $extra = Cake::with([
          'addons.addon_details' => function ($q) {
            $q->select('id', 'title');
          },
        ])
          ->where('status', 'active')
          ->take(6)
          ->get();
        $products = $products->merge($extra);
      }
    } else {
      $products = Cake::with([
        'addons.addon_details' => function ($q) {
          $q->select('id', 'title');
        },
      ])
        ->where('status', 'active')
        ->take(6)
        ->get();
    }
    return view('pages.product-details', compact('category', 'product', 'products'));
  }
  public function detailsProduct($slug)
  {
    $product = Cake::where('slug', $slug)->first();
    return view('pages.detail-product', compact('product'));
  }
  public function brands()
  {
    $brands = Brand::where('status', 'active')->paginate(20);
    return view('pages.brands', compact('brands'));
  }
  public function showBrand($slug)
  {
    $brands = Brand::where('status', 'active')->get();
    $brand = Brand::where('slug', $slug)->first();
    $products =  Cake::with([
      'addons.addon_details' => function ($q) {
        $q->select('id', 'title');
      },
    ])
      ->where('status', 'active')
      ->where('brand_id', $brand->id)
      ->paginate(8);
    return view('pages.view-brand', compact('brand', 'brands', 'products'));
  }
  public function showBrandProduct($brandSlug, $productSlug)
  {
    $product = Cake::where('slug', $productSlug)->with([
      'addons.addon_details' => function ($q) {
        $q->select('id', 'title');
      },
    ])->first();
    if ($product == null) {
      return view('errors.404');
    }
    if (count($product->categories) != 0) {

      $brand = Brand::where('slug', $brandSlug)->first();
      $products =  Cake_category::with([
        'addons.addon_details' => function ($q) {
          $q->select('id', 'title');
        },
      ])
        ->where('status', 'active')
        ->where('brand_id', $brand->id)
        ->take(10);
    }
    return view('pages.product-details', compact('brand', 'product', 'products'));
  }
}
