<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StaffReferenceCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public $staffName;
    public $referenceCode;

    public function __construct($staffName, $referenceCode)
    {
        $this->staffName = $staffName;
        $this->referenceCode = $referenceCode;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Staff Reference Code',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.staff-reference-code',
            with: [
                'name' => $this->staffName,
                'code' => $this->referenceCode,
            ],
        );
    }
}