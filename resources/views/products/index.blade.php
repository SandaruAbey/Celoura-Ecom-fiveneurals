@push('title')
    Products
@endpush

@php
    $filtered = $search !== '' || $status !== '' || $stock !== '' || $category;
    $canEdit = auth()->user()->can('update_product_management');
    $canDelete = auth()->user()->can('delete_product_management');
    $currency = \App\Models\Currency::base()->code;
    $money = fn ($value) => trim($currency.' '.number_format((float) $value, 2));
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Products</h1>
                <p class="adm-page-sub">
                    {{ number_format($total) }} {{ Str::plural('product', $total) }}@if ($hidden > 0), {{ number_format($hidden) }} hidden @endif
                </p>
            </div>
            <div class="adm-page-actions">
                <a class="btn btn-secondary" href="{{ route('products.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @can('create_product_management')
                    <a class="btn btn-primary" href="{{ route('products.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add product
                    </a>
                @endcan
            </div>
        </header>

        <section class="card adm-panel" aria-label="All products">
            <form class="adm-toolbar" method="GET" action="{{ route('products') }}" role="search">
                <div class="adm-search">
                    <label class="visually-hidden" for="productSearch">Search products</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="productSearch" name="search" value="{{ $search }}" placeholder="Search by name">
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="productCategory">Category</label>
                    <select class="form-select" id="productCategory" name="category_id">
                        <option value="">All categories</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option->id }}" @selected($category === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="productStatus">Status</label>
                    <select class="form-select" id="productStatus" name="status">
                        <option value="">All statuses</option>
                        <option value="active" @selected($status === 'active')>On the store</option>
                        <option value="hidden" @selected($status === 'hidden')>Hidden</option>
                    </select>
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="productStock">Stock</label>
                    <select class="form-select" id="productStock" name="stock_level">
                        <option value="">All stock</option>
                        <option value="in" @selected($stock === 'in')>In stock</option>
                        <option value="low" @selected($stock === 'low')>Low stock</option>
                        <option value="out" @selected($stock === 'out')>Out of stock</option>
                    </select>
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="productSort">Sort by</label>
                    <select class="form-select" id="productSort" name="sort">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link adm-clear" href="{{ route('products') }}">Clear</a>
                @endif
            </form>

            @if ($products->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table adm-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Product</th>
                                <th scope="col" class="adm-hide-md text-end">Price</th>
                                <th scope="col" class="adm-hide-md">Stock</th>
                                <th scope="col" class="adm-hide-xl">Rating</th>
                                <th scope="col" class="adm-col-switch">On store</th>
                                <th scope="col" class="text-end adm-col-actions"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php
                                    $manageable = $product->canBeManagedBy(auth()->user());
                                    $quantity = (int) $product->available_qty;
                                    $onSale = $product->discount_price && $product->discount_price < $product->price;
                                    $categoryHidden = $product->category && ! $product->category->is_active;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="adm-product">
                                            @if ($product->image)
                                                <img src="{{ asset('storage/products/'.$product->image) }}" alt="" width="44" height="44" loading="lazy">
                                            @else
                                                <span class="adm-thumb-empty" aria-hidden="true"><i class="bx bx-package"></i></span>
                                            @endif
                                            <div class="adm-product-info">
                                                @if ($canEdit && $manageable)
                                                    <a class="adm-product-name" href="{{ route('products.edit', $product->id) }}">{{ $product->name }}</a>
                                                @else
                                                    <span class="adm-product-name">{{ $product->name }}</span>
                                                @endif
                                                <span class="adm-product-meta">{{ $product->category->name ?? 'No category' }}</span>
                                                <span class="adm-product-meta adm-show-md">
                                                    {{ $money($onSale ? $product->discount_price : $product->price) }}
                                                    · {{ $quantity > 0 ? number_format($quantity).' in stock' : 'Out of stock' }}
                                                </span>
                                                @if ($categoryHidden)
                                                    <span class="badge bg-secondary mt-1">Category hidden</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="adm-hide-md text-end text-nowrap adm-num">
                                        @if ($product->has_variants)<span class="adm-product-meta d-inline">From </span>@endif{{ $money($onSale ? $product->discount_price : $product->price) }}
                                        @if ($onSale)
                                            <span class="adm-was"><span class="visually-hidden">Was </span>{{ $money($product->price) }}</span>
                                        @endif
                                    </td>
                                    <td class="adm-hide-md text-nowrap">
                                        @if ($product->has_variants)
                                            {{-- Each option has its own stock, set on the product's page. --}}
                                            <span class="adm-num">{{ number_format($quantity) }}</span>
                                            <span class="adm-product-meta d-inline">across {{ $product->variants_count }} {{ Str::plural('option', $product->variants_count) }}</span>
                                            @if ($quantity < 1)
                                                <span class="badge bg-danger">Out</span>
                                            @endif
                                        @elseif ($canEdit && $manageable)
                                            <form class="adm-stock" method="POST" action="{{ route('products.stock-update', $product->id) }}">
                                                @csrf
                                                <label class="visually-hidden" for="stock{{ $product->id }}">Stock for {{ $product->name }}</label>
                                                <input class="form-control form-control-sm" type="number" id="stock{{ $product->id }}" name="available_qty" value="{{ $quantity }}" min="0" max="1000000" step="1" required data-ad-autosave>
                                                @if ($quantity < 1)
                                                    <span class="badge bg-danger">Out</span>
                                                @elseif ($quantity <= \App\Models\Product::LOW_STOCK_LIMIT)
                                                    <span class="badge bg-warning">Low</span>
                                                @endif
                                            </form>
                                        @else
                                            <span class="adm-num">{{ number_format($quantity) }}</span>
                                        @endif
                                    </td>
                                    <td class="adm-hide-xl text-nowrap">
                                        @if ($product->reviews_count > 0)
                                            <i class="bx bxs-star adm-star" aria-hidden="true"></i>
                                            <span class="adm-num">{{ number_format($product->reviews_avg_rating, 1) }}</span>
                                            <span class="adm-rating-count">({{ $product->reviews_count }}<span class="visually-hidden"> {{ Str::plural('review', $product->reviews_count) }}</span>)</span>
                                        @else
                                            <span class="adm-rating-count">No reviews</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canEdit && $manageable)
                                            <form method="POST" action="{{ route('products.status-update', $product->id) }}">
                                                @csrf
                                                <button class="adm-switch" type="submit" role="switch" aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                                    aria-label="Show {{ $product->name }} on the store" title="{{ $product->is_active ? 'Hide from the store' : 'Show on the store' }}">
                                                    <span class="adm-switch-track"></span>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge {{ $product->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $product->is_active ? 'On store' : 'Hidden' }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a class="btn btn-icon btn-secondary adm-hide-lg" href="{{ route('product.show', $product->id) }}" target="_blank" rel="noopener" aria-label="Open {{ $product->name }} on the store" title="Open on the store">
                                            <i class="bx bx-link-external" aria-hidden="true"></i>
                                        </a>
                                        @if ($canEdit && $manageable)
                                            <a class="btn btn-icon btn-primary adm-hide-xs" href="{{ route('products.edit', $product->id) }}" aria-label="Edit {{ $product->name }}" title="Edit">
                                                <i class="bx bx-pencil" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if ($canDelete && $manageable)
                                            <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteProduct"
                                                data-name="{{ $product->name }}" data-url="{{ route('products.destroy', $product->id) }}" data-orders="{{ $product->order_items_count }}"
                                                aria-label="Delete {{ $product->name }}" title="Delete">
                                                <i class="bx bx-trash" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($products->hasPages())
                    <div class="adm-pager">{{ $products->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No products match your search.</p>
                    <a class="btn btn-secondary" href="{{ route('products') }}">Clear search</a>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx bx-package" aria-hidden="true"></i>
                    <p>No products yet. Add your first one to start selling.</p>
                    @can('create_product_management')
                        <a class="btn btn-primary" href="{{ route('products.create') }}">Add product</a>
                    @endcan
                </div>
            @endif
        </section>
    </div>

    @if ($canDelete)
        <div class="modal fade" id="deleteProduct" tabindex="-1" aria-labelledby="deleteProductTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="deleteProductForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteProductTitle"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="deleteProductText"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="deleteProductSubmit">Delete product</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
        <script src="{{ asset('assets/js/admin-forms.js') }}?v={{ filemtime(public_path('assets/js/admin-forms.js')) }}"></script>
        @if ($canDelete)
            <script>
                document.getElementById('deleteProduct').addEventListener('show.bs.modal', (event) => {
                    const data = event.relatedTarget.dataset;
                    const blocked = Number(data.orders) > 0;

                    document.getElementById('deleteProductForm').action = data.url;
                    document.getElementById('deleteProductTitle').textContent = blocked ? `${data.name} cannot be deleted` : `Delete ${data.name}?`;
                    document.getElementById('deleteProductText').textContent = blocked
                        ? 'It is on past orders, which need to keep their details. Turn off its On store switch to hide it from customers instead.'
                        : 'Its photos and reviews will be deleted too. This cannot be undone.';
                    document.getElementById('deleteProductSubmit').hidden = blocked;
                });
            </script>
        @endif
    @endpush
</x-app-layout>
