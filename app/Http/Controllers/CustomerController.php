<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Currency;
use App\Models\Order;
use App\Models\User;
use App\Support\CsvExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Shoppers: accounts with the "user" role. Order figures count placed orders, and spending counts sales
 * (placed and not cancelled), the same as the dashboard.
 */
class CustomerController extends Controller
{
    private const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'spent' => ['spent', 'desc'],
        'orders' => ['placed_orders_count', 'desc'],
        'recent' => ['last_order_at', 'desc'],
        'name' => ['name', 'asc'],
    ];

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $search = $text('search');
        $status = in_array($text('status'), ['active', 'blocked', 'unverified'], true) ? $text('status') : '';
        $sort = array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'newest';

        $customers = $this->customers()
            ->with('customerInfo')
            ->withCount(['orders as placed_orders_count' => fn ($query) => $query->placed()])
            // In the base currency: each order counts at its own rate.
            ->addSelect(['spent' => Order::sale()->whereColumn('orders.user_id', 'users.id')->selectRaw('COALESCE(SUM(total_amount * exchange_rate), 0)')])
            ->withMax(['orders as last_order_at' => fn ($query) => $query->placed()], 'created_at')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('customerInfo', fn ($query) => $query->where('phone', 'like', "%{$search}%"));
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_blocked', false))
            ->when($status === 'blocked', fn ($query) => $query->where('is_blocked', true))
            ->when($status === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->orderBy(...self::SORTS[$sort])
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'sort' => $sort,
            'total' => $this->customers()->count(),
            'blocked' => $this->customers()->where('is_blocked', true)->count(),
        ]);
    }

    public function export(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $search = $text('search');
        $status = in_array($text('status'), ['active', 'blocked', 'unverified'], true) ? $text('status') : '';
        $sort = array_key_exists($text('sort'), self::SORTS) ? $text('sort') : 'newest';

        $customers = $this->customers()
            ->with('customerInfo')
            ->withCount(['orders as placed_orders_count' => fn ($query) => $query->placed()])
            ->addSelect(['spent' => Order::sale()->whereColumn('orders.user_id', 'users.id')->selectRaw('COALESCE(SUM(total_amount * exchange_rate), 0)')])
            ->withMax(['orders as last_order_at' => fn ($query) => $query->placed()], 'created_at')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('customerInfo', fn ($query) => $query->where('phone', 'like', "%{$search}%"));
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_blocked', false))
            ->when($status === 'blocked', fn ($query) => $query->where('is_blocked', true))
            ->when($status === 'unverified', fn ($query) => $query->whereNull('email_verified_at'))
            ->orderBy(...self::SORTS[$sort])
            ->orderByDesc('id')
            ->get();

        $baseCode = Currency::base()->code;
        $rows = $customers->map(fn (User $c) => [
            $c->id,
            $c->name,
            $c->email,
            $c->customerInfo->phone ?? ($c->phone ?? ''),
            (int) ($c->placed_orders_count ?? 0),
            number_format((float) ($c->spent ?? 0), 2, '.', ''),
            $baseCode,
            $c->is_blocked ? 'Blocked' : ($c->email_verified_at ? 'Active' : 'Unverified'),
            $c->created_at?->format('Y-m-d') ?? '',
        ]);

        return CsvExporter::download(
            'customers-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Name', 'Email', 'Phone', 'Orders', 'Total Spent', 'Currency', 'Status', 'Joined'],
            $rows
        );
    }

    public function show($id)
    {
        $customer = $this->customers()->with('customerInfo')->findOrFail($id);

        $allOrders = $customer->orders()->withCount('orderItems')->with('customerInfo')->latest()->latest('id')->get();
        $sales = $allOrders->filter(fn (Order $order) => $order->isPlaced() && ! $order->isCancelled());

        $orders = $customer->orders()->withCount('orderItems')->with('customerInfo')->latest()->latest('id')->paginate(15)->withQueryString();

        // The saved address, or else the one on their latest order, as many customers never save one.
        $address = $customer->customerInfo;
        $addressFromOrder = false;
        if (! $address?->address) {
            $fromOrder = $allOrders->first(fn (Order $order) => $order->customerInfo?->address)?->customerInfo;
            if ($fromOrder) {
                $address = $fromOrder;
                $addressFromOrder = true;
            }
        }

        return view('customers.show', [
            'customer' => $customer,
            'awaitingApproval' => ! $customer->email_verified_at && \App\Models\Setting::latest()->first()?->admin_approvel_for_new_user,
            'orders' => $orders,
            'stats' => [
                'orders' => $allOrders->filter->isPlaced()->count(),
                'spent' => (float) $sales->sum(fn (Order $order) => $order->inBase($order->total_amount)),
                'average' => $sales->isNotEmpty() ? (float) $sales->avg(fn (Order $order) => $order->inBase($order->total_amount)) : null,
                'last' => $allOrders->first(fn (Order $order) => $order->isPlaced())?->created_at,
                'cancelled' => $allOrders->filter->isCancelled()->count(),
            ],
            'address' => $address,
            'addressFromOrder' => $addressFromOrder,
        ]);
    }

    public function block_unblock($id)
    {
        $customer = $this->customers()->findOrFail($id);
        $customer->is_blocked = ! $customer->is_blocked;
        $customer->save();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $customer->is_blocked ? 'blocked' : 'unblocked',
            'model' => 'User',
            'model_id' => $customer->id,
            'description' => "Customer '{$customer->email}' ".($customer->is_blocked ? 'blocked.' : 'unblocked.'),
        ]);

        return back()->with('success', $customer->is_blocked
            ? "{$customer->name} is blocked and has been signed out."
            : "{$customer->name} can sign in again.");
    }

    /**
     * Lets in a customer whose sign-up waits for approval (Settings, approval for new users).
     */
    public function approve($id)
    {
        $customer = $this->customers()->whereNull('email_verified_at')->findOrFail($id);
        $customer->forceFill(['email_verified_at' => now()])->save();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'approved',
            'model' => 'User',
            'model_id' => $customer->id,
            'description' => "Customer '{$customer->email}' approved.",
        ]);

        \Illuminate\Support\Facades\Mail::to($customer->email)->send(new \App\Mail\AccountApproved($customer));

        return back()->with('success', "{$customer->name} is approved and was emailed.");
    }

    private function customers()
    {
        return User::role('user');
    }
}
