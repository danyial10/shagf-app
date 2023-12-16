<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ApiBaseController extends Controller
{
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
