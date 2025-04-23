<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class PaymentLinkEmail extends Mailable
{
    use Queueable, SerializesModels;

    public $email;
    public $message;
    
    /**
     * Create a new message instance.
     */
    public function __construct($email,$message)
    {
        $this->email = $email;
        $this->message = $message;
    }
    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

       
        // $to_mail = $this->email;
        $to_mail = $this->email;
        $message = $this->message;
        $from_address = env('MAIL_FROM_ADDRESS');
        $from_name = env('MAIL_FROM_NAME');

        return $this->from($from_address, $from_name)
            ->to($to_mail)
            ->view('mail.payment-link',  ['message' => (string) $this->message]);
    }
}
