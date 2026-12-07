@php($head = auth()->user()->isHead())

<div class="card">
    <div class="card-head">
        <div>
            <h2>Suggested items</h2>
            <p>
                @if ($head)
                    Active catalog items with their lowest available price.
                @else
                    Office supplies and equipment &mdash; pick one to compare nearby prices.
                @endif
            </p>
        </div>
        @unless ($head)
            <a class="btn btn-sm btn-ghost" href="{{ route('canvass.create') }}">See all</a>
        @endunless
    </div>

    <div class="card-body">
        @if ($suggested->isEmpty())
            <p class="muted small">No active items in the catalog yet.</p>
        @else
            <div class="item-grid">
                @foreach ($suggested as $item)
                    @if ($head)
                        <div class="item-card">
                    @else
                        <a class="item-card" href="{{ route('canvass.item', $item) }}">
                    @endif
                        <div class="row-between">
                            <h3>{{ $item->name }}</h3>
                            <span class="chip">{{ $item->unit }}</span>
                        </div>

                        <div class="item-meta">
                            @if ($item->category)
                                <span class="chip">{{ $item->category }}</span>
                            @endif
                            @if ($item->sku)
                                <span class="chip">{{ $item->sku }}</span>
                            @endif
                        </div>

                        @if ($item->lowest_price !== null)
                            <span class="item-link">
                                From {{ \App\Support\Money::format($item->lowest_price) }}
                                @if ($item->store_count > 0)
                                    &middot; {{ $item->store_count }} {{ \Illuminate\Support\Str::plural('store', $item->store_count) }}
                                @endif
                                @unless ($head)
                                    &rarr;
                                @endunless
                            </span>
                        @else
                            <span class="item-link">No prices yet</span>
                        @endif
                    @if ($head)
                        </div>
                    @else
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</div>
