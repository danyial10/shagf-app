<?php

namespace App\Http\Controllers;

use App\AvailableDay;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class AvailableDayController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function availableDaysList()
    {
        $days = AvailableDay::all();
        if($days->isEmpty())
        {
            $this->sendNotOk('No Days added','302');
        }
      
        return $this->sendOk($days->toArray(), 'Days retrieved successfully.','301');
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
     * @param  \App\AvailableDay  $availableDay
     * @return \Illuminate\Http\Response
     */
    public function show(AvailableDay $availableDay)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\AvailableDay  $availableDay
     * @return \Illuminate\Http\Response
     */
    public function edit(AvailableDay $availableDay)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\AvailableDay  $availableDay
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, AvailableDay $availableDay)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\AvailableDay  $availableDay
     * @return \Illuminate\Http\Response
     */
    public function destroy(AvailableDay $availableDay)
    {
        //
    }
}
