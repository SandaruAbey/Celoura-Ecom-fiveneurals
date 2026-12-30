@push('title')
    Variations
@endpush

@php
    $filtered = $search !== '' || $status !== '';
    $canEdit = auth()->user()->can('update_variation_management');
    $canDelete = auth()->user()->can('delete_variation_management');
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Variations</h1>
                <p class="adm-page-sub">
                    Sizes and grades that products can be sold in, each with its own price and stock.
                    {{ number_format($total) }} {{ Str::plural('variation', $total) }}@if ($off > 0), {{ number_format($off) }} off @endif.
                </p>
            </div>
            <div class="adm-page-actions">
                <a class="btn btn-secondary" href="{{ route('variations.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @can('create_variation_management')
                    <a class="btn btn-primary" href="{{ route('variations.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add variation
                    </a>
                @endcan
            </div>
        </header>

        <section class="card adm-panel" aria-label="All variations">
            <form class="adm-toolbar" method="GET" action="{{ route('variations') }}" role="search">
                <div class="adm-search">
                    <label class="visually-hidden" for="variationSearch">Search variations</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="variationSearch" name="search" value="{{ $search }}" placeholder="Search by name or option">
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="variationStatus">Status</label>
                    <select class="form-select" id="variationStatus" name="status">
                        <option value="">All statuses</option>
                        <option value="active" @selected($status === 'active')>Offered</option>
                        <option value="off" @selected($status === 'off')>Off</option>
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link adm-clear" href="{{ route('variations') }}">Clear</a>
                @endif
            </form>

            @if ($variations->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table adm-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Variation</th>
                                <th scope="col" class="adm-hide-md">Categories</th>
                                <th scope="col" class="text-end adm-hide-sm">Products</th>
                                <th scope="col" class="adm-col-switch">Offered</th>
                                <th scope="col" class="text-end adm-col-actions"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($variations as $variation)
                                @php $used = (int) $variation->products_count; @endphp
                                <tr>
                                    <td>
                                        <div class="adm-product-info">
                                            @if ($canEdit)
                                                <a class="adm-product-name" href="{{ route('variations.edit', $variation->id) }}">{{ $variation->name }}</a>
                                            @else
                                                <span class="adm-product-name">{{ $variation->name }}</span>
                                            @endif
                                            @if ($variation->options->isNotEmpty())
                                                <ul class="adm-option-pills" aria-label="Options">
                                                    @foreach ($variation->options->take(8) as $option)
                                                        <li>
                                                            @if ($option->color_code)
                                                                <span class="adm-color-dot" style="background: {{ $option->color_code }};" aria-hidden="true"></span>
                                                            @endif
                                                            {{ $option->name }}
                                                        </li>
                                                    @endforeach
                                                    @if ($variation->options->count() > 8)
                                                        <li class="is-more">+{{ $variation->options->count() - 8 }}</li>
                                                    @endif
                                                </ul>
                                            @else
                                                <span class="adm-product-meta">No options yet</span>
                                            @endif
                                            <span class="adm-product-meta adm-show-sm">{{ number_format($used) }} {{ Str::plural('product', $used) }}</span>
                                        </div>
                                    </td>
                                    <td class="adm-hide-md">
                                        @if ($variation->categories->isEmpty())
                                            <span class="adm-product-meta">None. Link a category to use it.</span>
                                        @else
                                            {{ $variation->categories->take(3)->pluck('name')->join(', ') }}@if ($variation->categories->count() > 3)<span class="adm-product-meta"> and {{ $variation->categories->count() - 3 }} more</span>@endif
                                        @endif
                                    </td>
                                    <td class="text-end adm-num adm-hide-sm">{{ number_format($used) }}</td>
                                    <td>
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('variations.status-update', $variation->id) }}">
                                                @csrf
                                                <button class="adm-switch" type="submit" role="switch" aria-checked="{{ $variation->is_active ? 'true' : 'false' }}"
                                                    aria-label="Offer {{ $variation->name }} on the product form" title="{{ $variation->is_active ? 'Stop offering for new products' : 'Offer on the product form' }}">
                                                    <span class="adm-switch-track"></span>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge {{ $variation->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $variation->is_active ? 'Offered' : 'Off' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($canEdit)
                                            <a class="btn btn-icon btn-primary adm-hide-xs" href="{{ route('variations.edit', $variation->id) }}" aria-label="Edit {{ $variation->name }}" title="Edit">
                                                <i class="bx bx-pencil" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if ($canDelete)
                                            <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteVariation"
                                                data-name="{{ $variation->name }}" data-url="{{ route('variations.destroy', $variation->id) }}" data-products="{{ $used }}"
                                                aria-label="Delete {{ $variation->name }}" title="Delete">
                                                <i class="bx bx-trash" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($variations->hasPages())
                    <div class="adm-pager">{{ $variations->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No variations match your search.</p>
                    <a class="btn btn-secondary" href="{{ route('variations') }}">Clear search</a>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx bx-layer" aria-hidden="true"></i>
                    <p>No variations yet. Add one, such as Size, to sell products in more than one pack.</p>
                    @can('create_variation_management')
                        <a class="btn btn-primary" href="{{ route('variations.create') }}">Add variation</a>
                    @endcan
                </div>
            @endif
        </section>
    </div>

    @if ($canDelete)
        <div class="modal fade" id="deleteVariation" tabindex="-1" aria-labelledby="deleteVariationTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="deleteVariationForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteVariationTitle"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="deleteVariationText"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="deleteVariationSubmit">Delete variation</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                document.getElementById('deleteVariation').addEventListener('show.bs.modal', (event) => {
                    const data = event.relatedTarget.dataset;
                    const count = Number(data.products);
                    const blocked = count > 0;

                    document.getElementById('deleteVariationForm').action = data.url;
                    document.getElementById('deleteVariationTitle').textContent = blocked ? `${data.name} cannot be deleted yet` : `Delete ${data.name}?`;
                    document.getElementById('deleteVariationText').textContent = blocked
                        ? `${count} ${count === 1 ? 'product is' : 'products are'} sold in its options, each with its own price and stock. Switch it off instead, so new products cannot choose it.`
                        : 'Its options are deleted too. This cannot be undone.';
                    document.getElementById('deleteVariationSubmit').hidden = blocked;
                });
            </script>
        @endpush
    @endif
</x-app-layout>
