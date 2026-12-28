<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Stripe\PaymentIntent;
use App\Models\Order;
use Stripe\Webhook;
use Stripe\Stripe;

class StripeService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    
    public function createPaymentIntent($order ,$currency)
    {

        $order = Order::find($order->id);
        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        try {

            $paymentIntent = PaymentIntent::create([
                'amount' => $order->total_amount * 100, // Stripe expects cents
                'currency' => $currency,
                'metadata' => [
                    'order_id' => $order->id,
                ],
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
            ]);

            
            $order->update([
                'payment_option' => 'stripe',
                'payhere_payment_id' => $paymentIntent->id
            ]);

            return response()->json([
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id
            ]);

        } catch (\Exception $e) {
            Log::error('Stripe Payment Intent Error: ' . $e->getMessage());
            return response()->json(['error' => 'Payment setup failed'], 500);
        }
    }

    /**
     * Handle successful payment
     */
    public function paymentSuccess(Request $request)
    {
        try {
            $paymentIntentId = $request->payment_intent;
            
            $order = Order::where('payhere_payment_id', $paymentIntentId)->first();
            
            if (!$order) {
                return redirect()->route('checkout')->with('error', 'Order not found');
            }

            $paymentIntent = PaymentIntent::retrieve($paymentIntentId);
            
            if ($paymentIntent->status === 'succeeded') {
                $order->update([
                    'order_status' => 'paid',
                    'payment_completed_at' => now(),
                ]);


                return redirect()->route('order.success', $order->order_uuid)
                    ->with('success', 'Payment successful!');
            }

            return redirect()->route('checkout')
                ->with('error', 'Payment verification failed');

        } catch (\Exception $e) {
            Log::error('Payment Success Error: ' . $e->getMessage());
            return redirect()->route('checkout')
                ->with('error', 'Payment processing error');
        }
    }

    /**
     * Handle payment cancellation
     */
    public function paymentCancel()
    {
        return redirect()->route('checkout')
            ->with('error', 'Payment was cancelled');
    }

    /**
     * Handle Stripe webhooks
     */
    public function handleWebhook(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $webhookSecret = config('services.stripe.webhook.secret');

        try {
            if (app()->environment('local') && !$webhookSecret) {
                $event = json_decode($payload, true);
            } else {
                $event = Webhook::constructEvent($payload, $signature, $webhookSecret);
            }
        } catch (\Exception $e) {
            Log::error('Webhook signature verification failed: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        // Handle the event
        switch ($event['type']) {
            case 'payment_intent.succeeded':
                $this->handlePaymentIntentSucceeded($event['data']['object']);
                break;
            
            case 'payment_intent.payment_failed':
                $this->handlePaymentIntentFailed($event['data']['object']);
                break;
            
            case 'charge.dispute.created':
                $this->handleChargeDispute($event['data']['object']);
                break;

            default:
                Log::info('Unhandled webhook event: ' . $event['type']);
        }

        return response()->json(['status' => 'success']);
    }

    /**
     * Handle successful payment intent
     */
    private function handlePaymentIntentSucceeded($paymentIntent)
    {
        $order = Order::where('payment_intent_id', $paymentIntent['id'])->first();
        
        if ($order && $order->status !== 'paid') {
            $order->update([
                'status' => 'paid',
                'payment_status' => 'completed',
                'paid_at' => now(),
            ]);

            // Send confirmation email, update inventory, etc.
            Log::info('Payment completed for order: ' . $order->id);
        }
    }

    /**
     * Handle failed payment intent
     */
    private function handlePaymentIntentFailed($paymentIntent)
    {
        $order = Order::where('payment_intent_id', $paymentIntent['id'])->first();
        
        if ($order) {
            $order->update([
                'payment_status' => 'failed',
                'payment_error' => $paymentIntent['last_payment_error']['message'] ?? 'Payment failed'
            ]);

            Log::warning('Payment failed for order: ' . $order->id);
        }
    }

    /**
     * Handle charge disputes
     */
    private function handleChargeDispute($dispute)
    {
        // Handle dispute logic here
        Log::warning('Charge dispute created: ' . $dispute['id']);
    }
}