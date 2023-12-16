<?php

namespace App\Http\Controllers;

use App\Card;
use Maatwebsite\Excel\Excel;
use DB;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Http\Request;

class CardsImportController extends Controller
{
    public function cardImport(Request $request){

        $file = $request->file('csv_file');
        if ($file) {
        $filename = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension(); //Get extension of uploaded file
        $tempPath = $file->getRealPath();
        $fileSize = $file->getSize(); //Get size of uploaded file in bytes
        //Check for file extension and size
        $this->checkUploadedFileProperties($extension, $fileSize);
        //Where uploaded file will be stored on the server 
        $location = 'uploads'; //Created an "uploads" folder for that
        // Upload file
        $file->move($location, $filename);
        // In case the uploaded file path is to be stored in the database 
        $filepath = public_path($location . "/" . $filename);
        // Reading file
        $file = fopen($filepath, "r");
        $importData_arr = array(); // Read through the file and store the contents as an array
        $i = 0;
        //Read the contents of the uploaded file 
        while (($filedata = fgetcsv($file, 1000, ",")) !== FALSE) {
        $num = count($filedata);
        // Skip first row (Remove below comment if you want to skip the first row)
        if ($i == 0) {
        $i++;
        continue;
        }
        for ($c = 0; $c < $num; $c++) {
        $importData_arr[$i][] = $filedata[$c];
        }
        $i++;
        }
        fclose($file); //Close after reading
        $j = 0;
        // dd($importData_arr);
        foreach ($importData_arr as $importData) {
        $j++;
        try {
        DB::beginTransaction();
        Card::updateOrCreate([
            'card_no' => $importData[0],
            'card_uuid' => $importData[1],
            'outlet_code' => $importData[2],
            'status' => 'activated'
            ]);
        DB::commit();
        } catch (\Exception $e) {
        throw $e;
        DB::rollBack();
        }
        }
        return response()->json([
        'message' => "$j records successfully uploaded"
        ]);
        } else {
        //no file was uploaded
        // throw new \Exception('No file was uploaded', Response::HTTP_BAD_REQUEST);
        return response()->json([
            'message' => "No file was uploaded"
            ]);
        }
        }
        public function checkUploadedFileProperties($extension, $fileSize)
        {
        $valid_extension = array("csv", "xlsx"); //Only want csv and excel files
        $maxFileSize = 2097152; // Uploaded file size limit is 2mb
        if (in_array(strtolower($extension), $valid_extension)) {
        if ($fileSize <= $maxFileSize) {
        } else {
        // throw new \Exception('No file was uploaded', Response::HTTP_REQUEST_ENTITY_TOO_LARGE); //413 error
        return response()->json([
            'message' => "No file was uploaded"
            ]);
        }
        } else {
        // throw new \Exception('Invalid file extension', Response::HTTP_UNSUPPORTED_MEDIA_TYPE); //415 error
        return response()->json([
            'message' => "Invalid file extension"
            ]);
        }
        }
    
}
