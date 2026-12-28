<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Configuration;
use App\Models\Courier;
use App\Models\Currency;
use App\Models\Order;
use App\Models\OrderLog;
use App\Notifications\SystemNotification;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const SORTS = [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'total_high' => 'Total: high to low',
        'total_low' => 'Total: low to high',
    ];

    /** The tabs above the list. "unfinished" is a card payment that was never completed. */
    private const TABS = [
        '' => 'All',
        'pending' => 'To ship',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'unfinished' => 'Unfinished payments',
    ];

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        // order_status, payment_status and placed are what the dashboard links use.
        // Either stored spelling of a status (such as "canceled") opens its tab.
        $status = collect(Order::STATUS_VALUES)->search(fn ($values) => in_array(strtolower($text('order_status')), $values, true));
        $tab = $request->query('view') === 'unfinished' ? 'unfinished' : ($status ?: '');
        $payment = in_array($text('payment_status'), ['paid', 'pending'], true) ? $text('payment_status') : '';
        $search = $text('search') ?: $text('customer_name');
        $sort = array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'newest';

        $orders = Order::with(['customerInfo', 'user'])
            ->withSum('orderItems as item_count', 'quantity')
            ->when($tab === 'unfinished', fn ($query) => $query->whereNot(fn ($query) => $query->placed()), fn ($query) => $query->placed())
            ->when($tab !== '' && $tab !== 'unfinished', fn ($query) => $query->whereIn('order_status', Order::STATUS_VALUES[$tab]))
            ->when($payment !== '', fn ($query) => $query->where('payment_status', $payment))
            ->when($search !== '', fn ($query) => $this->search($query, $search));

        match ($sort) {
            'oldest' => $orders->oldest()->orderBy('id'),
            'total_high' => $orders->orderByDesc('total_amount'),
            'total_low' => $orders->orderBy('total_amount'),
            default => $orders->latest()->orderByDesc('id'),
        };

        // Counts for the tabs, of placed orders, so each matches what its tab lists.
        $counts = Order::placed()->selectRaw('LOWER(order_status) as status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $tabCounts = collect(Order::STATUS_VALUES)->map(fn ($values) => (int) $counts->only($values)->sum());
        $tabCounts[''] = (int) $counts->sum();
        $tabCounts['unfinished'] = Order::whereNot(fn ($query) => $query->placed())->count();

        return view('orders.index', [
            'orders' => $orders->paginate(25)->withQueryString(),
            'config' => Configuration::first(),
            'tabs' => self::TABS,
            'tabCounts' => $tabCounts,
            'sorts' => self::SORTS,
            'tab' => $tab,
            'payment' => $payment,
            'search' => $search,
            'sort' => $sort,
        ]);
    }

    public function export(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';

        $status = collect(Order::STATUS_VALUES)->search(fn ($values) => in_array(strtolower($text('order_status')), $values, true));
        $tab = $request->query('view') === 'unfinished' ? 'unfinished' : ($status ?: '');
        $payment = in_array($text('payment_status'), ['paid', 'pending'], true) ? $text('payment_status') : '';
        $search = $text('search') ?: $text('customer_name');
        $sort = array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'newest';

        $orders = Order::with(['customerInfo', 'user'])
            ->withSum('orderItems as item_count', 'quantity')
            ->when($tab === 'unfinished', fn ($query) => $query->whereNot(fn ($query) => $query->placed()), fn ($query) => $query->placed())
            ->when($tab !== '' && $tab !== 'unfinished', fn ($query) => $query->whereIn('order_status', Order::STATUS_VALUES[$tab]))
            ->when($payment !== '', fn ($query) => $query->where('payment_status', $payment))
            ->when($search !== '', fn ($query) => $this->search($query, $search));

        match ($sort) {
            'oldest' => $orders->oldest()->orderBy('id'),
            'total_high' => $orders->orderByDesc('total_amount'),
            'total_low' => $orders->orderBy('total_amount'),
            default => $orders->latest()->orderByDesc('id'),
        };

        $baseCode = Currency::base()->code;
        $rows = $orders->get()->map(function (Order $order) use ($baseCode) {
            $name = trim(($order->customerInfo->first_name ?? '') . ' ' . ($order->customerInfo->last_name ?? '')) ?: ($order->user->name ?? 'Guest');

            return [
                '#' . $order->id,
                $order->created_at?->format('Y-m-d H:i') ?? '',
                $name,
                $order->customerInfo->email ?? ($order->user->email ?? ''),
                $order->customerInfo->phone ?? '',
                (int) ($order->item_count ?? 0),
                $order->statusLabel(),
                ucfirst((string) $order->payment_status),
                str_replace('_', ' ', (string) $order->payment_option),
                $order->currency_code ?: $baseCode,
                number_format((float) $order->total_amount, 2, '.', ''),
            ];
        });

        return CsvExporter::download(
            'orders-' . now()->format('Y-m-d') . '.csv',
            ['Order ID', 'Date', 'Customer', 'Email', 'Phone', 'Items', 'Status', 'Payment Status', 'Payment Method', 'Currency', 'Total'],
            $rows
        );
    }

    public function show($id)
    {
        $order = Order::with(['customerInfo', 'user', 'orderItems.product', 'orderItems.variant', 'logs.user', 'paymentConfirmedBy', 'courier'])->findOrFail($id);

        return view('orders.show', [
            'order' => $order,
            'config' => Configuration::first(),
            'customerOrders' => $order->user_id ? Order::where('user_id', $order->user_id)->placed()->count() : 0,
            'statuses' => Order::STATUS_LABELS,
            'couriers' => Courier::active()->orderBy('name')->get(),
        ]);
    }

    public function receipt($id)
    {
        $order = Order::with(['customerInfo', 'user', 'orderItems.product', 'orderItems.variant'])->findOrFail($id);
        $user = Auth::user();

        $isOwner = $user && (int) $order->user_id === (int) $user->id;
        $isStaffAllowed = $user && $user->can('view_order_management');
        abort_unless($isOwner || $isStaffAllowed, 403);

        return view('orders.receipt', [
            'isReceipt' => $order->isPaid() && request('document') !== 'invoice',
            'order' => $order,
            'config' => Configuration::first(),
        ]);
    }

    /**
     * Viewing and changing an order are now one page. Kept so old links still work.
     */
    public function edit($id)
    {
        return redirect()->route('orders.show', $id);
    }

    public function updateStatus(Request $request, $id)
    {
        $order = Order::with(['orderItems', 'user'])->findOrFail($id);
        $validated = $request->validate([
            'order_status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
            'courier_id' => ['nullable', 'integer', 'exists:couriers,id'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'courier_tracking_url' => ['nullable', 'url', 'max:255'],
            'courier_notes' => ['nullable', 'string', 'max:500'],
            'notify' => ['nullable', 'boolean'],
        ], [
            'order_status.*' => 'Choose a status from the list.',
            'cancellation_reason.max' => 'Keep the reason under 500 characters.',
            'courier_tracking_url.url' => 'Enter a valid courier tracking URL starting with http:// or https://.',
        ]);

        $from = $order->statusKey();
        $to = $validated['order_status'];
        $trackingInputProvided = $request->hasAny(['courier_id', 'courier_name', 'tracking_number', 'courier_tracking_url', 'courier_notes']);

        if ($from === $to && ! $trackingInputProvided) {
            return back()->with('info', "Order #{$order->id} is already {$order->statusLabel()}.");
        }

        DB::transaction(function () use ($order, $from, $to, $validated, $request, $trackingInputProvided) {
            $updates = [
                'order_status' => $to,
                'cancellation_reason' => $to === 'cancelled' ? ($validated['cancellation_reason'] ?? null) : null,
            ];

            if ($trackingInputProvided) {
                $updates += $this->extractTrackingUpdates($request, $validated);
            }

            $order->update($updates);

            // Cancelling puts the items back on the shelf, and undoing it takes them again.
            $order->syncStock();

            if ($from !== $to) {
                OrderLog::create(['order_id' => $order->id, 'status' => $to, 'user_id' => Auth::id(), 'created_at' => now()]);
                $this->log($order, 'status updated', "Order #{$order->id} marked as ".Order::STATUS_LABELS[$to].'.');
            } else {
                $this->log($order, 'tracking updated', "Order #{$order->id} courier/tracking details updated.");
            }
        });

        $freshOrder = $order->fresh(['user', 'customerInfo.user', 'orderItems.product']);

        if ($from !== $to) {
            $this->notifyCustomerStatusChange($freshOrder, $to);
        }

        $emailed = $from !== $to && $request->boolean('notify') && $this->emailCustomer($freshOrder, $to);

        $message = "Order #{$order->id} is now ".Order::STATUS_LABELS[$to].'.';
        if ($to === 'cancelled' && $order->isPlaced()) {
            $message .= ' Its items are back in stock.';
        }
        if ($emailed) {
            $message .= ' The customer was emailed.';
        }

        return back()->with('success', $message);
    }

    public function updateTracking(Request $request, $id)
    {
        $order = Order::with('user')->findOrFail($id);
        $validated = $request->validate([
            'courier_id' => ['nullable', 'integer', 'exists:couriers,id'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'courier_tracking_url' => ['nullable', 'url', 'max:255'],
            'courier_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'courier_tracking_url.url' => 'Enter a valid courier tracking URL starting with http:// or https://.',
        ]);

        $order->update($this->extractTrackingUpdates($request, $validated));
        $this->log($order, 'tracking updated', "Order #{$order->id} courier/tracking details updated.");

        if ($order->user && $order->fresh()->hasTracking()) {
            try {
                $order->user->notify(new SystemNotification([
                    'title' => "Tracking Updated — Order #{$order->id}",
                    'message' => trim('Courier: ' . ($order->courier_name ?: 'Assigned') . ($order->tracking_number ? " · Tracking #: {$order->tracking_number}" : '')),
                    'category' => 'order',
                    'action_text' => 'Track Order',
                    'action_url' => $order->courier_tracking_url ?: route('my.orders'),
                ]));
            } catch (\Throwable $e) {
                Log::warning("Order #{$order->id} tracking notification failed: " . $e->getMessage());
            }
        }

        return back()->with('success', "Order #{$order->id} courier & tracking details saved.");
    }

    public function updatePayment(Request $request, $id)
    {
        $order = Order::with('orderItems')->findOrFail($id);
        $validated = $request->validate(
            [
                'payment_status' => ['required', Rule::in(['paid', 'pending'])],
                'payment_remarks' => ['nullable', 'string', 'max:1000'],
            ],
            [
                'payment_status.*' => 'Choose paid or not paid.',
                'payment_remarks.max' => 'Keep remarks under 1,000 characters.',
            ]
        );

        $hasRemarksInput = $request->has('payment_remarks');
        $newRemarks = $hasRemarksInput ? (trim((string) $request->input('payment_remarks')) ?: null) : $order->payment_remarks;

        if ($order->payment_status === $validated['payment_status'] && (! $hasRemarksInput || $newRemarks === $order->payment_remarks)) {
            return back();
        }

        $wasPaid = $order->payment_status === 'paid';

        DB::transaction(function () use ($order, $validated, $newRemarks, $hasRemarksInput) {
            $paid = $validated['payment_status'] === 'paid';
            $updates = [
                'payment_status' => $validated['payment_status'],
                'payment_completed_at' => $paid ? ($order->payment_completed_at ?? now()) : null,
                'payment_confirmed_by' => $paid ? ($order->payment_confirmed_by ?? Auth::id()) : null,
            ];

            if ($hasRemarksInput) {
                $updates['payment_remarks'] = $newRemarks;
            }

            $order->update($updates);

            // A finished card payment becomes a placed order, which holds its stock.
            $order->syncStock();

            $note = "Order #{$order->id} marked as " . ($paid ? 'paid' : 'not paid') . '.';
            if ($newRemarks) {
                $note .= " Remarks: {$newRemarks}";
            }
            $this->log($order, 'payment updated', $note);
        });

        $receiptSent = false;
        if (! $wasPaid && $validated['payment_status'] === 'paid') {
            $freshOrder = $order->fresh(['user', 'customerInfo.user', 'orderItems.product']);
            $this->notifyCustomerPaymentConfirmed($freshOrder);
            $receiptSent = $this->emailPaymentReceipt($freshOrder);
        }

        return back()->with('success', $validated['payment_status'] === 'paid'
            ? "Order #{$order->id} payment confirmed" . ($receiptSent ? ' and receipt emailed to customer.' : '.')
            : "Order #{$order->id} is marked as not paid.");
    }

    public function destroy($id)
    {
        $order = Order::findOrFail($id);

        // Real orders are kept for the records. Cancel one instead. Only unfinished card payments can go.
        if ($order->isPlaced()) {
            return back()->with('danger', "Order #{$order->id} was placed, so it cannot be deleted. Cancel it instead.");
        }

        DB::transaction(function () use ($order) {
            $order->orderItems()->delete();
            $order->logs()->delete();
            $order->delete();
            $this->log($order, 'deleted', "Unfinished order #{$order->id} deleted.");
        });

        return redirect()->route('orders', ['view' => 'unfinished'])->with('success', "Order #{$order->id} was deleted.");
    }

    /**
     * An order number ("#12" or "12"), or part of the customer's name, email or phone.
     */
    private function search($query, string $search)
    {
        $number = ltrim($search, '#');

        return $query->where(function ($query) use ($search, $number) {
            if (ctype_digit($number)) {
                $query->orWhere('id', (int) $number);
            }

            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->orWhereHas('customerInfo', fn ($info) => $info
                ->whereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", [$like])
                ->orWhere('phone', 'like', $like))
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', $like)->orWhere('name', 'like', $like));
        });
    }

    private function extractTrackingUpdates(Request $request, array $validated): array
    {
        $courierId = ! empty($validated['courier_id']) ? (int) $validated['courier_id'] : null;
        $courier = $courierId ? Courier::find($courierId) : null;

        $courierName = trim((string) ($validated['courier_name'] ?? '')) ?: ($courier?->name);
        $trackingUrl = trim((string) ($validated['courier_tracking_url'] ?? '')) ?: ($courier?->tracking_url);
        $courierNotes = trim((string) ($validated['courier_notes'] ?? '')) ?: ($courier?->notes);
        $trackingNo = trim((string) ($validated['tracking_number'] ?? '')) ?: null;

        return [
            'courier_id' => $courier?->id,
            'courier_name' => $courierName ?: null,
            'tracking_number' => $trackingNo,
            'courier_tracking_url' => $trackingUrl ?: null,
            'courier_notes' => $courierNotes ?: null,
        ];
    }

    private function notifyCustomerStatusChange(Order $order, string $status): void
    {
        if (! $order->user) {
            return;
        }

        $label = Order::STATUS_LABELS[$status] ?? ucfirst($status);
        $msg = match ($status) {
            'pending' => "Your order #{$order->id} is being prepared.",
            'shipped' => "Your order #{$order->id} has shipped!" . ($order->tracking_number ? " Tracking #: {$order->tracking_number}" : ''),
            'delivered' => "Your order #{$order->id} has been delivered. Tap to rate your items!",
            'cancelled' => "Your order #{$order->id} was cancelled." . ($order->cancellation_reason ? " Reason: {$order->cancellation_reason}" : ''),
            default => "Your order #{$order->id} status changed to {$label}.",
        };

        try {
            $order->user->notify(new SystemNotification([
                'title' => "Order #{$order->id} — {$label}",
                'message' => $msg,
                'category' => 'order',
                'action_text' => $status === 'delivered' ? 'View & Rate Order' : 'View Order',
                'action_url' => route('my.orders'),
            ]));
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->id} in-app notification failed: " . $e->getMessage());
        }
    }

    private function notifyCustomerPaymentConfirmed(Order $order): void
    {
        if (! $order->user) {
            return;
        }

        try {
            $order->user->notify(new SystemNotification([
                'title' => "Payment Confirmed — Order #{$order->id}",
                'message' => "We confirmed your payment of {$order->money($order->total_amount)}. Your receipt is ready.",
                'category' => 'order',
                'action_text' => 'View Receipt',
                'action_url' => route('my.orders.receipt', $order->id),
            ]));
        } catch (\Throwable $e) {
            Log::warning("Order #{$order->id} payment notification failed: " . $e->getMessage());
        }
    }

    private function emailPaymentReceipt(Order $order): bool
    {
        $email = $order->customerEmail();
        if (! $email) {
            return false;
        }

        $order->loadMissing(['customerInfo.user', 'orderItems.product']);

        try {
            Mail::send('emails.payment_receipt', [
                'order' => $order,
                'customer' => $order->customerInfo,
                'orderItems' => $order->orderItems,
                'config' => Configuration::first(),
            ], fn ($message) => $message->to($email, $order->customerName())->subject("Payment Receipt — Order #{$order->id}"));

            return true;
        } catch (\Throwable $e) {
            Log::error("Order #{$order->id} payment receipt email failed: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Returns whether an email was sent for any of the 4 order statuses.
     */
    private function emailCustomer(Order $order, string $status): bool
    {
        $templates = [
            'pending' => ['emails.order_processing', 'Your order is being prepared'],
            'shipped' => ['emails.order_shipped', 'Your order has shipped'],
            'delivered' => ['emails.order_delivered', 'Your order has been delivered'],
            'cancelled' => ['emails.order_cancelled', 'Your order was cancelled'],
        ];
        $email = $order->customerEmail();

        if (! isset($templates[$status]) || ! $email) {
            return false;
        }

        [$view, $subject] = $templates[$status];
        $order->load(['customerInfo.user', 'orderItems.product']);

        try {
            Mail::send($view, [
                'order' => $order,
                'customer' => $order->customerInfo,
                'orderItems' => $order->orderItems,
                'config' => Configuration::first(),
                'cancellation_reason' => $order->cancellation_reason,
            ], fn ($message) => $message->to($email, $order->customerName())->subject("{$subject} - Order #{$order->id}"));

            return true;
        } catch (\Throwable $e) {
            // The change is saved either way. A failed email is logged for staff to follow up.
            Log::error("Order #{$order->id} status email failed: ".$e->getMessage());

            return false;
        }
    }

    private function log(Order $order, string $action, string $description): void
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'model' => 'Order',
            'model_id' => $order->id,
            'description' => $description,
        ]);
    }
}
