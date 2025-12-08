<?php

namespace App\Mail;

use App\Models\Person;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PopularPersonMail extends Mailable
{
    use Queueable, SerializesModels;

    public $person;

    public function __construct(Person $person)
    {
        $this->person = $person;
    }

    public function build()
    {
        return $this->subject("Popular Person Alert: {$this->person->name}")
                    ->view('emails.popular-person')
                    ->with(['person' => $this->person]);
    }
}
