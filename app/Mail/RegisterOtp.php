<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\User_profile;

class RegisterOtp extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($details,$otp)
    {
        $this->details = $details;
        $this->otp = $otp;

    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $to=User_profile::where('user_id',$this->details)->first();
        $otp=$this->otp;
        $from_address=env('MAIL_FROM_ADDRESS');
        return $this->from($from_address)
        ->to( $to->email)
        ->subject('Chicking registration OTP')
        ->view('template.user-register-mail', compact(['otp']));

    }
}
