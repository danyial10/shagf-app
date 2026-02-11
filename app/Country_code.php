<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Country_code extends Model
{
    use SoftDeletes;

    const DELIVERABLE_YES = "yes";

    protected $dates = ['deleted_at'];
    protected $fillable = ['country_code', 'status', 'country_name', 'short_code', 'currency', 'sms_provider_id', 'deliverable','country_name_arabic'];


    protected $appends = [
        'sms_provider',
        'payment_gateway'
    ];

    public function mobile()
    {
        return $this->hasMany('App\User');
    }

    public function smsProvider()
    {
        return $this->hasOne('App\SettingsSmsProvider', 'id', 'sms_provider_id');
    }

    public function getSmsProviderAttribute()
    {
        $smsProvider = SettingsSmsProvider::select('name')->find($this->sms_provider_id);

        if ($smsProvider) {
            return $smsProvider->name;
        }
    }

    public function getPaymentGatewayAttribute()
    {
        $paymentGateway = SettingsPaymentGateway::select('name')->find($this->sms_provider_id);

        if ($paymentGateway) {
            return $paymentGateway->name;
        }
    }

    public function paymentGatewayData()
    {
        return $this->hasOne('App\SettingsPaymentGateway', 'id', 'payment_gateway_id');
    }
}
