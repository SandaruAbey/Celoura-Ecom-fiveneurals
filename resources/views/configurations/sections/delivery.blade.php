@php
    $canCreate = auth()->user()->can('create_configuration_management');
    $canDelete = auth()->user()->can('delete_configuration_management');
    $countryNames = config('shop.countries');
    $amount = fn ($value) => $value === null ? '' : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
@endphp

<section class="card adm-panel">
    <h2 class="adm-panel-title mb-1">Delivery</h2>
    <p class="adm-panel-note mt-0 mb-0">
        Each zone is a group of countries with its own delivery options. At checkout, customers only see the options for their country.
        Fees are in {{ $base->code }} and shown in the customer's currency. A country in no zone uses "Rest of the world".
        If its zone has no options switched on, checkout tells the customer you do not deliver there yet.
    </p>
</section>

@foreach ($deliveryZones as $zone)
    @php
        $zoneBag = $errors->getBag("zone{$zone->id}");
        $newBag = $errors->getBag("newOption{$zone->id}");
        $activeCount = $zone->options->where('is_active', true)->count();
    @endphp
    <section class="card adm-panel" aria-labelledby="zoneTitle{{ $zone->id }}">
        <div class="adm-panel-head mb-1">
            <h2 class="adm-panel-title" id="zoneTitle{{ $zone->id }}">{{ $zone->name }}</h2>
            @if ($activeCount === 0)
                <span class="badge bg-warning">No delivery</span>
            @endif
        </div>
        <p class="adm-panel-note mt-0 mb-3">{{ $zone->countryNames() }}</p>

        @if ($canEdit)
            <details class="adm-zone-edit mb-3" @if ($zoneBag->any()) open @endif>
                <summary>Edit zone</summary>
                <form class="mt-3" method="POST" action="{{ route('configurations.zones.update', $zone->id) }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="zoneName{{ $zone->id }}">Zone name</label>
                        <input class="form-control {{ $zoneBag->has('name') ? 'is-invalid' : '' }}" type="text" id="zoneName{{ $zone->id }}" name="name" maxlength="60"
                            value="{{ $zoneBag->any() ? old('name') : $zone->name }}">
                        @if ($zoneBag->has('name'))<div class="invalid-feedback">{{ $zoneBag->first('name') }}</div>@endif
                    </div>
                    @unless ($zone->is_rest_of_world)
                        <div class="mb-3">
                            <label class="form-label" for="zoneCountries{{ $zone->id }}">Countries</label>
                            <select class="form-select adm-country-select {{ $zoneBag->has('countries') ? 'is-invalid' : '' }}" id="zoneCountries{{ $zone->id }}" name="countries[]" multiple>
                                @foreach ($countryNames as $code => $countryName)
                                    <option value="{{ $code }}" @selected(in_array($code, $zoneBag->any() ? (array) old('countries', []) : ($zone->countries ?? []), true))>{{ $countryName }}</option>
                                @endforeach
                            </select>
                            @if ($zoneBag->has('countries'))<div class="invalid-feedback d-block">{{ $zoneBag->first('countries') }}</div>@endif
                        </div>
                    @endunless
                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-secondary" type="submit">Save zone</button>
                        @if ($canDelete && ! $zone->is_rest_of_world)
                            <button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteDelivery"
                                data-title="Delete the {{ $zone->name }} zone?" data-text="Its delivery options go too. Its countries will use Rest of the world. Past orders are not changed."
                                data-url="{{ route('configurations.zones.delete', $zone->id) }}">Delete zone</button>
                        @endif
                    </div>
                </form>
            </details>
        @endif

        @forelse ($zone->options as $option)
            @php $bag = $errors->getBag("delivery{$option->id}"); @endphp
            <form class="adm-setting-row" method="POST" action="{{ route('configurations.delivery-fee.update', $option->id) }}" novalidate>
                @csrf
                @method('PUT')
                <div class="form-check form-switch m-0">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked($option->is_active) @disabled(! $canEdit) aria-label="Offer {{ $option->name }}" title="Offered at checkout">
                </div>
                <div class="flex-grow-1" style="min-width: 160px">
                    <label class="form-label" for="delName{{ $option->id }}">Name</label>
                    <input class="form-control {{ $bag->has('name') ? 'is-invalid' : '' }}" type="text" id="delName{{ $option->id }}" name="name" value="{{ $bag->any() ? old('name') : $option->name }}" maxlength="60" @disabled(! $canEdit)>
                    @if ($bag->has('name'))<div class="invalid-feedback">{{ $bag->first('name') }}</div>@endif
                </div>
                <div style="width: 170px">
                    <label class="form-label" for="delPrice{{ $option->id }}">Fee</label>
                    <div class="input-group">
                        <span class="input-group-text">{{ $base->code }}</span>
                        <input class="form-control {{ $bag->has('price') ? 'is-invalid' : '' }}" type="text" inputmode="decimal" id="delPrice{{ $option->id }}" name="price"
                            value="{{ $bag->any() ? old('price') : $amount($option->price) }}" @disabled(! $canEdit)>
                        @if ($bag->has('price'))<div class="invalid-feedback">{{ $bag->first('price') }}</div>@endif
                    </div>
                </div>
                <div style="width: 190px">
                    <label class="form-label" for="delFree{{ $option->id }}">Free over</label>
                    <div class="input-group">
                        <span class="input-group-text">{{ $base->code }}</span>
                        <input class="form-control {{ $bag->has('free_over') ? 'is-invalid' : '' }}" type="text" inputmode="decimal" id="delFree{{ $option->id }}" name="free_over" placeholder="Never"
                            value="{{ $bag->any() ? old('free_over') : $amount($option->free_over) }}" @disabled(! $canEdit)>
                        @if ($bag->has('free_over'))<div class="invalid-feedback">{{ $bag->first('free_over') }}</div>@endif
                    </div>
                </div>
                <div class="text-nowrap align-self-end">
                    @if ($canEdit)
                        <button class="btn btn-secondary" type="submit">Save</button>
                    @endif
                    @if ($canDelete)
                        <button class="btn btn-icon btn-danger" type="button" data-bs-toggle="modal" data-bs-target="#deleteDelivery"
                            data-title="Delete {{ $option->name }}?" data-text="Customers can no longer choose it. Past orders keep their delivery details. To stop it for a while, switch it off instead."
                            data-url="{{ route('configurations.delivery-fee.delete', $option->id) }}" aria-label="Delete {{ $option->name }}" title="Delete">
                            <i class="bx bx-trash" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            </form>
        @empty
            <p class="adm-panel-note mb-0">No delivery options yet, so customers here cannot check out.</p>
        @endforelse

        @if ($canCreate)
            <details class="adm-zone-edit mt-3" @if ($newBag->any()) open @endif>
                <summary>Add a delivery option to {{ $zone->name }}</summary>
                <form class="d-flex flex-wrap gap-3 align-items-start mt-3" method="POST" action="{{ route('configurations.delivery-fee.store') }}" novalidate>
                    @csrf
                    <input type="hidden" name="delivery_zone_id" value="{{ $zone->id }}">
                    <div class="flex-grow-1" style="min-width: 180px">
                        <label class="form-label" for="newName{{ $zone->id }}">Name</label>
                        <input class="form-control {{ $newBag->has('name') ? 'is-invalid' : '' }}" type="text" id="newName{{ $zone->id }}" name="name" value="{{ $newBag->any() ? old('name') : '' }}" maxlength="60" placeholder="{{ $zone->is_rest_of_world || $zone->countries !== ['LK'] ? 'International shipping' : 'Standard delivery' }}">
                        @if ($newBag->has('name'))<div class="invalid-feedback">{{ $newBag->first('name') }}</div>@endif
                    </div>
                    <div style="width: 170px">
                        <label class="form-label" for="newPrice{{ $zone->id }}">Fee</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $base->code }}</span>
                            <input class="form-control {{ $newBag->has('price') ? 'is-invalid' : '' }}" type="text" inputmode="decimal" id="newPrice{{ $zone->id }}" name="price" value="{{ $newBag->any() ? old('price') : '' }}" placeholder="0">
                            @if ($newBag->has('price'))<div class="invalid-feedback">{{ $newBag->first('price') }}</div>@endif
                        </div>
                    </div>
                    <div style="width: 190px">
                        <label class="form-label" for="newFree{{ $zone->id }}">Free over</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $base->code }}</span>
                            <input class="form-control" type="text" inputmode="decimal" id="newFree{{ $zone->id }}" name="free_over" value="{{ $newBag->any() ? old('free_over') : '' }}" placeholder="Never">
                        </div>
                    </div>
                    <div class="align-self-end">
                        <button class="btn btn-primary" type="submit">Add option</button>
                    </div>
                </form>
            </details>
        @endif
    </section>
