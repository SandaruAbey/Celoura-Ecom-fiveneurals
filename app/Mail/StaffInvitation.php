<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Invites a new staff member to set their own password. No password is ever sent by email.
 */
class StaffInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $url, public string $role, public ?string $invitedBy) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'You are invited to '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.staff_invitation');
    }
}
