<?php

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeFeaturedItem(): Item
{
    return Item::create([
        'name' => 'Bond Paper A4',
        'sku' => 'PAP-A4',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);
}

function makeStore(Item $item, string $name, float $latitude, float $longitude, bool $featured = true, bool $available = true): Store
{
    $store = Store::create([
        'name' => $name,
        'address' => 'Poblacion',
        'city' => 'Villasis',
        'latitude' => $latitude,
        'longitude' => $longitude,
        'is_active' => true,
        'is_featured' => $featured,
    ]);

    StoreItemPrice::create([
        'store_id' => $store->id,
        'item_id' => $item->id,
        'price' => 235.00,
        'is_available' => $available,
    ]);

    return $store;
}

it('requires authentication to view featured stores', function () {
    $this->get(route('featured-stores.index'))->assertRedirect(route('login'));
});

it('shows only featured stores on the featured stores page', function () {
    $item = makeFeaturedItem();
    $featured = makeStore($item, 'Featured Office Supply', 15.9017, 120.5883);
    makeStore($item, 'Ordinary Office Supply', 15.9020, 120.5880, featured: false);

    $this->actingAs(User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]))
        ->get(route('featured-stores.index'))
        ->assertOk()
        ->assertSee('Featured stores near you')
        ->assertSee($featured->name)
        ->assertDontSee('Ordinary Office Supply');
});

it('returns nearby featured stores as JSON sorted by distance', function () {
    $item = makeFeaturedItem();
    $near = makeStore($item, 'Near Featured Store', 15.9017, 120.5883);
    $far = makeStore($item, 'Far Featured Store', 15.9300, 120.6100);
    makeStore($item, 'Hidden Non Featured Store', 15.9018, 120.5884, featured: false);
    makeStore($item, 'Unavailable Featured Store', 15.9019, 120.5885, available: false);

    $user = User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)
        ->getJson(route('featured-stores.nearby', [
            'lat' => 15.9017,
            'lng' => 120.5883,
        ]))
        ->assertOk()
        ->assertJsonPath('radius', (int) config('canvass.radius_km'))
        ->assertJsonPath('outside_radius', false);

    $names = collect($response->json('stores'))->pluck('name')->all();

    expect($names)->toBe([$near->name, $far->name])
        ->not->toContain('Hidden Non Featured Store')
        ->not->toContain('Unavailable Featured Store');
});

it('falls back to the closest featured stores outside the radius', function () {
    $item = makeFeaturedItem();
    $store = makeStore($item, 'Distant Featured Store', 16.1561, 119.9808);

    config(['canvass.radius_km' => 5]);

    $this->actingAs(User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]))
        ->getJson(route('featured-stores.nearby', [
            'lat' => 15.9017,
            'lng' => 120.5883,
        ]))
        ->assertOk()
        ->assertJsonPath('outside_radius', true)
        ->assertJsonPath('stores.0.name', $store->name);
});

it('validates the coordinates sent to the nearby feed', function () {
    $this->actingAs(User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]))
        ->getJson(route('featured-stores.nearby', ['lat' => 'north', 'lng' => 200]))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['lat', 'lng']);
});
