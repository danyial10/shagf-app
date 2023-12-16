<?php

namespace App\Http\Controllers;

use App\DeliverySchedule;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Settings;

class DeliveryScheduleController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function getDeliverySchedules()
    {
        
        $schedules = DeliverySchedule::select('from','to', 'label')->get();
        $days = Settings::where('attribute_name','delivery no of days')->first();

        if ($schedules->isEmpty()) {
            return  $this->sendNotOk( 'Something went Wrong','302'); 
        }

        if (!$days ) {
            return  $this->sendNotOk( 'Something went Wrong','302'); 
        }
       

      
        $time = [
            'time' => $schedules,
            'days' => $days->attribute_value,

        ];

      
        return  $this->sendOk($time,'Delivery Schedule fetched Successfully','302');      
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
     * @param  \App\DeliverySchedule  $deliverySchedule
     * @return \Illuminate\Http\Response
     */
    public function show(DeliverySchedule $deliverySchedule)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\DeliverySchedule  $deliverySchedule
     * @return \Illuminate\Http\Response
     */
    public function edit(DeliverySchedule $deliverySchedule)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\DeliverySchedule  $deliverySchedule
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, DeliverySchedule $deliverySchedule)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\DeliverySchedule  $deliverySchedule
     * @return \Illuminate\Http\Response
     */
    public function destroy(DeliverySchedule $deliverySchedule)
    {
        //
    }
}
