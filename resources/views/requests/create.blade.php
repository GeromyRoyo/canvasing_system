@extends('layouts.app')

@section('title', 'New canvass request')

@section('actions')
<a class="btn btn-outline" href="{{ route('requests.index') }}">&larr; Back to requests</a>
@endsection

@section('content')
<div class="split">
    <div class="card">
        <div class="card-head">
            <div>
                <h2>Ask members to canvass an item</h2>
                <p>
                    Pick the item you need, set the lowest price you can accept and the quantity.
                    Members will compare nearby store prices against this target.
                </p>
            </div>
        </div>

        <form method="POST" action="{{ route('requests.store') }}" class="card-body stack">
            @csrf

            <div class="field">
                <label for="itemSearch">Item to canvass</label>
                <input type="hidden" name="item_id" id="item_id" value="{{ old('item_id') }}">
                <input
                    class="input"
                    type="text"
                    id="itemSearch"
                    value="{{ $selectedItem?->name ?? '' }}"
                    placeholder="Type an item name or SKU…"
                    aria-autocomplete="list"
                    aria-controls="itemDropdown"
                    aria-expanded="false"
                    autocomplete="off"
                >
                <p class="hint" id="itemSelectionHint">
                    @if ($selectedItem)
                        Selected: {{ $selectedItem->name }}
                        @if ($selectedItem->sku) ({{ $selectedItem->sku }}) @endif
                        &mdash; per {{ $selectedItem->unit }}
                    @else
                        Type at least 2 characters to see matching items and their lowest price.
                    @endif
                </p>
                <div class="autocomplete" id="itemDropdown" role="listbox" hidden></div>
            </div>

            <div class="grid grid-2">
                <div class="field">
                    <label for="min_price">Minimum price (target)</label>
                    <input
                        class="input"
                        id="min_price"
                        name="min_price"
                        type="number"
                        step="0.01"
                        min="0.01"
                        value="{{ old('min_price') }}"
                        placeholder="₱ 0.00"
                        required>
                    <p class="hint">The lowest acceptable price per unit. Shown for reference; it does not block a member from saving.</p>
                </div>

                <div class="field">
                    <label for="quantity">Quantity needed</label>
                    <input
                        class="input"
                        id="quantity"
                        name="quantity"
                        type="number"
                        step="0.01"
                        min="0.01"
                        value="{{ old('quantity', 1) }}"
                        required>
                </div>
            </div>

            <div class="field">
                <label for="notes">Notes for members (optional)</label>
                <textarea
                    class="textarea"
                    id="notes"
                    name="notes"
                    rows="3"
                    placeholder="e.g. Needed for the March purchase; prefer stores with stock on hand.">{{ old('notes') }}</textarea>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Create request</button>
                <a class="btn btn-ghost" href="{{ route('requests.index') }}">Cancel</a>
            </div>
        </form>
    </div>

    <aside class="stack">
        <div class="card">
            <div class="card-head">
                <h2>How it works</h2>
            </div>
            <div class="card-body small muted stack-sm">
                <p>1. You pick the item and the minimum price you will accept.</p>
                <p>2. Members see the request on their dashboard and canvass it like any other item.</p>
                <p>3. The saved sheet shows your target price beside the lowest store price found.</p>
                <p>4. You review and approve the saved file as usual.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-head">
                <h2>Tip</h2>
            </div>
            <div class="card-body small muted">
                Members can still canvass any active item, so a request is only needed when you want a
                specific item priced out by a deadline or against a budget.
            </div>
        </div>
    </aside>
</div>
@endsection

