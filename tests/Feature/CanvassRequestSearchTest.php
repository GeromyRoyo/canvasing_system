<?php

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function requestHead(): User
{
    return User::factory()->create([
        'role' => UserRole::Head,
        'is_active' => true,
    ]);
}

function requestMember(): User
{
    return User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]);
}

function makeRequestItems(): array
{
    $store = Store::create([
        'name' => 'Request Test Store',
        'address' => 'Poblacion',
        'city' => 'Villasis',
        'latitude' => 15.9017,
        'longitude' => 120.5883,
        'is_active' => true,
    ]);

    $cheap = Item::create([
        'name' => 'Cheap Request Paper',
        'sku' => 'REQ-CHEAP',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);
    $expensive = Item::create([
        'name' => 'Expensive Request Paper',
        'sku' => 'REQ-EXP',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);

    foreach ([$cheap->id => 100, $expensive->id => 500] as $itemId => $price) {
        StoreItemPrice::create([
            'store_id' => $store->id,
            'item_id' => $itemId,
            'price' => $price,
            'is_available' => true,
        ]);
    }

    return [$cheap, $expensive];
}

it('shows a searchable combobox on the request form', function () {
    $this->actingAs(requestHead())
        ->get(route('requests.create'))
        ->assertOk()
        ->assertSee('id="itemSearch"', false)
        ->assertSee('id="itemDropdown"', false)
        ->assertSee('Type at least 2 characters')
        ->assertDontSee('<select class="select" id="item_id"', false);
});

it('suggests items ordered by their lowest price to heads', function () {
    [$cheap, $expensive] = makeRequestItems();

    $this->actingAs(requestHead())
        ->getJson(route('requests.suggest', ['q' => 'request paper']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.name', $cheap->name)
        ->assertJsonPath('1.name', $expensive->name);
});

it('requires at least two characters for request suggestions', function () {
    makeRequestItems();

    $this->actingAs(requestHead())
        ->getJson(route('requests.suggest', ['q' => 'r']))
        ->assertOk()
        ->assertJson([]);
});

it('blocks members from the head-only suggestion endpoint', function () {
    $this->actingAs(requestMember())
        ->getJson(route('requests.suggest', ['q' => 'bond']))
        ->assertForbidden();
});
