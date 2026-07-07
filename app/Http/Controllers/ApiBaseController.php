<?php

namespace App\Http\Controllers;

use App\LanguagesTranslation;
use App\UserType;

use Illuminate\Http\Request;

class ApiBaseController extends Controller
{

    protected function exportRowCap($default = 1000)
    {
        try {
            $user = \JWTAuth::parseToken()->toUser();
        } catch (\Exception $e) {
            return $default;
        }

        if (!$user) {
            return $default;
        }

        $role = strtolower(trim((string) optional(\App\UserType::find($user->type))->name));

        $allowed = ['super admin', 'admin', 'sub admin', 'accountant', 'finance manager'];

        $unlimited = in_array($role, $allowed, true)
            || strpos($role, 'account') !== false
            || strpos($role, 'finance') !== false;

        return $unlimited ? PHP_INT_MAX : $default;
    }

    /**
     * Human-readable payment method for display/exports. Surfaces the real
     * method stored in orders.payment_option (Tamara, Apple Pay, VISA/MASTER,
     * Tabby, mada, By Cash, ...); only the generic values are normalized.
     * Display only — does not affect any filtering/query.
     */
    protected function paymentMethodLabel($paymentOption)
    {
        $po = trim((string) $paymentOption);

        if ($po === '') {
            return 'Free';
        }

        if (strtolower($po) === 'online-payment') {
            return 'Online Payment';
        }

        return $po;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function sendOk($result, $message,$code)
    {
    $response = [
            'status' => 'ok',
            'statuscode'    => $code,
            'message' => $message,
            'data'    => $result,
            
        ];


        return response()->json($response, 200);
    }


    public function sendResponse( $message,$code)
    {
    $response = [
            'status' => 'ok',
            'statuscode'    => $code,
            'message' => $message,
            
            
        ];


        return response()->json($response, 200);
    }


    public function sendNotOk( $message,$code)
    {
    $response = [
            'status' => 'notok',
            'statuscode'    => $code,
            'message' => $message,
            
            
        ];


        return response()->json($response, 200);
    }
    public function sendNotOk1( $message,$code)
    {
    $response = [
            'status' => 'ok',
            'statuscode'    => $code,
            'message' => $message,
            
            
        ];


        return response()->json($response, 200);
    }

    public function oksend($result,$message,$code)
    {
        $response = [
                'status' => 'ok',
                'statuscode'    => $code,
                'message' => $message,
                'data'    => $result,
                
                
            ];


        return response()->json($response, 200);
    }
    
    public function sendNotOkWithData($result, $message,$code)
    {
    $response = [
            'status' => 'notok',
            'statuscode'    => $code,
            'message' => $message,
            'data'    => $result,
            
        ];


        return response()->json($response, 200);
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function sendError($error, $errorMessages = [])
    {
    $response = [
            'status' => "notok",
            'message' => $error,
        ];


        if(!empty($errorMessages)){
            $response['data'] = $errorMessages;
        }


        return response()->json($response);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function sendStatus($status,$result, $message,$code)
    {
    $response = [
            'status' => $status,
            'statuscode'    => $code,
            'message' => $message,
            'data'    => $result,
            
        ];


        return response()->json($response, 200);
    }
    
    public function getTranslations($page_id, $label, $lang) {
        $translations = LanguagesTranslation::where('page_id', $page_id)->get();
        $translation = $translations->first(function ($item) use($label) {
            return $item['label'] === $label;
        });
            
        if($lang == 'ar') {
            $msg = $translation['translation_ar'] ?? '';
        } else {
            $msg = $translation['translation'] ?? '';
        }
        
        return $msg;
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    // public function show($id)
    // {
    //     //
    // }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    // public function edit($id)
    // {
    //     //
    // }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    // public function update(Request $request, $id)
    // {
    //     //
    // }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    // public function destroy($id)
    // {
    //     //
    // }
}
