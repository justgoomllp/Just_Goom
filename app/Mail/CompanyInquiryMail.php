<?php

namespace App\Mail;

use App\Models\CompanyProfile;
use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CompanyInquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Inquiry $inquiry,
        public User $companyUser,
        public ?CompanyProfile $companyProfile = null,
    ) {
    }

    public function envelope(): Envelope
    {
        $replyTo = [];
        if (filled($this->inquiry->sender_email)) {
            $replyTo[] = new Address(
                $this->inquiry->sender_email,
                $this->inquiry->sender_name ?: $this->inquiry->sender_email
            );
        }

        return new Envelope(
            subject: 'New inquiry: '.$this->inquiry->subject,
            replyTo: $replyTo,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.company-inquiry',
        );
    }
}