@push('scripts')
    <script>
        (function () {
            const input = document.getElementById('itemSearch');
            const hidden = document.getElementById('item_id');
            const dropdown = document.getElementById('itemDropdown');
            const hint = document.getElementById('itemSelectionHint');
            const form = input.closest('form');
            const suggestUrl = @json(route('requests.suggest'));
            const currency = @json(config('canvass.currency_symbol'));

            let items = [];
            let active = -1;
            let seq = 0;
            let timer = null;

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

            function positionDropdown() {
                const rect = input.getBoundingClientRect();

                dropdown.style.left = rect.left + 'px';
                dropdown.style.top = (rect.bottom + 6) + 'px';
                dropdown.style.width = rect.width + 'px';
                dropdown.style.maxHeight = Math.min(
                    320,
                    Math.max(100, window.innerHeight - rect.bottom - 16),
                ) + 'px';
            }

            function hideDropdown() {
                dropdown.hidden = true;
                dropdown.innerHTML = '';
                items = [];
                active = -1;
                input.setAttribute('aria-expanded', 'false');
            }

            function highlight(index) {
                dropdown.querySelectorAll('.suggestion-item').forEach(function (button, position) {
                    button.classList.toggle('is-active', position === index);
                });
                active = index;
            }

            function render(list) {
                items = list;
                active = -1;

                if (!list.length) {
                    hideDropdown();
                    hint.classList.remove('is-warn');
                    hint.textContent = 'No active item matched. Try a different name or SKU.';
                    return;
                }

                dropdown.innerHTML = list.map(function (item, index) {
                    const meta = [item.category, item.sku, 'per ' + item.unit]
                        .filter(Boolean)
                        .map(escapeHtml)
                        .join(' · ');
                    const price = item.lowest_price === null
                        ? 'No price yet'
                        : money(item.lowest_price) + ' / ' + escapeHtml(item.unit);

                    return '<button type="button" class="suggestion-item" role="option" data-index="' + index + '">'
                        + '<span class="suggestion-name">' + escapeHtml(item.name) + '</span>'
                        + '<span class="suggestion-meta">' + meta + '</span>'
                        + '<span class="suggestion-price">' + price + '</span>'
                        + '</button>';
                }).join('');

                dropdown.hidden = false;
                positionDropdown();
                input.setAttribute('aria-expanded', 'true');
            }

            function choose(index) {
                const item = items[index];

                if (!item) {
                    return;
                }

                hidden.value = item.id;
                input.value = item.name;
                hint.classList.remove('is-warn');
                hint.textContent = 'Selected: ' + item.name
                    + (item.sku ? ' (' + item.sku + ')' : '')
                    + ' — ideal price '
                    + (item.lowest_price === null ? 'not recorded yet' : money(item.lowest_price))
                    + ' from ' + item.store_count + ' stores.';
                hideDropdown();
            }

            function loadSuggestions() {
                const term = input.value.trim();

                if (term.length < 2) {
                    hideDropdown();
                    return;
                }

                const current = ++seq;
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
                    .then(function (list) {
                        if (current === seq) render(list);
                    })
                    .catch(function () {
                        if (current === seq) hideDropdown();
                    });
            }

            input.addEventListener('input', function () {
                hidden.value = '';
                hint.classList.remove('is-warn');
                hint.textContent = 'Type at least 2 characters to see matching items and their lowest price.';
                clearTimeout(timer);
                timer = setTimeout(loadSuggestions, 180);
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'ArrowDown') {
                    event.preventDefault();

                    if (dropdown.hidden) {
                        loadSuggestions();
                    } else if (items.length) {
                        highlight((active + 1) % items.length);
                    }

                    return;
                }

                if (event.key === 'ArrowUp') {
                    event.preventDefault();

                    if (items.length) {
                        highlight((active - 1 + items.length) % items.length);
                    }

                    return;
                }

                if (event.key === 'Enter' && active >= 0) {
                    event.preventDefault();
                    choose(active);
                    return;
                }

                if (event.key === 'Escape') {
                    hideDropdown();
                }
            });

            dropdown.addEventListener('click', function (event) {
                const button = event.target.closest('.suggestion-item');

                if (button) {
                    choose(Number(button.dataset.index));
                }
            });

            document.addEventListener('click', function (event) {
                if (!dropdown.hidden && !dropdown.contains(event.target) && event.target !== input) {
                    hideDropdown();
                }
            });

            window.addEventListener('resize', function () {
                if (!dropdown.hidden) positionDropdown();
            });

            window.addEventListener('scroll', function () {
                if (!dropdown.hidden) positionDropdown();
            }, true);

            form.addEventListener('submit', function (event) {
                if (hidden.value === '') {
                    event.preventDefault();
                    hint.classList.add('is-warn');
                    hint.textContent = 'Choose an item from the suggestions before creating the request.';
                    input.focus();
                }
            });
        })();
    </script>
@endpush