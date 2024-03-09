<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SettingsSmsProvider extends Model
{
    protected $fillable = [
        'name',
        'status'
    ];

    const MSG91 = "msg91";
    const TEXT_LOCAL = "textLocal";
    const TWILIO = "twilio";
    const XPRESS_SMS = "xpressSms";
    const CONNECT_BIND = "connectBind";
    const I_SMART = "iSmart";
    const BROADNET = "broadnet";
    const MSHASTRA = "mshatra";
}
