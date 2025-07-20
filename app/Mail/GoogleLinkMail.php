<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;

class GoogleLinkMail extends Mailable
{
    use Queueable, SerializesModels;
    public $email;
    public $content;
    public $link;
    public $date;
    public $time;

    /**
     * Create a new message instance.
     *
     * @return void
     */
   public function __construct($email, $content, $link,$date,$time)
    {
        $this->email = $email;
        $this->content = $content;
        $this->link = $link;
        $this->date = $date;
        $this->time = $time;
    }

    public function build()
    {
        return $this->subject('Google Meet Link') // optional subject
                    ->view('mail.google-link-mail')
                    ->with([
                        'email' => $this->email,
                        'content' => $this->content, // ✅ changed from 'message'
            'link' => $this->link, // ✅ changed from 'message'
            'date' => $this->date, // ✅ changed from 'message'
            'time' => $this->time, // ✅ changed from 'message'

        ]);
    }

}