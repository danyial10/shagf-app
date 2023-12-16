<?php

namespace App\Http\Controllers;

use App\DoctorProfile;
use App\Helpers\QuickBlox;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\SettingsModule;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;

class DoctorController extends ApiBaseController
{
    public function index(Request $request)
    {
        $doctors = User::query()->with('doctorProfile')
            ->where(function ($doctors) use ($request) {
                if ($request->filled('filter')){
                $doctors->where('mobileno', $request->filter)
                    ->orWhereHas('userprofile', function (Builder $query) use ($request) {
                        $query->where('name', 'like', "%" . $request->filter . "%")
                            ->orWhere('email', 'like', "%" . $request->filter. "%");
                    });
                }
            })
            ->where('type', 7)
            ->latest()
            ->paginate(10);

        return  $this->sendOk($doctors, 'Doctors fetched successfully', '304');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => [
                'required',
                Rule::unique("doctor_profiles", 'email')
            ],
            'mobileno' => [
                'required',
                'digits_between:8,10',
                Rule::unique("users", 'mobileno')
            ],
            'country_code_id' => 'required',
            'type' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $doctor = new User();
        $doctor->mobileno = $request->get('mobileno');
        $doctor->country_code_id = $request->get('country_code_id');
        $doctor->type = 7;
        $doctor->status = 'active';
        $doctor->save();

        $doctor->doctorProfile()->create([
           'name' => $request->get('name'),
           'email' => $request->get('email'),
           'designation' => $request->get('designation'),
           'description' => $request->get('description'),
           'type' => $request->get('type')
        ]);

        $quickBloxActive = SettingsModule::query()
            ->where('name', 'quickblox')
            ->where('status', 'active')->first();

        if ($quickBloxActive) {
            try {

                $data = (new QuickBlox())->createUser($doctor);

                $qbloxId = $data['user_response']['user']['id'] ?? null;

                $doctor->userExternals()->create([
                   "uuid" => $qbloxId,
                   "vendor" => "qblox",
                ]);

            } catch (\Exception $e) {
                Log::info("quickblox error" . $e->getMessage(), [$e]);
                logger()->error($e->getMessage(), ["exception" => $e]);
            }
        }

        if (!$doctor) {
            return  $this->sendNotOk('Doctor not stored','305');
        }
        return  $this->sendOk($doctor,'Doctor stored successfully','304');

    }

    public function show($id)
    {
        $doctor = User::with('doctorProfile')->findOrFail($id);
        return  $this->sendOk($doctor,'Doctor fetched successfully', 200);
    }

    public function update($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'mobileno' => [
                'required',
                'digits_between:8,10',
                Rule::unique("users", 'mobileno')
                    ->ignore($id, 'id')
            ],
            'country_code_id' => 'required',
            'type' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $doctor = User::findOrFail($id);
        $doctor->mobileno = $request->get('mobileno');
        $doctor->country_code_id = $request->get('country_code_id');
        $doctor->save();

        $doctor->doctorProfile()->update([
            'name' => $request->get('name'),
            'designation' => $request->get('designation'),
            'description' => $request->get('description'),
            'type' => $request->get('type'),
        ]);

        if (!$doctor) {
            return  $this->sendNotOk('Doctor not updated','305');
        }
        return  $this->sendOk($doctor,'Doctor updated successfully','304');

    }

    public function destroy($id)
    {
        $doctor = User::findOrFail($id);
        $doctor->userprofile()->delete();
        $doctor->doctorProfile()->delete();
        $doctor->userExternals()->delete();
        $doctor->delete();

        if (!$doctor) {
            return  $this->sendNotOk('Doctor not deleted','305');
        }
        return  $this->sendOk(null,'Doctor deleted successfully','304');

    }

    public function availableDoctor()
    {
        $doctor = DoctorProfile::where('type', DoctorProfile::TYPE_JUNIOR)->latest()->first();

        return  $this->sendOk($doctor,'Junior doctor successfully fetched','200');
    }


    public function search(Request $request)
    {
        $doctors = User::query()->with('doctorProfile')
            ->where('type', 7)
            ->where(function ($doctors) use ($request) {
                if ($request->filled('name')){
                    $doctors->whereHas('doctorProfile', function (Builder $query) use ($request) {
                        $query->where('name', 'like', "%" . $request->name . "%")
                            ->where('type', "senior");
                    });
                }
            })
            ->latest()
            ->get();

        return  $this->sendOk($doctors, 'Doctors fetched successfully', '304');
    }
}
