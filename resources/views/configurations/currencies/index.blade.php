@push('title')
    Currencies
@endpush

@php
    $canEdit = auth()->user()->can('update_configuration_management');
    $canDelete = auth()->user()->can('delete_configuration_management');
    $sample = 1500;
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <a class="adm-back" href="{{ route('configurations') }}"><i class="bx bx-chevron-left" aria-hidden="true"></i>Configurations</a>
                <h1 class="adm-page-title">Currencies</h1>
                <p class="adm-page-sub">
                    Enter prices in {{ $base->code }}. Customers can shop in any currency that is on, with prices converted at your rate.
                </p>
            </div>
            @can('create_configuration_management')
                <div class="adm-page-actions">
                    <a class="btn btn-primary" href="{{ route('currencies.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add currency
                    </a>
                </div>
            @endcan
        </header>

        <section class="card adm-panel" aria-label="All currencies">
            <div class="table-responsive">
                <table class="table adm-table adm-table-fit align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Currency</th>
                            <th scope="col">Rate</th>
                            <th scope="col" class="adm-hide-md">Example</th>
                            <th scope="col" class="text-end adm-hide-sm">Orders</th>
                            <th scope="col" class="adm-col-switch">On</th>
                            <th scope="col" class="text-end adm-col-actions"><span class="visually-hidden">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($currencies as $currency)
                            <tr>
                                <td>
                                    <div class="adm-product">
                                        <span class="adm-currency-mark" aria-hidden="true">{{ $currency->symbol }}</span>
                                        <div class="adm-product-info">
                                            <span class="d-flex flex-wrap align-items-center gap-2">
                                                @if ($canEdit && ! $currency->is_base)
                                                    <a class="adm-product-name" href="{{ route('currencies.edit', $currency->id) }}">{{ $currency->code }}</a>
                                                @else
                                                    <span class="adm-product-name">{{ $currency->code }}</span>
                                                @endif
                                                @if ($currency->is_base)
                                                    <span class="badge bg-info">Base</span>
                                                @endif
                                            </span>
                                            <span class="adm-product-meta">{{ $currency->name }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-nowrap">
                                    @if ($currency->is_base)
                                        <span class="adm-product-meta">Prices are entered in this</span>
                                    @else
                                        <span class="adm-num">{{ $currency->rateLabel() }}</span>
                                        @if ($currency->rate_updated_at)
                                            <span class="adm-product-meta d-block {{ $currency->rate_updated_at->lt(now()->subDays(30)) ? 'text-warning-emphasis' : '' }}"
                                                title="{{ $currency->rate_updated_at->format('j M Y, g:i a') }}">Updated {{ $currency->rate_updated_at->diffForHumans() }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="adm-hide-md text-nowrap">
                                    @if ($currency->is_base)
                                        {{ $currency->format($sample) }}
                                    @else
                                        <span class="adm-product-meta">{{ $base->format($sample) }} →</span> {{ $currency->format($currency->convert($sample)) }}
                                    @endif
                                </td>
                                <td class="text-end adm-num adm-hide-sm">{{ number_format($orderCounts[$currency->code] ?? 0) }}</td>
                                <td>
                                    @if ($currency->is_base)
                                        <span class="badge bg-success" title="The base currency is always on">Always</span>
                                    @elseif ($canEdit)
                                        <form method="POST" action="{{ route('currencies.status-update', $currency->id) }}">
                                            @csrf
                                            <button class="adm-switch" type="submit" role="switch" aria-checked="{{ $currency->is_active ? 'true' : 'false' }}"
                                                aria-label="Let customers shop in {{ $currency->code }}" title="{{ $currency->is_active ? 'Switch off' : 'Switch on' }}">
                                                <span class="adm-switch-track"></span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="badge {{ $currency->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $currency->is_active ? 'On' : 'Off' }}</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($canEdit && ! $currency->is_base)
                                        <a class="btn btn-icon btn-primary" href="{{ route('currencies.edit', $currency->id) }}" aria-label="Edit {{ $currency->code }}" title="Edit">
                                            <i class="bx bx-pencil" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                    @if ($canDelete && ! $currency->is_base)
                                        <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteCurrency"
                                            data-name="{{ $currency->code }}" data-url="{{ route('currencies.destroy', $currency->id) }}" data-orders="{{ $orderCounts[$currency->code] ?? 0 }}"
                                            aria-label="Delete {{ $currency->code }}" title="Delete">
                                            <i class="bx bx-trash" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $currencies->links('pagination::bootstrap-5') }}
            @if ($currencies->total() === 1)
                <div class="adm-empty adm-empty-sm">
                    <i class="bx bx-dollar-circle" aria-hidden="true"></i>
                    <p>Only {{ $base->code }} so far. Add a currency, such as USD, to let customers abroad shop in it.</p>
                </div>
            @endif
            <p class="adm-panel-note mt-3 mb-0">Changing a rate changes prices on the store straight away. Orders already placed keep the rate they were placed at.</p>
        </section>
    </div>

    @if ($canDelete)
        <div class="modal fade" id="deleteCurrency" tabindex="-1" aria-labelledby="deleteCurrencyTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="deleteCurrencyForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteCurrencyTitle"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="deleteCurrencyText"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="deleteCurrencySubmit">Delete currency</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                document.getElementById('deleteCurrency').addEventListener('show.bs.modal', (event) => {
                    const data = event.relatedTarget.dataset;
                    const blocked = Number(data.orders) > 0;
                    document.getElementById('deleteCurrencyForm').action = data.url;
                    document.getElementById('deleteCurrencyTitle').textContent = blocked ? `${data.name} cannot be deleted` : `Delete ${data.name}?`;
                    document.getElementById('deleteCurrencyText').textContent = blocked
                        ? `${data.orders} ${Number(data.orders) === 1 ? 'order was' : 'orders were'} placed in it. Switch it off instead, so customers can no longer choose it.`
                        : 'Customers who had it chosen will see prices in the base currency.';
                    document.getElementById('deleteCurrencySubmit').hidden = blocked;
                });
            </script>
        @endpush
    @endif
</x-app-layout>
