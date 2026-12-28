<?php
namespace App\Services;

class PayHereService
{
    private $merchantId;
    private $merchantSecret;
    private $baseUrl;

    public function __construct()
    {
        $this->merchantId = config('services.payhere.merchant_id');
        $this->merchantSecret = config('services.payhere.merchant_secret');
        $this->baseUrl = config('services.payhere.mode') === 'live' 
            ? config('services.payhere.live_url')
            : config('services.payhere.sandbox_url');
    }

    public function generateHash($orderId, $amount, $currency = 'LKR')
    {
        $merchantSecret = strtoupper(md5($this->merchantSecret));
        $amountFormatted = number_format($amount, 2, '.', '');
        
        $hash = strtoupper(md5(
            $this->merchantId . 
            $orderId . 
            $amountFormatted . 
            $currency . 
            $merchantSecret
        ));
        
        return $hash;
    }

    public function verifyPayment($merchantId, $orderId, $amount, $currency, $statusCode, $md5sig)
    {
        $configuredMerchantId = trim((string) $this->merchantId);
        $configuredSecret = trim((string) $this->merchantSecret);

        if (
            $configuredMerchantId === ''
            || $configuredSecret === ''
            || ! hash_equals($configuredMerchantId, (string) $merchantId)
        ) {
            return false;
        }

        $merchantSecret = strtoupper(md5($configuredSecret));

        $localMd5sig = strtoupper(md5(
            $configuredMerchantId .
            $orderId .
            $amount .
            $currency .
            $statusCode .
            $merchantSecret
        ));

        $verified = is_string($md5sig) && $md5sig !== '' && hash_equals($localMd5sig, strtoupper($md5sig));

        \Log::info('PayHere signature check', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'verified' => $verified,
        ]);

        return $verified;
    }

    public function preparePaymentData($order, $customerInfo)
    {
        return [
            'merchant_id' => $this->merchantId,
            'return_url' => route('payment.return'),
            'cancel_url' => route('payment.cancel'),
            'notify_url' => route('payment.notify'),
            'order_id' => $order->order_uuid,
            'items' => $order->orderNumber(),
            // Charged in the currency the order was placed in. The merchant account must accept it.
            'currency' => $order->currency,
            'amount' => number_format((float) $order->total_amount, 2, '.', ''),
            'first_name' => $customerInfo->first_name,
            'last_name' => $customerInfo->last_name,
            'email' => $customerInfo->user->email,
            'phone' => $customerInfo->phone,
            'address' => $customerInfo->address,
            'city' => $customerInfo->city,
            'country' => $customerInfo->country,
            'hash' => $this->generateHash($order->order_uuid, $order->total_amount, $order->currency)
        ];
    }
}