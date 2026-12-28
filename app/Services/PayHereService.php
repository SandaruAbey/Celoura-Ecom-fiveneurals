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
        $merchantSecret = strtoupper(md5($this->merchantSecret));
        
        $localMd5sig = strtoupper(md5(
            $merchantId . 
            $orderId . 
            $amount . 
            $currency . 
            $statusCode . 
            $merchantSecret
        ));
        
        \Log::info('PayHere Verification Debug', [
            'merchant_id' => $merchantId,
            'order_id' => $orderId,
            'amount' => $amount,
            'currency' => $currency,
            'status_code' => $statusCode,
            'received_md5sig' => $md5sig,
            'calculated_md5sig' => $localMd5sig,
            'verification_result' => ($localMd5sig === $md5sig)
        ]);
        
        return ($localMd5sig === $md5sig);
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