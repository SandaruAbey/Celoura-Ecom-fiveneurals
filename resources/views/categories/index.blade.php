@push('title')
    Categories
@endpush

@php
    $filtered = $search !== '' || $status !== '';
    $canEdit = auth()->user()->can('update_category_management');
    $canDelete = auth()->user()->can('delete_category_management');
    $canSeeProducts = auth()->user()->can('view_product_management');
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Categories</h1>
                <p class="adm-page-sub">
                    {{ number_format($total) }} {{ Str::plural('category', $total) }}@if ($hidden > 0), {{ number_format($hidden) }} hidden @endif
                </p>
            </div>
            <div class="adm-page-actions">
                <a class="btn btn-secondary" href="{{ route('categories.export', request()->query()) }}">
                    <i class="bx bx-download me-1" aria-hidden="true"></i>Export CSV
                </a>
                @can('create_category_management')
                    <a class="btn btn-primary" href="{{ route('categories.create') }}">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add category
                    </a>
                @endcan
            </div>
        </header>

        <section class="card adm-panel" aria-label="All categories">
            <form class="adm-toolbar" method="GET" action="{{ route('categories') }}" role="search">
                <div class="adm-search">
                    <label class="visually-hidden" for="categorySearch">Search categories</label>
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input class="form-control" type="search" id="categorySearch" name="search" value="{{ $search }}" placeholder="Search by name or web address">
                </div>
                <div class="adm-filter">
                    <label class="visually-hidden" for="categoryStatus">Status</label>
                    <select class="form-select" id="categoryStatus" name="status">
                        <option value="">All statuses</option>
                        <option value="active" @selected($status === 'active')>On the store</option>
                        <option value="hidden" @selected($status === 'hidden')>Hidden</option>
                    </select>
                </div>
                <button class="btn btn-secondary" type="submit">Search</button>
                @if ($filtered)
                    <a class="btn btn-link adm-clear" href="{{ route('categories') }}">Clear</a>
                @endif
            </form>

            @if ($categories->isNotEmpty())
                <div class="table-responsive">
                    <table class="table adm-table adm-table-fit align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">Category</th>
                                <th scope="col" class="adm-hide-md">Web address</th>
                                <th scope="col" class="text-end adm-hide-sm">Products</th>
                                <th scope="col" class="adm-col-switch">On store</th>
                                <th scope="col" class="adm-hide-lg">Added</th>
                                <th scope="col" class="text-end adm-col-actions"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                @php $manageable = $category->canBeManagedBy(auth()->user()); @endphp
                                <tr>
                                    <td>
                                        <div class="adm-product">
                                            @if ($category->icon)
                                                <img src="{{ asset('storage/icons/'.$category->icon) }}" alt="" width="44" height="44" loading="lazy">
                                            @else
                                                <span class="adm-thumb-empty" aria-hidden="true"><i class="bx bx-category"></i></span>
                                            @endif
                                            <div class="adm-product-info">
                                                @if ($canEdit && $manageable)
                                                    <a class="adm-product-name" href="{{ route('categories.edit', $category->id) }}">{{ $category->name }}</a>
                                                @else
                                                    <span class="adm-product-name">{{ $category->name }}</span>
                                                @endif
                                                @if ($category->description)
                                                    <span class="adm-product-meta adm-hide-sm">{{ Str::limit($category->description, 70) }}</span>
                                                @endif
                                                <span class="adm-product-meta adm-show-sm">{{ number_format($category->products_count) }} {{ Str::plural('product', $category->products_count) }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="adm-hide-md">
                                        @if ($category->is_active)
                                            <a class="adm-slug" href="{{ route('category.filter', $category->slug) }}" target="_blank" rel="noopener" title="Open on the store">/{{ $category->slug }}</a>
                                        @else
                                            <span class="adm-slug is-plain">/{{ $category->slug }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end adm-num adm-hide-sm">
                                        @if ($canSeeProducts && $category->products_count > 0)
                                            <a href="{{ route('products', ['category_id' => $category->id]) }}" aria-label="{{ $category->products_count }} products in {{ $category->name }}">{{ number_format($category->products_count) }}</a>
                                        @else
                                            {{ number_format($category->products_count) }}
                                        @endif
                                    </td>
                                    <td>
                                        @if ($canEdit && $manageable)
                                            <form method="POST" action="{{ route('categories.status-update', $category->id) }}">
                                                @csrf
                                                <button class="adm-switch" type="submit" role="switch" aria-checked="{{ $category->is_active ? 'true' : 'false' }}"
                                                    aria-label="Show {{ $category->name }} on the store" title="{{ $category->is_active ? 'Hide from the store' : 'Show on the store' }}">
                                                    <span class="adm-switch-track"></span>
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge {{ $category->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $category->is_active ? 'On store' : 'Hidden' }}</span>
                                        @endif
                                    </td>
                                    <td class="adm-hide-lg text-nowrap">
                                        <time datetime="{{ $category->created_at->toDateString() }}">{{ $category->created_at->format('j M Y') }}</time>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($canEdit && $manageable)
                                            <a class="btn btn-icon btn-primary adm-hide-xs" href="{{ route('categories.edit', $category->id) }}" aria-label="Edit {{ $category->name }}" title="Edit">
                                                <i class="bx bx-pencil" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if ($canDelete && $manageable)
                                            <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteCategory"
                                                data-name="{{ $category->name }}" data-url="{{ route('categories.destroy', $category->id) }}"
                                                data-products="{{ $category->products_count }}" data-products-url="{{ route('products', ['category_id' => $category->id]) }}"
                                                aria-label="Delete {{ $category->name }}" title="Delete">
                                                <i class="bx bx-trash" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($categories->hasPages())
                    <div class="adm-pager">{{ $categories->links() }}</div>
                @endif
            @elseif ($filtered)
                <div class="adm-empty">
                    <i class="bx bx-search-alt" aria-hidden="true"></i>
                    <p>No categories match your search.</p>
                    <a class="btn btn-secondary" href="{{ route('categories') }}">Clear search</a>
                </div>
            @else
                <div class="adm-empty">
                    <i class="bx bx-category" aria-hidden="true"></i>
                    <p>No categories yet. Add your first one to start listing products.</p>
                    @can('create_category_management')
                        <a class="btn btn-primary" href="{{ route('categories.create') }}">Add category</a>
                    @endcan
                </div>
            @endif
        </section>
    </div>

    @if ($canDelete)
        <div class="modal fade" id="deleteCategory" tabindex="-1" aria-labelledby="deleteCategoryTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" id="deleteCategoryForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="deleteCategoryTitle"></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body"><p class="mb-0" id="deleteCategoryText"></p></div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <a class="btn btn-primary" id="deleteCategoryProducts" href="#">View its products</a>
                        <button type="submit" class="btn btn-danger" id="deleteCategorySubmit">Delete category</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                document.getElementById('deleteCategory').addEventListener('show.bs.modal', (event) => {
                    const data = event.relatedTarget.dataset;
                    const count = Number(data.products);
                    const blocked = count > 0;

                    document.getElementById('deleteCategoryForm').action = data.url;
                    document.getElementById('deleteCategoryTitle').textContent = blocked ? `${data.name} cannot be deleted yet` : `Delete ${data.name}?`;
                    document.getElementById('deleteCategoryText').textContent = blocked
                        ? `It still has ${count} ${count === 1 ? 'product' : 'products'}. Move them to another category first, or hide this category instead.`
                        : 'This cannot be undone.';

                    document.getElementById('deleteCategorySubmit').hidden = blocked;
                    const products = document.getElementById('deleteCategoryProducts');
                    products.hidden = !blocked || !@json($canSeeProducts);
                    products.href = data.productsUrl;
                });
            </script>
        @endpush
    @endif
</x-app-layout>
