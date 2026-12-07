@extends('layouts.app')

@section('title', 'New canvass')

@section('actions')
    <a class="btn btn-outline" href="{{ route('canvasses.index') }}">My canvasses</a>
@endsection

@section('content')
    <section class="hero">
        <h2>What do you need to canvass?</h2>
        <p>
            Search for an item and we will show the nearby stores that sell it, sorted by
            distance from your location — each with its price.
        </p>

        <form class="searchbar" method="GET" action="{{ route('canvass.create') }}" id="itemSearchForm">
            <input
                class="input"
                type="search"
                name="q"
                id="itemSearchInput"
                value="{{ $term }}"
                placeholder="Search item name, SKU or category…"
                aria-label="Search item"
                aria-autocomplete="list"
                aria-controls="itemSuggestions"
                aria-expanded="false"
                autocomplete="off"
                autofocus
            >
            <input type="hidden" name="lat" id="latInput" value="{{ $latitude }}">
            <input type="hidden" name="lng" id="lngInput" value="{{ $longitude }}">
            <input type="hidden" name="label" id="labelInput" value="{{ $locationLabel }}">
            <input type="hidden" name="sort" id="sortInput" value="{{ $sort }}">
            <button class="btn btn-primary" type="submit">Search</button>
        </form>

        <div class="row">
            <span class="location-pill is-muted" id="locationPill">
                <span class="location-dot"></span>
                <span id="locationText">Location not shared</span>
            </span>
            <button type="button" class="btn btn-sm btn-location" id="locateBtn">
                Request location permission
            </button>
        </div>

        <p class="location-hint" id="locationHint" hidden></p>
    </section>

    {{-- Outside .hero so its overflow:hidden cannot clip the suggestion list. --}}
    <div class="autocomplete" id="itemSuggestions" role="listbox" hidden></div>

    @if (($openRequests ?? collect())->isNotEmpty())
        <div class="card" style="margin-bottom: 16px;">
            <div class="card-head">
                <div>
                    <h2>Requested by the head</h2>
                    <p>Items the head wants priced out. Click one to compare nearby store prices.</p>
                </div>
                <a class="btn btn-sm btn-ghost" href="{{ route('requests.index') }}">View all</a>
            </div>

            <div class="card-body">
                <div class="request-strip">
                    @foreach ($openRequests as $canvassRequest)
                        <a
                            class="request-chip js-item-link"
                            href="{{ route('canvass.item', ['item' => $canvassRequest->item_id, 'request' => $canvassRequest->id]) }}"
                            data-href="{{ route('canvass.item', ['item' => $canvassRequest->item_id, 'request' => $canvassRequest->id]) }}"
                        >
                            <strong>{{ $canvassRequest->item->name }}</strong>
                            <span>Min {{ \App\Support\Money::format($canvassRequest->min_price) }} / {{ $canvassRequest->item->unit }} &middot; qty {{ rtrim(rtrim(number_format($canvassRequest->quantity, 2), '0'), '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="section-title">
        <div>
            <h2 id="resultsHeading">{{ $term !== '' ? 'Search results' : 'Items you can canvass' }}</h2>
            <p class="muted small">
                <span id="resultCount">{{ $items->count() }}</span> shown &middot;
                {{ $activeItemCount }} active items in the catalog &middot;
                <span class="sort-note">automatically sorted by price</span>
            </p>
        </div>

        <div class="row">
            <label class="small muted" for="itemSort">Sort by</label>
            <select class="input input-sm" id="itemSort" aria-label="Sort items">
                <option value="price_asc" @selected($sort === 'price_asc')>Lowest price</option>
                <option value="price_desc" @selected($sort === 'price_desc')>Highest price</option>
                <option value="name" @selected($sort === 'name')>Name</option>
            </select>
            @if ($term !== '')
                <a class="btn btn-sm btn-ghost" id="clearSearch" href="{{ route('canvass.create') }}">Clear search</a>
            @endif
        </div>
    </div>

    <div id="itemResults" data-sort="{{ $sort }}">
        @include('canvass.partials.item-results', [
            'items' => $items,
            'term' => $term,
            'sort' => $sort,
        ])
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/location.js') }}"></script>
    <script>
        (function () {
            const latInput = document.getElementById('latInput');
            const lngInput = document.getElementById('lngInput');
            const labelInput = document.getElementById('labelInput');
            const sortInput = document.getElementById('sortInput');
            const locationText = document.getElementById('locationText');
            const locationPill = document.getElementById('locationPill');
            const locateBtn = document.getElementById('locateBtn');
            const locationHint = document.getElementById('locationHint');

            const searchInput = document.getElementById('itemSearchInput');
            const suggestionsEl = document.getElementById('itemSuggestions');
            const sortSelect = document.getElementById('itemSort');
            const resultsEl = document.getElementById('itemResults');
            const resultCount = document.getElementById('resultCount');
            const resultsHeading = document.getElementById('resultsHeading');
            const sortNote = document.querySelector('.sort-note');
            const clearSearch = document.getElementById('clearSearch');

            const suggestUrl = @json(route('canvass.suggest'));
            const resultsUrl = @json(route('canvass.results'));
            const currency = @json(config('canvass.currency_symbol'));

            const initialParams = new URL(window.location.href).searchParams;
            let busy = false;
            let located = initialParams.has('lat') && initialParams.has('lng');
            let searchTimer = null;
            let suggestionTimer = null;
            let searchSeq = 0;
            let suggestionSeq = 0;
            let suggestions = [];
            let activeSuggestion = -1;

            function money(value) {
                return currency + Number(value).toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }

            function escapeHtml(value) {
                const element = document.createElement('div');
                element.textContent = value == null ? '' : String(value);
                return element.innerHTML;
            }

            function setPill(text, mode) {
                locationText.textContent = text;
                locationPill.classList.remove('is-muted', 'is-warn');

                if (mode) {
                    locationPill.classList.add(mode);
                }
            }

            function withLocation(url) {
                const target = new URL(url, window.location.origin);

                if (located && latInput.value && lngInput.value) {
                    target.searchParams.set('lat', latInput.value);
                    target.searchParams.set('lng', lngInput.value);
                    target.searchParams.set('label', labelInput.value);
                }

                return target.toString();
            }

            function syncItemLinks() {
                document.querySelectorAll('.js-item-link').forEach(function (link) {
                    link.href = withLocation(link.dataset.href || link.href);
                });
            }

            function updateUrl() {
                const url = new URL(window.location.href);
                const term = searchInput.value.trim();

                if (term) {
                    url.searchParams.set('q', term);
                } else {
                    url.searchParams.delete('q');
                }

                if (sortSelect.value === 'price_asc') {
                    url.searchParams.delete('sort');
                } else {
                    url.searchParams.set('sort', sortSelect.value);
                }

                if (located) {
                    url.searchParams.set('lat', latInput.value);
                    url.searchParams.set('lng', lngInput.value);
                    url.searchParams.set('label', labelInput.value);
                }

                history.replaceState(null, '', url.toString());
            }

            function applyLocation(latitude, longitude, label) {
                located = true;
                latInput.value = latitude.toFixed(7);
                lngInput.value = longitude.toFixed(7);
                labelInput.value = label;
                sortInput.value = sortSelect.value;
                setPill(label);
                syncItemLinks();
                updateUrl();

                // Share the location with the header item search.
                try {
                    sessionStorage.setItem('canvass.location', JSON.stringify({
                        lat: latInput.value,
                        lng: lngInput.value,
                        label: label
                    }));
                } catch (error) {
                    /* storage may be disabled */
                }
            }

            function positionSuggestions() {
                const rect = searchInput.getBoundingClientRect();

                suggestionsEl.style.left = rect.left + 'px';
                suggestionsEl.style.top = (rect.bottom + 6) + 'px';
                suggestionsEl.style.width = rect.width + 'px';
                suggestionsEl.style.maxHeight = Math.min(
                    320,
                    Math.max(100, window.innerHeight - rect.bottom - 16),
                ) + 'px';
            }

            function hideSuggestions() {
                suggestionsEl.hidden = true;
                suggestionsEl.innerHTML = '';
                suggestions = [];
                activeSuggestion = -1;
                searchInput.setAttribute('aria-expanded', 'false');
            }

            function renderSuggestions(items) {
                suggestions = items;
                activeSuggestion = -1;

                if (!items.length) {
                    hideSuggestions();
                    return;
                }

                suggestionsEl.innerHTML = items.map(function (item, index) {
                    const meta = [item.category, item.sku]
                        .filter(Boolean)
                        .map(escapeHtml)
                        .join(' · ');
                    const price = item.lowest_price === null ? '—' : money(item.lowest_price);

                    return '<button type="button" class="suggestion-item" role="option" data-index="' + index + '">'
                        + '<span class="suggestion-name">' + escapeHtml(item.name) + '</span>'
                        + '<span class="suggestion-meta">' + meta + '</span>'
                        + '<span class="suggestion-price">' + price + '</span>'
                        + '</button>';
                }).join('');

                suggestionsEl.hidden = false;
                positionSuggestions();
                searchInput.setAttribute('aria-expanded', 'true');
            }

            function highlightSuggestion(index) {
                suggestionsEl.querySelectorAll('.suggestion-item').forEach(function (button, position) {
                    button.classList.toggle('is-active', position === index);
                });
                activeSuggestion = index;
            }

            function openSuggestion(index) {
                const item = suggestions[index];

                if (item) {
                    window.location.assign(withLocation(item.url));
                }
            }

            function loadSuggestions() {
                const term = searchInput.value.trim();

                if (term.length < 2) {
                    hideSuggestions();
                    return;
                }

                const seq = ++suggestionSeq;
                const url = new URL(suggestUrl, window.location.origin);
                url.searchParams.set('q', term);

                fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Suggestions unavailable.');
                        return response.json();
                    })
                    .then(function (items) {
                        if (seq === suggestionSeq) renderSuggestions(items);
                    })
                    .catch(function () {
                        if (seq === suggestionSeq) hideSuggestions();
                    });
            }

            function refreshResults() {
                const seq = ++searchSeq;
                const url = new URL(resultsUrl, window.location.origin);
                url.searchParams.set('q', searchInput.value.trim());
                url.searchParams.set('sort', sortSelect.value);

                if (located) {
                    url.searchParams.set('lat', latInput.value);
                    url.searchParams.set('lng', lngInput.value);
                    url.searchParams.set('label', labelInput.value);
                }

                sortInput.value = sortSelect.value;
                resultsEl.classList.add('is-loading');

                return fetch(url.toString(), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin'
                })
                    .then(function (response) {
                        if (!response.ok) throw new Error('Results unavailable.');
                        return response.json();
                    })
                    .then(function (payload) {
                        if (seq !== searchSeq) return;

                        resultsEl.innerHTML = payload.html;
                        resultsEl.dataset.sort = sortSelect.value;
                        resultCount.textContent = payload.count;
                        resultsHeading.textContent = payload.term !== ''
                            ? 'Search results'
                            : 'Items you can canvass';
                        sortNote.textContent = sortSelect.value === 'name'
                            ? 'sorted by name'
                            : 'automatically sorted by '
                                + (sortSelect.value === 'price_desc' ? 'highest price' : 'lowest price');

                        if (clearSearch) {
                            clearSearch.hidden = payload.term === '';
                        }

                        syncItemLinks();
                        updateUrl();
                    })
                    .catch(function () {
                        if (seq === searchSeq && sortNote) {
                            sortNote.textContent = 'Could not refresh results. Try again.';
                        }
                    })
                    .then(function () {
                        if (seq === searchSeq) resultsEl.classList.remove('is-loading');
                    });
            }

            function showHint(message) {
                locationHint.textContent = message;
                locationHint.classList.toggle('is-warn', true);
                locationHint.hidden = false;
            }

            function hideHint() {
                locationHint.textContent = '';
                locationHint.classList.remove('is-warn');
                locationHint.hidden = true;
            }

            function showDenied() {
                setPill('Location not shared', 'is-warn');
                locateBtn.disabled = false;
                locateBtn.textContent = 'Request location permission';
                showHint(
                    'To allow access, open the site settings from the padlock (or tune) icon '
                    + 'in the address bar, set Location to “Allow”, then press the button again.'
                );
            }

            function requestLocation() {
                if (!window.CanvassLocation) {
                    locationPill.classList.add('is-warn');
                    return;
                }

                if (busy) {
                    return;
                }

                busy = true;
                locateBtn.disabled = true;
                locateBtn.textContent = 'Locating…';
                setPill('Locating…', 'is-muted');
                hideHint();

                window.CanvassLocation.requestPermission()
                    .then(function (result) {
                        const position = result.position;
                        located = true;

                        // Show the label straight away, then upgrade to the address.
                        applyLocation(
                            position.latitude,
                            position.longitude,
                            'Finding your address…'
                        );

                        return window.CanvassLocation.describe(position.latitude, position.longitude)
                            .then(function (place) {
                                applyLocation(
                                    position.latitude,
                                    position.longitude,
                                    place.label
                                );

                                if (place.address) {
                                    locationText.title = place.address;
                                }
                            });
                    })
                    .catch(function (error) {
                        if (error.code === 1 || /denied/i.test(error.message)) {
                            showDenied();
                            return;
                        }

                        setPill('Location not shared', 'is-warn');
                        locateBtn.textContent = 'Try again';
                        showHint('Check that location services are enabled on this device, then try again.');
                    })
                    .then(function () {
                        busy = false;
                        locateBtn.disabled = false;

                        if (located) {
                            locateBtn.textContent = 'Update my location';
                        }
                    });
            }

            function applyPermission(state) {
                if (state === 'granted') {
                    hideHint();
                    locateBtn.disabled = false;

                    if (! located && ! busy) {
                        requestLocation();
                    }

                    return;
                }

                if (state === 'denied') {
                    showDenied();
                    return;
                }

                if (state === 'unsupported') {
                    locateBtn.disabled = true;
                    locateBtn.textContent = 'Location unavailable';
                    return;
                }

                // "prompt": wait for an explicit click so the browser never asks on load.
                if (! located && ! busy) {
                    locateBtn.disabled = false;
                    locateBtn.textContent = 'Request location permission';
                    setPill('Location not shared', 'is-muted');
                }
            }

            locateBtn.addEventListener('click', requestLocation);

            if (window.CanvassLocation) {
                window.CanvassLocation.getPermissionState().then(applyPermission);
                window.CanvassLocation.watchPermission(applyPermission);
            } else {
                locateBtn.disabled = true;
                locateBtn.textContent = 'Location unavailable';
            }

            // Preserve a shared location on links rendered by the server.
            syncItemLinks();

            searchInput.addEventListener('input', function () {
                clearTimeout(suggestionTimer);
                clearTimeout(searchTimer);
                suggestionTimer = setTimeout(loadSuggestions, 180);
                searchTimer = setTimeout(refreshResults, 260);
            });

            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();

                    if (suggestionsEl.hidden) {
                        loadSuggestions();
                    } else if (suggestions.length) {
                        highlightSuggestion((activeSuggestion + 1) % suggestions.length);
                    }

                    return;
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();

                    if (suggestions.length) {
                        highlightSuggestion((activeSuggestion - 1 + suggestions.length) % suggestions.length);
                    }

                    return;
                }

                if (event.key === 'Enter' && activeSuggestion >= 0) {
                    event.preventDefault();
                    openSuggestion(activeSuggestion);
                    return;
                }

                if (event.key === 'Escape') {
                    hideSuggestions();
                }
            });

            suggestionsEl.addEventListener('click', function (event) {
                const button = event.target.closest('.suggestion-item');

                if (button) {
                    openSuggestion(Number(button.dataset.index));
                }
            });

            document.addEventListener('click', function (event) {
                if (!suggestionsEl.hidden
                    && !suggestionsEl.contains(event.target)
                    && event.target !== searchInput) {
                    hideSuggestions();
                }
            });

            sortSelect.addEventListener('change', refreshResults);

            function clearSearchText(focus) {
                searchInput.value = '';
                sortSelect.value = 'price_asc';
                hideSuggestions();
                refreshResults();

                if (focus) {
                    searchInput.focus();
                }
            }

            if (clearSearch) {
                clearSearch.addEventListener('click', function (event) {
                    event.preventDefault();
                    clearSearchText(true);
                });
            }

            const returnFlag = 'canvass.search.returning';

            // Remember that we left the page so a Back navigation can wipe
            // the previous query instead of leaving stale text in the box.
            window.addEventListener('pagehide', function () {
                try {
                    sessionStorage.setItem(returnFlag, '1');
                } catch (error) {
                    /* storage may be disabled — Back still works without it */
                }
            });

            window.addEventListener('pageshow', function (event) {
                let returning = event.persisted;

                try {
                    returning = returning || sessionStorage.getItem(returnFlag) === '1';
                    sessionStorage.removeItem(returnFlag);
                } catch (error) {
                    /* ignore storage failures */
                }

                if (returning) {
                    clearSearchText(false);
                }
            });

            window.addEventListener('resize', function () {
                if (!suggestionsEl.hidden) {
                    positionSuggestions();
                }
            });

            window.addEventListener('scroll', function () {
                if (!suggestionsEl.hidden) {
                    positionSuggestions();
                }
            }, true);

            const searchForm = document.getElementById('itemSearchForm');
            if (searchForm) {
                searchForm.addEventListener('submit', function (event) {
                    event.preventDefault();
                    hideSuggestions();
                    refreshResults();
                });
            }
        })();
    </script>
@endpush
