@extends('layouts.app')

@section('title', 'Featured stores')

@section('actions')
    @if (auth()->user()->isMember())
        <a class="btn btn-primary" href="{{ route('canvass.create') }}">New canvass</a>
    @else
        <a class="btn btn-primary" href="{{ route('approvals.index') }}">Review approvals</a>
    @endif
@endsection

@section('content')
    <section class="hero">
        <h2>Featured stores near you</h2>
        <p>
            Partner stores from the catalog, ranked by distance from your location. Share
            your location and we will reverse geocode it to show the area name.
        </p>

        <div class="row">
            <span class="location-pill {{ $usingDefault ? 'is-muted' : '' }}" id="featuredPill">
                <span class="location-dot"></span>
                <span id="featuredLabel">{{ $usingDefault ? 'Location not shared' : $label }}</span>
            </span>
            <button type="button" class="btn btn-sm btn-location" id="featuredLocateBtn">
                {{ $usingDefault ? 'Request location permission' : 'Update my location' }}
            </button>
        </div>

        <p class="location-hint" id="featuredHint" hidden></p>
    </section>

    <div class="section-title">
        <div>
            <h2>Nearest featured stores</h2>
            <p class="muted small" id="featuredSummary">
                @if ($usingDefault)
                    Showing stores around {{ $defaultLabel }}. Share your
                    location to update the distances.
                @elseif ($outsideRadius)
                    No featured stores within
                    {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km; showing the
                    closest to {{ $label }}.
                @else
                    {{ $stores->count() }} featured
                    {{ \Illuminate\Support\Str::plural('store', $stores->count()) }} within
                    {{ rtrim(rtrim(number_format($radius, 1), '0'), '.') }} km of {{ $label }}.
                @endif
            </p>
        </div>
    </div>

    <div class="store-grid" id="featuredGrid">
        @forelse ($stores as $row)
            <article class="store-card is-static">
                <div class="store-card-head">
                    <div>
                        <h3>{{ $row['store']->name }}</h3>
                        <p class="store-address">{{ $row['store']->fullAddress() }}</p>
                        @if ($row['store']->contact_number)
                            <p class="store-address">{{ $row['store']->contact_number }}</p>
                        @endif
                    </div>
                    <span class="badge badge-featured">Featured</span>
                </div>

                <div class="store-card-foot">
                    <span class="small muted">
                        {{ $row['item_count'] }}
                        {{ \Illuminate\Support\Str::plural('item', $row['item_count']) }} priced
                    </span>
                    <div class="store-distance">
                        <strong>{{ number_format($row['distance_km'], 2) }} km</strong>
                        away
                    </div>
                </div>
            </article>
        @empty
            <div class="card">
                <div class="empty">
                    <h3>No featured stores found</h3>
                    <p>No featured store has a recorded item price yet.</p>
                </div>
            </div>
        @endforelse
    </div>

    <template id="featuredStoreTemplate">
        <article class="store-card is-static">
            <div class="store-card-head">
                <div>
                    <h3 data-field="name"></h3>
                    <p class="store-address" data-field="address"></p>
                    <p class="store-address" data-field="contact"></p>
                </div>
                <span class="badge badge-featured">Featured</span>
            </div>

            <div class="store-card-foot">
                <span class="small muted" data-field="items"></span>
                <div class="store-distance">
                    <strong data-field="distance"></strong>
                    away
                </div>
            </div>
        </article>
    </template>
@endsection

@push('scripts')
    <script src="{{ asset('js/location.js') }}"></script>
    <script>
        (function () {
            const grid = document.getElementById('featuredGrid');
            const summary = document.getElementById('featuredSummary');
            const template = document.getElementById('featuredStoreTemplate');
            const pill = document.getElementById('featuredPill');
            const labelEl = document.getElementById('featuredLabel');
            const locateBtn = document.getElementById('featuredLocateBtn');
            const hint = document.getElementById('featuredHint');
            const nearbyUrl = @json(route('featured-stores.nearby'));

            let busy = false;

            function setPill(text, mode) {
                labelEl.textContent = text;
                pill.classList.remove('is-muted', 'is-warn');

                if (mode) {
                    pill.classList.add(mode);
                }
            }

            function showHint(message) {
                hint.textContent = message;
                hint.classList.add('is-warn');
                hint.hidden = false;
            }

            function hideHint() {
                hint.textContent = '';
                hint.classList.remove('is-warn');
                hint.hidden = true;
            }

            function formatRadius(value) {
                return String(Number(value).toFixed(1)).replace(/\.0$/, '');
            }

            function renderStores(payload, label) {
                grid.innerHTML = '';

                if (!payload.stores.length) {
                    const card = document.createElement('div');
                    card.className = 'card';

                    const empty = document.createElement('div');
                    empty.className = 'empty';

                    const title = document.createElement('h3');
                    title.textContent = 'No featured stores found';

                    const text = document.createElement('p');
                    text.textContent = 'No featured store has a recorded item price yet.';

                    empty.appendChild(title);
                    empty.appendChild(text);
                    card.appendChild(empty);
                    grid.appendChild(card);
                } else {
                    payload.stores.forEach(function (store) {
                        const card = template.content.firstElementChild.cloneNode(true);
                        const contact = card.querySelector('[data-field="contact"]');

                        card.querySelector('[data-field="name"]').textContent = store.name;
                        card.querySelector('[data-field="address"]').textContent = store.address;

                        if (store.contact_number) {
                            contact.textContent = store.contact_number;
                        } else {
                            contact.remove();
                        }

                        card.querySelector('[data-field="items"]').textContent =
                            store.item_count + ' item' + (store.item_count === 1 ? '' : 's') + ' priced';

                        card.querySelector('[data-field="distance"]').textContent =
                            Number(store.distance_km).toFixed(2) + ' km';

                        grid.appendChild(card);
                    });
                }

                const radius = formatRadius(payload.radius);
                const count = payload.stores.length;

                if (!count) {
                    summary.textContent = 'No featured stores are available yet.';
                    return;
                }

                summary.textContent = payload.outside_radius
                    ? 'No featured stores within ' + radius + ' km; showing the closest to ' + label + '.'
                    : 'Showing ' + count + ' featured store' + (count === 1 ? '' : 's')
                        + ' within ' + radius + ' km of ' + label + '.';
            }

            function loadNearby(latitude, longitude, label) {
                const url = new URL(nearbyUrl, window.location.origin);
                url.searchParams.set('lat', latitude);
                url.searchParams.set('lng', longitude);

                return fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                }).then(function (response) {
                    if (! response.ok) {
                        throw new Error('Could not load featured stores.');
                    }

                    return response.json();
                }).then(function (payload) {
                    renderStores(payload, label);
                });
            }

            function requestLocation() {
                if (! window.CanvassLocation) {
                    showHint('The location library could not load. Refresh the page and try again.');
                    return;
                }

                if (busy) {
                    return;
                }

                busy = true;
                locateBtn.disabled = true;
                locateBtn.textContent = 'Locating…';
                hideHint();
                setPill('Locating…', 'is-muted');

                window.CanvassLocation.requestPermission()
                    .then(function (result) {
                        const position = result.position;

                        setPill('Finding your address…', 'is-muted');

                        return window.CanvassLocation.describe(
                            position.latitude,
                            position.longitude,
                        ).then(function (place) {
                            const label = place.resolved
                                ? place.label
                                : window.CanvassLocation.formatCoords(
                                    position.latitude,
                                    position.longitude,
                                );

                            setPill(label);

                            return loadNearby(position.latitude, position.longitude, label)
                                .then(function () {
                                    locateBtn.textContent = 'Update my location';
                                });
                        });
                    })
                    .catch(function (error) {
                        setPill('Location not shared', 'is-warn');

                        if (error.code === 1 || /denied/i.test(error.message)) {
                            locateBtn.textContent = 'Request location permission';
                            showHint(
                                'Location access is blocked. Allow it in your browser site settings '
                                + '(padlock icon in the address bar), then press the button again.'
                            );
                            return;
                        }

                        locateBtn.textContent = 'Try again';
                        showHint('Check that location services are enabled on this device, then try again.');
                    })
                    .then(function () {
                        busy = false;
                        locateBtn.disabled = false;
                    });
            }

            locateBtn.addEventListener('click', requestLocation);

            if (window.CanvassLocation) {
                window.CanvassLocation.getPermissionState().then(function (state) {
                    if (state === 'denied') {
                        setPill('Location not shared', 'is-warn');
                        showHint(
                            'Location access is blocked. Allow it in your browser site settings, '
                            + 'then press the button again.'
                        );
                    }

                    if (state === 'unsupported') {
                        locateBtn.disabled = true;
                        locateBtn.textContent = 'Location unavailable';
                    }
                });
            } else {
                locateBtn.disabled = true;
                locateBtn.textContent = 'Location unavailable';
            }
        })();
    </script>
@endpush
