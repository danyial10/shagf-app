<?php

namespace App\Http\Controllers;

use App\HelpRequest;
use Illuminate\Http\Request;

class HelpRequestController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function adminHelpRequests()
    {
        $data = HelpRequest::orderBy('id', 'desc')->get();
        
        return $this->sendOk($data, 'requests fetched.','301'); 
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\HelpRequest  $helpRequest
     * @return \Illuminate\Http\Response
     */
    public function show(HelpRequest $helpRequest)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\HelpRequest  $helpRequest
     * @return \Illuminate\Http\Response
     */
    public function edit(HelpRequest $helpRequest)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\HelpRequest  $helpRequest
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, HelpRequest $helpRequest)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\HelpRequest  $helpRequest
     * @return \Illuminate\Http\Response
     */
    public function destroy(HelpRequest $helpRequest)
    {
        //
    }
}
