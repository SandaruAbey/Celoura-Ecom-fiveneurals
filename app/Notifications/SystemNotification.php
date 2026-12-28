<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SystemNotification extends Notification
{
    use Queueable;

    protected array $data;

    /**
     * Create a new notification instance.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->data['title'] ?? config('app.name'))
            ->line($this->data['message'] ?? '');

        if (! empty($this->data['action_url'])) {
            $mail->action($this->data['action_text'] ?? 'View Details', $this->data['action_url']);
        }

        return $mail;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $sender = $this->data['sender'] ?? null;

        if ($sender instanceof User) {
            $senderPayload = [
                'id' => $sender->id,
                'name' => $sender->name,
            ];
        } elseif (is_array($sender)) {
            $senderPayload = [
                'id' => $sender['id'] ?? null,
                'name' => $sender['name'] ?? 'System',
            ];
        } else {
            $senderPayload = [
                'id' => null,
                'name' => is_string($sender) && $sender !== '' ? $sender : 'System',
            ];
        }

        return [
            'title' => $this->data['title'] ?? 'Notification',
            'message' => $this->data['message'] ?? '',
            'category' => $this->data['category'] ?? 'general',
            'action_text' => $this->data['action_text'] ?? null,
            'action_url' => $this->data['action_url'] ?? null,
            'sender' => $senderPayload,
        ];
    }
}
