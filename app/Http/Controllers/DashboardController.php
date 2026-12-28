<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Configuration;
use App\Models\Currency;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DashboardReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $period = $request->query('period');
        $report = new DashboardReport(is_string($period) ? $period : null);

        return view('dashboard', [
            'period' => $report->period,
            'periodLabel' => $report->periodLabel(),
            'metrics' => $report->metrics(),
            'trend' => $report->trend(),
            'statuses' => $report->statuses(),
            'topProducts' => $report->topProducts(),
            'categories' => $report->categories(),
            'recentOrders' => $report->recentOrders(),
            'attention' => $report->attention(),
            'config' => Configuration::first(),
        ]);
    }

    /**
     * Live search across orders, products, categories, and customers for the dashboard search bar.
     * Strictly gated by each resource's Spatie view permission.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '' || mb_strlen($q) < 1) {
            return response()->json(['groups' => [], 'total' => 0]);
        }

        $user = $request->user();
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $numeric = ltrim($q, '#');
        $baseCurrency = Currency::base();
        $groups = [];

        if ($user && $user->can('view_order_management')) {
            $orders = Order::placed()
                ->with(['customerInfo', 'user'])
                ->where(function ($query) use ($like, $numeric) {
                    if ($numeric !== '' && ctype_digit($numeric)) {
                        $query->where('id', (int) $numeric);
                    }
                    $query->orWhere('order_status', 'like', $like)
                        ->orWhereHas('customerInfo', function ($c) use ($like) {
                            $c->where('first_name', 'like', $like)
                                ->orWhere('last_name', 'like', $like)
                                ->orWhere('phone', 'like', $like);
                        })
                        ->orWhereHas('user', function ($u) use ($like) {
                            $u->where('name', 'like', $like)
                                ->orWhere('email', 'like', $like);
                        });
                })
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(function (Order $order) use ($baseCurrency) {
                    $customer = trim(($order->customerInfo->first_name ?? '') . ' ' . ($order->customerInfo->last_name ?? '')) ?: 'Guest';

                    return [
                        'title' => 'Order #' . $order->id,
                        'subtitle' => $customer . ' · ' . $order->statusLabel() . ' · ' . $baseCurrency->format($order->total_amount),
                        'url' => route('orders.show', $order->id),
                        'icon' => 'bx-shopping-bag',
                    ];
                })
                ->values()
                ->all();

            if ($orders !== []) {
                $groups[] = [
                    'label' => 'Orders',
                    'view_all' => route('orders', ['search' => $q]),
                    'items' => $orders,
                ];
            }
        }

        $reference = Order::parseDocumentNumber($q);
        if ($reference && $user->can('finance_management') && $user->can('view_finance_management')
            && systemControl()->featureEnabled('finance', $user)) {
            $order = Order::with(['customerInfo', 'user'])->find($reference['id']);
            if ($order) {
                $items = [];
                $subtitle = 'Order #'.$order->id.' ? '.$order->customerName().' ? '.$order->money($order->total_amount);
                if ($reference['prefix'] !== 'RCP-') {
                    $items[] = ['title' => 'Invoice '.$order->invoiceNumber(), 'subtitle' => $subtitle,
                        'url' => route('finance.document', [$order, 'invoice']), 'icon' => 'bx-file'];
                }
                if ($order->isPaid() && $reference['prefix'] !== 'INV-') {
                    $items[] = ['title' => 'Receipt '.$order->receiptNumber(), 'subtitle' => $subtitle,
                        'url' => route('finance.document', [$order, 'receipt']), 'icon' => 'bx-receipt'];
                }
                if ($items) {
                    $groups[] = ['label' => 'Invoices & Receipts', 'items' => $items,
                        'view_all' => route('finance.invoices', ['number' => $q])];
                }
            }
        }

        if ($user && $user->can('view_product_management')) {
            $canUpdateProduct = $user->can('update_product_management');
            $products = Product::with('category')
                ->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('description', 'like', $like);
                })
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->map(function (Product $product) use ($baseCurrency, $canUpdateProduct) {
                    return [
                        'title' => $product->name,
                        'subtitle' => ($product->category->name ?? 'Uncategorized') . ' · ' . $baseCurrency->format($product->price) . ' · Stock ' . (int) $product->available_qty,
                        'url' => $canUpdateProduct ? route('products.edit', $product->id) : route('products', ['search' => $product->name]),
                        'icon' => 'bx-package',
                    ];
                })
                ->values()
                ->all();

            if ($products !== []) {
                $groups[] = [
                    'label' => 'Products',
                    'view_all' => route('products', ['search' => $q]),
                    'items' => $products,
                ];
            }
        }

        if ($user && $user->can('view_category_management')) {
            $categories = Category::query()
                ->where('name', 'like', $like)
                ->orderBy('name')
                ->limit(4)
                ->get()
                ->map(fn (Category $cat) => [
                    'title' => $cat->name,
                    'subtitle' => $cat->is_active ? 'Visible on store' : 'Hidden category',
                    'url' => route('categories', ['search' => $cat->name]),
                    'icon' => 'bxs-category',
                ])
                ->values()
                ->all();

            if ($categories !== []) {
                $groups[] = [
                    'label' => 'Categories',
                    'view_all' => route('categories', ['search' => $q]),
                    'items' => $categories,
                ];
            }
        }

        if ($user && $user->can('view_customer_management')) {
            $customers = User::whereHas('roles', fn ($r) => $r->where('name', 'user'))
                ->with('customerInfo')
                ->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhereHas('customerInfo', fn ($c) => $c->where('phone', 'like', $like));
                })
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->map(fn (User $customer) => [
                    'title' => $customer->name,
                    'subtitle' => $customer->email ?: ($customer->customerInfo->phone ?? 'Customer'),
                    'url' => route('customers.show', $customer->id),
                    'icon' => 'bx-user-circle',
                ])
                ->values()
                ->all();

            if ($customers !== []) {
                $groups[] = [
                    'label' => 'Customers',
                    'view_all' => route('customers', ['search' => $q]),
                    'items' => $customers,
                ];
            }
        }

        $total = array_sum(array_map(fn ($g) => count($g['items']), $groups));

        return response()->json([
            'query' => $q,
            'groups' => $groups,
            'total' => $total,
        ]);
    }
}
