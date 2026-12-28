@push('title')
    Sales Platforms
@endpush

@php
    $currency = \App\Models\Currency::base();
    $money = fn ($value) => $currency->format($value);
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Sales Platforms</h1>
                <p class="adm-page-sub">Configure external online marketplaces (such as Amazon, Daraz, eBay) where you also sell your products.</p>
            </div>
            <div class="adm-page-actions d-flex gap-2 flex-wrap">
                @can('view_external_sale_management')
                    <a href="{{ route('external-sales.index') }}" class="btn btn-secondary">
                        <i class="bx bx-receipt me-1" aria-hidden="true"></i>External Sales
                    </a>
                @endcan
                @can('create_sales_platform_management')
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPlatformModal">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add platform
                    </button>
                @endcan
            </div>
        </header>

        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="card adm-panel" aria-label="Configured sales platforms">
            @if ($platforms->isEmpty())
                <div class="text-center py-5">
                    <i class="bx bx-store" style="font-size: 40px; color: #94A3B8;"></i>
                    <p class="mt-2 mb-3 text-muted">No external sales platforms configured yet.</p>
                    @can('create_sales_platform_management')
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPlatformModal">
                            <i class="bx bx-plus me-1"></i>Add your first platform
                        </button>
                    @endcan
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Platform</th>
                                <th>Description</th>
                                <th class="text-end">Recorded Sales</th>
                                <th class="text-end">Units Sold</th>
                                <th class="text-end">Total Revenue</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($platforms as $platform)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span style="width: 12px; height: 12px; border-radius: 50%; background: {{ $platform->color ?: '#2563EB' }}; display: inline-block; flex-shrink: 0;"></span>
                                            <span class="fw-semibold">{{ $platform->name }}</span>
                                        </div>
                                    </td>
                                    <td class="text-muted">{{ $platform->description ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((int) $platform->external_sales_count) }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((int) ($platform->external_sales_sum_quantity ?? 0)) }}</td>
                                    <td class="text-end">{{ $money((float) ($platform->external_sales_sum_total_amount ?? 0)) }}</td>
                                    <td>
                                        @if ($platform->is_active)
                                            <span class="badge bg-label-success">Active</span>
                                        @else
                                            <span class="badge bg-label-secondary">Disabled</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            @can('update_sales_platform_management')
                                                <form method="POST" action="{{ route('sales-platforms.status-update', $platform) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ $platform->is_active ? 'Disable platform' : 'Enable platform' }}">
                                                        <i class="bx {{ $platform->is_active ? 'bx-pause' : 'bx-play' }}"></i>
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editPlatformModal-{{ $platform->id }}" title="Edit platform">
                                                    <i class="bx bx-edit-alt"></i>
                                                </button>
                                            @endcan
                                            @can('delete_sales_platform_management')
                                                @if ($platform->external_sales_count === 0)
                                                    <form method="POST" action="{{ route('sales-platforms.destroy', $platform) }}" class="d-inline" onsubmit="return confirm('Delete platform {{ addslashes($platform->name) }}?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete platform">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Cannot delete a platform with recorded sales. Disable it instead.">
                                                        <i class="bx bx-trash"></i>
                                                    </button>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>

                                @can('update_sales_platform_management')
                                    <div class="modal fade" id="editPlatformModal-{{ $platform->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form class="modal-content" method="POST" action="{{ route('sales-platforms.update', $platform) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h2 class="modal-title h5 mb-0">Edit Platform</h2>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label" for="edit_name_{{ $platform->id }}">Platform Name <span class="text-danger">*</span></label>
                                                        <input type="text" class="form-control" id="edit_name_{{ $platform->id }}" name="name" value="{{ $platform->name }}" required maxlength="100">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label" for="edit_color_{{ $platform->id }}">Badge Color</label>
                                                        <input type="color" class="form-control form-control-color" id="edit_color_{{ $platform->id }}" name="color" value="{{ $platform->color ?: '#2563EB' }}">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label" for="edit_desc_{{ $platform->id }}">Description</label>
                                                        <input type="text" class="form-control" id="edit_desc_{{ $platform->id }}" name="description" value="{{ $platform->description }}" maxlength="255" placeholder="Optional note about this channel">
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input class="form-check-input" type="checkbox" id="edit_active_{{ $platform->id }}" name="is_active" value="1" @checked($platform->is_active)>
                                                        <label class="form-check-label" for="edit_active_{{ $platform->id }}">Active (available when recording external sales)</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Save changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endcan
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            {{ $platforms->links('pagination::bootstrap-5') }}
        </section>
    </div>

    @can('create_sales_platform_management')
        <div class="modal fade" id="addPlatformModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('sales-platforms.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0">Add Sales Platform</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="add_platform_name">Platform Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="add_platform_name" name="name" required maxlength="100" placeholder="e.g., Amazon, Daraz, eBay, Shopee">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="add_platform_color">Badge Color</label>
                            <input type="color" class="form-control form-control-color" id="add_platform_color" name="color" value="#2563EB">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="add_platform_desc">Description</label>
                            <input type="text" class="form-control" id="add_platform_desc" name="description" maxlength="255" placeholder="Optional note about this marketplace">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="add_platform_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="add_platform_active">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add platform</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-app-layout>
