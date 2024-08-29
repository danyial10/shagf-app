<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\ServiceBooking;
use App\BookingDetail;
use App\UserExternal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use JWTAuth;
use App\Helpers\StripePayment;

class ServiceBookingDoctorController extends ApiBaseController
{

    public function index(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        
        $bookings = ServiceBooking::query()
            ->with(['service', 'customer', 'doctors', 'doctors.doctorProfile'])
            ->where(function ($query) use ($request) {
                if ($request->filled('status')){
                    if ($request->get('status') == 'ongoing') {
                        $query->whereIn('status', ['pending', 'confirmed', 'scheduled']);
                    }
                    if ($request->get('status') == 'past') {
                        $query->whereIn('status', ['completed', 'cancelled']);
                    }
                }
            })
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        if ($bookings->isEmpty()) {
            return  $this->sendNotOk('No service bookings found', '305');
        }

        return  $this->sendOk($bookings, 'Service bookings fetched successfully', '304');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_booking_id' => 'required|exists:service_bookings,id',
            'symptom_id' => 'required|exists:setting_symptoms,id',
        ]);

        $booking = new ServiceBooking();
        $booking->user_id = Auth::id();
        $booking->service_id = $request->get('service_id');
        $booking->datetime = $request->get('datetime');
        $booking->description = $request->get('description');
        $booking->status = ServiceBooking::STATUS_PENDING;
        $booking->save();

        $userExternal = UserExternal::where('user_id', Auth::id())->first();

        if ($request->has('doctor_ids')) {
            $doctorsIds = $request->get('doctor_ids');
            $booking->doctors()->sync($doctorsIds);
        }

        $booking->bookingDetails()->create([
            'symptom_id' => $request->get('symptom_id'),
        ]);

        $booking->uuid = isset($userExternal->uuid) ? $userExternal->uuid : null;

        return  $this->sendOk($booking,'Service booking doctor stored successfully','304');

    }

    public function show($id)
    {
        $booking = ServiceBooking::query()
            ->with(['service', 'customer', 'doctors'])
            ->findOrFail($id);

        if (!$booking) {
            return  $this->sendNotOk('No service booking found', '305');
        }

        return  $this->sendOk($booking, 'Service booking fetched successfully', '304');

    }
    
    public function bookingPayment(Request $request)
    {
        $user = JWTAuth::parseToken()->toUser();
        $service_booking_id = $request->service_booking_id;
        
        $validator = Validator::make($request->all(), [
            'service_booking_id' => 'required|exists:service_bookings,id'
        ]);
        
        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }
        
        $booking=ServiceBooking::where('id', $service_booking_id)->with(['customer'])->first();
        
        if($booking->status == 'scheduled') {
            return StripePayment::stripeIntentBooking($service_booking_id, $booking->customer->id);
        } else {
            return  $this->sendNotOk('Booking not scheduled yet', '305');
        }
        
    }
}
