<?php

namespace App\Mail;

use App\User;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

class SendTransactionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($params)
    {
        Log::info('params email' , [$params]);
        $this->email = $params['email'];
        $this->data = $params;
        $this->subject = $params['subject'];
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $user = User::with('userprofile')->where('email', $this->email)->first();
        if($user) {
            $lang = $user->userprofile->language;
        } else {
            $lang = 'en';
        }
            
        $subject = $this->subject;
        $data = $this->data;
        $to_mail = $this->email;
        $from_address = env('MAIL_FROM_ADDRESS');
        $from_name = env('MAIL_FROM_NAME');

        return $this->from($from_address, $from_name)
        ->to($to_mail)
        ->subject($subject)
        ->view('mail.user-transaction-mail', compact('data','lang'));
    }
}
