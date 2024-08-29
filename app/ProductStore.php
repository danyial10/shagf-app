<?php

namespace App;
use Illuminate\Database\Eloquent\Model;

class ProductStore extends Model
{
    protected $guarded = false;

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cake()
    {
        return $this->belongsTo(Cake::class, 'cake_id');
    }
}
