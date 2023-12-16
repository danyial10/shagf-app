<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\SettingSymptom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SymptomController extends ApiBaseController
{
    public function index(Request $request)
    {
        $symptoms = SettingSymptom::query()
            ->where(function ($query) use ($request) {
                if ($request->filled('name')){
                    $query->where('name', 'like', "%" . $request->name . "%");
                }
                if ($request->filled('status')){
                    $query->where('status', $request->status);
                }
            })
            ->latest()
            ->get();

        if ($symptoms->isEmpty()) {
            return  $this->sendNotOk('No symptoms found', '305');
        }

        return  $this->sendOk($symptoms, 'Symptoms fetched successfully', '304');
    }
    
    public function symptoms()
    {
        $symptoms = SettingSymptom::latest()->get();

        if ($symptoms->isEmpty()) {
            return  $this->sendNotOk('No symptoms found', '305');
        }

        return  $this->sendOk($symptoms, 'Symptoms fetched successfully', '304');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        $symptom = new SettingSymptom();
        $symptom->name = $request->get('name');
        $symptom->status = $request->get('status');
        $symptom->save();

        return  $this->sendOk($symptom,'Symptom stored successfully','304');

    }

    public function update($id, Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'status' => 'required',
        ]);

        $symptom = SettingSymptom::findOrFail($id);
        $symptom->name = $request->get('name');
        $symptom->status = $request->get('status');
        $symptom->save();

        return  $this->sendOk($symptom,'Symptom updated successfully','304');

    }

    public function destroy($id)
    {
        $symptom = SettingSymptom::findOrFail($id);
        $symptom->delete();

        return  $this->sendOk(null,'Symptom deleted successfully','304');

    }
}
