@push('title') Invoices &amp; Receipts @endpush
<x-app-layout>
    <div class="adm-page">
        <header class="adm-page-head">
            <h1 class="adm-page-title">Invoices &amp; Receipts</h1>
        </header>
        <section class="card adm-panel">
            <form method="GET" action="{{ route('finance.invoices') }}" class="d-flex align-items-end flex-wrap gap-2 mb-4">
                <div>
                    <label for="number" class="form-label">Order, invoice, or receipt number</label>
                    <input id="number" name="number" value="{{ $number }}" maxlength="80" type="search" class="form-control" placeholder="Enter a reference number or UUID">
                </div>
                <button class="btn btn-primary">Search</button>
                @if ($number !== '')<a class="btn btn-link" href="{{ route('finance.invoices') }}">Clear</a>@endif
            </form>
            <div class="table-responsive">
                <table class="table adm-table align-middle">
                    <thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Total</th><th>Payment</th><th>Invoice</th><th>Receipt</th></tr></thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>{{ $order->orderNumber() }}</td>
                                <td class="text-nowrap">{{ $order->created_at->format('j M Y') }}</td>
                                <td>{{ $order->customerName() }}</td>
                                <td class="text-nowrap">{{ $order->money($order->total_amount) }}</td>
                                <td>{{ ucfirst($order->payment_status) }}</td>
                                <td>
                                    <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('finance.document', [$order->invoice_uuid, 'invoice']) }}" aria-label="View invoice {{ $order->invoiceNumber() }}">
                                        <i class="bx bx-file me-1" aria-hidden="true"></i>View {{ $order->invoiceNumber() }}
                                    </a>
                                </td>
                                <td>
                                    @if ($order->isPaid())
                                        <a class="btn btn-sm btn-secondary text-nowrap" href="{{ route('finance.document', [$order->receipt_uuid, 'receipt']) }}" aria-label="View receipt {{ $order->receiptNumber() }}">
                                            <i class="bx bx-receipt me-1" aria-hidden="true"></i>View {{ $order->receiptNumber() }}
                                        </a>
                                    @else
                                        <span class="text-muted">Available after payment</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center py-4">{{ $number === '' ? 'No orders yet.' : 'No document matches this number.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $orders->links() }}
        </section>
    </div>
</x-app-layout>
