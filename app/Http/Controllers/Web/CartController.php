<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class CartController extends Controller
{
    public function index()
    {
        return view('pages.cart');
    }
    public function orderSuccess()
    {
        return view('pages.order-success');
    }
}
