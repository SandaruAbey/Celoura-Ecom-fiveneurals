<?php

namespace App\Mail;

use App\Models\Configuration;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OrderUpdateMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120];

    public function __construct(private Order $order, private string $template, string $subject)
    {
        $this->afterCommit();
        $this->subject($subject);
    }

    public function build(): self
    {
        return $this->view($this->template, [
            'order' => $this->order,
            'customer' => $this->order->customerInfo,
            'orderItems' => $this->order->orderItems,
            'config' => Configuration::first(),
            'cancellation_reason' => $this->order->cancellation_reason,
        ]);
    }
}
