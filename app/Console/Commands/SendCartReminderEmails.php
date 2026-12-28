<?php

namespace App\Console\Commands;

use App\Mail\CartReminderEmail;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendCartReminderEmails extends Command
{
    /**
     * How long a cart must stay unchanged before its owner is reminded.
     */
    public const QUIET_HOURS = 24;

    protected $signature = 'email:cart-reminders';

    protected $description = 'Remind customers once about cart items left unchanged for 24 hours';

    public function handle(): int
    {
        $sent = 0;
        $failed = 0;

        // Going through accounts leaves out guest carts, which have no email address.
        User::query()
            ->where('is_blocked', false)
            ->whereNotNull('email_verified_at')
            ->whereHas('cart', fn ($lines) => $lines->whereNull('reminder_sent_at'))
            ->whereDoesntHave('cart', fn ($lines) => $lines->where('updated_at', '>', now()->subHours(self::QUIET_HOURS)))
            ->chunkById(100, function ($users) use (&$sent, &$failed) {
                foreach ($users as $user) {
                    try {
                        $mail = new CartReminderEmail($user);
                        Mail::to($user->email)->send($mail);
                        Cart::markReminded($mail->cartItems->modelKeys());
                        $sent++;
                    } catch (Throwable $e) {
                        // Nothing is recorded, so the next run tries this customer again.
                        report($e);
                        $this->error("Could not send a cart reminder to user {$user->id}.");
                        $failed++;
                    }
                }
            });

        $this->info("Cart reminders sent: {$sent}. Failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
