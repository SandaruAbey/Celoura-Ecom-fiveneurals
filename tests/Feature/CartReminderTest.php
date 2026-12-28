<?php

namespace Tests\Feature;

use App\Mail\CartReminderEmail;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Configuration;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class CartReminderTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Product $cinnamon;

    private Product $cardamom;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('user');
        Configuration::query()->delete();
        Configuration::forceCreate(['currancy' => 'AUD']);
        Setting::query()->delete();
        Setting::forceCreate(['enable_recaptcha' => false]);

        $this->customer = $this->customer();
        $this->category = Category::forceCreate(['name' => 'Spices', 'slug' => 'spices', 'is_active' => true, 'created_by' => $this->customer->id]);
        $this->cinnamon = $this->product('Cinnamon');
        $this->cardamom = $this->product('Cardamom');

        Carbon::setTestNow('2026-11-05 10:00:00');
    }

    private function customer(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole('user');

        return $user;
    }

    private function product(string $name, float $price = 10): Product
    {
        return Product::forceCreate([
            'name' => $name,
            'description' => 'A spice',
            'price' => $price,
            'is_active' => true,
            'category_id' => $this->category->id,
            'created_by' => $this->customer->id,
            'is_stock_available' => true,
            'available_qty' => 50,
            'is_sell_as_a_single_item' => false,
        ]);
    }

    private function line(?Product $product = null, ?User $user = null, array $attributes = []): Cart
    {
        return Cart::create($attributes + [
            'user_id' => ($user ?? $this->customer)->id,
            'product_id' => ($product ?? $this->cinnamon)->id,
            'quantity' => 1,
            'price' => 10,
            'total' => 10,
            'status' => 'pending',
        ]);
    }

    private function run24Hours(): void
    {
        $this->travel(24)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
    }

    public function test_a_customer_is_reminded_once_after_24_quiet_hours(): void
    {
        Mail::fake();
        $this->line();

        $this->run24Hours();

        Mail::assertSent(CartReminderEmail::class, 1);
        Mail::assertSent(CartReminderEmail::class, fn ($mail) => $mail->hasTo($this->customer->email));

        // Every later run, including much later, stays silent about the same items.
        $this->artisan('email:cart-reminders')->assertSuccessful();
        $this->travel(7)->days();
        $this->artisan('email:cart-reminders')->assertSuccessful();

        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_no_reminder_before_24_hours(): void
    {
        Mail::fake();
        $this->line();

        $this->travel(24)->hours();
        $this->travel(-1)->seconds();
        $this->artisan('email:cart-reminders')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_any_change_inside_the_24_hours_restarts_the_wait(): void
    {
        Mail::fake();
        $line = $this->line();

        $this->travel(23)->hours();
        $line->update(['quantity' => 2, 'total' => 20]);

        $this->travel(23)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(1)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_an_old_item_does_not_trigger_a_reminder_while_a_new_item_is_still_recent(): void
    {
        Mail::fake();
        $this->line($this->cinnamon);

        $this->travel(23)->hours();
        $this->line($this->cardamom);

        $this->travel(1)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(23)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();

        Mail::assertSent(CartReminderEmail::class, 1);
        Mail::assertSent(CartReminderEmail::class, fn ($mail) => $mail->cartItems->count() === 2);
    }

    public function test_items_added_later_earn_one_new_reminder_after_another_quiet_24_hours(): void
    {
        Mail::fake();
        $this->line($this->cinnamon);
        $this->run24Hours();
        Mail::assertSent(CartReminderEmail::class, 1);

        $this->travel(3)->days();
        $this->line($this->cardamom);

        $this->travel(23)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 1);

        $this->travel(1)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 2);

        $this->travel(7)->days();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 2);
    }

    public function test_changing_the_quantity_of_a_reminded_item_does_not_send_another_reminder(): void
    {
        Mail::fake();
        $line = $this->line();
        $this->run24Hours();

        $this->travel(1)->hours();
        $line->update(['quantity' => 3, 'total' => 30]);
        $this->run24Hours();

        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_removing_an_item_restarts_the_wait_for_the_rest_of_the_cart(): void
    {
        Mail::fake();
        $this->line($this->cinnamon);

        $this->travel(23)->hours();
        $recent = $this->line($this->cardamom);

        $this->travel(2)->hours();
        $this->actingAs($this->customer)->post(route('cart.remove', $recent->id))->assertRedirect();

        $this->travel(1)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(23)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_recording_a_reminder_does_not_change_updated_at(): void
    {
        Mail::fake();
        $line = $this->line();
        $changedAt = $line->fresh()->updated_at->toDateTimeString();

        $this->run24Hours();

        $line->refresh();
        $this->assertNotNull($line->reminder_sent_at);
        $this->assertSame(now()->toDateTimeString(), $line->reminder_sent_at->toDateTimeString());
        $this->assertSame($changedAt, $line->updated_at->toDateTimeString());
    }

    public function test_viewing_the_cart_does_not_count_as_a_change(): void
    {
        Mail::fake();
        // 3 x 1.10 is 3.3000000000000003 in floating point.
        $product = $this->product('Pepper', 1.10);
        $line = $this->line($product, null, ['quantity' => 3, 'price' => 1.10, 'total' => 3.30]);
        $changedAt = $line->fresh()->updated_at->toDateTimeString();

        $this->travel(23)->hours();
        $this->actingAs($this->customer)->get(route('cart'))->assertOk();

        $this->assertSame($changedAt, $line->fresh()->updated_at->toDateTimeString());

        $this->travel(1)->hours();
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_one_failed_email_does_not_stop_the_others_and_is_retried_on_the_next_run(): void
    {
        $transport = new class extends AbstractTransport
        {
            public array $failFor = [];

            public array $delivered = [];

            protected function doSend(SentMessage $message): void
            {
                foreach ($message->getEnvelope()->getRecipients() as $recipient) {
                    if (in_array($recipient->getAddress(), $this->failFor, true)) {
                        throw new \RuntimeException('Mail server refused the message');
                    }

                    $this->delivered[] = $recipient->getAddress();
                }
            }

            public function __toString(): string
            {
                return 'flaky';
            }
        };

        config(['mail.mailers.flaky' => ['transport' => 'flaky'], 'mail.default' => 'flaky']);
        Mail::extend('flaky', fn () => $transport);

        $failing = $this->customer(['email' => 'failing@example.com']);
        $other = $this->customer(['email' => 'other@example.com']);
        $transport->failFor = ['failing@example.com'];
        $this->line(null, $this->customer);
        $failingLine = $this->line(null, $failing);
        $this->line(null, $other);

        $this->travel(24)->hours();
        $this->artisan('email:cart-reminders')->assertFailed();

        $this->assertEqualsCanonicalizing([$this->customer->email, 'other@example.com'], $transport->delivered);
        $this->assertNull($failingLine->fresh()->reminder_sent_at);

        // The mail server recovers: only the customer who missed out is emailed, and only once.
        $transport->failFor = [];
        $transport->delivered = [];
        $this->artisan('email:cart-reminders')->assertSuccessful();
        $this->artisan('email:cart-reminders')->assertSuccessful();

        $this->assertSame(['failing@example.com'], $transport->delivered);
        $this->assertNotNull($failingLine->fresh()->reminder_sent_at);
    }

    public function test_guest_carts_never_get_a_reminder(): void
    {
        Mail::fake();
        $line = Cart::create([
            'guest_token' => 'guest-token',
            'product_id' => $this->cinnamon->id,
            'quantity' => 1,
            'price' => 10,
            'total' => 10,
            'status' => 'pending',
        ]);

        $this->run24Hours();

        Mail::assertNothingSent();
        $this->assertNull($line->fresh()->reminder_sent_at);
    }

    public function test_a_guest_line_moved_into_an_account_waits_from_the_move(): void
    {
        Mail::fake();
        $line = Cart::create([
            'guest_token' => 'guest-token',
            'product_id' => $this->cinnamon->id,
            'quantity' => 1,
            'price' => 10,
            'total' => 10,
            'status' => 'pending',
        ]);

        $this->travel(5)->days();
        $line->update(['user_id' => $this->customer->id, 'guest_token' => null]);

        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertNothingSent();

        $this->run24Hours();
        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_blocked_and_deleted_customers_and_finished_lines_are_left_out(): void
    {
        Mail::fake();
        $blocked = $this->customer(['is_blocked' => true]);
        $deleted = $this->customer();
        $this->line(null, $blocked);
        $this->line(null, $deleted);
        $deleted->delete();
        $this->line(null, null, ['status' => 'completed']);

        $this->run24Hours();

        Mail::assertNothingSent();
    }

    public function test_an_unverified_address_gets_no_reminder_until_it_is_verified(): void
    {
        Mail::fake();
        $user = $this->customer(['email_verified_at' => null]);
        $this->line(null, $user);

        $this->run24Hours();
        Mail::assertNothingSent();

        $user->update(['email_verified_at' => now()]);
        $this->artisan('email:cart-reminders')->assertSuccessful();
        Mail::assertSent(CartReminderEmail::class, 1);
    }

    public function test_the_email_lists_only_the_customers_pending_lines(): void
    {
        Mail::fake();
        $other = $this->customer();
        $this->line($this->cinnamon);
        $this->line($this->cardamom, null, ['status' => 'completed']);
        $otherLine = $this->line($this->cardamom, $other);

        $this->run24Hours();

        Mail::assertSent(CartReminderEmail::class, function ($mail) use ($otherLine) {
            return $mail->hasTo($this->customer->email)
                && $mail->cartItems->pluck('product_id')->all() === [$this->cinnamon->id]
                && ! $mail->cartItems->contains('id', $otherLine->id);
        });
    }

    public function test_the_schedule_does_not_let_runs_overlap(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'email:cart-reminders'));

        $this->assertNotNull($event);
        $this->assertTrue($event->withoutOverlapping);
    }
}
