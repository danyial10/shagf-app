<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\User;

class RegisterOtp extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($email,$six_digit_random_number)
    {
        $this->email = $email;
        $this->otp = $six_digit_random_number;

    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $user = User::with('userprofile')->where('email', $this->email)->first();

        if (!$user || !$user->userprofile || empty($user->userprofile->name)) {
            return response()->json([
                'status' => 'error',
                'message' => 'User profile or name not found. Email cannot be sent.'
            ], 400); // HTTP 400 Bad Request
        }
        
        $name = $user->userprofile->name;

        $customer_care_email = "customercare@shagfapp.com";
        $otp=$this->otp;
        $from_address = env('MAIL_FROM_ADDRESS');
        $from_name = env('MAIL_FROM_NAME');
        $subject = env('MAIL_FROM_NAME') . ' registration OTP';
        return $this->from($from_address, $from_name)
        ->to($this->email)
        ->subject($subject)
        ->view('template.user-register-mail', compact(['otp','name','customer_care_email']));

    }
}
