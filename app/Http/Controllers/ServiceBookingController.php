<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\ServiceBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Validator;
use JWTAuth;
use Illuminate\Support\Facades\Log;
use App\BookingDoctor;

class ServiceBookingController extends ApiBaseController
{
    public function index()
    {
        $user = JWTAuth::parseToken()->toUser(); 
        Log::info('$user', [$user]);
        
        $bookings = ServiceBooking::with('customer', 'bookingDetails', 'userExternal', 'customer.userprofile', 'doctors')->where('id', '<>', $user->id)->latest()->get();
        
        // $bookings = BookingDoctor::with('serviceBooking')->where('doctor_id', $user->id)->latest()->get();

        if ($bookings->isEmpty()) {
            return  $this->sendNotOk('No service bookings found', '305');
        }

        return  $this->sendOk($bookings, 'Service bookings fetched successfully', '304');
    }

    public function show($id)
    {
        $booking = ServiceBooking::with('customer', 'bookingDetails', 'userExternal', 'customer.userprofile')
            ->find($id);

        if (!$booking) {
            return  $this->sendNotOk('Service booking not found','305');
        }
        return  $this->sendOk($booking,'Service booking fetched successfully','304');

    }

    public function update($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:services,id',
            'doctor_ids.*' => 'required|exists:users,id',
//            'datetime' => 'required',
//            'status' => 'required',
        ]);

        $booking = ServiceBooking::findOrFail($id);
        $booking->user_id = Auth::id();
        $booking->service_id = $request->get('service_id');
        $booking->datetime = $request->get('datetime');
        $booking->description = $request->get('description');
        $booking->status = $request->get('status');
        $booking->save();

        if ($request->has('doctor_ids')) {
            $doctors = $request->get('doctor_ids');
            $booking->doctors()->sync($doctors);
        }

        return  $this->sendOk($booking,'Service booking updated successfully','304');

    }

    public function destroy($id)
    {
        $booking = ServiceBooking::findOrFail($id);
        $booking->delete();

        return  $this->sendOk(null,'Service booking deleted successfully','304');

    }

    public function confirmBooking(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'booking_id' => 'required|exists:services,id',
            'doctor_id' => 'required|exists:users,id',
            'datetime' => 'required',
//            'status' => 'required',
        ]);

        $bookingId = $request->get('booking_id');

        $booking = ServiceBooking::findOrFail($bookingId);
        $booking->datetime = $request->get('datetime');
        $booking->status = "scheduled";
        $booking->save();

        $booking->bookingDoctor()->update([
            "doctor_id" => $request->get("doctor_id"),
            "service_booking_id" => $bookingId
        ]);

        return  $this->sendOk($booking,'Service booking confirmed successfully','304');
    }

    public function cancelBooking($id)
    {
        $booking = ServiceBooking::findOrFail($id);
        $booking->status = "cancelled";
        $booking->save();

        return  $this->sendOk(null,'Service booking cancelled successfully','304');

    }
}
