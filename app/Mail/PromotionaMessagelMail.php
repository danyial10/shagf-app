<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;


class PromotionaMessagelMail extends Mailable
{
    use Queueable, SerializesModels;

    public $message;
    public $email;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($message,$email)
    {
        $this->message = $message;
        $this->email = $email;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $to_mail = $this->email;
        $message = $this->message;
        $from_address = env('MAIL_FROM_ADDRESS');
        $from_name = env('MAIL_FROM_NAME');

        return $this->from($from_address, $from_name)
            ->to($to_mail)
            ->view('mail.promotional-message',  ['message' => (string) $this->message]);
    }
}
