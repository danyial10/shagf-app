<?php

namespace App\Http\Controllers;

use App\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class LeadController extends ApiBaseController
{
    public function index()
    {
        $leads = Lead::all();
        return $this->sendOk($leads, 'Leads retrieved successfully.', '301');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required',
            'mobile' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $lead = Lead::create($request->all());
        Log::info('New lead created: ' . $lead->name . ', ' . $lead->email);
        return $this->sendOk($lead, 'Lead created successfully.', '302');
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required',
            'mobile' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Failed', $validator->messages());
        }

        $lead = Lead::findOrFail($id);
        $lead->update($request->all());
        Log::info('Lead updated: ' . $lead->name . ', ' . $lead->email);
        return $this->sendOk($lead, 'Lead updated successfully.', '303');
    }

    public function destroy($id)
    {
        $lead = Lead::findOrFail($id);
        $lead->delete();
        Log::info('Lead deleted: ' . $lead->name . ', ' . $lead->email);
        return $this->sendOk(null, 'Lead deleted successfully.', '304');
    }
    
    public function import(Request $request)
    {
        $fname = $request->file('csv_file')->getRealPath();
        $datas = $this->csvToJson($fname);

        foreach ($datas as $data) {
                $uploaded = new Lead;
                $uploaded->name = $data['name'];
                $uploaded->email = $data['email'];
                $uploaded->mobile = $data['mobile'];
                $uploaded->city = $data['city'];
                $uploaded->nationality = $data['nationality'];
                $uploaded->dob = $data['dob'];
                $uploaded->gender = $data['gender'];
                $uploaded->address = $data['address'];
                $uploaded->save();
        }

        if (empty($data)) {

            return $this->sendNotOk('Sorry, no results found!', '305');
        }
        return $this->sendOk($data, 'File uploaded Successfully', '304');

    }
    
    public function csvToJson($fname)
        {
            // open csv file
            if (!($fp = fopen($fname, 'r'))) {
                die("Can't open file...");
            }

            //read csv headers
            $key = fgetcsv($fp, "100024", ",");

            // parse csv rows into array
            $json = array();
            while ($row = fgetcsv($fp, "100024", ",")) {
                $json[] = array_combine($key, $row);
            }

            // release file handle
            fclose($fp);

            // encode array to json
            return $json;
        }
}
