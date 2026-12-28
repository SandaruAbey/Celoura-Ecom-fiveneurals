<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// A slow run must not overlap the next one, or customers it has not reached yet get two emails.
Schedule::command('email:cart-reminders')->everyFiveMinutes()->withoutOverlapping(60);
Schedule::command('model:prune', ['--model' => [\App\Models\Cart::class]])->daily();
