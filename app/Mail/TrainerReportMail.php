<?php


namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TrainerReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public $filePath;
    public $fileName;
    public $email;
    public $name;

    public function __construct($filePath, $fileName,$email,$name)
    {
        $this->filePath = $filePath;
        $this->fileName = $fileName;
        $this->email = $email;
        $this->name = $name;
       
    }

    public function build()
    {
        $subject = "Trainer Report";
        $from_address = env('MAIL_FROM_ADDRESS');
        $from_name = env('MAIL_FROM_NAME');

        return $this->from($from_address, $from_name)
            ->subject($subject)
            ->view('mail.trainer_report', ['name' => $this->name])
            ->attach($this->filePath, [
                'as' => $this->fileName,
                'mime' => 'text/csv',
            ]);
    }
}




?>