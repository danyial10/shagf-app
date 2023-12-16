<?php

namespace App\Imports;

use App\Models\DeliveryArea;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DeliveryAreaImport implements ToModel
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        if(!array_filter($row)) {
             return null;
        } 
       $check= DeliveryArea::where('code',$row['code'])->first();
       if( !$check){
        return new DeliveryArea([
            'code'     => $row['code'],  
            'name'    => $row['name'],   
            'charge'     => (float)$row['charge'],   

        ]);
    }
}
}
