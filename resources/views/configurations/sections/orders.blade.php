@php
    $orderMode = old('order_number_mode', $config->order_number_mode ?: 'random');
    $orderPrefix = old('order_number_prefix', $config->order_number_prefix ?? 'ORD');
    $orderNext = old('order_number_next', $config->order_number_next ?: 1);
    $orderPadding = (int) old('order_number_padding', $config->order_number_padding ?: 5);
    $orderPattern = old('order_number_pattern', $config->order_number_pattern ?: '{PREFIX}-{SEQ}');
    $previewNumber = $orderMode === 'sequential'
        ? \App\Models\Order::formatSequentialNumber(strtoupper(trim((string) $orderPrefix)), (int) $orderNext, $orderPadding, (string) $orderPattern)
        : 'ORD-745C-D35C-3D95';
@endphp

<form class="adm-settings-body" method="POST" action="{{ route('configurations.threshold.update') }}" id="adEditForm" novalidate data-ad-unsaved="{{ $errors->any() ? 'dirty' : '' }}">
    @csrf
    @method('PUT')

    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Checkout order options</h2>
        <p class="adm-panel-note mt-0 mb-4">Choose which ordering options customers see at checkout. Switched-off options are hidden from the website.</p>

        @error('order_types')
            <div class="alert alert-danger py-2 mb-3" role="alert">{{ $message }}</div>
        @enderror

        @php
            $orderTypeRows = [
                [
                    'field' => 'enable_gift_order',
                    'id' => 'cfgOrderGift',
                    'icon' => 'bx-gift',
                    'title' => 'Send as a Gift',
                    'desc' => 'Asks for recipient delivery details plus Sender\'s Information (name, phone, email, optional gift note, and "Keep sender anonymous").',
                    'checked' => (bool) old('enable_gift_order', $config->enable_gift_order ?? true),
                ],
                [
                    'field' => 'enable_self_order',
                    'id' => 'cfgOrderSelf',
                    'icon' => 'bx-shopping-bag',
                    'title' => 'Buy for Myself',
                    'desc' => 'Standard personal order delivered to the customer\'s own address.',
                    'checked' => (bool) old('enable_self_order', $config->enable_self_order ?? true),
                ],
                [
                    'field' => 'enable_store_pickup',
                    'id' => 'cfgOrderPickup',
                    'icon' => 'bx-store',
                    'title' => 'Store Pickup',
                    'desc' => 'Customer collects the order directly from your store with zero delivery fee.',
                    'checked' => (bool) old('enable_store_pickup', $config->enable_store_pickup ?? false),
                ],
            ];
        @endphp

        @foreach ($orderTypeRows as $row)
            <div class="adm-setting-row">
                <div class="form-check form-switch m-0">
                    <input type="hidden" name="{{ $row['field'] }}" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="{{ $row['id'] }}" name="{{ $row['field'] }}" value="1"
                        @checked($row['checked']) @disabled(! $canEdit) aria-label="Enable {{ $row['title'] }}">
                </div>
                <div class="flex-grow-1" style="min-width: 220px">
                    <label class="fw-semibold text-dark d-flex align-items-center gap-2 mb-0" for="{{ $row['id'] }}" style="font-size: 14px; cursor: pointer;">
                        <i class="bx {{ $row['icon'] }}" style="font-size: 17px; color: #FF7424;" aria-hidden="true"></i>
                        <span>{{ $row['title'] }}</span>
                    </label>
                    <div class="form-text mt-1">{{ $row['desc'] }}</div>
                </div>
            </div>
        @endforeach

        @php
            $pickupEnabled = (bool) old('enable_store_pickup', $config->enable_store_pickup ?? false);
            $pickupStores = $pickupStores ?? collect();
            $activePickupCount = $pickupStores->where('is_active', true)->count();
        @endphp

        <div id="pickupStoresPanel" class="mt-3 pt-3 border-top" @unless ($pickupEnabled) hidden @endunless>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="fw-semibold text-dark" style="font-size: 14px;">Pickup stores &amp; map locations</div>
                <span class="badge bg-light text-dark border">{{ $activePickupCount }} active / {{ $pickupStores->count() }} total</span>
            </div>
            <p class="text-muted small mt-0 mb-3">When customers choose <strong>Store Pickup</strong> at checkout, they pick one of your active stores and see its address &amp; Google Maps location. If no store is active, Store Pickup is automatically hidden from the website.</p>

            @if ($errors->editPickupStore->any())
                <div class="alert alert-danger py-2 small mb-3" role="alert">
                    {{ $errors->editPickupStore->first() }}
                </div>
            @endif

            @if ($pickupStores->isNotEmpty())
                <div class="mb-3 d-flex flex-column gap-2">
                    @foreach ($pickupStores as $store)
                        <div class="p-3 rounded-3 d-flex flex-wrap align-items-start justify-content-between gap-3" style="background: {{ $store->is_active ? '#FAFAFA' : '#F4F4F5' }}; border: 1px solid #EBEBED; {{ $store->is_active ? '' : 'opacity: 0.72;' }}">
                            <div class="flex-grow-1" style="min-width: 220px;">
                                <div class="fw-semibold text-dark d-flex flex-wrap align-items-center gap-2" style="font-size: 14px;">
                                    <i class="bx bx-store" style="color: #FF7424;" aria-hidden="true"></i>
                                    <span>{{ $store->name }}</span>
                                    @if ($store->is_active)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10.5px;">Shown</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 10.5px;">Hidden</span>
                                    @endif
                                </div>
                                <div class="small text-muted mt-1">{{ $store->address }}</div>
                                <div class="small text-muted mt-1 d-flex flex-wrap gap-3">
                                    @if ($store->phone)<span><i class="bx bx-phone me-1" aria-hidden="true"></i>{{ $store->phone }}</span>@endif
                                    @if ($store->hours)<span><i class="bx bx-time me-1" aria-hidden="true"></i>{{ $store->hours }}</span>@endif
                                    @if ($store->resolvedMapUrl())
                                        <a href="{{ $store->resolvedMapUrl() }}" target="_blank" rel="noopener" style="color: #FF7424; font-weight: 600;">
                                            <i class="bx bx-map-pin me-1" aria-hidden="true"></i>View on Map
                                        </a>
                                    @endif
                                </div>
                            </div>
                            @if ($canEdit)
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="form-check form-switch m-0 d-flex align-items-center gap-2 me-1" title="{{ $store->is_active ? 'Shown on website — click to hide' : 'Hidden from website — click to show' }}">
                                        <input class="form-check-input m-0" type="checkbox" role="switch"
                                            id="pickupStoreSwitch-{{ $store->id }}"
                                            style="cursor: pointer; {{ $store->is_active ? 'background-color: #FF7424; border-color: #FF7424;' : '' }}"
                                            @checked($store->is_active)
                                            onchange="document.getElementById('togglePickupStoreForm-{{ $store->id }}').submit();"
                                            aria-label="Show {{ $store->name }} on website">
                                        <label class="small text-muted mb-0" for="pickupStoreSwitch-{{ $store->id }}" style="cursor: pointer;">On store</label>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-secondary js-edit-pickup-store"
                                        data-bs-toggle="modal" data-bs-target="#editPickupStoreModal"
                                        data-action="{{ route('configurations.pickup-stores.update', $store->id) }}"
                                        data-name="{{ $store->name }}"
                                        data-phone="{{ $store->phone ?? '' }}"
                                        data-address="{{ $store->address }}"
                                        data-map-url="{{ $store->map_url ?? '' }}"
                                        data-hours="{{ $store->hours ?? '' }}">
                                        <i class="bx bx-edit-alt me-1" aria-hidden="true"></i>Edit
                                    </button>
                                    <button type="submit" form="deletePickupStoreForm-{{ $store->id }}" class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Remove pickup store {{ addslashes($store->name) }}?');">
                                        <i class="bx bx-trash me-1" aria-hidden="true"></i>Remove
                                    </button>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($activePickupCount === 0)
                    <div class="alert alert-warning py-2 small mb-3">All pickup stores are currently hidden, so <strong>Store Pickup</strong> will not appear on the website until at least one store is shown.</div>
                @endif
            @else
                <div class="alert alert-warning py-2 small mb-3">No pickup stores added yet. <strong>Store Pickup</strong> stays hidden on the website until you add at least one active store below.</div>
            @endif

            @if ($canEdit)
                <div class="p-3 rounded-3" style="background: #FAFAFA; border: 1px solid #EBEBED;">
                    <div class="fw-semibold text-dark mb-3" style="font-size: 13.5px;">Add a pickup store</div>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ps_name">Store name *</label>
                            <input class="form-control @error('name', 'pickupStore') is-invalid @enderror" type="text" id="ps_name" name="name" form="addPickupStoreForm"
                                value="{{ old('name') }}" maxlength="120" placeholder="e.g., Celoura Colombo Main Store" required>
                            @error('name', 'pickupStore')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ps_phone">Store phone</label>
                            <input class="form-control" type="tel" id="ps_phone" name="phone" form="addPickupStoreForm" value="{{ old('phone') }}" maxlength="40" placeholder="+94 77 123 4567">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ps_address">Store address *</label>
                            <input class="form-control @error('address', 'pickupStore') is-invalid @enderror" type="text" id="ps_address" name="address" form="addPickupStoreForm"
                                value="{{ old('address') }}" maxlength="500" placeholder="No. 45, Galle Road, Colombo 03" required>
                            @error('address', 'pickupStore')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ps_map_url">Google Maps location link</label>
                            <input class="form-control @error('map_url', 'pickupStore') is-invalid @enderror" type="url" id="ps_map_url" name="map_url" form="addPickupStoreForm"
                                value="{{ old('map_url') }}" maxlength="500" placeholder="https://maps.app.goo.gl/... or https://www.google.com/maps/...">
                            @error('map_url', 'pickupStore')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Paste a Google Maps share link. If left blank, we'll generate a map search link from the store address.</div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <label class="form-label mb-0">Opening Days &amp; Hours</label>
                                <span class="small fw-semibold" id="psHoursPreview" style="color: #FF7424;">Mon–Sat, 9:00 AM – 7:00 PM</span>
                            </div>
                            <input type="hidden" id="ps_hours" name="hours" form="addPickupStoreForm" value="{{ old('hours', 'Mon–Sat, 9:00 AM – 7:00 PM') }}">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-lg-7">
                                    <div class="d-flex flex-wrap gap-1" id="psWeekdayPicker" role="group" aria-label="Select open weekdays">
                                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $idx => $dayName)
                                            <label class="btn btn-sm border m-0 js-ps-day-label" style="font-size: 12px; padding: 5px 10px; border-radius: 8px; cursor: pointer;">
                                                <input type="checkbox" class="d-none js-ps-day" value="{{ $dayName }}" data-idx="{{ $idx }}" @checked($idx < 6)>
                                                <span>{{ $dayName }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-6 col-lg-2">
                                    <label class="form-label small text-muted mb-1" for="ps_open_time">Opens</label>
                                    <input type="time" id="ps_open_time" class="form-control form-control-sm" value="09:00">
                                </div>
                                <div class="col-6 col-lg-3">
                                    <label class="form-label small text-muted mb-1" for="ps_close_time">Closes</label>
                                    <input type="time" id="ps_close_time" class="form-control form-control-sm" value="19:00">
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <button type="submit" form="addPickupStoreForm" class="btn btn-primary btn-sm">
                                <i class="bx bx-plus me-1" aria-hidden="true"></i>Add Pickup Store
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="card adm-panel">
        <h2 class="adm-panel-title mb-1">Order minimum</h2>
        <p class="adm-panel-note mt-0 mb-4">Customers cannot check out below this amount, before delivery. Useful when shipping abroad costs more than small orders earn.</p>
        <label class="form-label" for="cfg_minimum_spent">Minimum order</label>
        <div class="input-group @error('minimum_spent') has-validation @enderror" style="max-width: 320px">
            <span class="input-group-text">{{ $base->code }}</span>
            <input class="form-control @error('minimum_spent') is-invalid @enderror" type="text" inputmode="decimal" id="cfg_minimum_spent" name="minimum_spent"
                value="{{ old('minimum_spent', $config->minimum_spent ? rtrim(rtrim(number_format((float) $config->minimum_spent, 2, '.', ''), '0'), '.') : '') }}" placeholder="No minimum"
                @if (! $canEdit) disabled @endif aria-describedby="cfg_minimum_spentHelp @error('minimum_spent') cfg_minimum_spentError @enderror">
            @error('minimum_spent')
                <div class="invalid-feedback" id="cfg_minimum_spentError">{{ $message }}</div>
            @enderror
        </div>
        <div class="form-text" id="cfg_minimum_spentHelp">
            Leave empty for no minimum.
            @if ($config->minimum_spent && $currencies->count() > 1)
                Customers see it in their currency:
                {{ $currencies->reject->is_base->map(fn ($currency) => $currency->format($currency->convert($config->minimum_spent, round: false)))->join(', ') }}.
            @endif
        </div>
    </section>

    <section class="card adm-panel">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <h2 class="adm-panel-title mb-0">Order number sequence</h2>
            <span class="badge bg-light text-dark border px-3 py-2" style="font-size: 13px; font-weight: 600;">
                Next order: <span id="orderNumPreview" style="color: #F82BA9;">{{ $previewNumber }}</span>
            </span>
        </div>
        <p class="adm-panel-note mt-0 mb-4">Choose how new order numbers are generated. Arrange prefix, year, month, day, and sequence in any order. Existing orders keep their original numbers.</p>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="cfg_order_number_mode">Numbering format</label>
                <select class="form-select @error('order_number_mode') is-invalid @enderror" id="cfg_order_number_mode" name="order_number_mode" @if (! $canEdit) disabled @endif>
                    <option value="sequential" @selected($orderMode === 'sequential')>Custom sequence (Prefix, Year, Month, Day, Number)</option>
                    <option value="random" @selected($orderMode === 'random')>Random code (e.g. ORD-745C-D35C-3D95)</option>
                </select>
                @error('order_number_mode')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div id="orderSeqFields" @if ($orderMode !== 'sequential') hidden @endif>
            <div class="row g-3 mt-1">
                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_prefix">Prefix</label>
                    <input class="form-control text-uppercase @error('order_number_prefix') is-invalid @enderror" type="text" id="cfg_order_number_prefix" name="order_number_prefix"
                        value="{{ $orderPrefix }}" maxlength="16" placeholder="ORD" autocomplete="off" @if (! $canEdit) disabled @endif>
                    @error('order_number_prefix')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Used wherever <code>{PREFIX}</code> appears.</div>
                </div>

                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_next">Next number</label>
                    <input class="form-control @error('order_number_next') is-invalid @enderror" type="number" id="cfg_order_number_next" name="order_number_next"
                        value="{{ $orderNext }}" min="1" max="999999999" step="1" @if (! $canEdit) disabled @endif>
                    @error('order_number_next')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Auto-increments for each new order.</div>
                </div>

                <div class="col-12 col-sm-4">
                    <label class="form-label" for="cfg_order_number_padding">Sequence digits</label>
                    <select class="form-select @error('order_number_padding') is-invalid @enderror" id="cfg_order_number_padding" name="order_number_padding" @if (! $canEdit) disabled @endif>
                        @foreach ([1 => 'No leading zeros (1)', 3 => '3 digits (001)', 4 => '4 digits (0001)', 5 => '5 digits (00001)', 6 => '6 digits (000001)', 8 => '8 digits (00000001)'] as $digits => $label)
                            <option value="{{ $digits }}" @selected($orderPadding === $digits)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('order_number_padding')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="cfg_order_number_pattern">Order pattern &amp; order of parts</label>
                    <input class="form-control text-uppercase @error('order_number_pattern') is-invalid @enderror" type="text" id="cfg_order_number_pattern" name="order_number_pattern"
                        value="{{ $orderPattern }}" maxlength="60" placeholder="{PREFIX}-{YYYY}-{MM}-{SEQ}" autocomplete="off" @if (! $canEdit) disabled @endif>
                    @error('order_number_pattern')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    @if ($canEdit)
                        <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                            <span class="small text-muted me-1">Insert token:</span>
                            @foreach ([
                                '{PREFIX}' => 'Prefix',
                                '{YYYY}' => 'Year '.now()->format('Y'),
                                '{YY}' => 'Short Year '.now()->format('y'),
                                '{MM}' => 'Month '.now()->format('m'),
                                '{DD}' => 'Day '.now()->format('d'),
                                '{SEQ}' => 'Sequence',
                            ] as $token => $label)
                                <button type="button" class="btn btn-xs btn-secondary js-order-token" data-token="{{ $token }}" style="font-size: 11.5px; padding: 3px 10px;">
                                    + {{ $token }} <span style="opacity: 0.72; font-weight: 400;">({{ $label }})</span>
                                </button>
                            @endforeach
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-1 mt-2">
                            <span class="small text-muted me-1">Quick presets:</span>
                            @foreach ([
                                '{PREFIX}-{SEQ}' => 'Prefix + Number',
                                '{PREFIX}-{YYYY}-{SEQ}' => 'Prefix + Year + Number',
                                '{PREFIX}-{YYYY}-{MM}-{SEQ}' => 'Prefix + Year + Month + Number',
                                '{YYYY}{MM}-{PREFIX}-{SEQ}' => 'YearMonth + Prefix + Number',
                                '{PREFIX}/{YY}/{MM}/{DD}/{SEQ}' => 'Prefix / YY / MM / DD / Number',
                            ] as $preset => $presetLabel)
                                <button type="button" class="btn btn-xs btn-light border js-order-preset" data-preset="{{ $preset }}" style="font-size: 11.5px; padding: 2px 8px;">
                                    {{ $presetLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div class="form-text">Put tokens in any order with separators like <code>-</code>, <code>/</code>, or <code>_</code>. Always include <code>{SEQ}</code>.</div>
                </div>
            </div>
        </div>
    </section>

    @include('configurations.sections._actions')
</form>

@if ($canEdit)
    <form id="addPickupStoreForm" method="POST" action="{{ route('configurations.pickup-stores.store') }}" class="d-none">
        @csrf
    </form>
    @foreach ($pickupStores as $store)
        <form id="togglePickupStoreForm-{{ $store->id }}" method="POST" action="{{ route('configurations.pickup-stores.toggle', $store->id) }}" class="d-none">
            @csrf
            @method('PATCH')
        </form>
        <form id="deletePickupStoreForm-{{ $store->id }}" method="POST" action="{{ route('configurations.pickup-stores.delete', $store->id) }}" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endforeach

    <div class="modal fade" id="editPickupStoreModal" tabindex="-1" aria-labelledby="editPickupStoreModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form id="editPickupStoreForm" method="POST" action="" class="modal-content">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-semibold" id="editPickupStoreModalLabel">Edit pickup store</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="edit_ps_name">Store name *</label>
                            <input class="form-control" type="text" id="edit_ps_name" name="name" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="edit_ps_phone">Store phone</label>
                            <input class="form-control" type="tel" id="edit_ps_phone" name="phone" maxlength="40" placeholder="+94 77 123 4567">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="edit_ps_address">Store address *</label>
                            <input class="form-control" type="text" id="edit_ps_address" name="address" maxlength="500" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="edit_ps_map_url">Google Maps location link</label>
                            <input class="form-control" type="url" id="edit_ps_map_url" name="map_url" maxlength="500" placeholder="https://maps.app.goo.gl/... or https://www.google.com/maps/...">
                            <div class="form-text">Paste a Google Maps share link. If left blank, we'll generate a map search link from the store address.</div>
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <label class="form-label mb-0">Opening Days &amp; Hours</label>
                                <span class="small fw-semibold" id="editPsHoursPreview" style="color: #FF7424;">Mon–Sat, 9:00 AM – 7:00 PM</span>
                            </div>
                            <input type="hidden" id="edit_ps_hours" name="hours" value="">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-lg-7">
                                    <div class="d-flex flex-wrap gap-1" id="editPsWeekdayPicker" role="group" aria-label="Select open weekdays">
                                        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $idx => $dayName)
                                            <label class="btn btn-sm border m-0 js-edit-ps-day-label" style="font-size: 12px; padding: 5px 10px; border-radius: 8px; cursor: pointer;">
                                                <input type="checkbox" class="d-none js-edit-ps-day" value="{{ $dayName }}" data-idx="{{ $idx }}" @checked($idx < 6)>
                                                <span>{{ $dayName }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-6 col-lg-2">
                                    <label class="form-label small text-muted mb-1" for="edit_ps_open_time">Opens</label>
                                    <input type="time" id="edit_ps_open_time" class="form-control form-control-sm" value="09:00">
                                </div>
                                <div class="col-6 col-lg-3">
                                    <label class="form-label small text-muted mb-1" for="edit_ps_close_time">Closes</label>
                                    <input type="time" id="edit_ps_close_time" class="form-control form-control-sm" value="19:00">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bx bx-check me-1" aria-hidden="true"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
<script>
    (function () {
        const pickupSwitch = document.getElementById('cfgOrderPickup');
        const pickupPanel = document.getElementById('pickupStoresPanel');
        if (pickupSwitch && pickupPanel) {
            pickupSwitch.addEventListener('change', function () {
                pickupPanel.hidden = !pickupSwitch.checked;
            });
        }

        const DAY_NAMES = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

        const format12h = (val) => {
            if (!val || !val.includes(':')) return '';
            const [hStr, mStr] = val.split(':');
            let h = parseInt(hStr, 10);
            const suffix = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${h}:${mStr} ${suffix}`;
        };

        const parseTimeTo24h = (token) => {
            const m = String(token || '').trim().match(/^(\d{1,2})(?::(\d{2}))?\s*(am|pm)$/i);
            if (!m) return null;
            let h = parseInt(m[1], 10);
            const min = m[2] ? m[2] : '00';
            const mer = m[3].toLowerCase();
            if (mer === 'pm' && h < 12) h += 12;
            if (mer === 'am' && h === 12) h = 0;
            return `${String(h).padStart(2, '0')}:${min}`;
        };

        const formatDays = (selected) => {
            if (selected.length === 0) return '';
            if (selected.length === 7) return 'Daily';
            const ranges = [];
            let start = selected[0];
            let prev = selected[0];
            for (let i = 1; i < selected.length; i++) {
                if (selected[i].idx === prev.idx + 1) {
                    prev = selected[i];
                } else {
                    ranges.push(start.idx === prev.idx ? start.name : `${start.name}–${prev.name}`);
                    start = prev = selected[i];
                }
            }
            ranges.push(start.idx === prev.idx ? start.name : `${start.name}–${prev.name}`);
            return ranges.join(', ');
        };

        const bindHoursPicker = ({ daySelector, labelSelector, openEl, closeEl, hiddenEl, previewEl }) => {
            const dayInputs = Array.from(document.querySelectorAll(daySelector));
            const paintChips = () => {
                dayInputs.forEach((cb) => {
                    const label = cb.closest(labelSelector);
                    if (!label) return;
                    if (cb.checked) {
                        label.style.background = '#FF7424';
                        label.style.borderColor = '#FF7424';
                        label.style.color = '#ffffff';
                    } else {
                        label.style.background = '#ffffff';
                        label.style.borderColor = '#E5E7EB';
                        label.style.color = '#52525B';
                    }
                });
            };

            const sync = () => {
                paintChips();
                const selected = dayInputs
                    .filter((cb) => cb.checked)
                    .map((cb) => ({ idx: Number(cb.dataset.idx), name: cb.value }));
                const daysText = formatDays(selected);
                const t1 = format12h(openEl?.value || '');
                const t2 = format12h(closeEl?.value || '');
                const timeText = t1 && t2 ? `${t1} – ${t2}` : (t1 || t2);
                const combined = [daysText, timeText].filter(Boolean).join(', ');
                if (hiddenEl) hiddenEl.value = combined;
                if (previewEl) previewEl.textContent = combined || 'No hours selected';
            };

            const loadFromString = (raw) => {
                const text = String(raw || '').trim();
                const dayIdx = (name) => DAY_NAMES.findIndex((d) => d.toLowerCase() === name.toLowerCase());
                let matchedDays = new Set();

                if (/\bdaily\b/i.test(text)) {
                    for (let i = 0; i < 7; i++) matchedDays.add(i);
                } else {
                    const rangeRegex = /\b(mon|tue|wed|thu|fri|sat|sun)\s*[-–—]\s*(mon|tue|wed|thu|fri|sat|sun)\b/gi;
                    let rm;
                    while ((rm = rangeRegex.exec(text)) !== null) {
                        const a = dayIdx(rm[1]);
                        const b = dayIdx(rm[2]);
                        if (a >= 0 && b >= 0) {
                            if (a <= b) {
                                for (let i = a; i <= b; i++) matchedDays.add(i);
                            } else {
                                for (let i = a; i < 7; i++) matchedDays.add(i);
                                for (let i = 0; i <= b; i++) matchedDays.add(i);
                            }
                        }
                    }
                    const singleRegex = /\b(mon|tue|wed|thu|fri|sat|sun)\b/gi;
                    let sm;
                    while ((sm = singleRegex.exec(text)) !== null) {
                        const idx = dayIdx(sm[1]);
                        if (idx >= 0) matchedDays.add(idx);
                    }
                }

                if (matchedDays.size === 0) {
                    [0, 1, 2, 3, 4, 5].forEach((i) => matchedDays.add(i));
                }

                dayInputs.forEach((cb) => {
                    cb.checked = matchedDays.has(Number(cb.dataset.idx));
                });

                const times = text.match(/\b\d{1,2}(?::\d{2})?\s*(?:am|pm)\b/gi) || [];
                const t1 = times[0] ? parseTimeTo24h(times[0]) : null;
                const t2 = times[1] ? parseTimeTo24h(times[1]) : null;
                if (openEl) openEl.value = t1 || '09:00';
                if (closeEl) closeEl.value = t2 || '19:00';

                paintChips();
                if (text && (!t1 || !t2)) {
                    if (hiddenEl) hiddenEl.value = text;
                    if (previewEl) previewEl.textContent = text;
                } else {
                    sync();
                }
            };

            if (dayInputs.length && hiddenEl) {
                dayInputs.forEach((cb) => cb.addEventListener('change', sync));
                openEl?.addEventListener('change', sync);
                closeEl?.addEventListener('change', sync);
            }

            return { sync, loadFromString };
        };

        const addPicker = bindHoursPicker({
            daySelector: '.js-ps-day',
            labelSelector: '.js-ps-day-label',
            openEl: document.getElementById('ps_open_time'),
            closeEl: document.getElementById('ps_close_time'),
            hiddenEl: document.getElementById('ps_hours'),
            previewEl: document.getElementById('psHoursPreview'),
        });
        addPicker.sync();

        const editPicker = bindHoursPicker({
            daySelector: '.js-edit-ps-day',
            labelSelector: '.js-edit-ps-day-label',
            openEl: document.getElementById('edit_ps_open_time'),
            closeEl: document.getElementById('edit_ps_close_time'),
            hiddenEl: document.getElementById('edit_ps_hours'),
            previewEl: document.getElementById('editPsHoursPreview'),
        });

        const editForm = document.getElementById('editPickupStoreForm');
        const editName = document.getElementById('edit_ps_name');
        const editPhone = document.getElementById('edit_ps_phone');
        const editAddress = document.getElementById('edit_ps_address');
        const editMapUrl = document.getElementById('edit_ps_map_url');

        document.querySelectorAll('.js-edit-pickup-store').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (editForm) editForm.action = btn.dataset.action || '';
                if (editName) editName.value = btn.dataset.name || '';
                if (editPhone) editPhone.value = btn.dataset.phone || '';
                if (editAddress) editAddress.value = btn.dataset.address || '';
                if (editMapUrl) editMapUrl.value = btn.dataset.mapUrl || '';
                editPicker.loadFromString(btn.dataset.hours || '');
            });
        });
    })();
</script>
@endpush

@push('scripts')
<script>
    (function () {
        const mode = document.getElementById('cfg_order_number_mode');
        const fields = document.getElementById('orderSeqFields');
        const prefix = document.getElementById('cfg_order_number_prefix');
        const nextNum = document.getElementById('cfg_order_number_next');
        const padding = document.getElementById('cfg_order_number_padding');
        const pattern = document.getElementById('cfg_order_number_pattern');
        const preview = document.getElementById('orderNumPreview');

        if (!mode || !fields || !preview) return;

        const now = new Date();
        const yyyy = String(now.getFullYear());
        const yy = yyyy.slice(-2);
        const mm = String(now.getMonth() + 1).padStart(2, '0');
        const dd = String(now.getDate()).padStart(2, '0');

        const updatePreview = () => {
            const isSeq = mode.value === 'sequential';
            fields.hidden = !isSeq;
            if (!isSeq) {
                preview.textContent = 'ORD-745C-D35C-3D95';
                return;
            }
            const p = (prefix?.value || '').trim().toUpperCase().replace(/[^A-Z0-9_-]/g, '');
            const n = Math.max(1, parseInt(nextNum?.value || '1', 10) || 1);
            const pad = Math.max(1, Math.min(10, parseInt(padding?.value || '5', 10) || 5));
            const seq = String(n).padStart(pad, '0');
            let tpl = (pattern?.value || '').trim().toUpperCase() || '{PREFIX}-{SEQ}';
            if (!tpl.includes('{SEQ}')) tpl += '-{SEQ}';

            let out = tpl
                .replaceAll('{PREFIX}', p)
                .replaceAll('{YYYY}', yyyy)
                .replaceAll('{YY}', yy)
                .replaceAll('{MM}', mm)
                .replaceAll('{DD}', dd)
                .replaceAll('{SEQ}', seq)
                .replace(/([-_/]){2,}/g, '$1')
                .replace(/^[-_/\s]+|[-_/\s]+$/g, '');

            preview.textContent = out || seq;
        };

        document.querySelectorAll('.js-order-token').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!pattern) return;
                const token = btn.dataset.token || '';
                const start = pattern.selectionStart ?? pattern.value.length;
                const end = pattern.selectionEnd ?? pattern.value.length;
                const before = pattern.value.slice(0, start);
                const after = pattern.value.slice(end);
                const sep = before.length > 0 && !/[-_/]$/.test(before) ? '-' : '';
                pattern.value = before + sep + token + after;
                pattern.focus();
                pattern.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        document.querySelectorAll('.js-order-preset').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!pattern) return;
                pattern.value = btn.dataset.preset || '{PREFIX}-{SEQ}';
                pattern.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        [mode, prefix, nextNum, padding, pattern].forEach((el) => {
            el?.addEventListener('input', updatePreview);
            el?.addEventListener('change', updatePreview);
        });
        updatePreview();
    })();
</script>
@endpush