@endforeach
{{ $deliveryZones->links('pagination::bootstrap-5') }}

@if ($canCreate)
    @php $newZone = $errors->getBag('newZone'); @endphp
    <section class="card adm-panel" aria-labelledby="addZoneTitle">
        <h2 class="adm-panel-title mb-1" id="addZoneTitle">Add a zone</h2>
        <p class="adm-panel-note mt-0 mb-3">For countries with their own delivery fees, such as Australia.</p>
        <form method="POST" action="{{ route('configurations.zones.store') }}" novalidate>
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="newZoneName">Zone name</label>
                    <input class="form-control {{ $newZone->has('name') ? 'is-invalid' : '' }}" type="text" id="newZoneName" name="name" maxlength="60" value="{{ $newZone->any() ? old('name') : '' }}" placeholder="Australia">
                    @if ($newZone->has('name'))<div class="invalid-feedback">{{ $newZone->first('name') }}</div>@endif
                </div>
                <div class="col-md-8">
                    <label class="form-label" for="newZoneCountries">Countries</label>
                    <select class="form-select adm-country-select {{ $newZone->has('countries') ? 'is-invalid' : '' }}" id="newZoneCountries" name="countries[]" multiple>
                        @foreach ($countryNames as $code => $countryName)
                            <option value="{{ $code }}" @selected(in_array($code, $newZone->any() ? (array) old('countries', []) : [], true))>{{ $countryName }}</option>
                        @endforeach
                    </select>
                    @if ($newZone->has('countries'))<div class="invalid-feedback d-block">{{ $newZone->first('countries') }}</div>@endif
                </div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Add zone</button>
        </form>
    </section>
@endif

@if ($canDelete)
    <div class="modal fade" id="deleteDelivery" tabindex="-1" aria-labelledby="deleteDeliveryTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" id="deleteDeliveryForm">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="deleteDeliveryTitle"></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"><p class="mb-0" id="deleteDeliveryText"></p></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
@endif

@push('scripts')
    <script>
        (function () {
            const modal = document.getElementById('deleteDelivery');
            modal?.addEventListener('show.bs.modal', (event) => {
                const data = event.relatedTarget.dataset;
                document.getElementById('deleteDeliveryForm').action = data.url;
                document.getElementById('deleteDeliveryTitle').textContent = data.title;
                document.getElementById('deleteDeliveryText').textContent = data.text;
            });
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('.adm-country-select').select2({ width: '100%', placeholder: 'Choose countries' });
            }
        })();
    </script>
@endpush
