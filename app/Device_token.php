<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;

class Device_token extends Model
{
    use SoftDeletes;
    protected $dates = ['deleted_at'];
    protected $fillable = ['device','token','user_id', 'user_type'];

    /**
     * Tokens the mobile apps sometimes send when the FCM/APNs fetch fails.
     * Storing these creates dead rows that silently block push delivery.
     */
    const INVALID_TOKENS = ['', 'null', 'undefined', '(null)', 'nil', 'false', '0'];

    /**
     * True when the given token value cannot receive a push and must not be stored.
     */
    public static function isInvalidToken($token)
    {
        $token = is_string($token) ? trim($token) : $token;

        return in_array(strtolower((string) $token), self::INVALID_TOKENS, true)
            || strlen((string) $token) < 20; // real FCM/APNs tokens are much longer
    }

    protected static function boot()
    {
        parent::boot();

        // Guard every write path (create / updateOrCreate / save) in one place:
        // never persist a junk token, and never overwrite a good token with junk.
        static::saving(function ($deviceToken) {
            if (self::isInvalidToken($deviceToken->token)) {
                Log::warning('Rejected invalid device token', [
                    'user_id' => $deviceToken->user_id,
                    'device'  => $deviceToken->device,
                    'token'   => $deviceToken->token,
                ]);
                return false; // cancels the save without throwing
            }

            $deviceToken->token = trim($deviceToken->token);
        });
    }

    public function user()
    {
        return $this->belongsTo('App\User','user_id');
    }
}
