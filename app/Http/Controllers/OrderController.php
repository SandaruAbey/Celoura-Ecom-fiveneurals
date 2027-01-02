<?php

namespace App\Http\Controllers;

use App\Mail\OrderUpdateMail;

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
                $order->orderNumber(),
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
        $order = Order::with(['customerInfo', 'user', 'orderItems.product', 'orderItems.variant', 'logs.user', 'paymentConfirmedBy', 'courier'])->where('order_uuid', $id)->firstOrFail();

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
        $order = Order::with(['customerInfo', 'user', 'orderItems.product', 'orderItems.variant'])->where('invoice_uuid', $id)->orWhere(fn ($q) => $q->where('receipt_uuid', $id)->where('payment_status', 'paid'))->firstOrFail();
        $user = Auth::user();

        $isOwner = $user && (int) $order->user_id === (int) $user->id;
        $isStaffAllowed = $user && $user->can('view_order_management');
        abort_unless($isOwner || $isStaffAllowed, 403);

        return view('orders.receipt', [
            'isReceipt' => strtolower($id) === $order->receipt_uuid,
            'order' => $order,
            'config' => Configuration::first(),
        ]);
    }

    public function sticker(Request $request, $id)
    {
        $order = Order::with(['customerInfo', 'user', 'orderItems.product'])->where('order_uuid', $id)->firstOrFail();
        $shape = $request->query('shape') === 'square' ? 'square' : 'circle';
        $theme = $request->query('theme') === 'pink' ? 'pink' : 'bw';

        return view('orders.sticker', [
            'order' => $order,
            'config' => Configuration::first(),
            'shape' => $shape,
            'theme' => $theme,
        ]);
    }

    public function paymentSlip($id)
    {
        $order = Order::where('order_uuid', $id)->firstOrFail();
        $user = Auth::user();

        $isOwner = $user && (int) $order->user_id === (int) $user->id;
        $isStaffAllowed = $user && $user->can('view_order_management');
        abort_unless($isOwner || $isStaffAllowed, 403);

        $path = ltrim((string) $order->direct_payment_slip, '/');
        abort_if($path === '' || str_contains($path, '..'), 404);

        $disk = \Illuminate\Support\Facades\Storage::disk('local')->exists($path)
            ? 'local'
            : (\Illuminate\Support\Facades\Storage::disk('public')->exists($path) ? 'public' : null);

        abort_if($disk === null, 404);

        return \Illuminate\Support\Facades\Storage::disk($disk)->response($path, basename($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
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
        $order = Order::with(['orderItems', 'user'])->where('order_uuid', $id)->firstOrFail();
        $validated = $request->validate([
            'order_status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
            'payment_status' => ['nullable', Rule::in(['paid', 'pending'])],
            'payment_remarks' => ['nullable', 'string', 'max:1000'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
            'courier_id' => ['nullable', 'integer', 'exists:couriers,id'],
            'courier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'courier_tracking_url' => ['nullable', 'url', 'max:255'],
            'courier_notes' => ['nullable', 'string', 'max:500'],
            'notify' => ['nullable', 'boolean'],
        ], [
            'order_status.*' => 'Choose a status from the list.',
            'payment_status.*' => 'Choose paid or not paid.',
            'payment_remarks.max' => 'Keep remarks under 1,000 characters.',
            'cancellation_reason.max' => 'Keep the reason under 500 characters.',
            'courier_tracking_url.url' => 'Enter a valid courier tracking URL starting with http:// or https://.',
        ]);

        $from = $order->statusKey();
        $to = $validated['order_status'];
        $statusLabels = $order->statusLabels();
        $targetLabel = $statusLabels[$to] ?? (Order::STATUS_LABELS[$to] ?? ucfirst($to));

        $hasPaymentInput = $request->filled('payment_status');
        $effectivePaymentStatus = $hasPaymentInput ? $validated['payment_status'] : $order->payment_status;
        $hasRemarksInput = $request->has('payment_remarks');
        $newRemarks = $hasRemarksInput ? (trim((string) $request->input('payment_remarks')) ?: null) : $order->payment_remarks;

        // Rule 1: Non-COD orders (Bank Transfer / Card / prepaid) must have verified payment before shipping or delivery.
        if ($order->requiresPaymentBeforeFulfillment() && in_array($to, ['shipped', 'delivered'], true) && $effectivePaymentStatus !== 'paid') {
            return back()
                ->withErrors(['payment_status' => "Verify and mark payment as Paid before changing this order to {$targetLabel}."])
                ->withInput();
        }

        // Rule 2: COD orders moving to Delivered / Picked Up while unpaid must explicitly confirm payment status.
        if ($order->isCashOnDelivery() && $to === 'delivered' && ! $order->isPaid() && ! $hasPaymentInput) {
            return back()
                ->withErrors(['payment_status' => "Please select the payment status (Paid or Not paid) before marking this COD order as {$targetLabel}."])
                ->withInput();
        }

        $paymentChanged = $hasPaymentInput && $effectivePaymentStatus !== $order->payment_status;
        $remarksChanged = $hasRemarksInput && $newRemarks !== $order->payment_remarks;
        $trackingInputProvided = $request->hasAny(['courier_id', 'courier_name', 'tracking_number', 'courier_tracking_url', 'courier_notes']);
        $trackingUpdates = $trackingInputProvided ? $this->extractTrackingUpdates($request, $validated) : [];
        $trackingChanged = $trackingInputProvided && (
            $trackingUpdates['courier_id'] !== $order->courier_id
            || $trackingUpdates['courier_name'] !== $order->courier_name
            || $trackingUpdates['tracking_number'] !== $order->tracking_number
            || $trackingUpdates['courier_tracking_url'] !== $order->courier_tracking_url
            || $trackingUpdates['courier_notes'] !== $order->courier_notes
        );

        if ($from === $to && ! $paymentChanged && ! $remarksChanged && ! $trackingChanged) {
            return back()->with('info', "Order {$order->orderNumber()} is already up to date.");
        }

        $wasPaid = $order->isPaid();

        DB::transaction(function () use ($order, $from, $to, $targetLabel, $validated, $trackingChanged, $trackingUpdates, $paymentChanged, $effectivePaymentStatus, $hasRemarksInput, $remarksChanged, $newRemarks) {
            $updates = [
                'order_status' => $to,
                'cancellation_reason' => $to === 'cancelled' ? ($validated['cancellation_reason'] ?? null) : null,
            ];

            if ($paymentChanged) {
                $paid = $effectivePaymentStatus === 'paid';
                $updates['payment_status'] = $effectivePaymentStatus;
                $updates['payment_completed_at'] = $paid ? ($order->payment_completed_at ?? now()) : null;
                $updates['payment_confirmed_by'] = $paid ? ($order->payment_confirmed_by ?? Auth::id()) : null;
            }

            if ($hasRemarksInput) {
                $updates['payment_remarks'] = $newRemarks;
            }

            if ($trackingChanged) {
                $updates += $trackingUpdates;
            }

            $order->update($updates);

            // Cancelling puts the items back on the shelf, and undoing it takes them again.
            $order->syncStock();

            if ($paymentChanged || $remarksChanged) {
                $note = "Order {$order->orderNumber()} marked as " . ($effectivePaymentStatus === 'paid' ? 'paid' : 'not paid') . '.';
                if ($newRemarks) {
                    $note .= " Remarks: {$newRemarks}";
                }
                $this->log($order, 'payment updated', $note);
            }

            if ($from !== $to) {
                OrderLog::create(['order_id' => $order->id, 'status' => $to, 'user_id' => Auth::id(), 'created_at' => now()]);
                $this->log($order, 'status updated', "Order {$order->orderNumber()} marked as {$targetLabel}.");
            }
            if ($trackingChanged) {
                $this->log($order, 'tracking updated', "Order {$order->orderNumber()} courier/tracking details updated.");
            }
        });

        $freshOrder = $order->fresh(['user', 'customerInfo.user', 'orderItems.product']);

        $receiptQueued = false;
        if (! $wasPaid && $effectivePaymentStatus === 'paid') {
            $this->notifyCustomerPaymentConfirmed($freshOrder);
            $receiptQueued = $this->emailPaymentReceipt($freshOrder);
        }

        if ($from !== $to) {
            $this->notifyCustomerStatusChange($freshOrder, $to);
        }

        $emailQueued = $from !== $to && $request->boolean('notify') && $this->emailCustomer($freshOrder, $to);

        $parts = [];
        if ($from !== $to) {
            $parts[] = "Order {$order->orderNumber()} is now {$targetLabel}.";
            if ($to === 'cancelled' && $order->isPlaced()) {
                $parts[] = 'Its items are back in stock.';
            }
        }
        if ($paymentChanged) {
            $parts[] = $effectivePaymentStatus === 'paid'
                ? 'Payment marked as Paid.'
                : 'Payment marked as Not paid.';
        } elseif ($remarksChanged && $from === $to) {
            $parts[] = 'Payment remarks saved.';
        }
        if ($trackingChanged) {
            $parts[] = 'Courier & tracking details saved.';
        }
        if ($receiptQueued) {
            $parts[] = 'Receipt email queued.';
        }
        if ($emailQueued) {
            $parts[] = 'Customer status email queued.';
        }

        return back()->with('success', implode(' ', $parts) ?: "Order {$order->orderNumber()} updated.");
    }

    public function updateTracking(Request $request, $id)
    {
        $order = Order::with('user')->where('order_uuid', $id)->firstOrFail();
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
        $this->log($order, 'tracking updated', "Order {$order->orderNumber()} courier/tracking details updated.");

        if ($order->user && $order->fresh()->hasTracking()) {
            try {
                $order->user->notify(new SystemNotification([
                    'title' => "Tracking Updated — Order {$order->orderNumber()}",
                    'message' => trim('Courier: ' . ($order->courier_name ?: 'Assigned') . ($order->tracking_number ? " · Tracking #: {$order->tracking_number}" : '')),
                    'category' => 'order',
                    'action_text' => 'Track Order',
                    'action_url' => $order->courier_tracking_url ?: route('my.orders'),
                ]));
            } catch (\Throwable $e) {
                Log::warning("Order {$order->orderNumber()} tracking notification failed: " . $e->getMessage());
            }
        }

        return back()->with('success', "Order {$order->orderNumber()} courier & tracking details saved.");
    }

    public function updatePayment(Request $request, $id)
    {
        $order = Order::with('orderItems')->where('order_uuid', $id)->firstOrFail();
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

            $note = "Order {$order->orderNumber()} marked as " . ($paid ? 'paid' : 'not paid') . '.';
            if ($newRemarks) {
                $note .= " Remarks: {$newRemarks}";
            }
            $this->log($order, 'payment updated', $note);
        });

        $receiptQueued = false;
        if (! $wasPaid && $validated['payment_status'] === 'paid') {
            $freshOrder = $order->fresh(['user', 'customerInfo.user', 'orderItems.product']);
            $this->notifyCustomerPaymentConfirmed($freshOrder);
            $receiptQueued = $this->emailPaymentReceipt($freshOrder);
        }

        return back()->with('success', $validated['payment_status'] === 'paid'
            ? "Order {$order->orderNumber()} payment confirmed" . ($receiptQueued ? '. Receipt email queued.' : '.')
            : "Order {$order->orderNumber()} is marked as not paid.");
    }

    public function destroy($id)
    {
        $order = Order::where('order_uuid', $id)->firstOrFail();

        // Real orders are kept for the records. Cancel one instead. Only unfinished card payments can go.
        if ($order->isPlaced()) {
            return back()->with('danger', "Order {$order->orderNumber()} was placed, so it cannot be deleted. Cancel it instead.");
        }

        DB::transaction(function () use ($order) {
            $order->orderItems()->delete();
            $order->logs()->delete();
            $order->delete();
            $this->log($order, 'deleted', "Unfinished order {$order->orderNumber()} deleted.");
        });

        return redirect()->route('orders', ['view' => 'unfinished'])->with('success', "Order {$order->orderNumber()} was deleted.");
    }

    /**
     * An order number ("#12" or "12"), or part of the customer's name, email or phone.
     */
    private function search($query, string $search)
    {
        return $query->where(function ($query) use ($search) {
            $query->matchingReference($search);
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
            'pending' => "Your order {$order->orderNumber()} is being prepared.",
            'shipped' => "Your order {$order->orderNumber()} has shipped!" . ($order->tracking_number ? " Tracking #: {$order->tracking_number}" : ''),
            'delivered' => "Your order {$order->orderNumber()} has been delivered. Tap to rate your items!",
            'cancelled' => "Your order {$order->orderNumber()} was cancelled." . ($order->cancellation_reason ? " Reason: {$order->cancellation_reason}" : ''),
            default => "Your order {$order->orderNumber()} status changed to {$label}.",
        };

        try {
            $order->user->notify(new SystemNotification([
                'title' => "Order {$order->orderNumber()} — {$label}",
                'message' => $msg,
                'category' => 'order',
                'action_text' => $status === 'delivered' ? 'View & Rate Order' : 'View Order',
                'action_url' => route('my.orders'),
            ]));
        } catch (\Throwable $e) {
            Log::warning("Order {$order->orderNumber()} in-app notification failed: " . $e->getMessage());
        }
    }

    private function notifyCustomerPaymentConfirmed(Order $order): void
    {
        if (! $order->user) {
            return;
        }

        try {
            $order->user->notify(new SystemNotification([
                'title' => "Payment Confirmed — Order {$order->orderNumber()}",
                'message' => "We confirmed your payment of {$order->money($order->total_amount)}. Your receipt is ready.",
                'category' => 'order',
                'action_text' => 'View Receipt',
                'action_url' => route('my.orders.receipt', $order->receipt_uuid),
            ]));
        } catch (\Throwable $e) {
            Log::warning("Order {$order->orderNumber()} payment notification failed: " . $e->getMessage());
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
            Mail::to($email, $order->customerName())->queue(new OrderUpdateMail($order, 'emails.payment_receipt', "Payment Receipt — Order {$order->orderNumber()}"));

            return true;
        } catch (\Throwable $e) {
            Log::error("Order {$order->orderNumber()} payment receipt email failed: " . $e->getMessage());

            return false;
        }
    }

    /**
     * Returns whether an email was queued for any of the 4 order statuses.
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
            Mail::to($email, $order->customerName())->queue(new OrderUpdateMail($order, $view, "{$subject} - Order {$order->orderNumber()}"));

            return true;
        } catch (\Throwable $e) {
            // The change is saved either way. A failed email is logged for staff to follow up.
            Log::error("Order {$order->orderNumber()} status email failed: ".$e->getMessage());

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
