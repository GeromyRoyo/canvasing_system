@extends('layouts.app')

@section('title', 'Pick nearby stores')

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@section('actions')
    <a
        class="btn btn-outline"
        href="{{ route('canvass.create', ['lat' => $latitude, 'lng' => $longitude, 'label' => $locationLabel]) }}"
    >
        &larr; Change item
    </a>
@endsection

@section('content')
    <div class="page-head">
        <div>
            <a class="breadcrumb" href="{{ route('canvass.create', ['lat' => $latitude, 'lng' => $longitude, 'label' => $locationLabel]) }}">
                &larr; Back to item search
            </a>
            <h2 class="mt-1">{{ $item->name }}</h2>
            <p>
                {{ $item->category ?? 'Item' }} &middot; priced per {{ $item->unit }}
                @if ($item->sku)
                    &middot; {{ $item->sku }}
                @endif
            </p>
        </div>

        <div class="row">
            @if ($outsideRadius)
                <span class="badge badge-active">{{ $stores->count() }} closest stores</span>
            @else
                <span class="badge badge-active">{{ $stores->count() }} stores nearby</span>
            @endif
            <span class="chip">{{ number_format($latitude, 4) }}, {{ number_format($longitude, 4) }}</span>
        </div>
    </div>

    @if ($usedFallback)
        <div class="alert alert-warning">
            <div>
                <strong>Using the default area.</strong>
                Your location has not been shared yet, so the list below is centered on
                {{ $locationLabel }}. Press <strong>Request location permission</strong> on the
                map card to use your current location.
            </div>
        </div>
    @elseif ($outsideRadius)
        <div class="alert alert-info">
            <div>
                <strong>Showing the closest stores.</strong>
                Your current location is farther than the search radius of
                {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km from the stores that carry
                {{ $item->name }}, so the nearest ones are listed below. Increase
                <code>CANVASS_RADIUS_KM</code> if more stores should be included.
            </div>
        </div>
    @endif

    @if ($item->description)
        <div class="alert alert-info">
            <div>{{ $item->description }}</div>
        </div>
    @endif

    @if ($canvassRequest ?? null)
        <div class="alert alert-info">
            <div>
                <strong>Head request.</strong>
                Minimum price {{ \App\Support\Money::format($canvassRequest->min_price) }} per {{ $item->unit }}
                for {{ rtrim(rtrim(number_format($canvassRequest->quantity, 2), '0'), '.') }} {{ $item->unit }}.
                @if ($canvassRequest->notes)
                    <span class="muted">— {{ $canvassRequest->notes }}</span>
                @endif
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('canvasses.store') }}" id="canvassForm">
        @csrf
        <input type="hidden" name="item_id" value="{{ $item->id }}">
        @if ($canvassRequest ?? null)
            <input type="hidden" name="canvass_request_id" value="{{ $canvassRequest->id }}">
        @endif
        <input type="hidden" name="latitude" id="canvassLat" value="{{ $latitude }}">
        <input type="hidden" name="longitude" id="canvassLng" value="{{ $longitude }}">
        <input type="hidden" name="location_label" id="canvassLabel" value="{{ $locationLabel }}">

        <div class="split">
            <div class="stack">
                <div class="card map-card">
                    <div class="card-head">
                        <div>
                            <h2>Your location</h2>
                            <p id="mapAddress">{{ $usedFallback ? 'Location not shared yet' : $locationLabel }}</p>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline" id="mapLocateBtn">Request location permission</button>
                    </div>

                    <div class="map-placeholder" id="mapPlaceholder" @if (! $usedFallback) hidden @endif>
                        <p>
                            Allow location access to see your position on the map. The store
                            list below stays available either way.
                        </p>
                    </div>

                    <div
                        class="map-frame"
                        id="canvassMap"
                        role="img"
                        aria-label="Map showing your location"
                        @if ($usedFallback) hidden @endif
                    ></div>

                    <p class="location-hint" id="mapHint" hidden></p>

                    <div class="card-foot row-between">
                        <span class="small muted" id="mapCoords">
                            {{ $usedFallback ? 'Location not shared' : number_format($latitude, 5) . ', ' . number_format($longitude, 5) }}
                        </span>
                        <a
                            class="btn btn-sm btn-ghost"
                            id="mapExternal"
                            target="_blank"
                            rel="noopener"
                            href="https://www.openstreetmap.org/?mlat={{ $latitude }}&mlon={{ $longitude }}#map=15/{{ $latitude }}/{{ $longitude }}"
                            @if ($usedFallback) hidden @endif
                        >
                            Open in OpenStreetMap
                        </a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head">
                        <div>
                            @if ($outsideRadius)
                                <h2>Closest stores</h2>
                                <p>Outside the {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km radius, sorted by distance from <span class="js-location-label">{{ $locationLabel }}</span>.</p>
                            @else
                                <h2>Stores within {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km</h2>
                                <p>
                                    Featured stores, arranged from lowest to highest price &middot;
                                    distances from <span class="js-location-label">{{ $locationLabel }}</span>.
                                    The {{ $minimum }} cheapest are already checked for you.
                                </p>
                            @endif
                        </div>
                        <span class="small muted">{{ $stores->count() }} found</span>
                    </div>

                    <div class="card-body">
                        @if ($stores->isEmpty())
                            <div class="empty">
                                <h3>No stores found</h3>
                                <p>
                                    No active store has a price for {{ $item->name }} yet. Ask the head
                                    to add the store or update its price catalog, then try again.
                                </p>
                                <a class="btn btn-outline" href="{{ route('canvass.create') }}">Search another item</a>
                            </div>
                        @else
                            <div class="store-grid">
                                @php($oldStoreIds = old('store_ids'))
                                @foreach ($stores as $row)
                                    @php($store = $row['store'])
                                    <label class="store-card" for="store-{{ $store->id }}">
                                        <input
                                            type="checkbox"
                                            id="store-{{ $store->id }}"
                                            name="store_ids[]"
                                            value="{{ $store->id }}"
                                            data-price="{{ $row['price'] }}"
                                            data-name="{{ $store->name }}"
                                            @checked($oldStoreIds !== null
                                                ? in_array($store->id, $oldStoreIds)
                                                : $loop->index < $minimum)
                                        >

                                        <div class="store-card-head">
                                            <div>
                                                <h3>{{ $store->name }}</h3>
                                                <p class="store-address">{{ $store->fullAddress() }}</p>
                                                @if ($store->contact_number)
                                                    <p class="store-address">{{ $store->contact_number }}</p>
                                                @endif
                                            </div>
                                            <div class="card-actions">
                                                @if ($store->is_featured)
                                                    <span class="badge badge-featured">Featured</span>
                                                @endif
                                                <span class="pick-indicator">&check;</span>
                                            </div>
                                        </div>

                                        <div class="store-card-foot">
                                            <div class="store-price">
                                                {{ \App\Support\Money::format($row['price']) }}
                                                <span>/ {{ $item->unit }}</span>
                                            </div>
                                            <div class="store-distance">
                                                <strong>{{ number_format($row['distance_km'], 2) }} km</strong>
                                                away
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                <div class="alert alert-info">
                    <div>
                        Pick between <strong>{{ $minimum }}</strong> and <strong>{{ $maximum }}</strong> stores.
                        @if ($outsideRadius)
                            Only the closest stores that carry this item are listed, since none fall inside
                            the {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km search radius.
                        @else
                            Only stores listed here are available within your search radius.
                        @endif
                    </div>
                </div>
            </div>

            <aside class="stack side-panel">
                <div class="card">
                    <div class="card-head">
                        <div>
                            <h2>Canvass sheet</h2>
                            <p>{{ $item->name }}</p>
                        </div>
                    </div>

                    <div class="card-body stack">
                        @if ($canvassRequest ?? null)
                            <div class="request-target" id="requestTarget">
                                <div class="row-between">
                                    <span class="label">Head's minimum price</span>
                                    <strong>{{ \App\Support\Money::format($canvassRequest->min_price) }} / {{ $item->unit }}</strong>
                                </div>
                                <p class="hint" id="targetStatus">
                                    Select stores to compare the lowest price against the target.
                                </p>
                            </div>
                        @endif
                        <div class="selection-meter" id="selectionMeter">
                            <span>Stores selected</span>
                            <strong><span id="selectedCount">0</span> / {{ $minimum }}</strong>
                        </div>
                        <p class="hint" id="selectionHint">
                            Select at least {{ $minimum }} stores to save this canvass.
                        </p>

                        <div class="field">
                            <label for="quantity">Quantity needed</label>
                            <input
                                class="input"
                                type="number"
                                id="quantity"
                                name="quantity"
                                value="{{ old('quantity', $canvassRequest?->quantity ?? 1) }}"
                                min="0.01"
                                max="100000"
                                step="0.01"
                                required
                            >
                        </div>

                        <div class="field">
                            <label for="notes">Notes for the head (optional)</label>
                            <textarea
                                class="textarea"
                                id="notes"
                                name="notes"
                                rows="3"
                                placeholder="e.g. Needed for Friday's delivery; store 2 has stock on hand."
                            >{{ old('notes') }}</textarea>
                        </div>

                        <div id="selectedSummary" class="stack-sm" hidden>
                            <span class="label">Selected prices</span>
                            <ul class="summary-list" id="selectedList"></ul>
                            <div class="row-between small">
                                <span class="muted">Average of selection</span>
                                <strong id="averagePrice">&mdash;</strong>
                            </div>
                        </div>

                        <button class="btn btn-primary btn-lg btn-block" type="submit" id="saveButton" disabled>
                            Save &amp; submit canvass
                        </button>
                        <p class="hint">
                            A PDF snapshot of the selected stores and prices is saved automatically.
                            The head reviews that file before approving.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script src="{{ asset('js/location.js') }}"></script>
    <script src="{{ asset('js/location-map.js') }}"></script>
    <script>
        (function () {
            const mapEl = document.getElementById('canvassMap');
            const mapAddress = document.getElementById('mapAddress');
            const mapLocateBtn = document.getElementById('mapLocateBtn');
            const labelInput = document.getElementById('canvassLabel');

            let sharedAddress = mapAddress.textContent;

            const latitude = @json($latitude);
            const longitude = @json($longitude);
            const startsAtDefault = @json($usedFallback);

            // Only draw the map once the member has shared a real location.
            if (window.CanvassMap && mapEl && ! startsAtDefault) {
                const controller = window.CanvassMap.init(mapEl, {
                    latitude: latitude,
                    longitude: longitude
                });

                if (!controller) {
                    mapEl.classList.add('is-unavailable');
                    mapEl.textContent = 'Map preview is unavailable right now. Your coordinates are shown below.';
                }
            }

            // Turn the shared coordinates into a readable address for the sheet.
            if (window.CanvassLocation && ! startsAtDefault) {
                window.CanvassLocation.describe(latitude, longitude).then(function (place) {
                    const label = place.resolved
                        ? place.label
                        : window.CanvassLocation.formatCoords(latitude, longitude);

                    mapAddress.textContent = label;
                    mapAddress.title = place.address || label;
                    sharedAddress = label;

                    // Keep the store list heading in sync with the located city.
                    document.querySelectorAll('.js-location-label').forEach(function (element) {
                        element.textContent = label;
                    });

                    if (place.resolved && labelInput) {
                        labelInput.value = label;
                    }

                    try {
                        sessionStorage.setItem('canvass.location', JSON.stringify({
                            lat: latitude,
                            lng: longitude,
                            label: label
                        }));
                    } catch (error) {
                        /* storage may be disabled */
                    }
                });
            }

            if (mapLocateBtn) {
                const mapHint = document.getElementById('mapHint');

                let busy = false;

                function showHint(message) {
                    mapHint.textContent = message;
                    mapHint.classList.add('is-warn');
                    mapHint.hidden = false;
                }

                function hideHint() {
                    mapHint.textContent = '';
                    mapHint.classList.remove('is-warn');
                    mapHint.hidden = true;
                }

                function requestLocation() {
                    if (!window.CanvassLocation) {
                        mapAddress.textContent = 'Location library failed to load.';
                        return;
                    }

                    if (busy) {
                        return;
                    }

                    busy = true;
                    mapLocateBtn.disabled = true;
                    mapLocateBtn.textContent = 'Locating…';
                    mapAddress.textContent = 'Waiting for your approval…';
                    hideHint();

                    window.CanvassLocation.requestPermission().then(function (result) {
                        const position = result.position;

                        // Resolve the city first so the reloaded page shows the
                        // real location (for example Urdaneta) in its heading
                        // and uses those coordinates for every store distance.
                        return window.CanvassLocation.describe(
                            position.latitude,
                            position.longitude,
                        ).then(function (place) {
                            const url = new URL(window.location.href);
                            url.searchParams.set('lat', position.latitude.toFixed(7));
                            url.searchParams.set('lng', position.longitude.toFixed(7));
                            url.searchParams.set('label', place.resolved ? place.label : 'Current location');
                            window.location.assign(url.toString());
                        });
                    }).catch(function (error) {
                        busy = false;
                        mapLocateBtn.disabled = false;
                        mapAddress.textContent = startsAtDefault ? 'Location not shared' : sharedAddress;

                        if (error.code === 1 || /denied/i.test(error.message)) {
                            mapLocateBtn.textContent = 'Request location permission';
                            showHint(
                                'Location access is blocked. Allow it in your browser site settings '
                                + '(padlock icon in the address bar), then press the button again.'
                            );
                            return;
                        }

                        mapLocateBtn.textContent = 'Try again';
                        showHint('Check that location services are enabled on this device, then try again.');
                    });
                }

                function applyPermission(state) {
                    if (state === 'granted') {
                        hideHint();
                        mapLocateBtn.disabled = false;

                        if (startsAtDefault && !busy) {
                            // We only have the default area — upgrade to the real position.
                            requestLocation();
                        } else if (!busy) {
                            mapLocateBtn.textContent = 'Update my location';
                        }

                        return;
                    }

                    if (state === 'denied') {
                        mapLocateBtn.disabled = false;
                        mapLocateBtn.textContent = 'Request location permission';

                        if (startsAtDefault) {
                            mapAddress.textContent = 'Location not shared';
                            showHint(
                                'Location access is blocked. Allow it in your browser site settings '
                                + '(padlock icon in the address bar), then press the button again.'
                            );
                        }

                        return;
                    }

                    if (state === 'unsupported') {
                        mapLocateBtn.disabled = true;
                        mapLocateBtn.textContent = 'Location unavailable';

                        if (startsAtDefault) {
                            mapAddress.textContent = 'Location not supported';
                        }

                        return;
                    }

                    if (!busy) {
                        mapLocateBtn.disabled = false;
                        mapLocateBtn.textContent = 'Request location permission';
                    }
                }

                mapLocateBtn.addEventListener('click', requestLocation);

                if (window.CanvassLocation) {
                    window.CanvassLocation.getPermissionState().then(applyPermission);
                    window.CanvassLocation.watchPermission(applyPermission);
                } else {
                    mapLocateBtn.disabled = true;
                    mapLocateBtn.textContent = 'Location unavailable';
                }
            }
        })();
    </script>
    <script>
        (function () {
            const form = document.getElementById('canvassForm');
            if (!form) return;

            const boxes = Array.from(form.querySelectorAll('input[name="store_ids[]"]'));
            const selectedCount = document.getElementById('selectedCount');
            const selectionMeter = document.getElementById('selectionMeter');
            const selectionHint = document.getElementById('selectionHint');
            const saveButton = document.getElementById('saveButton');
            const selectedSummary = document.getElementById('selectedSummary');
            const selectedList = document.getElementById('selectedList');
            const averagePrice = document.getElementById('averagePrice');

            const minimum = @json($minimum);
            const maximum = @json($maximum);
            const currency = @json(config('canvass.currency_symbol'));
            const targetPrice = @json($canvassRequest?->min_price);

            function money(value) {
                return currency + value.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function refresh() {
                const selected = boxes.filter(function (box) { return box.checked; });

                boxes.forEach(function (box) {
                    const card = box.closest('.store-card');
                    if (card) card.classList.toggle('is-selected', box.checked);
                });

                selectedCount.textContent = selected.length;
                selectionMeter.classList.toggle('is-ready', selected.length >= minimum);
                saveButton.disabled = selected.length < minimum;

                if (targetPrice !== null) {
                    const targetStatus = document.getElementById('targetStatus');
                    if (targetStatus) {
                        if (selected.length === 0) {
                            targetStatus.textContent = 'Select stores to compare the lowest price against the target.';
                        } else {
                            let lowestSelected = Infinity;
                            selected.forEach(function (box) {
                                const price = parseFloat(box.dataset.price || '0');
                                if (price < lowestSelected) lowestSelected = price;
                            });
                            if (lowestSelected <= targetPrice) {
                                targetStatus.textContent = 'Lowest selected price is within the target.';
                            } else {
                                const gap = lowestSelected - targetPrice;
                                targetStatus.textContent = 'Lowest selected price is ' + currency + gap.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' above the target.';
                            }
                        }
                    }
                }

                if (selected.length === 0) {
                    selectedSummary.hidden = true;
                    selectionHint.textContent = 'Select at least ' + minimum + ' stores to save this canvass.';
                    return;
                }

                selectedSummary.hidden = false;
                selectedList.innerHTML = '';
                let total = 0;

                selected.forEach(function (box) {
                    const price = parseFloat(box.dataset.price || '0');
                    total += price;

                    const item = document.createElement('li');
                    const name = document.createElement('span');
                    name.className = 'name';
                    name.textContent = box.dataset.name || 'Store';
                    const value = document.createElement('span');
                    value.className = 'value';
                    value.textContent = money(price);

                    item.appendChild(name);
                    item.appendChild(value);
                    selectedList.appendChild(item);
                });

                averagePrice.textContent = money(total / selected.length);

                if (selected.length < minimum) {
                    selectionHint.textContent = 'Select ' + (minimum - selected.length) + ' more store(s).';
                } else {
                    selectionHint.textContent = 'Ready — ' + selected.length + ' stores selected.';
                }
            }

            boxes.forEach(function (box) {
                box.addEventListener('change', function () {
                    const checked = boxes.filter(function (candidate) { return candidate.checked; });

                    if (checked.length > maximum) {
                        box.checked = false;
                        selectionHint.textContent = 'You can select up to ' + maximum + ' stores only.';
                    }

                    refresh();
                });
            });

            form.addEventListener('submit', function (event) {
                if (boxes.filter(function (box) { return box.checked; }).length < minimum) {
                    event.preventDefault();
                    selectionHint.textContent = 'Select at least ' + minimum + ' stores first.';
                }
            });

            refresh();
        })();
    </script>
@endpush
