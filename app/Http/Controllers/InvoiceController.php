<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiBaseController as ApiBaseController;
use App\Order;
use App\DeliveryArea;
use Carbon\Carbon;
use DB;
use Excel;
use File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Validator;
use PDF;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class InvoiceController extends ApiBaseController
{

    public function DisplayOrderby(Request $request,$date_check)
    {
        //  $user = JWTAuth::parseToken()->toUser();

        // $validator = Validator::make($request->all(), [

        //     'start_date' => 'required',
        //     'end_date'=> 'required',

        // ]);

        // if ($validator->fails()) {
        //     return $this->sendError('Validation Failed', $validator->messages());
        // }
     

        // $zip_file = 'hashrootp_invoice'.strtotime("now").'.zip'; // Name of our archive to download
        // // Initializing PHP class
        // $zip_url=env('APP_URL').'hashrootp_invoice_zip/'.$zip_file;
        // $zip = new \ZipArchive();
        // $zip->open((public_path('hashrootp_invoice_zip/'.$zip_file)), \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        


        // $startDate = Carbon::parse($request['start_date']); 
        // $endDate = Carbon::parse($request['end_date']); 
        // $diff = $endDate->diffInDays($startDate);
        // if( $diff>2){
        //     return  $this->sendNotOk('please select dates for 2 days','308');  

        // }
       
        if( $date_check=='tomorrow'){
          $date=Carbon::tomorrow()->format('Y-m-d');
        }elseif($date_check=='yesterday'){
            $date=Carbon::yesterday()->format('Y-m-d');

        }else{
            $date=Carbon::now()->format('Y-m-d');

        }
       
       // Storage::disk('public')->put('test.txt' , 'testing file');

        // $zip = new ZipArchive();
        // $zip_file = 'invoices.zip'; // Name of our archive to download

        // $zip->open(storage_path('app/public/invoices/'.$zip_file), ZipArchive::CREATE) ;
        
        // // To actually save the archive you have to put some file/dir into it
        // $zip->addFile(storage_path('app/public/test.txt'), 'test.txt');
     
        // File::cleanDirectory(public_path('invoices'));

        // $files =  Storage::allFiles('invoices');

        // // Delete Files
        // Storage::delete($files);
     //   Storage::disk('public')->allFiles('invoices');
        //  return Carbon::now()->format('Y-m-d');
        $orders = Order::with('orderstatus', 'orderitems.order_item_addon_relation'
        , 'orderitems.order_item_list_relation.order_item_list_attribute_relation.order_item_list_attribute_value_relation_withselected', 'user.userprofile', 'user.countrycode', 'order_rating.rating_food_attribute', 'order_rating.rating_delivery_attribute')
        ->whereIn('orders.order_status_id', [1,2,3,4])
        // ->whereDate('created_at', '>=', $startDate)
        // ->whereDate('created_at', '<=', $endDate)
        ->whereDate('schedule_date', $date)
        ->get();
      
        // $pdf = PDF::loadView('pdf.order',compact('order'));
        // return $pdf->download('invoice.pdf');

        // return  $orders ;
       
        if (count($orders) <1) {
            return $this->sendNotOk('No orders found', '303');
        }

        $zip_file = 'invoices.zip'; // Name of our archive to download

        File::deleteDirectory(public_path('invoice'));
        File::delete($zip_file);

        try{
   
            $path = public_path('invoice');

            if(!File::isDirectory($path)){
                File::makeDirectory($path, 0777, true, true);
            }
        
            $zip = new ZipArchive();
    
            $zip->open(public_path($zip_file), ZipArchive::CREATE) ;
            
            // To actually save the archive you have to put some file/dir into it
            $zip->addFile(public_path('test.txt'), 'test.txt');
         
        foreach($orders as $order){
            $pdf = PDF::loadView('pdf.invoice',compact('order'));
            $fileName =  "receipt." .$order->id. '.' . 'pdf' ;
            // file_put_contents(public_path() . '/invoices/' . $fileName, $pdf->output());
         //   Storage::putFileAs('invoices', $pdf->output(), $fileName);
         file_put_contents(public_path() . '/invoice/' . $fileName, $pdf->output());
         
         Log::debug('pdf creation');
        }
           
          //$name=storage_path('app/restaurant/invoices/'. $fileName);
          $zip_file = 'invoices.zip'; // Name of our archive to download
          $zip = new ZipArchive;
         
//          $files = Storage::disk('public')->allFiles('invoices');
// dd($files);
        //   if ($zip->open(public_path($zip_file), ZipArchive::CREATE) === TRUE)
        if ($zip->open(public_path($zip_file), ZipArchive::CREATE) === TRUE) { Log::debug('zip creation',[$zip]);
            //   $files = File::files(public_path('invoices'));
            $files = File::files(public_path('invoice'));
            $zip->deleteName('test.txt');
              foreach ($files as $key => $value) {
                  $relativeNameInZipFile = basename($value);
                  $zip->addFile($value, $relativeNameInZipFile);
              }
              $zip->deleteName('test.txt');
              $zip->close();
            //  Log::debug('zip downloadin',[public_path('storage/invoices/'.$zip_file)]);
            //   return response()->download(public_path($zip_file));
            return response()->download(public_path($zip_file));
        }

        }
        catch(\Excecption $e){
            return $this->sendNotOk($e->getMessage(),303);
        }
       
    }

    public function uploadDeliveryArea(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'import_file' => 'required',
          ], [
            'import_file.required' => 'File field is required',
          ]);

        if ($validator->fails()) {
          return  $this->sendError('Validation Failed', $validator->messages());
        }
        if($request->import_file->getClientOriginalExtension() !="csv"){
            return  $this->sendNotOk('Incorrect File Format', '302');
    
        }
        $path = $request->file('import_file')->getRealPath();
        $records = array_map('str_getcsv', file($path));

        if (! count($records) > 0) {
           return  $this->sendNotOk('csv_upload_invalid_data', '302');

        }

        // Get field names from header column
        $fields = array_map('strtolower', $records[0]);

        // Remove the header column
        array_shift($records);
        foreach ($records as $record) {
            if (count($fields) != count($record)) {
                return 'csv_upload_invalid_data';
            }

            // Decode unwanted html entities
            $record =  array_map("html_entity_decode", $record);

            // Set the field name as key
            $record = array_combine($fields, $record);

            // Get the clean data
            $this->rows[] = $this->clear_encoding_str($record);
        }
       
        foreach ($this->rows as $data) {
        
       $check= DeliveryArea::where('code',$data['code'])->first();

      if( !$check){         
            // DeliveryArea::create([
            //     'code'     => $data,  
            //     'name'    => $data,   
            //     'charge'     => $data,   
    
            // ]);
            $DeliveryArea  =   new DeliveryArea;
            $DeliveryArea->code     = $data["code"]; 
            $DeliveryArea->name   = $data["name"]; 
            $DeliveryArea->charge     = (float)$data["charge"]; 
            $DeliveryArea->save();
    
      }
        } 
        return response()->json([
            'status' => 'ok',
            'statuscode'    => '402',
            'message' => 'File imported successfully',
    
        ]);   
    
    }

    private function clear_encoding_str($value)
    {
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $val) {
                $clean[$key] = mb_convert_encoding($val, 'UTF-8', 'UTF-8');
            }
            return $clean;
        }
        return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
    }

}
