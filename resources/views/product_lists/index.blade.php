@push('title')
    Collections
@endpush

@php
    $canEdit = auth()->user()->can('update_product_list_management');
    $canDelete = auth()->user()->can('delete_product_list_management');
    $moved = session('moved');
    $firstGlobal = ($collections->firstItem() ?? 1) - 1;
    $totalCollections = $collections->total();
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Collections</h1>
                <p class="adm-page-sub">
                    Hand-picked products shown as rows on the home page. It shows the first {{ \App\Models\ProductList::HOME_LIMIT }} that are switched on and have products customers can see.
                </p>
            </div>
            <div class="adm-page-actions">
                <a class="btn btn-secondary" href="{{ route('collections.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @can('create_product_list_management')
                    <a class="btn btn-primary" href="{{ route('collections.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add collection
                    </a>
                @endcan
            </div>
        </header>

        <section class="card adm-panel" aria-label="All collections">
            @if ($search !== '' || $collections->total() > 8)
                <form class="adm-toolbar" method="GET" action="{{ route('collections') }}" role="search">
                    <div class="adm-search">
                        <label class="visually-hidden" for="collectionSearch">Search collections</label>
                        <i class="bx bx-search" aria-hidden="true"></i>
                        <input class="form-control" type="search" id="collectionSearch" name="search" value="{{ $search }}" placeholder="Search by name">
                    </div>
                    <button class="btn btn-secondary" type="submit">Search</button>
                    @if ($search !== '')
                        <a class="btn btn-link adm-clear" href="{{ route('collections') }}">Clear</a>
                    @endif
                </form>
            @endif

            @if ($collections->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table adm-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                @if ($canEdit && $search === '')
                                    <th scope="col" class="adm-col-order"><span class="visually-hidden">Order</span></th>
                                @endif
                                <th scope="col">Collection</th>
                                <th scope="col" class="adm-hide-md">Products</th>
                                <th scope="col" class="adm-col-switch">On home</th>
                                <th scope="col" class="text-end adm-col-actions"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($collections as $index => $collection)
                                @php
                                    $manageable = $collection->canBeManagedBy(auth()->user());
                                    $hiddenCount = $collection->products_count - $collection->on_store_count;
                                @endphp
                                <tr>
                                    @if ($canEdit && $search === '')
                                        <td class="adm-col-order">
                                            <div class="adm-order-tools">
                                                @foreach (['up' => 'bx-chevron-up', 'down' => 'bx-chevron-down'] as $direction => $icon)
                                                    <form method="POST" action="{{ route('collections.move', $collection->id) }}">
                                                        @csrf
                                                        <input type="hidden" name="direction" value="{{ $direction }}">
                                                        <button class="btn btn-icon btn-secondary" type="submit" aria-label="Move {{ $collection->name }} {{ $direction }}" title="Move {{ $direction }}"
                                                            @disabled($direction === 'up' ? ($firstGlobal + $index) === 0 : ($firstGlobal + $index) >= ($totalCollections - 1)) @if (($moved['id'] ?? null) === $collection->id && $moved['direction'] === $direction) data-moved="{{ $direction }}" @endif>
                                                            <i class="bx {{ $icon }}" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endforeach
                                            </div>
                                        </td>
                                    @endif
                                    <td>
                                        <div class="adm-product-info">
                                            <span class="d-flex flex-wrap align-items-center gap-2">
                                                @if ($canEdit && $manageable)
                                                    <a class="adm-product-name" href="{{ route('collections.edit', $collection->id) }}">{{ $collection->name }}</a>
                                                @else
                                                    <span class="adm-product-name">{{ $collection->name }}</span>
                                                @endif
                                                @if ($onHome->contains($collection->id))
                                                    <span class="badge bg-success">On home page</span>
                                                @endif
                                            </span>
                                            <span class="adm-product-meta">
                                                {{ number_format($collection->products_count) }} {{ Str::plural('product', $collection->products_count) }}@if ($hiddenCount > 0), {{ $hiddenCount }} hidden from customers @endif
                                            </span>
                                        </div>
                                    </td>
                                    <td class="adm-hide-md">
                                        @if ($collection->products->isEmpty())
                                            <span class="adm-product-meta">Empty. Add products to show it.</span>
                                        @else
                                            <div class="adm-thumb-stack" aria-label="{{ $collection->products->take(5)->pluck('name')->join(', ') }}">
                                                @foreach ($collection->products->take(5) as $product)
                                                    @if ($product->image)
                                                        <img src="{{ asset('storage/products/'.$product->image) }}" alt="" width="36" height="36" loading="lazy" title="{{ $product->name }}">
                                                    @else
                                                        <span class="adm-thumb-empty" title="{{ $product->name }}"><i class="bx bx-package" aria-hidden="true"></i></span>
                                                    @endif
                                                @endforeach
                                                @if ($collection->products->count() > 5)
                                                    <span class="adm-thumb-more">+{{ $collection->products->count() - 5 }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canEdit && $manageable)
                                            <form method="POST" action="{{ route('collections.status-update', $collection->id) }}">
                                                @csrf
                                                <button class="adm-switch" type="submit" role="switch" aria-checked="{{ $collection->is_active ? 'true' : 'false' }}"
                                                    aria-label="Show {{ $collection->name }} on the home page" title="{{ $collection->is_active ? 'Hide from the home page' : 'Show on the home page' }}">
                                                    <span class="adm-switch-track"></span>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge {{ $collection->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $collection->is_active ? 'On' : 'Off' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($canEdit && $manageable)
                                            <a class="btn btn-icon btn-primary adm-hide-xs" href="{{ route('collections.edit', $collection->id) }}" aria-label="Edit {{ $collection->name }}" title="Edit">
                                                <i class="bx bx-pencil" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if ($canDelete && $manageable)
                                            <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteCollection"
                                                data-name="{{ $collection->name }}" data-url="{{ route('collections.destroy', $collection->id) }}" data-products="{{ $collection->products_count }}"
                                                aria-label="Delete {{ $collection->name }}" title="Delete">
                                                <i class="bx bx-trash" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($collections->hasPages())
                    <div class="adm-pager">
                        {{ $collections->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            @elseif ($search !== '')
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No collections match your search.</p>
                    <a class="btn btn-secondary" href="{{ route('collections') }}">Clear search</a>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx bx-collection" aria-hidden="true"></i>
                    <p>No collections yet. Add one, such as Gift Ideas, to show a row of hand-picked products on the home page.</p>
                    @can('create_product_list_management')
                        <a class="btn btn-primary" href="{{ route('collections.create') }}">Add collection</a>
                    @endcan
                </div>
            @endif
        </section>
    </div>

    @if ($canDelete)
        <div class="modal fade" id="deleteCollection" tabindex="-1" aria-labelledby="deleteCollectionTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="deleteCollectionForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteCollectionTitle"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="deleteCollectionText"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete collection</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script>
            (function () {
                const modal = document.getElementById('deleteCollection');
                modal?.addEventListener('show.bs.modal', (event) => {
                    const data = event.relatedTarget.dataset;
                    const count = Number(data.products);
                    document.getElementById('deleteCollectionForm').action = data.url;
                    document.getElementById('deleteCollectionTitle').textContent = `Delete ${data.name}?`;
                    document.getElementById('deleteCollectionText').textContent = count > 0
                        ? `Its ${count} ${count === 1 ? 'product stays' : 'products stay'} in the store. Only this collection goes. This cannot be undone.`
                        : 'This cannot be undone.';
                });

                // After a move, keep focus on the button used, so the keyboard can keep moving it.
                const moved = document.querySelector('[data-moved]');
                if (moved) {
                    const other = moved.closest('.adm-order-tools').querySelector(`[aria-label$=" ${moved.dataset.moved === 'up' ? 'down' : 'up'}"]`);
                    (moved.disabled ? other : moved).focus();
                }
            })();
        </script>
    @endpush
</x-app-layout>
