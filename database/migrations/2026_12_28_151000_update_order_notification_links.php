<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('notification_logs')->where('category', 'order')->whereNotNull('action_url')
            ->select('id', 'action_url')->chunkById(200, function ($notifications) {
                foreach ($notifications as $notification) {
                    $url = $notification->action_url;
                    $path = parse_url($url, PHP_URL_PATH);
                    if (! preg_match('~/(?:orders/show/(\d+)|my-orders/(\d+)/receipt)$~', (string) $path, $match)) {
                        continue;
                    }

                    $receipt = isset($match[2]);
                    $order = DB::table('orders')->find($receipt ? $match[2] : $match[1]);
                    if (! $order) {
                        continue;
                    }

                    $reference = $receipt ? $order->receipt_uuid : $order->order_uuid;
                    $newPath = preg_replace('~/\d+(?=/receipt$|$)~', '/'.$reference, $path);
                    DB::table('notification_logs')->where('id', $notification->id)
                        ->update(['action_url' => str_replace($path, $newPath, $url)]);
                }
            });
    }

    public function down(): void
    {
        // Delivered notifications retain their public references.
    }
};
