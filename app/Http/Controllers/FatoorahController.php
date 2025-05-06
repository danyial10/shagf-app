<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class FatoorahController extends Controller
{
    public function processPayemnt($id){
        return view ('fatoorah/request', compact('order'));
    }
    
    public function afterPayment(){
        return view ('fatoorah/response', compact('order'));
    }
    
    public function successWeb(){
        return 'ok';
    }
    
    public function cancelWeb(){
        return 'payment not accepted my fatoraha';
    }
}
