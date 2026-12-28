<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CustomNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $title;
    public string $messageBody;
    public string $recipientName;
    public string $category;
    public ?string $actionText;
    public ?string $actionUrl;

    public function __construct(
        string $title,
        string $messageBody,
        string $recipientName = 'Valued Customer',
        string $category = 'general',
        ?string $actionText = null,
        ?string $actionUrl = null
    ) {
        $this->title = $title;
        $this->messageBody = $messageBody;
        $this->recipientName = $recipientName;
        $this->category = $category;
        $this->actionText = $actionText;
        $this->actionUrl = $actionUrl;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom_notification',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
