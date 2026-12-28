@push('title')
    Courier Services
@endpush

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <h1 class="adm-page-title">Courier Services</h1>
                <p class="adm-page-sub">Configure courier partners and default tracking URLs. Selecting a courier on an order auto-fills its tracking page and contact details.</p>
            </div>
            @can('create_courier_management')
                <div class="adm-page-actions">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourierModal">
                        <i class="bx bx-plus me-1" aria-hidden="true"></i>Add Courier
                    </button>
                </div>
            @endcan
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

        <section class="card adm-panel">
            @if ($couriers->isEmpty())
                <div class="text-center py-5">
                    <i class="bx bx-package" style="font-size: 40px; color: #94A3B8;"></i>
                    <p class="mt-2 mb-3 text-muted">No courier services configured yet.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Courier Name</th>
                                <th>Tracking Page URL</th>
                                <th>Phone</th>
                                <th>Common Details / Notes</th>
                                <th class="text-end">Orders</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($couriers as $courier)
                                <tr>
                                    <td class="fw-semibold">{{ $courier->name }}</td>
                                    <td>
                                        @if ($courier->tracking_url)
                                            <a href="{{ $courier->tracking_url }}" target="_blank" rel="noopener" class="small text-truncate d-inline-block" style="max-width: 220px;">
                                                {{ $courier->tracking_url }}
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-muted">{{ $courier->phone ?: '—' }}</td>
                                    <td class="text-muted small">{{ $courier->notes ?: '—' }}</td>
                                    <td class="text-end">{{ number_format((int) $courier->orders_count) }}</td>
                                    <td>
                                        <span class="badge {{ $courier->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">
                                            {{ $courier->is_active ? 'Active' : 'Disabled' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @can('update_courier_management')
                                            <form method="POST" action="{{ route('couriers.status-update', $courier) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ $courier->is_active ? 'Disable' : 'Enable' }}">
                                                    <i class="bx {{ $courier->is_active ? 'bx-pause' : 'bx-play' }}"></i>
                                                </button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCourierModal-{{ $courier->id }}" title="Edit">
                                                <i class="bx bx-edit-alt"></i>
                                            </button>
                                        @endcan
                                        @can('delete_courier_management')
                                            <form method="POST" action="{{ route('couriers.destroy', $courier) }}" class="d-inline" onsubmit="return confirm('Delete courier {{ addslashes($courier->name) }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="bx bx-trash"></i>
                                                </button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>

                                @can('update_courier_management')
                                    <div class="modal fade" id="editCourierModal-{{ $courier->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <form class="modal-content" method="POST" action="{{ route('couriers.update', $courier) }}">
                                                @csrf
                                                @method('PUT')
                                                <div class="modal-header">
                                                    <h2 class="modal-title h5 mb-0">Edit Courier</h2>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <div class="mb-3">
                                                        <label class="form-label">Courier Name <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" value="{{ $courier->name }}" required maxlength="120">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Tracking Page URL</label>
                                                        <input type="url" name="tracking_url" class="form-control" value="{{ $courier->tracking_url }}" maxlength="255" placeholder="https://...">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Support Phone</label>
                                                        <input type="text" name="phone" class="form-control" value="{{ $courier->phone }}" maxlength="60">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Common Details / Delivery Notes</label>
                                                        <input type="text" name="notes" class="form-control" value="{{ $courier->notes }}" maxlength="255" placeholder="e.g., 1–3 business days delivery">
                                                    </div>
                                                    <div class="form-check form-switch">
                                                        <input type="hidden" name="is_active" value="0">
                                                        <input class="form-check-input" type="checkbox" id="c_act_{{ $courier->id }}" name="is_active" value="1" @checked($courier->is_active)>
                                                        <label class="form-check-label" for="c_act_{{ $courier->id }}">Active</label>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Save Changes</button>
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
            {{ $couriers->links('pagination::bootstrap-5') }}
        </section>
    </div>

    @can('create_courier_management')
        <div class="modal fade" id="addCourierModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('couriers.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title h5 mb-0">Add Courier Service</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Courier Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" required maxlength="120" placeholder="e.g., Domex, Prompt Xpress, DHL">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tracking Page URL</label>
                            <input type="url" name="tracking_url" class="form-control" maxlength="255" placeholder="https://...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Support Phone</label>
                            <input type="text" name="phone" class="form-control" maxlength="60" placeholder="+94 ...">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Common Details / Delivery Notes</label>
                            <input type="text" name="notes" class="form-control" maxlength="255" placeholder="e.g., Islandwide express courier">
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="add_c_active" name="is_active" value="1" checked>
                            <label class="form-check-label" for="add_c_active">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Courier</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
</x-app-layout>
