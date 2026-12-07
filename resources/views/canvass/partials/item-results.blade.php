@if ($items->isEmpty())
    <div class="card">
        <div class="empty">
            <h3>No items matched &ldquo;{{ $term }}&rdquo;</h3>
            <p>Try a different name or ask the head to add the item to the catalog.</p>
            <a class="btn btn-outline" href="{{ route('canvass.create') }}">Show all items</a>
        </div>
    </div>
@else
    <div class="item-grid">
        @foreach ($items as $item)
            <a
                class="item-card js-item-link"
                href="{{ route('canvass.item', $item) }}"
                data-href="{{ route('canvass.item', $item) }}"
            >
                <div class="row-between">
                    <h3>{{ $item->name }}</h3>
                    @if (($sort ?? 'price_asc') === 'price_asc' && $loop->first && $item->lowest_price !== null)
                        <span class="badge badge-featured">Lowest price</span>
                    @else
                        <span class="chip">{{ $item->unit }}</span>
                    @endif
                </div>

                <div class="item-meta">
                    @if ($item->category)
                        <span class="chip">{{ $item->category }}</span>
                    @endif
                    @if ($item->sku)
                        <span class="chip">{{ $item->sku }}</span>
                    @endif
                </div>

                <div class="item-price">
                    @if ($item->lowest_price !== null)
                        <strong>{{ \App\Support\Money::format($item->lowest_price) }}</strong>
                        <span class="muted small">
                            / {{ $item->unit }} &middot; from {{ (int) $item->store_count }} stores
                        </span>
                    @else
                        <span class="muted small">No recorded price yet</span>
                    @endif
                </div>

                <span class="item-link">Find nearby stores &rarr;</span>
            </a>
        @endforeach
    </div>
@endif
