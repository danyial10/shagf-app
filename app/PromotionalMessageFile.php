<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PromotionalMessageFile extends Model
{
    // protected $table = 'promotional_message_files';

    protected $fillable = [
        'id',
        'file_name',
        'file_path'
    ];
    
    public function promotionalMessages()
    {
        return $this->hasMany(PromotionalMessage::class, 'file_id', 'id');
    }
}