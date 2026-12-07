@extends('layouts.app')

@section('title', $store->exists ? 'Edit store' : 'Add store')

@section('actions')
    <a class="btn btn-outline" href="{{ route('admin.stores.index') }}">&larr; Back to stores</a>
@endsection

@section('content')
    <div class="split">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>{{ $store->exists ? 'Store details' : 'New store' }}</h2>
                    <p>Coordinates power the nearby-store search for members.</p>
                </div>
            </div>

            <form
                method="POST"
                action="{{ $store->exists ? route('admin.stores.update', $store) : route('admin.stores.store') }}"
                class="card-body stack"
            >
                @csrf
                @if ($store->exists)
                    @method('PUT')
                @endif

                <div class="field">
                    <label for="name">Store name</label>
                    <input class="input" id="name" name="name" value="{{ old('name', $store->name) }}" required>
                </div>

                <div class="grid grid-2">
                    <div class="field">
                        <label for="address">Street address</label>
                        <input class="input" id="address" name="address" value="{{ old('address', $store->address) }}" required>
                    </div>

                    <div class="field">
                        <label for="city">City / municipality</label>
                        <input class="input" id="city" name="city" value="{{ old('city', $store->city) }}">
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="field">
                        <label for="latitude">Latitude</label>
                        <input
                            class="input"
                            id="latitude"
                            name="latitude"
                            value="{{ old('latitude', $store->latitude) }}"
                            inputmode="decimal"
                            placeholder="10.3157000"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="longitude">Longitude</label>
                        <input
                            class="input"
                            id="longitude"
                            name="longitude"
                            value="{{ old('longitude', $store->longitude) }}"
                            inputmode="decimal"
                            placeholder="123.8854000"
                            required
                        >
                    </div>
                </div>

                <div class="field">
                    <label for="contact_number">Contact number (optional)</label>
                    <input class="input" id="contact_number" name="contact_number" value="{{ old('contact_number', $store->contact_number) }}">
                </div>

                <label class="checkbox-line">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $store->is_active ?? true))>
                    Include this store in nearby searches
                </label>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">
                        {{ $store->exists ? 'Save changes' : 'Add store' }}
                    </button>
                    <a class="btn btn-ghost" href="{{ route('admin.stores.index') }}">Cancel</a>
                </div>
            </form>
        </div>

        <aside class="stack">
            <div class="card">
                <div class="card-head">
                    <h2>Getting the coordinates</h2>
                </div>
                <div class="card-body small muted stack-sm">
                    <p>Open Google Maps, search for the store, then right-click the exact pin.</p>
                    <p>Click the coordinates shown at the top of the menu to copy them, and paste latitude first, then longitude.</p>
                    <p>Accurate coordinates keep distance estimates useful for the team.</p>
                </div>
            </div>

            @if ($store->exists)
                <div class="card">
                    <div class="card-head">
                        <h2>Quick links</h2>
                    </div>
                    <div class="card-body stack-sm">
                        <a class="btn btn-outline btn-block" href="{{ route('admin.prices.index', ['store' => $store->id]) }}">
                            Manage this store's prices
                        </a>
                        <span class="tiny muted">
                            {{ $store->prices()->count() }} item prices recorded.
                        </span>
                    </div>
                </div>
            @endif
        </aside>
    </div>
@endsection
