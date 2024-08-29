<?php

namespace App\Http\Controllers;

use App\Company;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
use Illuminate\Support\Facades\Validator;

class CompanyController extends ApiBaseController
{
    public function getAllCompanies()
    {
        $data = Company::paginate(10);
        return $this->sendOk($data, 'Companies fetched', 200);
    }

    public function getActiveCompanies()
    {
        $data = Company::where('status', 'active')->get();
        return $this->sendOk($data, 'Companies fetched', 200);
    }

    public function getCompanyById($id)
    {
        $data = Company::with('branches')->find($id);
        if ($data) {
            return $this->sendOk($data, 'Company fetched', 200);
        } else {
            return $this->sendNotOk('Company not found', 404);
        }
    }

    public function storeCompany(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_name'                         => 'required',
            'unique_id'                         => 'required | unique:companies',
            'enc_key'                         => 'required',
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation failed', $validator->messages());
        }
        $company = new Company();
        $company->company_name = $request->company_name;
        $company->unique_id = $request->unique_id;
        $company->enc_key = $request->enc_key;
        $company->status = 'active';
        if ($company->save()) {
            return $this->sendOk($company, 'Company saved', 200);
        } else {
            return $this->sendNotOk('Something went wrong', 400);
        }
    }

    public function updateCompany(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'company_name'                         => 'required',
            'unique_id'                         => 'required | unique:companies',
            'enc_key'                         => 'required',
            'company_id'                         => 'required',
            'status'                         => 'required',
        ]);

        if ($validator->fails()) {
            return  $this->sendError('Validation failed', $validator->messages());
        }
        $company = Company::find($request->company_id);
        $company->company_name = $request->company_name;
        $company->unique_id = $request->unique_id;
        $company->enc_key = $request->enc_key;
        $company->status = $request->status;
        if ($company->save()) {
            return $this->sendOk($company, 'Company updated', 200);
        } else {
            return $this->sendNotOk('Something went wrong', 400);
        }
    }

    public function deleteCompany($id)
    {
        $data = Company::find($id);
        if ($data->delete()) {
            return $this->sendOk($data, 'Company deleted', 200);
        } else {
            return $this->sendNotOk('Company not deleted', 404);
        }
    }

    public function changeCompanyStatus($id)
    {
        $company = Company::find($id);
        if ($company) {

            $company->status == 'active' ? $company->status = 'inactive' : $company->status = 'active';
            if ($company->save()) {
                return $this->sendOk($company, 'Company status updated', 200);
            } else {
                return $this->sendNotOk('Company status not updated', 404);
            }
        } else {
            return $this->sendNotOk('Company status not updated', 404);
        }
    }
    
    public function changeCompanyPaymentStaus($id)
    {
        $company = Company::find($id);
        if ($company) {

            $company->is_online_payment_enabled == 1 ? $company->is_online_payment_enabled = 0 : $company->is_online_payment_enabled = 1;
            if ($company->save()) {
                return $this->sendOk($company, 'Company status updated', 200);
            } else {
                return $this->sendNotOk('Company status not updated', 404);
            }
        } else {
            return $this->sendNotOk('Company status not updated', 404);
        }
    }
}
